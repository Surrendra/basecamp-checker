<?php

namespace App\Http\Requests\Admin;

use App\Services\Administration\ReservationAdministration;
use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('checkout', app(ReservationAdministration::class)->record($this->user(), (int) $this->route('record')));
    }

    public function rules(): array
    {
        return [
            'participant_ids' => ['sometimes', 'array', 'list', 'min:1', 'max:200'], 'participant_ids.*' => ['integer', 'min:1', 'distinct'],
            // Check-out needs an explicit staff confirmation that the party is down and was inspected.
            'inspection_verified' => ['accepted'], 'notes' => ['nullable', 'string', 'max:16000'],
            'status' => ['prohibited'], 'id' => ['prohibited'], 'basecamp_id' => ['prohibited'], 'checkout_verified_by' => ['prohibited'], 'checkout_verified_at' => ['prohibited'],
        ];
    }

    public function attributes(): array
    {
        return ['participant_ids' => __('reservations.participants'), 'inspection_verified' => __('reservations.inspection_verified'), 'notes' => __('reservations.checkout_notes')];
    }
}
