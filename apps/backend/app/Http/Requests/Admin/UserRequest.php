<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('user') ? $this->user()->can('update', $this->route('user')) : $this->user()->can('users.create');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($this->route('user'))],
            'password' => [$this->route('user') ? 'nullable' : 'required', 'confirmed', Password::min(12)],
            'is_active' => ['required', 'boolean'],
            'roles' => ['required', 'array', 'min:1'], 'roles.*' => ['integer', 'distinct', 'exists:roles,id'],
            'mountains' => ['present', 'array'], 'mountains.*' => ['integer', 'distinct', 'exists:mountains,id'],
            'basecamps' => ['present', 'array'], 'basecamps.*' => ['integer', 'distinct', 'exists:basecamps,id'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['mountains' => $this->input('mountains', []), 'basecamps' => $this->input('basecamps', [])]);
    }
}
