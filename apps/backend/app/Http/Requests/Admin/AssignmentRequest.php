<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class AssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('basecamp_staff.assign');
    }

    public function rules(): array
    {
        return ['user_id' => ['required', 'integer', 'exists:users,id'], 'type' => ['required', 'in:mountain,basecamp'], 'resource_id' => ['required', 'integer']];
    }
}
