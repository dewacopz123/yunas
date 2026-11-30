<?php

namespace App\Services;

use App\Models\AuditLog;

class AuditLogService
{
    /**
     * Catat aksi kritis ke TB_T_AUDIT_LOGS secara terstruktur.
     */
    public function record(
        ?int $userId,
        string $action,
        string $entityType,
        int $entityId,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'reason' => $reason,
            'created_at' => now(),
        ]);
    }
}
