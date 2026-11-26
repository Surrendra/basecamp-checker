<?php

namespace App\Rules;

use App\Services\Administration\TrailGpx;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class GpxFile implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid() || strtolower($value->getClientOriginalExtension()) !== 'gpx' || $value->getSize() > TrailGpx::MAX_BYTES) {
            $fail(__('trails.gpx_invalid'));

            return;
        }
        try {
            app(TrailGpx::class)->parse(file_get_contents($value->getRealPath()));
        } catch (ValidationException) {
            $fail(__('trails.gpx_invalid'));
        }
    }
}
