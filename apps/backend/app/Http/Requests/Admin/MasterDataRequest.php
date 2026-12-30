<?php

namespace App\Http\Requests\Admin;

use App\Rules\BasecampSubdomain;
use App\Services\Administration\MasterData;
use App\Services\Authorization\AccessScopeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MasterDataRequest extends FormRequest
{
    public function authorize(): bool
    {
        $service = app(MasterData::class);
        $resource = $this->route('resource');

        return $this->route('record')
            ? $this->user()->can('update', $service->record($this->user(), $resource, (int) $this->route('record')))
            : $this->user()->can('create', $service->model($resource));
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('subdomain'))) {
            $this->merge(['subdomain' => strtolower(trim($this->input('subdomain')))]);
        }
    }

    public function rules(): array
    {
        $resource = $this->route('resource');
        $id = $this->route('record');
        $rules = ['code' => ['required', 'string', 'max:40', Rule::unique($resource, 'code')->ignore($id)],
            'name' => ['required', 'string', 'max:255'], 'status' => ['prohibited'],
            'basecamp_id' => ['prohibited'], 'id' => ['prohibited']];
        if ($resource === 'mountains') {
            return $rules + ['description' => ['nullable', 'string', 'max:16000'],
                'elevation_meters' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,999999.99'], 'mountain_id' => ['prohibited'],
                'reservations_enabled' => ['prohibited']];
        }

        return $rules + ['mountain_id' => ['required', 'integer', Rule::exists('mountains', 'id'), function ($attribute, $value, $fail) use ($id) {
            $service = app(MasterData::class);
            if ($id) {
                if ((int) $value !== $service->record($this->user(), 'basecamps', (int) $id)->mountain_id) {
                    $fail(__('master.parent_immutable'));
                }
            } else {
                abort_unless(app(AccessScopeService::class)->canManageMountain($this->user(), (int) $value), 403);
            }
        }], 'subdomain' => ['required', 'string', new BasecampSubdomain, Rule::unique('basecamps', 'subdomain')->ignore($id)],
            'address' => ['nullable', 'string', 'max:16000'], 'contact_phone' => ['nullable', 'string', 'max:40'],
            'latitude' => ['nullable', 'numeric', 'decimal:0,7', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'decimal:0,7', 'between:-180,180'],
            'daily_capacity' => ['required', 'integer', 'between:0,4294967295'],
            'reservations_enabled' => ['sometimes', 'required', 'boolean']];
    }

    public function attributes(): array
    {
        return collect(['code', 'name', 'description', 'elevation_meters', 'mountain_id', 'subdomain', 'address', 'contact_phone', 'latitude', 'longitude', 'daily_capacity', 'reservations_enabled'])
            ->mapWithKeys(fn ($field) => [$field => __('master.'.$field)])->all();
    }
}
