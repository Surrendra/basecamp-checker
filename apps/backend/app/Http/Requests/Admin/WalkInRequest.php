<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;

class WalkInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('walkIn', Reservation::class);
    }

    public function rules(): array
    {
        return [
            'basecamp_id' => ['required', 'integer', 'min:1'], 'hiking_trail_id' => ['required', 'integer', 'min:1'],
            'full_name' => ['required', 'string', 'max:255'], 'phone' => ['required', 'string', 'max:40', 'regex:/\d(?:\D*\d){6,}/'], 'email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'party_size' => ['required', 'integer', 'between:1,200'], 'member_names' => ['nullable', 'string', 'max:60000'],
            'emergency_name' => ['required', 'string', 'max:255'], 'emergency_relationship' => ['required', 'string', 'max:80'], 'emergency_phone' => ['required', 'string', 'max:40', 'regex:/\d(?:\D*\d){6,}/'],
            'expected_return_at' => ['required', 'date_format:Y-m-d\TH:i'], 'notes' => ['nullable', 'string', 'max:16000'],
            'id' => ['prohibited'], 'status' => ['prohibited'], 'code' => ['prohibited'], 'booked_by' => ['prohibited'], 'starts_at' => ['prohibited'], 'type' => ['prohibited'],
        ];
    }

    public function attributes(): array
    {
        return collect(['basecamp_id', 'hiking_trail_id', 'full_name', 'phone', 'email', 'party_size', 'member_names', 'emergency_name', 'emergency_relationship', 'emergency_phone', 'expected_return_at', 'notes'])->mapWithKeys(fn ($f) => [$f => __('reservations.'.$f)])->all();
    }
}
