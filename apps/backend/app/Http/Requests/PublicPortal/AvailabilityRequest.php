<?php

namespace App\Http\Requests\PublicPortal;

use Illuminate\Foundation\Http\FormRequest;

class AvailabilityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['from' => ['sometimes', 'date_format:Y-m-d', 'after_or_equal:'.now(config('trails.timezone'))->format('Y-m-d'), 'before_or_equal:'.now(config('trails.timezone'))->addDays(90)->format('Y-m-d')], 'days' => ['sometimes', 'integer', 'between:1,31'], 'basecamp_id' => ['prohibited'], 'hiking_trail_id' => ['prohibited']];
    }
}
