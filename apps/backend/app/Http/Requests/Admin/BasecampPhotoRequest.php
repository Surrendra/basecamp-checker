<?php

namespace App\Http\Requests\Admin;

use App\Services\Authorization\AccessScopeService;
use Illuminate\Foundation\Http\FormRequest;

class BasecampPhotoRequest extends FormRequest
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
            return $identity + ['caption' => ['nullable', 'string', 'max:255'], 'sort_order' => ['required', 'integer', 'min:0', 'max:65535'], 'photos' => ['prohibited']];
        }

        return $identity + [
            'photos' => ['required', 'array', 'min:1', 'max:3'],
            'photos.*' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'extensions:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ];
    }
}
