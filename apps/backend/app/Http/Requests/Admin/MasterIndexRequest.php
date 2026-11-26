<?php

namespace App\Http\Requests\Admin;

use App\Services\Administration\MasterData;
use Illuminate\Foundation\Http\FormRequest;

class MasterIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', app(MasterData::class)->model($this->route('resource')));
    }

    public function rules(): array
    {
        return ['search' => ['nullable', 'string', 'max:255'], 'status' => ['nullable', 'in:active,inactive'], 'mountain_id' => ['nullable', 'integer', 'min:1']];
    }
}
