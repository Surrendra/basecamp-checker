<?php

namespace App\Http\Requests\PublicPortal;

use Illuminate\Foundation\Http\FormRequest;

class SelfCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['code' => ['required', 'string', 'max:64'], 'phone' => ['required', 'string', 'max:40'], 'basecamp_id' => ['prohibited'], 'reservation_id' => ['prohibited'], 'status' => ['prohibited']];
    }

    public function attributes(): array
    {
        return ['code' => __('reservations.code'), 'phone' => __('reservations.phone')];
    }
}
