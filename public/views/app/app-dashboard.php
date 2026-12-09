<?php


$pageTitle = $pageTitle ?? 'Servicios';
$activeSection = $activeSection ?? 'Catalog';

ob_start();
?>

<!-- ────── SECTION: CATALOGO DE SERVICIOS ────── -->
<div id="sectionCatalog" class="section-view <?= ($activeSection === 'Catalog') ? 'visible' : 'hidden' ?>" data-section="Catalog">
    <div class="catalog-intro">
        <h2>Elige tu próximo tratamiento</h2>
        <p>Explora tratamientos, conoce sus detalles y elige cuándo reservar.</p>
    </div>

    <!-- Banner VIP Fidelidad (F-11) -->
    <div id="catalogLoyaltyBanner" class="hidden mb-4 p-3 rounded-xl bg-gradient-to-r from-amber-500/10 via-brand-cyan/10 to-amber-500/10 border border-amber-300/30 dark:border-amber-400/20 text-xs flex items-center justify-between gap-2">
        <div class="flex items-center gap-2">
            <span class="text-xl" id="catalogLoyaltyIcon">🥉</span>
            <div>
                <span class="font-bold text-slate-800 dark:text-white" id="catalogLoyaltyTierText">Club de Bienestar VIP</span>
                <p class="text-[11px] text-slate-500 dark:text-slate-400" id="catalogLoyaltyDescText">Descuentos y beneficios por cliente frecuente.</p>
            </div>
        </div>
        <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-amber-400/20 text-amber-700 dark:text-amber-300 border border-amber-400/30 whitespace-nowrap" id="catalogLoyaltyBadge">
            0% DTO
        </span>
    </div>

    <!-- Search bar -->
    <div class="flex items-center bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl px-3 mb-3">
        <label for="searchService" class="catalog-search__icon" aria-hidden="true">⌕</label>
        <input type="search" id="searchService" aria-label="Buscar servicios o especialista" placeholder="Buscar servicios o especialista..."
            class="app-input w-full py-3 bg-transparent text-slate-700 dark:text-slate-300 placeholder-slate-400">
    </div>

    <!-- F-12: Filtro de Especialistas / Profesionales -->
    <div class="mb-4">
        <div class="flex items-center justify-between mb-2 px-1">
            <span class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">Especialista</span>
            <span id="activeProfLabel" class="text-xs text-primary-600 dark:text-primary-400 font-semibold">Todos</span>
        </div>
        <div id="professionalFilters">
            <!-- Chips o dropdown inyectados dinámicamente por CatalogView -->
        </div>
    </div>

    <!-- Category filters (dynamic from API) -->
    <div class="cat-scroll mb-4" id="categoryFilters" role="group" aria-label="Filtrar por categoría"></div>

    <!-- Selector Servicios | Productos -->
    <div class="flex bg-slate-100 dark:bg-white/5 rounded-xl p-1 mb-3" id="catalogModeTabs" role="tablist" aria-label="Tipo de catálogo">
        <button type="button" role="tab" aria-selected="true" aria-controls="servicesGrid" id="catalogTabServicios" class="tab-btn active flex-1 py-2.5 rounded-lg text-xs sm:text-sm font-semibold text-slate-700 dark:text-white transition">
            ✨ Servicios
        </button>
        <button type="button" role="tab" aria-selected="false" aria-controls="productsGrid" id="catalogTabProductos" class="tab-btn flex-1 py-2.5 rounded-lg text-xs sm:text-sm font-semibold text-slate-500 dark:text-slate-400 transition">
            🧴 Productos
        </button>
    </div>

    <!-- Service grid -->
    <p id="serviceResultCount" class="catalog-result-count" aria-live="polite"></p>
    <div class="catalog-service-grid" id="servicesGrid">
        <!-- Spinner will be injected by JS -->
    </div>

    <!-- Product grid -->
    <div class="hidden flex-col gap-3" id="productsGrid"></div>
