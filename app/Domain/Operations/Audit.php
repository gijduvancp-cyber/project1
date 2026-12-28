<?php

namespace App\Domain\Operations;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

final class Audit
{
    public static function record(User $actor, string $action, Model $subject, array $before = [], array $after = []): void
    {
        (new AuditLog)->forceFill([
            'user_id' => $actor->id, 'action' => $action,
            'subject_type' => $subject->getMorphClass(), 'subject_id' => $subject->getKey(),
            'old_values' => $before, 'new_values' => $after,
        ])->save();
    }
}
