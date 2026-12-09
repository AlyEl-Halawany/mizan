<?php

namespace App\Support;

use App\Enums\ActorType;
use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class Auditor
{
    /**
     * Append an immutable audit record. Audit rows are never updated or deleted.
     *
     * @param  array<string, mixed>  $changes
     */
    public static function record(
        string $action,
        Model $subject,
        array $changes = [],
        ?int $merchantId = null,
        ActorType $actorType = ActorType::System,
        ?string $actorId = null,
    ): AuditLog {
        return AuditLog::create([
            'merchant_id' => $merchantId ?? $subject->getAttribute('merchant_id'),
            'actor_type' => $actorType->value,
            'actor_id' => $actorId,
            'action' => $action,
            'subject_type' => $subject::class,
            'subject_id' => (string) $subject->getKey(),
            'changes' => $changes,
            'request_id' => request()->header('X-Request-Id') ?? (app()->runningInConsole() ? null : null),
            'ip' => app()->runningInConsole() ? null : request()->ip(),
            'created_at' => now(),
        ]);
    }
}
