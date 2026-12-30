<?php

namespace App\Http\Requests\Admin;

use App\Models\Reservation;
use Illuminate\Foundation\Http\FormRequest;

class ReservationOptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (! in_array($this->route('resource'), ['basecamps', 'trails', 'hikers'], true)) {
            return false;
        }
        if ($this->input('context') === 'filter') {
            return $this->route('resource') !== 'hikers' && $this->user()->can('viewAny', Reservation::class);
        }

        if ($this->route('resource') !== 'hikers' && $this->user()->can('walkIn', Reservation::class)) {
            return true;
        }

        return $this->user()->can('create', Reservation::class) || $this->user()->hasPermission('reservations.update');
    }

    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:255'], 'page' => ['sometimes', 'integer', 'between:1,100000'], 'context' => ['required', 'in:filter,form'], 'basecamp_id' => ['nullable', 'integer', 'min:1']];
    }
}
