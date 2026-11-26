<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use InvalidArgumentException;

/** Deliberately narrow scalar allowlist: no arbitrary request/model serialization. */
class AuditValues implements CastsAttributes
{
    public const ALLOWED = ['status', 'attendance_status', 'daily_capacity', 'reservations_enabled', 'version', 'severity', 'is_active', 'role_id', 'permission_id', 'mountain_id', 'basecamp_id', 'profile_changed', 'password_changed'];

    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        return $value === null ? null : json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if ($value === null) {
            return null;
        }

        if (! is_array($value)) {
            throw new InvalidArgumentException('Audit values must be an array.');
        }

        foreach ($value as $field => $entry) {
            if (! in_array($field, self::ALLOWED, true) || (! is_scalar($entry) && $entry !== null)) {
                throw new InvalidArgumentException('Audit values contain a forbidden field or nested payload.');
            }
        }

        return json_encode($value, JSON_THROW_ON_ERROR);
    }
}
