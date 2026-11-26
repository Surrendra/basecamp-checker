<?php

namespace App\Http\Requests\Admin;

use App\Services\Administration\MasterData;
use Illuminate\Foundation\Http\FormRequest;

class MasterStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $record = app(MasterData::class)->record($this->user(), $this->route('resource'), (int) $this->route('record'));

        return $this->user()->can($this->input('status') === 'inactive' ? 'deactivate' : 'update', $record);
    }

    public function rules(): array
    {
        return ['status' => ['required', 'in:active,inactive'], 'mountain_id' => ['prohibited'], 'basecamp_id' => ['prohibited'], 'id' => ['prohibited']];
    }
}
