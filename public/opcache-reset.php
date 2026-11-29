<?php
/**
 * Utilidad de reseteo de OPcache — USO TEMPORAL, eliminar en producción.
 * Acceder en: http://localhost/CarolinaMoraEstetica/opcache-reset.php
 */
declare(strict_types=1);

// Protección básica: solo desde localhost
$remoteIp = $_SERVER['REMOTE_ADDR'] ?? '';
if (!in_array($remoteIp, ['127.0.0.1', '::1', 'localhost'], true)) {
    http_response_code(403);
    echo 'Acceso denegado.';
    exit;
}

header('Content-Type: text/plain; charset=utf-8');

if (function_exists('opcache_reset')) {
    $result = opcache_reset();
    echo $result ? "✅ OPcache reseteado correctamente.\n" : "⚠️ No se pudo resetear el OPcache.\n";
    
    if (function_exists('opcache_get_status')) {
        $status = opcache_get_status(false);
        echo "\nEstado del OPcache:\n";
        echo "  Habilitado: " . ($status['opcache_enabled'] ? 'Sí' : 'No') . "\n";
        echo "  Scripts cacheados: " . ($status['opcache_statistics']['num_cached_scripts'] ?? 0) . "\n";
    }
} else {
    echo "ℹ️  OPcache no está habilitado en esta instalación de PHP.\n";
}

echo "\nFecha/hora: " . date('Y-m-d H:i:s') . "\n";
echo "PHP: " . PHP_VERSION . "\n";
