<?php

namespace App\Services\Administration;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReservationInput
{
    public static function rules(): array
    {
        return [
            'basecamp_id' => ['required', 'integer', 'min:1'], 'hiking_trail_id' => ['required', 'integer', 'min:1'],
            'type' => ['required', 'in:individual,group'], 'starts_at' => ['required', 'date_format:Y-m-d\TH:i'], 'expected_return_at' => ['required', 'date_format:Y-m-d\TH:i', 'after:starts_at'],
            'notes' => ['nullable', 'string', 'max:16000'], 'leader_index' => ['required', 'integer', 'min:0', 'max:199'],
            'participants' => ['required', 'array', 'list', 'min:1', 'max:200'], 'participants.*' => ['required', 'array:hiker_id,full_name,phone,email'],
            'participants.*.hiker_id' => ['nullable', 'integer', 'min:1', 'distinct'],
            'participants.*.full_name' => ['required_without:participants.*.hiker_id', 'nullable', 'string', 'max:255'],
            'participants.*.phone' => ['nullable', 'string', 'max:40'],
            'participants.*.email' => ['nullable', 'string', 'email:rfc', 'max:255'],
            'id' => ['prohibited'], 'status' => ['prohibited'], 'code' => ['prohibited'], 'booked_by' => ['prohibited'],
        ];
    }

    public static function validate(array $data): array
    {
        $data = Validator::make($data, self::rules(), [], self::attributes())->validate();
        $count = count($data['participants']);
        if (($data['type'] === 'individual' && $count !== 1) || ($data['type'] === 'group' && $count < 2)) {
            self::error('participants', 'participant_count');
        }
        if ((int) $data['leader_index'] >= $count) {
            self::error('leader_index', 'leader_required');
        }
        $ids = [];
        foreach ($data['participants'] as $index => $participant) {
            if (! empty($participant['hiker_id'])) {
                $id = (int) $participant['hiker_id'];
                if (in_array($id, $ids, true)) {
                    self::error('participants.'.$index.'.hiker_id', 'duplicate_participant');
                } $ids[] = $id;
                foreach (['full_name', 'phone', 'email'] as $field) {
                    if (isset($participant[$field]) && trim($participant[$field]) !== '') {
                        self::error('participants.'.$index.'.'.$field, 'existing_profile');
                    }
                }
            } elseif (trim($participant['full_name'] ?? '') === '') {
                self::error('participants.'.$index.'.full_name', 'name_required');
            }
        }

        return $data;
    }

    public static function attributes(): array
    {
        return collect(['basecamp_id', 'hiking_trail_id', 'type', 'starts_at', 'expected_return_at', 'notes', 'participants', 'leader_index'])->mapWithKeys(fn ($f) => [$f => __('reservations.'.$f)])->all() + ['participants.*.full_name' => __('reservations.full_name'), 'participants.*.hiker_id' => __('reservations.hiker'), 'participants.*.phone' => __('reservations.phone'), 'participants.*.email' => __('reservations.email')];
    }

    public static function error(string $field, string $key): never
    {
        throw ValidationException::withMessages([$field => __('reservations.'.$key)]);
    }
}
