<?php
/**
 * Layout Base del Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Uso: Incluir este archivo al inicio de cada vista admin.
 * Proporciona: sidebar, header, CSS global, JS modular.
 *
 * Variables esperadas:
 *   $pageTitle      - Título de la página (string)
 *   $pageSubtitle   - Subtítulo descriptivo (string, opcional)
 *   $activeModule   - Módulo activo para highlight en sidebar (string)
 *   $pageContent    - Contenido HTML de la vista (string)
 *   $extraCSS       - CSS adicional específico de la vista (string, opcional)
 *   $extraJS        - JS adicional específico de la vista (string, opcional)
 */

// Extraer token y rol del usuario autenticado
$token = $_COOKIE['auth_token'] ?? '';
$userRole = $_COOKIE['user_role'] ?? '';
$staffRoles = ['SUPER_ADMIN', 'MANAGER', 'ESPECIALIST', 'RECEPTIONIST'];

// Protección: solo accesible si hay sesión válida de staff o desde include interno
if (!defined('ADMIN_LAYOUT_LOADED')) {
    if (empty($token) || !in_array($userRole, $staffRoles, true)) {
        $cookieOptions = [
            'expires'  => time() - 3600,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
            'httponly' => true,
            'samesite' => 'Lax',
        ];
        setcookie('auth_token', '', $cookieOptions);
        setcookie('user_role', '', $cookieOptions);

        // Redirigir al login si no hay sesión válida
        header('Location: ' . \App\Infrastructure\Shared\Utils\AppPath::url('/login?expired=1'));
        exit;
    }
}

// Mapeo de módulos (Agenda y Recepción unificados + Pacientes + Facturación/POS)
$modules = [
    'dashboard'    => ['label' => 'Dashboard',          'icon' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/dashboard')],
    'recepcion'    => ['label' => 'Agenda y Recepción', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/recepcion')],
    'pacientes'    => ['label' => 'Pacientes',          'icon' => 'M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/pacientes')],
    'facturacion'  => ['label' => 'Facturación y Caja', 'icon' => 'M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/facturacion')],
    'servicios'    => ['label' => 'Servicios',          'icon' => 'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.675.338a2 2 0 00-.894 2.605l.338.675a2 2 0 002.605.894l.675-.338a6 6 0 003.86-.517l2.387-.477a2 2 0 001.022-.547l.338-.675a2 2 0 00-.894-2.605l-.338-.675z', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/servicios')],
    'horarios'     => ['label' => 'Horarios',           'icon' => 'M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/horarios')],
    'promociones'  => ['label' => 'Promociones',        'icon' => 'M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/promociones')],
    'usuarios'     => ['label' => 'Usuarios',           'icon' => 'M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/usuarios')],
    'resenas'      => ['label' => 'Reseñas',            'icon' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.382-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/resenas')],
    'inventario'   => ['label' => 'Inventario',         'icon' => 'M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/inventario')],
    'fidelidad'    => ['label' => 'Fidelidad VIP',      'icon' => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/fidelidad')],
    'analiticas'   => ['label' => 'Analíticas',         'icon' => 'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z', 'url' => \App\Infrastructure\Shared\Utils\AppPath::url('/admin/analiticas')],
];

$activeModule = $activeModule ?? 'dashboard';
$pageTitle = $pageTitle ?? 'Panel Administrativo';
$pageSubtitle = $pageSubtitle ?? '';
$extraCSS = $extraCSS ?? '';
$extraJS = $extraJS ?? '';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - Carolina Mora Estética</title>

    <!-- Fuentes -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700&family=Montserrat:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- CSS Global del Panel Admin -->
    <link rel="stylesheet" href="<?= \App\Infrastructure\Shared\Utils\AppPath::url('/assets/css/admin-global.css') ?>?v=<?= @filemtime(__DIR__ . '/../../assets/css/admin-global.css') ?: '1' ?>">


    <!-- CSS adicional de la vista -->
    <?php if (!empty($extraCSS)): ?>
    <style>
        <?= $extraCSS ?>
    </style>
    <?php endif; ?>
</head>
<body>

<!-- Backdrop para drawer móvil -->
<div class="admin-backdrop" id="adminBackdrop" aria-hidden="true"></div>

