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
        $roles = self::extractRoles($user);

        // Admins y gerentes siempre pueden
        if (in_array('SUPER_ADMIN', $roles, true)
            || in_array('MANAGER', $roles, true)
            || in_array('BRANCH_ADMIN', $roles, true)) {
            return true;
        }

        // Especialistas pueden si son los dueños de la cita
        if (in_array('ESPECIALIST', $roles, true) || in_array('SPECIALIST', $roles, true)) {
            $userProfileId = $user['professional_profile_id'] ?? $user['user_id'] ?? 0;
            return (int)$userProfileId === $professionalProfileId;
        }

        return false;
    }

    /**
     * Verifica si el usuario puede modificar una cita en curso.
     */
    public static function canModifyInProgress(array $user): bool
    {
        $roles = self::extractRoles($user);

        return (bool)array_intersect($roles, \App\Infrastructure\Shared\Security\AuthMiddleware::IN_PROGRESS_MODIFY_ROLES);
    }

    /**
     * @return string[]
     */
    private static function extractRoles(array $user): array
    {
        $roles = $user['roles'] ?? [];
        if (!is_array($roles) || empty($roles)) {
            $single = strtoupper(trim((string) ($user['role'] ?? $user['role_code'] ?? '')));
            return $single !== '' ? [$single] : [];
        }
        return array_map(static fn($r): string => strtoupper(trim((string) $r)), $roles);
    }
}
