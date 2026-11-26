<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UserIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('users.view');
    }

    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:255'], 'status' => ['nullable', 'in:active,inactive'],
            'role' => ['nullable', 'integer', 'exists:roles,id'], 'sort' => ['nullable', 'in:name,email,created_at'],
            'direction' => ['nullable', 'in:asc,desc'], 'page' => ['nullable', 'integer', 'min:1']];
    }
}