<!-- Mobile Header / Topbar (Visible solo en pantallas móviles <= 768px) -->
<header class="admin-mobile-header" id="adminMobileHeader">
    <button type="button" class="admin-mobile-header__btn" id="btnToggleMobileMenu" aria-label="Abrir menú de navegación" aria-expanded="false">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="3" y1="12" x2="21" y2="12"></line>
            <line x1="3" y1="6" x2="21" y2="6"></line>
            <line x1="3" y1="18" x2="21" y2="18"></line>
        </svg>
    </button>
    <div class="admin-mobile-header__brand">
        <span class="admin-mobile-header__logo-badge">CM</span>
        <div class="admin-mobile-header__titles">
            <span class="admin-mobile-header__title">Carolina Mora</span>
            <span class="admin-mobile-header__sub"><?= htmlspecialchars($modules[$activeModule]['label'] ?? 'Panel', ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </div>
    <div class="admin-mobile-header__actions">
        <a href="<?= \App\Infrastructure\Shared\Utils\AppPath::url('/login?logout=1') ?>" class="admin-mobile-header__btn admin-mobile-header__btn--logout" title="Cerrar Sesión" onclick="localStorage.removeItem('auth_token');localStorage.removeItem('user_role');">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
            </svg>
        </a>
    </div>
</header>

<div class="admin-layout">
    <!-- ============================================================
         SIDEBAR (Fijo en Desktop / Drawer Offcanvas en Móvil)
         ============================================================ -->
    <aside class="admin-sidebar" id="adminSidebar">
        <div class="admin-sidebar__header-mobile">
            <div class="admin-sidebar__brand">
                <h2>Backoffice</h2>
                <small>Carolina Mora Estética</small>
            </div>
            <button type="button" class="admin-sidebar__close-btn" id="btnCloseMobileMenu" aria-label="Cerrar menú">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </div>

        <nav class="admin-sidebar__nav">
            <ul class="admin-sidebar__menu">
                <?php foreach ($modules as $key => $mod): ?>
                    <?php
                        if (in_array($key, ['analiticas', 'fidelidad'], true) && !in_array($userRole, ['SUPER_ADMIN', 'MANAGER'], true)) continue;
                        if ($key === 'facturacion' && !in_array($userRole, ['SUPER_ADMIN', 'MANAGER', 'RECEPTIONIST'], true)) continue;
                        $isActive = ($activeModule === $key) || ($key === 'recepcion' && $activeModule === 'calendario');
                    ?>
                    <li>
                        <a href="<?= $mod['url'] ?>"
                           class="admin-sidebar__link <?= $isActive ? 'admin-sidebar__link--active' : '' ?>">
                            <svg class="w-4 h-4" style="width:18px;height:18px;flex-shrink:0;" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="<?= $mod['icon'] ?>"></path>
                            </svg>
                            <?= htmlspecialchars($mod['label'], ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li>
                    <a href="<?= \App\Infrastructure\Shared\Utils\AppPath::url('/login?logout=1') ?>" class="admin-sidebar__link admin-sidebar__link--logout" onclick="localStorage.removeItem('auth_token');localStorage.removeItem('user_role');">
                        <svg style="width:18px;height:18px;flex-shrink:0;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"></path>
                        </svg>
                        Cerrar Sesión
                    </a>
                </li>
            </ul>
        </nav>

        <div class="admin-sidebar__footer">
            <span>Rol: <?= htmlspecialchars($userRole ?: 'Staff', ENT_QUOTES, 'UTF-8') ?></span>
        </div>
    </aside>

    <!-- ============================================================
         CONTENIDO PRINCIPAL
         ============================================================ -->
    <main class="admin-main" id="adminMain">
        <!-- Header de página -->
        <header class="page-header">
            <div>
                <h1 class="page-header__title"><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if (!empty($pageSubtitle)): ?>
                    <p class="page-header__subtitle"><?= htmlspecialchars($pageSubtitle, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>
            <div class="page-header__actions" id="pageHeaderActions">
                <!-- Espacio para botones específicos de cada vista -->
            </div>
        </header>

        <!-- Alertas dinámicas -->
        <div class="alert" id="globalAlert" role="alert" aria-live="polite"></div>

        <!-- Contenido de la vista -->
        <div class="page-content" id="pageContent">
            <?= $pageContent ?? '' ?>
        </div>
    </main>
</div>

<!-- ============================================================
     BOTTOM NAV (Navegación Móvil Rápida con el Pulgar)
     ============================================================ -->
<nav class="admin-bottom-nav" id="adminBottomNav" aria-label="Navegación móvil rápida">
    <a href="<?= $modules['dashboard']['url'] ?>" class="admin-bottom-nav__item <?= ($activeModule === 'dashboard') ? 'admin-bottom-nav__item--active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
        </svg>
        <span>Inicio</span>
    </a>
    <a href="<?= $modules['recepcion']['url'] ?>" class="admin-bottom-nav__item <?= in_array($activeModule, ['recepcion', 'calendario'], true) ? 'admin-bottom-nav__item--active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
            <line x1="16" y1="2" x2="16" y2="6"/>
            <line x1="8" y1="2" x2="8" y2="6"/>
            <line x1="3" y1="10" x2="21" y2="10"/>
        </svg>
        <span>Agenda</span>
    </a>
    <a href="<?= $modules['pacientes']['url'] ?>" class="admin-bottom-nav__item <?= ($activeModule === 'pacientes') ? 'admin-bottom-nav__item--active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
        <span>Pacientes</span>
    </a>
    <a href="<?= $modules['facturacion']['url'] ?>" class="admin-bottom-nav__item <?= ($activeModule === 'facturacion') ? 'admin-bottom-nav__item--active' : '' ?>">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z"/>
        </svg>
        <span>Caja</span>
    </a>
    <button type="button" class="admin-bottom-nav__item admin-bottom-nav__item--menu" id="btnBottomNavMenu" aria-label="Abrir todas las opciones del menú">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
            <line x1="4" y1="6" x2="20" y2="6"/>
            <line x1="4" y1="12" x2="20" y2="12"/>
            <line x1="4" y1="18" x2="20" y2="18"/>
        </svg>
        <span>Menú</span>
    </button>
</nav>

<!-- ============================================================
     SCRIPTS
     ============================================================ -->
<!-- Controlador inmediato para drawer de navegación móvil -->
<script>
(function() {
    function setupNav() {
        var sidebar = document.getElementById('adminSidebar');
        var backdrop = document.getElementById('adminBackdrop');
        var toggleBtn = document.getElementById('btnToggleMobileMenu');
        var closeBtn = document.getElementById('btnCloseMobileMenu');
        var bottomMenuBtn = document.getElementById('btnBottomNavMenu');

        function openNav(e) {
            if (e) e.preventDefault();
            if (sidebar) sidebar.classList.add('admin-sidebar--open');
            if (backdrop) backdrop.classList.add('admin-backdrop--active');
            document.body.classList.add('menu-open');
            if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
        }

        function closeNav(e) {
            if (e && e.type === 'click') e.preventDefault();
            if (sidebar) sidebar.classList.remove('admin-sidebar--open');
            if (backdrop) backdrop.classList.remove('admin-backdrop--active');
            document.body.classList.remove('menu-open');
            if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
        }

        if (toggleBtn) toggleBtn.onclick = openNav;
        if (bottomMenuBtn) bottomMenuBtn.onclick = openNav;
        if (closeBtn) closeBtn.onclick = closeNav;
        if (backdrop) backdrop.onclick = closeNav;
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupNav);
    } else {
        setupNav();
    }
})();
</script>

<!-- JS Modular del Panel Admin (ApiClient, Store, Alerts, Modal) -->
<script src="<?= \App\Infrastructure\Shared\Utils\AppPath::url('/assets/js/admin-app.js') ?>?v=<?= @filemtime(__DIR__ . '/../../assets/js/admin-app.js') ?: '1' ?>"></script>
<script src="<?= \App\Infrastructure\Shared\Utils\AppPath::url('/assets/js/admin-media.js') ?>?v=<?= @filemtime(__DIR__ . '/../../assets/js/admin-media.js') ?: '1' ?>"></script>

<!-- JS adicional de la vista -->
<?php if (!empty($extraJS)): ?>
<script>
    <?= $extraJS ?>
</script>
<?php endif; ?>

</body>
</html>

