<?php

namespace Tests\Feature;

use App\Services\PublicPortal\PublicHostname;
use Tests\TestCase;

class PublicHostnameTest extends TestCase
{
    public function test_canonical_valid_hosts_and_invalid_suffixes_reserved_labels_and_ports(): void
    {
        config(['basecamp.base_domain' => 'basecamp.test']);
        $r = app(PublicHostname::class);
        foreach (['BATUR.basecamp.test:3000', 'batur.basecamp.test.', 'batur.localhost:3000'] as $host) {
            $this->assertSame('batur', $r->subdomain($host));
        }
        foreach (['basecamp.test', 'admin.basecamp.test', 'api.basecamp.test', 'www.basecamp.test', 'x.y.basecamp.test', 'batur.basecamp.test.evil.test', 'batur.basecamp.test:0', 'batur.basecamp.test:70000', 'batur..basecamp.test', '-x.basecamp.test', 'https://batur.basecamp.test', 'batur.basecamp.test/path', 'batur.basecamp.test@evil.test', 'batur.basecamp.test..'] as $host) {
            $this->assertNull($r->subdomain($host), $host);
        }
    }

    public function test_local_alias_is_disabled_in_production(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        $this->assertNull(app(PublicHostname::class)->subdomain('batur.localhost:3000'));
    }
}
