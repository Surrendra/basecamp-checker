<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class PasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = ['email' => ['required', 'email', 'max:255']];
        if ($this->routeIs('password.update')) {
            $rules += ['token' => ['required', 'string'], 'password' => ['required', 'confirmed', Password::min(12)]];
        }

        return $rules;
    }
}
