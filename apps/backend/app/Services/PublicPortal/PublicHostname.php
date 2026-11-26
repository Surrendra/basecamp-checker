<?php

namespace App\Services\PublicPortal;

class PublicHostname
{
    public function subdomain(string $host): ?string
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
        $name = strtolower(rtrim($matches[1], '.'));
        $domains = [strtolower(trim(config('basecamp.base_domain'), '.'))];
        if (app()->environment(['local', 'testing']) && config('basecamp.public_local_domain')) {
            $domains[] = strtolower(trim(config('basecamp.public_local_domain'), '.'));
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
}
