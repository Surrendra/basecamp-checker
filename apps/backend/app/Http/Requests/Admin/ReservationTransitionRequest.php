<?php

namespace App\Http\Requests\Admin;

use App\Services\Administration\ReservationAdministration;
use Illuminate\Foundation\Http\FormRequest;

class ReservationTransitionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can($this->route('action'), app(ReservationAdministration::class)->record($this->user(), (int) $this->route('record')));
    }

    public function rules(): array
    {
        return ['reason' => [$this->route('action') === 'cancel' ? 'required' : 'nullable', 'string', 'max:16000'], 'status' => ['prohibited'], 'id' => ['prohibited'], 'basecamp_id' => ['prohibited'], 'hiking_trail_id' => ['prohibited'], 'participants' => ['prohibited']];
    }

    public function attributes(): array
    {
        return ['reason' => __('reservations.reason')];
    }
}
