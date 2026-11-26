<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use App\Services\Administration\ReservationAdministration;
use App\Services\Administration\ReservationInput;
use Illuminate\Foundation\Http\FormRequest;

class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->route('record') ? $this->user()->can('update', app(ReservationAdministration::class)->record($this->user(), (int) $this->route('record'))) : $this->user()->can('create', Reservation::class);
    }

    public function rules(): array
    {
        return ReservationInput::rules();
    }

    public function attributes(): array
    {
        return ReservationInput::attributes();
    }
}
