<?php
declare(strict_types=1);

namespace App\Infrastructure\Shared\Security;

/**
 * AuthorizationService
 *
 * Helper para validar permisos de acceso basados en roles y contexto.
 */
final class AuthorizationService
{
    /**
     * Verifica si el usuario puede acceder a la historia clínica.
     */
    public static function canAccessClinicalHistory(array $user, int $professionalProfileId): bool
    {
        $roles = $user['roles'] ?? [];

        // Admins siempre pueden
        if (in_array('SUPER_ADMIN', $roles, true) || in_array('BRANCH_ADMIN', $roles, true)) {
            return true;
        }

        // Especialistas pueden si son los dueños
        if (in_array('SPECIALIST', $roles, true)) {
            $userProfileId = $user['professional_profile_id'] ?? 0;
            return (int)$userProfileId === $professionalProfileId;
        }

        return false;
    }

    /**
     * Verifica si el usuario puede modificar una cita en curso.
     */
    public static function canModifyInProgress(array $user): bool
    {
        $roles = $user['roles'] ?? [];

        // Solo roles autorizados pueden modificar citas en IN_PROGRESS
        return (bool)array_intersect($roles, \App\Infrastructure\Shared\Security\AuthMiddleware::IN_PROGRESS_MODIFY_ROLES);
    }
}
