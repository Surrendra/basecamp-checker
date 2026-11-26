<?php

namespace Tests\Feature\Admin;

use App\Services\Administration\ReservationInput;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ReservationInputTest extends TestCase
{
    private function data(array $extra = []): array
    {
        return $extra + ['basecamp_id' => 1, 'hiking_trail_id' => 1, 'type' => 'individual', 'starts_at' => '2090-01-01T08:00', 'expected_return_at' => '2090-01-02T08:00', 'leader_index' => 0, 'participants' => [['full_name' => 'Test']]];
    }

    public function test_valid_individual_and_group_shapes(): void
    {
        $this->assertSame('individual', ReservationInput::validate($this->data())['type']);
        $this->assertSame('group', ReservationInput::validate($this->data(['type' => 'group', 'participants' => [['full_name' => 'One'], ['hiker_id' => 2]], 'leader_index' => 1]))['type']);
    }

    public function test_invalid_identity_leader_counts_server_fields_and_windows(): void
    {
        foreach ([['type' => 'group'], ['leader_index' => 3], ['participants' => [['hiker_id' => 2], ['hiker_id' => '02']], 'type' => 'group'], ['participants' => [['full_name' => ' ']]], ['participants' => [['hiker_id' => 2, 'full_name' => 'Cannot overwrite']]], ['code' => 'X'], ['booked_by' => 3], ['status' => 'confirmed'], ['expected_return_at' => '2090-01-01T08:00'], ['starts_at' => '2090-01-01T08:00Z'], ['participants' => array_fill(0, 201, ['full_name' => 'Test'])], ['participants' => [['full_name' => 'Test', 'id' => 999]]]] as $extra) {
            try {
                ReservationInput::validate($this->data($extra));
                $this->fail('Expected validation failure');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
    }

    public function test_optional_contact_validation_and_existing_profile_protection(): void
    {
        $valid = ReservationInput::validate($this->data(['participants' => [['full_name' => 'Test', 'phone' => '0812', 'email' => 'test@example.test']]]));
        $this->assertSame('0812', $valid['participants'][0]['phone']);
        foreach ([['full_name' => 'Test', 'email' => 'bad'], ['full_name' => 'Test', 'phone' => str_repeat('0', 41)], ['hiker_id' => 1, 'phone' => '0812'], ['hiker_id' => 1, 'email' => 'new@example.test']] as $participant) {
            try {
                ReservationInput::validate($this->data(['participants' => [$participant]]));
                $this->fail('Invalid contacts accepted');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }
    }
}
