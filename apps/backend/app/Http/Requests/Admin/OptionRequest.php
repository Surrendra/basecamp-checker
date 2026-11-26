<?php

namespace App\Http\Requests\Admin;

use App\Models\Basecamp;
use App\Services\Administration\TrailAdministration;
use Illuminate\Foundation\Http\FormRequest;

class OptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        if (str_starts_with((string) $this->input('context'), 'trail-')) {
            $parts = explode(':', $this->input('context'));
            $resource = $parts[1] ?? '';

            return in_array($resource, TrailAdministration::RESOURCES, true) && in_array($this->route('resource'), ['mountains', 'basecamps', 'trails'], true) && $this->user()->can(($parts[0] === 'trail-parent' ? 'create' : 'viewAny'), app(TrailAdministration::class)->model($resource));
        }
        if (in_array($this->input('context'), ['master-parent', 'master-filter'], true) && $this->route('resource') !== 'mountains') {
            return false;
        }
        if ($this->route('resource') === 'mountains' && in_array($this->input('context'), ['master-parent', 'master-filter'], true)) {
            return $this->input('context') === 'master-parent'
                ? $this->user()->can('create', Basecamp::class)
                : $this->user()->can('basecamps.view');
        }
        if ($this->route('resource') === 'roles' && in_array($this->input('context'), ['filter', 'matrix'], true)) {
            return $this->user()->can($this->input('context') === 'filter' ? 'users.view' : 'roles.view');
        }

        return $this->user()->can('basecamp_staff.assign') || $this->user()->can('users.create') || $this->user()->can('users.update');
    }

    public function rules(): array
    {
        return ['q' => ['nullable', 'string', 'max:255'], 'page' => ['sometimes', 'integer', 'between:1,100000'],
            'context' => ['sometimes', 'regex:/^(assignment|filter|matrix|master-parent|master-filter|trail-(parent|filter):(trails|trail_quotas|trail_closures))$/']];
    }
}
