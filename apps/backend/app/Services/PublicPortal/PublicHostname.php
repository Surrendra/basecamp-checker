<?php

namespace App\Services\PublicPortal;

class PublicHostname
{
    public function subdomain(string $host): ?string
    {
        $name = $this->normalize($host);
        if ($name === null) {
            return null;
        }
        $domains = [strtolower(trim((string) config('basecamp.base_domain'), '.'))];
        if (app()->environment(['local', 'testing']) && config('basecamp.public_local_domain')) {
            $domains[] = strtolower(trim((string) config('basecamp.public_local_domain'), '.'));
        }
        foreach ($domains as $domain) {
            if (! $domain || ! str_ends_with($name, '.'.$domain)) {
                continue;
            }
            $label = substr($name, 0, -strlen('.'.$domain));
            if (preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\z/D', $label) && ! in_array($label, config('basecamp.reserved_subdomains'), true)) {
                return $label;
            }
        }

        return null;
    }

    public function isBaseDomain(string $host): bool
    {
        $name = $this->normalize($host);
        if ($name === null) {
            return false;
        }
        $baseDomain = strtolower(trim((string) config('basecamp.base_domain'), '.'));
        $allowed = array_filter([$baseDomain, $baseDomain ? 'www.'.$baseDomain : '']);
        if (app()->environment(['local', 'testing'])) {
            $localDomain = strtolower(trim((string) config('basecamp.public_local_domain'), '.'));
            if ($localDomain) {
                $allowed[] = $localDomain;
            }
            $allowed[] = '127.0.0.1';
        }

        return in_array($name, $allowed, true);
    }

    private function normalize(string $host): ?string
    {
        if (strlen($host) > 259 || ! preg_match('/\A([a-z0-9][a-z0-9.-]*\.?)(?::([0-9]{1,5}))?\z/iD', $host, $matches)) {
            return null;
        }
        if (isset($matches[2]) && ((int) $matches[2] < 1 || (int) $matches[2] > 65535)) {
            return null;
        }
        if (str_contains($matches[1], '..')) {
            return null;
        }

        return strtolower(rtrim($matches[1], '.'));
    }
}
