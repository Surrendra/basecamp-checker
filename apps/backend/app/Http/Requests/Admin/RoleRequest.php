<?php

namespace App\Http\Requests\Admin;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('role') ? $this->user()->can('update', $this->route('role')) : $this->user()->can('create', Role::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['permissions' => $this->input('permissions', [])]);
    }

    public function rules(): array
    {
        return ['label' => ['required', 'string', 'max:120'], 'is_active' => ['required', 'boolean'], 'permissions' => ['present', 'array'], 'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'], 'name' => ['required', 'string', 'max:80', 'regex:/^[a-z][a-z0-9_]*$/', Rule::unique('roles')->ignore($this->route('role'))],
        ];
    }
}
