<?php

namespace Tests\Feature\Database;

use App\Models\AuditLog;
use App\Models\Basecamp;
use App\Models\BasecampRegulation;
use App\Models\Hiker;
use App\Models\Reservation;
use App\Rules\BasecampSubdomain;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\MariaDbConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use ReflectionClass;
use Tests\TestCase;

class DatabaseFoundationTest extends TestCase
{
    public function test_subdomain_rule_rejects_reserved_and_invalid_dns_labels(): void
    {
        foreach (['admin', 'api', 'www', 'mail', 'static', 'Admin', '-camp', 'camp-', 'a.b', 'camp_name', '', str_repeat('a', 64), null, ['camp']] as $value) {
            $validator = Validator::make(['subdomain' => $value], ['subdomain' => ['required', new BasecampSubdomain]]);
            $this->assertTrue($validator->fails(), json_encode($value));
        }

        foreach (['a', 'camp-1', str_repeat('a', 63)] as $value) {
            $this->assertTrue(Validator::make(['subdomain' => $value], ['subdomain' => ['required', new BasecampSubdomain]])->passes());
        }
    }

    public function test_identity_numbers_are_encrypted_and_hidden(): void
    {
        $hiker = new Hiker(['full_name' => 'Fictional Hiker', 'identity_number' => 'FICTIONAL-ONLY-123']);
        $raw = $hiker->getAttributes()['identity_number'];
        $this->assertNotSame('FICTIONAL-ONLY-123', $raw);
        $this->assertSame('FICTIONAL-ONLY-123', $hiker->identity_number);
        $this->assertArrayNotHasKey('identity_number', $hiker->toArray());
    }

    public function test_audit_payloads_reject_sensitive_and_nested_values(): void
    {
        foreach ([['password' => 'secret'], ['token' => 'secret'], ['identity_number' => 'secret'], ['status' => ['password' => 'secret']]] as $payload) {
            try {
                new AuditLog(['new_values' => $payload]);
                $this->fail('Unsafe audit payload was accepted.');
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
        $audit = new AuditLog(['old_values' => ['status' => 'draft'], 'new_values' => ['status' => 'confirmed']]);
        $this->assertSame(['status' => 'confirmed'], $audit->new_values);
    }

    public function test_all_entity_factories_and_typed_relationships_resolve_without_queries(): void
    {
        $models = glob(app_path('Models/*.php'));
        $this->assertCount(37, $models);
        foreach ($models as $file) {
            $class = 'App\\Models\\'.basename($file, '.php');
            /** @var Model $model */
            $model = new $class;
            $this->assertNotEmpty($model->getFillable(), $class);
            $this->assertSame($class, $class::factory()->newModel()::class);
            foreach ((new ReflectionClass($class))->getMethods(\ReflectionMethod::IS_PUBLIC) as $method) {
                if ($method->getDeclaringClass()->getName() !== $class || ! $method->hasReturnType()) {
                    continue;
                }
                $return = (string) $method->getReturnType();
                if (is_a($return, Relation::class, true)) {
                    $relation = $method->invoke($model);
                    $this->assertInstanceOf($return, $relation);
                    $this->assertInstanceOf(Model::class, $relation->getRelated());
                }
            }
        }
    }

    public function test_historical_definition_cannot_be_edited_in_place(): void
    {
        $regulation = new BasecampRegulation;
        $regulation->setRawAttributes(['id' => 1, 'content' => 'Original historical text'], true);
        $regulation->exists = true;
        $regulation->content = 'Replacement text';
        $this->expectException(\LogicException::class);
        $regulation->save();
    }

    public function test_tenant_scope_qualifies_basecamp_column(): void
    {
        $query = Reservation::query()->forBasecamp(42);
        $this->assertStringContainsString('`reservations`.`basecamp_id` = ?', $query->toSql());
        $this->assertSame([42], $query->getBindings());
        $this->assertSame('1.2345678', (new Basecamp(['latitude' => '1.2345678']))->latitude);
    }

    public function test_all_migrations_compile_with_mariadb_grammar_without_opening_a_connection(): void
    {
        // A grammar-only MariaDB connection. Any accidental PDO access fails immediately.
        // This does not modify the application's configured database or run SQL.
        $connection = new class(fn () => throw new \LogicException('Offline compilation must not open PDO.'), 'grammar_only', '', ['driver' => 'mariadb', 'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci']) extends MariaDbConnection
        {
            public function getServerVersion(): string
            {
                return '11.8.0';
            }
        };
        DB::swap($connection);
        Schema::swap($connection->getSchemaBuilder());
        // Pretend compiles and records SQL; it neither connects nor writes a schema.
        $queries = $connection->pretend(function (): void {
            foreach (glob(database_path('migrations/*.php')) as $file) {
                (require $file)->up();
            }
        });
        $sql = implode("\n", array_column($queries, 'query'));
        $this->assertSame(39, substr_count(strtolower($sql), 'create table'));
        $this->assertStringContainsString('basecamp_photos_basecamp_id_foreign', $sql);
        $this->assertStringContainsString('basecamp_carousel_images_basecamp_id_foreign', $sql);
        $this->assertStringContainsString('assignment_custodian_reservation_fk', $sql);
        $this->assertStringContainsString('reservations_trail_basecamp_fk', $sql);
        $this->assertStringContainsString('record_ownership', $sql);
        $this->assertStringContainsString('checkout_verification', $sql);
        $this->assertStringNotContainsString('on delete cascade', strtolower($sql));
    }
}
