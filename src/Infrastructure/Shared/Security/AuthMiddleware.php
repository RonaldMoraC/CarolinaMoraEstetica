<?php
declare(strict_types=1);

namespace App\Infrastructure\Shared\Security;

use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;

/**
 * AuthMiddleware
 * 
 * Protege rutas verificando la validez del JWT en el encabezado Authorization.
 */
final class AuthMiddleware
{
    /**
     * Constantes de Roles (Fase 6.1 — alineadas con tabla `role` y aliases legacy)
     */
    public const CLINICAL_ROLES = ['SUPER_ADMIN', 'MANAGER', 'ESPECIALIST', 'BRANCH_ADMIN', 'SPECIALIST'];
    public const IN_PROGRESS_MODIFY_ROLES = ['SUPER_ADMIN', 'MANAGER', 'ESPECIALIST', 'RECEPTIONIST', 'BRANCH_ADMIN', 'SPECIALIST'];
    public const BILLING_ROLES = ['SUPER_ADMIN', 'MANAGER', 'RECEPTIONIST', 'ESPECIALIST', 'BRANCH_ADMIN'];

    private JwtTokenManager $jwtTokenManager;

    public function __construct(JwtTokenManager $jwtTokenManager)
    {
        $this->jwtTokenManager = $jwtTokenManager;
    }

    private function resolveAuthorizationHeader(): string
    {
        // Standard: $_SERVER populated by Apache mod_php
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';

        if (!empty($authHeader)) {
            return $authHeader;
        }

        // Fallback: X-Authorization header â¬ enviado por el ApiClient como alternativa
        // cuando Apache/XAMPP en CGI mode elimina el header Authorization estándar.
        $xAuthHeader = $_SERVER['HTTP_X_AUTHORIZATION'] ?? '';
        if (!empty($xAuthHeader)) {
            return $xAuthHeader;
        }

        // Fallback: apache_request_headers() (available when PHP runs as Apache module)
        if (function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            if (isset($headers['Authorization'])) {
                return $headers['Authorization'];
            }
            if (isset($headers['authorization'])) {
                return $headers['authorization'];
            }
            // X-Authorization via apache_request_headers
            if (isset($headers['X-Authorization'])) {
                return $headers['X-Authorization'];
            }
            if (isset($headers['x-authorization'])) {
                return $headers['x-authorization'];
            }
        }

        // Fallback: getallheaders() (available in PHP 5.4+ via stream_context or FastCGI)
        if (function_exists('getallheaders')) {
            $headers = getallheaders();
            if (isset($headers['Authorization'])) {
                return $headers['Authorization'];
            }
            if (isset($headers['authorization'])) {
                return $headers['authorization'];
            }
            // X-Authorization via getallheaders
            if (isset($headers['X-Authorization'])) {
                return $headers['X-Authorization'];
            }
            if (isset($headers['x-authorization'])) {
                return $headers['x-authorization'];
            }
        }

        // Fallback resiliente: Cookie auth_token emitida por LoginController
        $cookieToken = $_COOKIE['auth_token'] ?? '';
        if (!empty($cookieToken)) {
            return 'Bearer ' . $cookieToken;
        }

        return '';
    }

    public function __invoke(array $params, callable $next): void
    {
        $authHeader = $this->resolveAuthorizationHeader();

        if (!str_starts_with($authHeader, 'Bearer ')) {
            $this->abort();
        }

        $token = substr($authHeader, 7);

        try {
            $claims = $this->jwtTokenManager->validate($token);
        } catch (\Exception $e) {
            $this->abort('La sesión ha expirado o el token de acceso es inválido.');
        }

        // Normalizar roles para que todos los controladores reciban tanto 'role' (string) como 'roles' (array)
        $roleRaw = $claims['role'] ?? $claims['role_code'] ?? ($claims['roles'][0] ?? 'CLIENT');
        if (is_array($roleRaw)) {
            $roleRaw = $roleRaw['name'] ?? $roleRaw['id'] ?? $roleRaw[0] ?? 'CLIENT';
        }
        $normalizedRole = strtoupper(trim((string) $roleRaw));
        $roles = $claims['roles'] ?? [$normalizedRole];
        if (!is_array($roles) || empty($roles)) {
            $roles = [$normalizedRole];
        } else {
            $roles = array_values(array_unique(array_map(
                static fn($r): string => strtoupper(trim((string) $r)),
                $roles
            )));
        }
        if (!in_array($normalizedRole, $roles, true) && $normalizedRole !== '') {
            $roles[] = $normalizedRole;
        }

        $claims['role'] = $normalizedRole;
        $claims['roles'] = $roles;

        // professional_profile_id es 1:1 con user_id para personal clínico/directivo
        if (!isset($claims['professional_profile_id']) && isset($claims['user_id'])
            && array_intersect($roles, self::CLINICAL_ROLES) !== []) {
            $claims['professional_profile_id'] = (int) $claims['user_id'];
        }

        // Inyectar claims en los parámetros para que el controlador los use si es necesario
        $params['auth_user'] = $claims;
        $next($params);
    }

    private function abort(string $detail = 'Se requiere un token de acceso válido para acceder a este recurso.'): void
    {
        GlobalExceptionHandler::emitRfc7807Response(
            httpStatus: 401,
            type: 'https://carolinamoraestetica.com/errors/unauthorized',
            title: 'No Autorizado',
            detail: $detail,
            instance: $_SERVER['REQUEST_URI'] ?? '/'
        );
    }
}