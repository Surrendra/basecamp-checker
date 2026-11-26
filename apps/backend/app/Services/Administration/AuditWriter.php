<?php

namespace App\Services\Administration;

use App\Models\AuditLog;
use App\Models\User;
use App\Models\UserBasecamp;
use Illuminate\Database\Eloquent\Model;

class AuditWriter
{
    public function record(User $actor, string $action, Model $subject, array $old = [], array $new = []): void
    {
        AuditLog::create(['actor_id' => $actor->id, 'basecamp_id' => $subject instanceof UserBasecamp ? $subject->basecamp_id : null, 'action' => $action, 'subject_table' => $subject->getTable(), 'subject_id' => $subject->getKey(),
            'old_values' => $old, 'new_values' => $new, 'occurred_at' => now()]);
    }
}
