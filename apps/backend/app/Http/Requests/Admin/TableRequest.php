<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TableRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = match ($this->route('resource')) {
            'reservations' => 'reservations.view',
            'trails' => 'trails.view', 'trail_quotas' => 'trail_quotas.view', 'trail_closures' => 'trail_closures.view',
            'mountains' => 'mountains.view', 'basecamps' => 'basecamps.view',
            'users' => 'users.view', 'roles', 'role-matrix' => 'roles.view',
            'permissions' => 'permissions.view', 'mountain-assignments', 'basecamp-assignments' => 'basecamp_staff.view',
            default => null,
        };

        return $permission !== null && $this->user()->can($permission);
    }

    public function rules(): array
    {
        return [
            'draw' => ['sometimes', 'integer', 'min:0', 'max:2147483647'],
            'start' => ['sometimes', 'integer', 'min:0', 'max:10000000'],
            'length' => ['sometimes', 'integer', 'in:10,20,25,50,100'],
            'search' => ['sometimes', 'array'], 'search.value' => ['nullable', 'string', 'max:255'],
            'search.regex' => ['sometimes', 'in:true,false,0,1'],
            'order' => ['sometimes', 'array', 'max:3'], 'order.*.column' => ['required', 'integer', 'between:0,6'],
            'order.*.dir' => ['required', 'in:asc,desc'],
            'filters' => ['sometimes', 'array'], 'filters.status' => ['nullable', $this->route('resource') === 'reservations' ? 'in:draft,confirmed,cancelled,in_progress,completed' : (in_array($this->route('resource'), ['mountains', 'basecamps'], true) ? 'in:active,inactive' : 'in:active,inactive,revoked')],
            'filters.type' => ['nullable', 'in:individual,group'],
            'filters.basecamp_id' => ['nullable', 'integer', 'min:1'], 'filters.hiking_trail_id' => ['nullable', 'integer', 'min:1'],
            'filters.date_from' => ['nullable', 'date_format:Y-m-d'], 'filters.date_to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('filters.date_from'), 'after_or_equal:filters.date_from')],
            'filters.mountain_id' => ['nullable', 'integer', 'min:1'],
            'filters.role' => ['nullable', 'integer'], 'filters.module' => ['nullable', 'string', 'max:80', 'regex:/^[a-z_]+$/'],
            'filters.sort' => ['nullable', 'in:name,email,created_at'], 'filters.direction' => ['nullable', 'in:asc,desc'],
            'filters.role_ids' => ['sometimes', 'array', 'max:10'], 'filters.role_ids.*' => ['integer', 'distinct', 'exists:roles,id'],
        ];
    }
}