</div>

<!-- ────── SECTION: MIS CITAS ────── -->
<div id="sectionCitas" class="section-view <?= ($activeSection === 'Citas') ? 'visible' : 'hidden' ?>" data-section="Citas">
    <!-- Tabs: Próximas / Pasadas -->
    <div class="flex bg-slate-100 dark:bg-white/5 rounded-xl p-1 mb-4">
        <button class="tab-btn active flex-1 py-3 rounded-lg text-sm font-semibold text-slate-500 dark:text-slate-400"
            id="tabProximas">Próximas</button>
        <button class="tab-btn flex-1 py-3 rounded-lg text-sm font-semibold text-slate-500 dark:text-slate-400"
            id="tabPasadas">Pasadas</button>
    </div>

    <!-- Appointments container -->
    <div class="flex flex-col gap-3" id="appointmentsContainer">
        <!-- Spinner will be injected by JS -->
    </div>
</div>

<!-- ────── SECTION: MIS PAGOS (F-10) ────── -->
<div id="sectionPagos" class="section-view <?= ($activeSection === 'Pagos') ? 'visible' : 'hidden' ?>" data-section="Pagos">
    <!-- Header de sección -->
    <div class="flex items-center justify-between mb-4">
        <div>
            <h2 class="text-lg font-bold text-slate-900 dark:text-white">Mis Pagos</h2>
            <p class="text-xs text-slate-400 dark:text-slate-500">Historial y comprobantes de tus servicios</p>
        </div>
        <div id="pagosSummaryBadge" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-50 text-emerald-600 dark:bg-emerald-950/30 dark:text-emerald-400 border border-emerald-200/60 dark:border-emerald-800/40">
            <span>💳</span>
            <span id="pagosTotalCount">0 pagos</span>
        </div>
    </div>

    <!-- Pagos container -->
    <div class="flex flex-col gap-3" id="pagosContainer">
        <!-- Spinner e items inyectados por PagosView en app-client.js -->
    </div>

    <!-- Paginación -->
    <div id="pagosPagination" class="flex items-center justify-between mt-5 pt-3 border-t border-slate-100 dark:border-white/5 text-xs text-slate-500 hidden">
        <button id="pagosPrevBtn" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-white/10 hover:bg-slate-50 dark:hover:bg-white/5 disabled:opacity-40 disabled:cursor-not-allowed transition font-medium">
            ← Anterior
        </button>
        <span id="pagosPageInfo" class="font-medium">Página 1 de 1</span>
        <button id="pagosNextBtn" class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-white/10 hover:bg-slate-50 dark:hover:bg-white/5 disabled:opacity-40 disabled:cursor-not-allowed transition font-medium">
            Siguiente →
        </button>
    </div>
</div>

