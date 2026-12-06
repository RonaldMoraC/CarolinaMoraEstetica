<?php
declare(strict_types=1);

namespace App\Infrastructure\Shared\Audit;

/**
 * Trait AuditableUseCase
 *
 * Facilita la auditoría automática de mutaciones críticas dentro de los Casos de Uso.
 */
trait AuditableUseCase
{
    /**
     * Registra un cambio en la auditoría del sistema.
     *
     * @param AuditLogger $auditLogger
     * @param int|null    $actorId
     * @param string      $action
     * @param string      $entityType
     * @param int|string  $entityId
     * @param array       $oldValues
     * @param array       $newValues
     */
    protected function logAudit(
        AuditLogger $auditLogger,
        ?int $actorId,
        string $action,
        string $entityType,
        int|string $entityId,
        array $oldValues = [],
        array $newValues = []
    ): void {
        $auditLogger->log($actorId, $action, $entityType, $entityId, $oldValues, $newValues);
    }
}
