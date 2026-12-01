<?php

namespace App\Http\Requests\Admin;

use App\Services\Authorization\AccessScopeService;
use Illuminate\Foundation\Http\FormRequest;

class BasecampCarouselRequest extends FormRequest
{
    public function authorize(): bool
    {
        $camp = app(AccessScopeService::class)->basecamps($this->user())->findOrFail((int) $this->route('basecamp'));

        return $this->user()->can('update', $camp);
    }

    public function rules(): array
    {
        $identity = ['basecamp_id' => ['prohibited'], 'path' => ['prohibited'], 'id' => ['prohibited']];
        if ($this->isMethod('DELETE')) {
            return $identity;
        }
        if ($this->isMethod('PUT')) {
            return $identity + ['is_active' => ['required', 'boolean'], 'caption' => ['nullable', 'string', 'max:255'], 'sort_order' => ['required', 'integer', 'min:0', 'max:65535'], 'photos' => ['prohibited']];
        }

        return $identity + [
            'photos' => ['required', 'array', 'min:1', 'max:3'],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:10240', 'dimensions:max_width=6000,max_height=6000'],
        ];
    }
}