<!-- ────── SECTION: MI PERFIL ────── -->
<div id="sectionPerfil" class="section-view <?= ($activeSection === 'Perfil') ? 'visible' : 'hidden' ?>" data-section="Perfil">
    <div class="bg-white dark:bg-white/5 rounded-2xl shadow-sm border border-slate-200 dark:border-white/10 p-6">
        <!-- Avatar -->
        <div class="text-center mb-5">
            <div class="w-20 h-20 rounded-full bg-brand-cyanLight flex items-center justify-center text-4xl mx-auto mb-3">👤</div>
            <h2 id="profileName" class="text-lg font-bold text-slate-900 dark:text-white">Cargando...</h2>
            <p class="text-xs text-slate-400 dark:text-slate-500 font-semibold">Cliente Registrado</p>
        </div>

        <!-- ====== TARJETA DE FIDELIDAD VIP (F-11) ====== -->
        <div id="loyaltyCardContainer" class="mb-6">
            <div class="relative overflow-hidden rounded-2xl bg-gradient-to-br from-slate-900 via-slate-800 to-slate-950 p-5 text-white shadow-xl border border-white/10" id="loyaltyCardBackground">
                <div class="flex items-start justify-between mb-3.5">
                    <div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-bold tracking-wider uppercase bg-white/10 text-brand-cyan border border-white/10" id="loyaltyTierBadge">
                            <span id="loyaltyTierIcon">🥉</span> <span id="loyaltyTierName">Nivel Bronce</span>
                        </span>
                        <h3 class="text-base font-bold mt-1 text-white">
                            Club de Bienestar VIP
                        </h3>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] text-slate-300 uppercase tracking-wider block font-semibold">Puntos</span>
                        <span class="text-lg font-extrabold text-amber-300 font-mono" id="loyaltyPointsValue">0 pts</span>
                    </div>
                </div>

                <!-- Métricas visitas y descuento -->
                <div class="grid grid-cols-2 gap-2 p-2.5 rounded-xl bg-white/5 border border-white/10 text-xs mb-3">
                    <div>
                        <span class="text-[10px] text-slate-400 uppercase font-semibold block">Visitas Completadas</span>
                        <span class="font-bold text-sm text-white" id="loyaltyVisitsCount">0 visitas</span>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] text-slate-400 uppercase font-semibold block">Descuento Activo</span>
                        <span class="font-bold text-sm text-emerald-400" id="loyaltyDiscountValue">0% dto.</span>
                    </div>
                </div>

                <!-- Barra de Progreso hacia el siguiente nivel -->
                <div id="loyaltyNextTierSection" class="mt-2">
                    <div class="flex items-center justify-between text-[11px] mb-1 font-medium">
                        <span class="text-slate-300" id="loyaltyProgressLabel">Próximo objetivo: Nivel Plata</span>
                        <span class="text-amber-300 font-bold" id="loyaltyProgressPct">0%</span>
                    </div>
                    <div class="w-full h-2 rounded-full bg-white/10 overflow-hidden">
                        <div id="loyaltyProgressBar" class="h-full bg-gradient-to-r from-brand-cyan to-amber-400 transition-all duration-500 rounded-full" style="width: 0%"></div>
                    </div>
                    <p class="text-[10px] text-slate-300 mt-1.5" id="loyaltyRemainingMsg">
                        Completa 3 visitas para alcanzar el 5% de descuento en todos tus servicios.
                    </p>
                </div>

                <!-- Botón modal ver beneficios -->
                <div class="mt-4 pt-3 border-t border-white/10 flex items-center justify-between">
                    <span class="text-[10px] text-slate-400 font-medium">Carolina Mora Estética</span>
                    <button type="button" id="btnVerBeneficiosLoyalty" class="text-xs text-brand-cyan hover:text-white font-semibold transition flex items-center gap-1">
                        Ver escala de beneficios <i class="fas fa-chevron-right text-[10px]"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Profile form -->
        <form id="profileForm" autocomplete="off" novalidate>
            <div class="mb-4">
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nombres</label>
                <input type="text" id="profileFirstName" class="app-input w-full px-4 py-3 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 focus:border-brand-cyan focus:ring-2 focus:ring-brand-cyan/15 transition"
                    placeholder="Sus nombres" required minlength="2" maxlength="50">
            </div>
            <div class="mb-4">
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Apellidos</label>
                <input type="text" id="profileLastName" class="app-input w-full px-4 py-3 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 focus:border-brand-cyan focus:ring-2 focus:ring-brand-cyan/15 transition"
                    placeholder="Sus apellidos" required minlength="2" maxlength="50">
            </div>
            <div class="mb-4">
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Teléfono</label>
                <input type="tel" id="profileTelefono" class="app-input w-full px-4 py-3 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 focus:border-brand-cyan focus:ring-2 focus:ring-brand-cyan/15 transition"
                    placeholder="Ingrese su teléfono" pattern="[0-9+\-\\s()]{7,20}" maxlength="20">
            </div>
            <div class="mb-4">
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Correo Electrónico</label>
                <input type="email" id="profileCorreo" class="app-input w-full px-4 py-3 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 focus:border-brand-cyan focus:ring-2 focus:ring-brand-cyan/15 transition"
                    placeholder="Ingrese su correo electrónico" required maxlength="100">
            </div>

            <!-- Ficha Estética y de Seguridad (MEDIO-04) -->
            <div class="pt-4 border-t border-slate-200/80 dark:border-white/10 mb-5">
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-base text-brand-gold">🌿</span>
                    <h3 class="text-xs font-bold text-slate-800 dark:text-white uppercase tracking-wider">Ficha de Bienestar y Preferencias</h3>
                </div>
                <p class="text-[11px] text-slate-500 dark:text-slate-400 mb-4 leading-relaxed">
                    Información médica y de confort esencial para que nuestras profesionales adapten cada tratamiento a las necesidades únicas de tu piel.
                </p>

                <div class="mb-4">
                    <label class="flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        <span>Alergias o Notas Médicas</span>
                        <span class="text-[10px] text-amber-600 dark:text-amber-400 font-bold tracking-normal normal-case">⚠️ Vital para tu seguridad</span>
                    </label>
                    <textarea id="profileAllergies" rows="2"
                        class="app-input w-full px-4 py-3 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 focus:border-brand-cyan focus:ring-2 focus:ring-brand-cyan/15 transition resize-none text-xs"
                        placeholder="Ej. Alergia a tintes, productos con ácido glicólico, piel reactiva, embarazo, marcapasos, etc."></textarea>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">
                        Preferencias de Tratamiento y Confort
                    </label>
                    <textarea id="profilePreferences" rows="2"
                        class="app-input w-full px-4 py-3 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 focus:border-brand-cyan focus:ring-2 focus:ring-brand-cyan/15 transition resize-none text-xs"
                        placeholder="Ej. Prefiero aromas cítricos, música suave, temperatura ambiente fresca, presión suave en masajes..."></textarea>
                </div>
            </div>

            <button type="submit" id="btnGuardarPerfil"
                class="w-full py-3 bg-brand-cyan text-white font-semibold rounded-xl hover:bg-brand-cyanHover transition transform hover:-translate-y-0.5">
                Guardar Cambios
            </button>
        </form>

        <!-- ====== SEGURIDAD / CAMBIO DE CONTRASEÑA (F-08) ====== -->
        <div class="mt-6 pt-5 border-t border-slate-200 dark:border-white/10" id="passwordSettingsCard">
            <div class="flex items-start justify-between gap-3 mb-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-cyan-50 dark:bg-cyan-900/20 text-brand-cyan flex items-center justify-center text-sm flex-shrink-0">
                        🔒
                    </div>
                    <div>
                        <h3 class="text-xs font-bold text-slate-800 dark:text-white uppercase tracking-wider">Seguridad y Contraseña</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Actualiza tu contraseña de acceso para mantener segura tu cuenta.</p>
                    </div>
                </div>
            </div>

            <form id="passwordChangeForm" autocomplete="off" class="space-y-3 mt-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Contraseña Actual</label>
                    <div class="relative">
                        <input type="password" id="currentPasswordInput" required
                            class="app-input w-full px-4 py-2.5 pr-10 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 text-xs focus:border-brand-cyan focus:ring-2 focus:ring-brand-cyan/15 transition"
                            placeholder="Tu contraseña actual">
                        <button type="button" class="toggle-password absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xs" data-target="currentPasswordInput">👁️</button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Nueva Contraseña (mínimo 6 caracteres)</label>
                    <div class="relative">
                        <input type="password" id="newPasswordInput" required minlength="6"
                            class="app-input w-full px-4 py-2.5 pr-10 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 text-xs focus:border-brand-cyan focus:ring-2 focus:ring-brand-cyan/15 transition"
                            placeholder="Nueva contraseña">
                        <button type="button" class="toggle-password absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xs" data-target="newPasswordInput">👁️</button>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Confirmar Nueva Contraseña</label>
                    <div class="relative">
                        <input type="password" id="confirmPasswordInput" required minlength="6"
                            class="app-input w-full px-4 py-2.5 pr-10 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 text-xs focus:border-brand-cyan focus:ring-2 focus:ring-brand-cyan/15 transition"
                            placeholder="Repite la nueva contraseña">
                        <button type="button" class="toggle-password absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 text-xs" data-target="confirmPasswordInput">👁️</button>
                    </div>
                </div>

                <button type="submit" id="btnUpdatePassword"
                    class="w-full py-2.5 bg-slate-800 hover:bg-slate-900 dark:bg-white/10 dark:hover:bg-white/20 text-white font-semibold text-xs rounded-xl transition shadow-sm flex items-center justify-center gap-1.5 mt-2">
                    <i class="fas fa-key text-xs"></i> Actualizar Contraseña
                </button>
            </form>
        </div>

        <!-- ====== APARIENCIA / DARK MODE TOGGLE (F-14) ====== -->
        <div class="mt-6 pt-5 border-t border-slate-200 dark:border-white/10" id="darkModeToggleCard">
            <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-sm flex-shrink-0" id="darkModeIcon">
                        ☀️
                    </div>
                    <div>
                        <h3 class="text-xs font-bold text-slate-800 dark:text-white uppercase tracking-wider">Apariencia de la App</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                            Modo activo: <span id="darkModeLabel" class="font-semibold text-slate-700 dark:text-slate-200">Claro</span>
                        </p>
                    </div>
                </div>

                <!-- Toggle Switch Accesible (ARIA) -->
                <button
                    id="darkModeToggleBtn"
                    type="button"
                    role="switch"
                    aria-checked="false"
                    aria-label="Alternar entre modo claro y oscuro"
                    class="relative inline-flex items-center w-14 h-7 rounded-full border-2 border-slate-200 dark:border-white/20 bg-slate-200 dark:bg-slate-700 transition-all duration-300 focus:outline-none focus:ring-2 focus:ring-brand-cyan/40 cursor-pointer flex-shrink-0"
                >
                    <span
                        id="darkModeThumb"
                        class="absolute left-0.5 w-5 h-5 rounded-full bg-white shadow-sm flex items-center justify-center text-[11px] transition-all duration-300 translate-x-0 select-none"
                    >☀️</span>
                </button>
            </div>
        </div>

        <!-- ====== NOTIFICACIONES PWA (F-07) ====== -->
        <div class="mt-6 pt-5 border-t border-slate-200 dark:border-white/10" id="notificationSettingsCard">
            <div class="flex items-start justify-between gap-3 mb-2">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-xl bg-amber-50 dark:bg-amber-900/20 text-amber-500 flex items-center justify-center text-sm flex-shrink-0">
                        🔔
                    </div>
                    <div>
                        <h3 class="text-xs font-bold text-slate-800 dark:text-white uppercase tracking-wider">Recordatorios de Citas (PWA)</h3>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400">Recibe avisos en tu dispositivo antes de tus citas programadas.</p>
                    </div>
                </div>
                <span id="notifStatusBadge" class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300">
                    Comprobando...
                </span>
            </div>
            <div id="notifActionsContainer" class="mt-3">
                <!-- Se inyecta dinámicamente según el estado del permiso -->
            </div>
        </div>

        <!-- Logout -->
        <div class="mt-5 pt-4 border-t border-slate-200 dark:border-white/10">
            <button data-action="logout"
                class="w-full py-3 border-2 border-red-400 text-red-500 font-semibold rounded-xl hover:bg-red-500 hover:text-white transition">
                Cerrar Sesión
            </button>
        </div>
    </div>
</div>

<?php
$pageContent = ob_get_clean();
include __DIR__ . '/../layouts/app-layout.php';

