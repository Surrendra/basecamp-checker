<?php

namespace Tests\Feature\Admin;

use App\Models\Basecamp;
use App\Models\BasecampCarouselImage;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserBasecamp;
use App\Services\Administration\AuditWriter;
use Database\Seeders\AuthorizationSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BasecampCarouselTest extends TestCase
{
    private bool $started = false;

    protected function setUp(): void
    {
        parent::setUp();
        if (getenv('BASECAMP_RUN_AUTH_TESTS') !== '1') {
            $this->markTestSkipped('Opt in with the isolated transaction-only MariaDB database.');
        }
        if (DB::connection()->getDatabaseName() !== 'basecamp_checker_phase3_test'
            || DB::selectOne('SELECT DATABASE() AS name')->name !== 'basecamp_checker_phase3_test') {
            throw new \LogicException('Isolated test database required.');
        }
        DB::beginTransaction();
        $this->started = true;
        $this->seed(AuthorizationSeeder::class);
        $this->withoutVite();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        if ($this->started) {
            DB::rollBack();
        }
        parent::tearDown();
    }

    private function actor(string $role = 'super_admin', array $grants = []): User
    {
        $actor = User::factory()->create(['is_active' => true]);
        $r = Role::where('name', $role)->firstOrFail();
        $r->permissions()->syncWithoutDetaching(Permission::whereIn('name', $grants)->pluck('id'));
        $actor->roles()->attach($r);
        $this->actingAs($actor)->withSession(['password_hash_web' => $actor->password]);

        return $actor;
    }

    private function upload(Basecamp $camp, string $name = 'photo.png')
    {
        return $this->postJson('/admin/basecamps/'.$camp->id.'/carousel-images', ['photos' => [UploadedFile::fake()->image($name, 80, 60)]]);
    }

    public function test_upload_edit_order_delete_and_public_image_lifecycle(): void
    {
        $this->actor();
        $camp = Basecamp::factory()->create();
        $this->upload($camp)->assertCreated()->assertJsonPath('success', true)->assertJsonPath('data.photo_count', 1);
        $photo = $camp->carouselImages()->sole();
        Storage::disk('local')->assertExists($photo->path);
        $this->get('/admin/basecamps/'.$camp->id.'/carousel')->assertOk()->assertSee('multipart/form-data', false);
        $this->withHeader('X-Admin-Fragment', 'gallery')->get('/admin/basecamps/'.$camp->id.'/carousel')->assertOk()->assertSee('data-gallery-count="1"', false)->assertDontSee('<!DOCTYPE html>', false);
        $this->get('/admin/basecamps/'.$camp->id.'/carousel-images/'.$photo->id)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->putJson('/admin/basecamps/'.$camp->id.'/carousel-images/'.$photo->id, ['caption' => '<script>test</script>', 'sort_order' => 2, 'is_active' => true])->assertOk();
        $this->assertSame(2, $photo->fresh()->sort_order);
        $this->get('/admin/basecamps/'.$camp->id.'/carousel')->assertSee('&lt;script&gt;test&lt;/script&gt;', false);
        $this->withHeaders(['X-Basecamp-Host' => $camp->subdomain.'.basecamp.test'])->getJson('/api/public/basecamp')->assertOk()->assertJsonPath('data.carousel.0.id', $photo->id)->assertJsonMissingPath('data.carousel.0.path');
        $this->get('/api/public/basecamp/carousel-images/'.$photo->id)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->deleteJson('/admin/basecamps/'.$camp->id.'/carousel-images/'.$photo->id)->assertOk();
        Storage::disk('local')->assertMissing($photo->path);
        $this->get('/api/public/basecamp/carousel-images/'.$photo->id)->assertNotFound();
    }

    public function test_only_active_carousel_images_are_public_and_gallery_is_independent(): void
    {
        $this->actor();
        $camp = Basecamp::factory()->create();
        $this->upload($camp)->assertCreated();
        $image = $camp->carouselImages()->sole();
        $this->assertSame(0, $camp->photos()->count());
        $this->putJson('/admin/basecamps/'.$camp->id.'/carousel-images/'.$image->id, ['sort_order' => 4, 'caption' => 'Hidden slide', 'is_active' => false])->assertOk();
        $this->withHeaders(['X-Basecamp-Host' => $camp->subdomain.'.basecamp.test'])->getJson('/api/public/basecamp')->assertOk()->assertJsonCount(0, 'data.carousel')->assertJsonCount(0, 'data.gallery');
        $this->get('/api/public/basecamp/carousel-images/'.$image->id)->assertNotFound();
        Storage::disk('local')->assertExists($image->path);
        $this->putJson('/admin/basecamps/'.$camp->id.'/carousel-images/'.$image->id, ['sort_order' => 4, 'is_active' => true])->assertOk();
        $this->getJson('/api/public/basecamp')->assertJsonPath('data.carousel.0.id', $image->id);
        $this->get('/admin/carousels')->assertOk()->assertSee($camp->name);
    }

    public function test_public_carousel_orders_active_images_without_exposing_private_fields(): void
    {
        $camp = Basecamp::factory()->create();
        $later = BasecampCarouselImage::factory()->create(['basecamp_id' => $camp->id, 'sort_order' => 10]);
        $first = BasecampCarouselImage::factory()->create(['basecamp_id' => $camp->id, 'sort_order' => 1]);
        $tie = BasecampCarouselImage::factory()->create(['basecamp_id' => $camp->id, 'sort_order' => 1]);
        BasecampCarouselImage::factory()->create(['basecamp_id' => $camp->id, 'sort_order' => 0, 'is_active' => false]);
        BasecampCarouselImage::factory()->create();
        $response = $this->withHeaders(['X-Basecamp-Host' => $camp->subdomain.'.basecamp.test'])->getJson('/api/public/basecamp')->assertOk()->assertJsonCount(3, 'data.carousel');
        $this->assertSame([$first->id, $tie->id, $later->id], array_column($response->json('data.carousel'), 'id'));
        $this->assertSame(['id', 'caption', 'width', 'height'], array_keys($response->json('data.carousel.0')));
    }

    public function test_cross_basecamp_reads_and_mutations_are_denied(): void
    {
        $this->actor();
        $own = Basecamp::factory()->create();
        $foreign = Basecamp::factory()->create();
        $this->upload($foreign)->assertCreated();
        $photo = $foreign->carouselImages()->sole();
        $this->putJson('/admin/basecamps/'.$own->id.'/carousel-images/'.$photo->id, ['sort_order' => 0, 'is_active' => true])->assertNotFound();
        $this->deleteJson('/admin/basecamps/'.$own->id.'/carousel-images/'.$photo->id)->assertNotFound();
        $this->withHeaders(['X-Basecamp-Host' => $own->subdomain.'.basecamp.test'])->get('/api/public/basecamp/carousel-images/'.$photo->id)->assertNotFound();
        $this->actor('basecamp_admin', ['basecamps.view', 'basecamps.update']);
        $this->upload($foreign)->assertNotFound();
        $this->get('/admin/carousels')->assertOk()->assertDontSee($foreign->name);
        $this->get('/admin/basecamps/'.$foreign->id.'/carousel')->assertNotFound();
        Storage::disk('local')->assertExists($photo->path);
    }

    public function test_read_permission_does_not_allow_upload_and_forged_identity_is_rejected(): void
    {
        $actor = $this->actor('basecamp_staff', ['basecamps.view']);
        $camp = Basecamp::factory()->create();
        UserBasecamp::factory()->create(['user_id' => $actor->id, 'basecamp_id' => $camp->id]);
        $this->get('/admin/basecamps/'.$camp->id.'/carousel')->assertOk();
        $this->upload($camp)->assertForbidden();
        $this->actor();
        $this->postJson('/admin/basecamps/'.$camp->id.'/carousel-images', ['basecamp_id' => $camp->id, 'photos' => [UploadedFile::fake()->image('photo.jpg')]])->assertUnprocessable();
        $this->assertSame(0, $camp->carouselImages()->count());
    }

    public function test_batch_limit_invalid_formats_and_gallery_limit_are_atomic(): void
    {
        $this->actor();
        $camp = Basecamp::factory()->create();
        foreach ([['photos' => [UploadedFile::fake()->createWithContent('evil.svg', '<svg/>')]], ['photos' => array_map(fn () => UploadedFile::fake()->image('photo.jpg'), range(1, 6))], ['photos' => [UploadedFile::fake()->create('big.jpg', 10241, 'image/jpeg')]]] as $data) {
            $this->postJson('/admin/basecamps/'.$camp->id.'/carousel-images', $data)->assertUnprocessable();
        }
        BasecampCarouselImage::factory()->count(19)->create(['basecamp_id' => $camp->id]);
        $this->postJson('/admin/basecamps/'.$camp->id.'/carousel-images', ['photos' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]])->assertUnprocessable();
        $this->assertSame(19, $camp->carouselImages()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->upload($camp)->assertCreated();
        $this->upload($camp)->assertUnprocessable();
        $this->assertSame(20, $camp->carouselImages()->count());
    }

    public function test_inactive_basecamp_or_mountain_and_missing_files_are_not_public(): void
    {
        $this->actor();
        $camp = Basecamp::factory()->create();
        $this->upload($camp)->assertCreated();
        $photo = $camp->carouselImages()->sole();
        $this->withHeaders(['X-Basecamp-Host' => $camp->subdomain.'.basecamp.test']);
        $camp->update(['status' => 'inactive']);
        $this->get('/api/public/basecamp/carousel-images/'.$photo->id)->assertNotFound();
        $camp->update(['status' => 'active']);
        $camp->mountain->update(['status' => 'inactive']);
        $this->get('/api/public/basecamp/carousel-images/'.$photo->id)->assertNotFound();
        $camp->mountain->update(['status' => 'active']);
        Storage::disk('local')->delete($photo->path);
        $this->get('/api/public/basecamp/carousel-images/'.$photo->id)->assertNotFound();
    }

    public function test_database_failure_cleans_up_new_files_and_rolls_back_whole_batch(): void
    {
        $this->actor();
        $camp = Basecamp::factory()->create();
        $this->mock(AuditWriter::class)->shouldReceive('record')->once()->andThrow(new \RuntimeException('Simulated audit failure'));
        $this->upload($camp)->assertStatus(500);
        $this->assertSame(0, $camp->carouselImages()->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }
}
