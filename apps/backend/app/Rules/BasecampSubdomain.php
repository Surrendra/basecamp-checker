<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Combine with a unique-subdomain rule in Form Requests. */
class BasecampSubdomain implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || strlen($value) > 63 ||
            ! preg_match('/\A[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\z/D', $value) ||
            in_array($value, config('basecamp.reserved_subdomains'), true)) {
            $fail(__('master.invalid_subdomain'));
        }
    }
}
