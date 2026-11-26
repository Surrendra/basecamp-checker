<?php

namespace App\Http\Requests\Admin;

use App\Rules\GpxFile;
use App\Services\Administration\TrailAdministration;
use App\Services\Authorization\AccessScopeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrailRequest extends FormRequest
{
    public function authorize(): bool
    {
        $s = app(TrailAdministration::class);
        $r = $this->route('resource');
        $id = $this->route('record');

        return $id ? $this->user()->can($this->routeIs('*.status') && $this->input('status') === 'inactive' ? 'deactivate' : ($this->isMethod('GET') ? 'view' : 'update'), $s->record($this->user(), $r, (int) $id)) : $this->user()->can($this->isMethod('GET') ? 'viewAny' : 'create', $s->model($r));
    }

    public function rules(): array
    {
        if ($this->isMethod('GET')) {
            return self::filters();
        }
        if ($this->routeIs('*.status')) {
            return ['status' => ['required', 'in:active,inactive'], 'id' => ['prohibited'], 'basecamp_id' => ['prohibited']];
        }
        $r = $this->route('resource');
        $id = $this->route('record');
        $s = app(TrailAdministration::class);
        $parent = $r === 'trails' ? 'basecamp_id' : 'hiking_trail_id';
        $rules = ['id' => ['prohibited'], 'created_by' => ['prohibited'], 'status' => ['prohibited'], $parent => ['bail', 'required', 'integer', function ($a, $v, $fail) use ($s, $r, $id) {
            if ($id && (int) $v !== (int) $s->record($this->user(), $r, (int) $id)->$a) {
                $fail(__('trails.immutable'));

                return;
            }
            if ($r === 'trails') {
                app(AccessScopeService::class)->basecamps($this->user())->findOrFail($v);
            } else {
                $s->record($this->user(), 'trails', (int) $v);
            }
        }]];
        if ($r === 'trails') {
            return $rules + ['gpx_file' => ['bail', 'nullable', 'file', 'max:5120', new GpxFile], 'gpx_path' => ['prohibited'], 'hiking_trail_id' => ['prohibited'], 'code' => ['required', 'string', 'max:40', Rule::unique('hiking_trails', 'code')->where('basecamp_id', $this->input('basecamp_id'))->ignore($id)], 'name' => ['required', 'string', 'max:255'], 'description' => ['nullable', 'string', 'max:16000'], 'distance_km' => ['nullable', 'numeric', 'decimal:0,3', 'between:0,99999.999']];
        }
        $rules['basecamp_id'] = ['prohibited'];
        if ($r === 'trail_quotas') {
            return $rules + ['capacity' => ['required', 'integer', 'between:0,4294967295'], 'quota_date' => ['bail', 'required', 'date_format:Y-m-d', Rule::unique('trail_quotas', 'quota_date')->where('hiking_trail_id', $this->input('hiking_trail_id'))->ignore($id), function ($a, $v, $fail) use ($s, $r, $id) {
                if ($id && $s->record($this->user(), $r, (int) $id)->quota_date->format('Y-m-d') !== $v) {
                    $fail(__('trails.immutable'));
                }
            }]];
        }

        return $rules + ['acknowledge_reservation_conflicts' => ['sometimes', 'boolean'], 'starts_at' => ['required', 'date_format:Y-m-d\TH:i'], 'ends_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'], 'reason' => ['required', 'string', 'max:16000']];
    }

    public static function filters(): array
    {
        return ['search' => ['nullable', 'string', 'max:255'], 'status' => ['nullable', 'in:active,inactive'], 'mountain_id' => ['nullable', 'integer', 'min:1'], 'basecamp_id' => ['nullable', 'integer', 'min:1'], 'hiking_trail_id' => ['nullable', 'integer', 'min:1'], 'date_from' => ['nullable', 'date_format:Y-m-d'], 'date_to' => ['nullable', 'date_format:Y-m-d', Rule::when(fn ($input) => ! empty($input->date_from), 'after_or_equal:date_from')]];
    }

    public function attributes(): array
    {
        return collect(['code', 'name', 'description', 'distance_km', 'basecamp_id', 'hiking_trail_id', 'quota_date', 'capacity', 'starts_at', 'ends_at', 'reason'])->mapWithKeys(fn ($f) => [$f => __('trails.'.$f)])->all();
    }
}
