<?php
declare(strict_types=1);

/**
 * Control de Recepción - Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Monitoreo y transición de estados de citas del día (Check-in, En Curso, Completado).
 * Consume: /api/v1/booking/appointments/{id}/check-in
 *          /api/v1/booking/appointments/{id}/complete
 *          /api/v1/booking/appointments/{id}/services (agregar servicio durante cita)
 *          /api/v1/booking/appointments/{id}/products (agregar producto durante cita)
 *          /api/v1/booking/appointments/{appointmentId}/services/{serviceExtraId}/state (servicios extra)
 *          /api/v1/billing/invoices/from-appointment (generar factura)
 *          /api/v1/clinical/history (capturar historial clínico)
 */

define('ADMIN_LAYOUT_LOADED', true);

$pageTitle = 'Control de Recepción';
$pageSubtitle = 'Monitoreo y actualización del estado de las citas del día de hoy.';
$activeModule = 'recepcion';

$extraCSS = <<<CSS
/* ============================================================
   FASE 5: Mobile First - Variables y Estilos Base
   ============================================================ */
:root {
    /* Espaciado Mobile First */
    --space-xs: 4px;
    --space-sm: 8px;
    --space-md: 16px;
    --space-lg: 24px;
    --space-xl: 32px;

    /* Touch targets */
    --touch-target: 44px;
    --touch-target-lg: 48px;

    /* Colores semánticos para IN_PROGRESS */
    --in-progress: #d4a373;
    --in-progress-light: #fef3e2;
    --in-progress-border: #d4a373;

    /* Modales fullscreen mobile */
    --modal-max-width: 95vw;
    --modal-max-height: 95vh;

    /* Animaciones */
    --transition-fast: 150ms ease;
    --transition-normal: 250ms ease;
}

/* Botones de flujo - Touch targets mínimos 44px */
.btn-flujo {
    padding: 10px 16px;
    font-size: 0.875rem;
    font-weight: var(--font-weight-bold);
    border-radius: var(--radius-md);
    border: 1px solid transparent;
    cursor: pointer;
    transition: all var(--transition-fast);
    font-family: var(--font-primary);
    min-height: var(--touch-target);
    touch-action: manipulation;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    white-space: nowrap;
}
.btn-flujo:disabled {
    opacity: 0.5;
    cursor: not-allowed;
}
.btn-flujo--llego {
    background-color: var(--color-primary-light);
    color: var(--color-accent);
    border-color: var(--color-accent);
}
.btn-flujo--llego:hover:not(:disabled) { background-color: var(--color-accent); color: white; }
.btn-flujo--atencion {
    background-color: var(--color-warning-light);
    color: #d4a373;
    border-color: #d4a373;
}
.btn-flujo--atencion:hover:not(:disabled) { background-color: #d4a373; color: white; }
.btn-flujo--completado {
    background-color: var(--color-success-light);
    color: var(--color-success);
    border-color: var(--color-success);
}
.btn-flujo--completado:hover:not(:disabled) { background-color: var(--color-success); color: white; }
.btn-flujo--cancelar {
    background-color: var(--color-danger-light);
    color: var(--color-danger);
    border-color: var(--color-danger);
}
.btn-flujo--cancelar:hover:not(:disabled) { background-color: var(--color-danger); color: white; }
.btn-flujo--historial {
    background-color: var(--color-purple-light, #f3e8ff);
    color: var(--color-purple, #6f42c1);
    border-color: var(--color-purple, #6f42c1);
}
.btn-flujo--historial:hover:not(:disabled) { background-color: var(--color-purple, #6f42c1); color: white; }
.btn-flujo--factura {
    background-color: var(--color-purple-light, #f3e8ff);
    color: var(--color-purple, #9333ea);
    border-color: var(--color-purple, #9333ea);
}
.btn-flujo--factura:hover:not(:disabled) { background-color: var(--color-purple, #9333ea); color: white; }
.btn-flujo--servicios {
    background-color: var(--color-teal-light, #ccfbf1);
    color: var(--color-teal, #14b8a6);
    border-color: var(--color-teal, #14b8a6);
}
.btn-flujo--servicios:hover:not(:disabled) { background-color: var(--color-teal, #14b8a6); color: white; }
.btn-flujo--productos {
    background-color: var(--color-indigo-light, #e0e7ff);
    color: var(--color-indigo, #6366f1);
    border-color: var(--color-indigo, #6366f1);
}
.btn-flujo--productos:hover:not(:disabled) { background-color: var(--color-indigo, #6366f1); color: white; }

/* Mobile-first responsive table */
@media (max-width: 768px) {
    .recepcion-table {
        display: none;
    }
    .recepcion-cards {
        display: block;
    }
    .recepcion-card {
        background: var(--bg-card, #fff);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: var(--radius-lg);
        padding: var(--space-md);
        margin-bottom: var(--space-md);
        box-shadow: var(--shadow-sm);
        transition: border-color var(--transition-fast);
    }
    .recepcion-card--in-progress {
        border-left: 4px solid var(--in-progress);
    }
    .recepcion-card__header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        margin-bottom: var(--space-md);
        flex-wrap: wrap;
        gap: var(--space-xs);
    }
    .recepcion-card__time {
        font-size: 1.125rem;
        font-weight: 700;
        color: var(--text-color);
    }
    .recepcion-card__status {
        align-self: flex-start;
    }
    .recepcion-card__body {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: var(--space-sm);
        margin-bottom: var(--space-lg);
        font-size: 0.875rem;
    }
    .recepcion-card__field {
        display: flex;
        flex-direction: column;
    }
    .recepcion-card__label {
        font-size: 0.625rem;
        text-transform: uppercase;
        color: var(--text-muted);
        letter-spacing: 0.5px;
    }
    .recepcion-card__value {
        font-weight: 500;
    }
    .recepcion-card__actions {
        display: flex;
        flex-wrap: wrap;
        gap: var(--space-sm);
    }
    .recepcion-card__actions .btn-flujo {
        flex: 1;
        min-width: 130px;
        text-align: center;
    }
}

@media (min-width: 769px) {
    .recepcion-cards {
        display: none;
    }
    .recepcion-table {
        display: block;
    }
    .recepcion-table tbody tr--in-progress {
        border-left: 4px solid var(--in-progress);
    }
}

/* Pull to refresh indicator */
.pull-to-refresh {
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-muted);
    font-size: 0.85rem;
    transition: opacity 0.3s, height 0.3s;
}
.pull-to-refresh.hidden {
    opacity: 0;
    pointer-events: none;
    height: 0;
}
.pull-to-refresh.pulling {
    opacity: 1;
}
.pull-to-refresh.refreshing {
    opacity: 1;
}

/* Online/offline indicator */
.connectivity-indicator {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: var(--radius-full);
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
}
.connectivity-indicator--online {
    background: var(--color-success-light);
    color: var(--color-success);
}
.connectivity-indicator--offline {
    background: var(--color-danger-light);
    color: var(--color-danger);
}

/* Live indicator */
.live-indicator {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: var(--radius-full);
    font-size: 0.7rem;
    font-weight: 600;
    background: var(--in-progress-light);
    color: var(--in-progress);
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.6; }
}

/* En Atención counter badge */
.en-atencion-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 24px;
    height: 24px;
    padding: 0 8px;
    background: var(--in-progress);
    color: white;
    border-radius: var(--radius-full);
    font-size: 0.7rem;
    font-weight: 700;
    animation: pulse 2s infinite;
}

/* ============================================================
   MODALES - Mobile First Fullscreen
   ============================================================ */
.modal {
    position: fixed;
    inset: 0;
    z-index: 1050;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: var(--space-md);
    overflow-y: auto;
}
.modal__backdrop {
    position: fixed;
    inset: 0;
    background: rgba(0, 0, 0, 0.5);
    backdrop-filter: blur(2px);
}
.modal__content {
    position: relative;
    background: var(--bg-card, #fff);
    border-radius: var(--radius-xl);
    max-width: var(--modal-max-width);
    width: 100%;
    max-height: var(--modal-max-height);
    display: flex;
    flex-direction: column;
    box-shadow: var(--shadow-xl);
    animation: modalIn 0.2s ease;
}
@keyframes modalIn {
    from { opacity: 0; transform: scale(0.95) translateY(10px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}

/* Tamaños de modal */
.modal--sm .modal__content { max-width: 400px; }
.modal--md .modal__content { max-width: 600px; }
.modal--lg .modal__content { max-width: 900px; }
.modal--fullscreen-mobile .modal__content {
    max-width: 100vw;
    max-height: 100vh;
    border-radius: 0;
    height: 100%;
}

/* Estado visible del modal */
.modal-overlay--visible {
    display: flex !important;
}
.modal-overlay--visible .modal__content {
    animation: modalIn 0.2s ease;
}
.modal:not(.modal-overlay--visible) {
    display: none;
}
.modal__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: var(--space-md) var(--space-lg);
    border-bottom: 1px solid var(--border-color);
    flex-shrink: 0;
}
.modal__header h3 {
    margin: 0;
    font-size: 1.125rem;
    font-weight: 600;
}
.modal__close {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: var(--touch-target);
    height: var(--touch-target);
    border: none;
    background: transparent;
    color: var(--text-muted);
    font-size: 1.5rem;
    line-height: 1;
    cursor: pointer;
    border-radius: var(--radius-md);
    transition: background var(--transition-fast), color var(--transition-fast);
}
.modal__close:hover { background: var(--bg-tertiary); color: var(--text-color); }
.modal__body {
    padding: var(--space-lg);
    overflow-y: auto;
    flex: 1;
}
.modal__footer {
    display: flex;
    justify-content: flex-end;
    gap: var(--space-sm);
    padding: var(--space-md) var(--space-lg);
    border-top: 1px solid var(--border-color);
    flex-shrink: 0;
}

/* Focus trap visible focus */
.modal__content *:focus-visible {
    outline: 2px solid var(--color-primary);
    outline-offset: 2px;
}

/* ============================================================
   FORMULARIOS - Mobile Optimized
   ============================================================ */
.form-group { margin-bottom: var(--space-md); }
.form-label {
    display: block;
    margin-bottom: var(--space-xs);
    font-weight: 500;
    font-size: 0.875rem;
    color: var(--text-color);
}
.form-control {
    width: 100%;
    padding: 12px 14px;
    font-size: 1rem; /* 16px minimum para evitar zoom en iOS */
    font-family: var(--font-primary);
    border: 1px solid var(--border-color);
    border-radius: var(--radius-md);
    background: var(--bg-input, #fff);
    color: var(--text-color);
    transition: border-color var(--transition-fast), box-shadow var(--transition-fast);
    min-height: var(--touch-target);
}
.form-control:focus {
    outline: none;
    border-color: var(--color-primary);
    box-shadow: 0 0 0 3px var(--color-primary-light);
}
.form-control[readonly] { background: var(--bg-tertiary); }
textarea.form-control { min-height: 100px; resize: vertical; }
.form-hint {
    display: block;
    margin-top: var(--space-xs);
    font-size: 0.75rem;
    color: var(--text-muted);
}

/* ============================================================
   GALERÍA DE MEDIOS CLÍNICOS
   ============================================================ */
.media-gallery {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(80px, 1fr));
    gap: var(--space-sm);
    margin-bottom: var(--space-md);
}
.media-gallery-item {
    position: relative;
    aspect-ratio: 1;
    border-radius: var(--radius-md);
    overflow: hidden;
    border: 1px solid var(--border-color);
    background: var(--bg-tertiary);
}
.media-gallery-item img,
.media-gallery-item video {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.media-gallery-badge {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 2px 4px;
    font-size: 0.625rem;
    font-weight: 700;
    text-align: center;
    color: white;
    background: linear-gradient(transparent, rgba(0,0,0,0.8));
}
.media-gallery-badge--antes { background: linear-gradient(transparent, rgba(25, 135, 84, 0.9)); }
.media-gallery-badge--despues { background: linear-gradient(transparent, rgba(13, 110, 253, 0.9)); }
.media-gallery-remove {
    position: absolute;
    top: 2px;
    right: 2px;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    background: rgba(220, 38, 38, 0.9);
    color: white;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1rem;
    line-height: 1;
    opacity: 0;
    transition: opacity var(--transition-fast);
}
.media-gallery-item:hover .media-gallery-remove,
.media-gallery-item:focus-within .media-gallery-remove {
    opacity: 1;
}
.media-upload-row {
    display: flex;
    gap: var(--space-sm);
    align-items: center;
    flex-wrap: wrap;
}
.media-upload-row input[type="file"] { display: none; }

/* Lightbox */
.lightbox {
    position: fixed;
    inset: 0;
    z-index: 1100;
    background: rgba(0, 0, 0, 0.95);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    padding: var(--space-lg);
    animation: fadeIn 0.2s ease;
}
@keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
.lightbox__content {
    max-width: 95vw;
    max-height: 85vh;
    position: relative;
}
.lightbox__content img,
.lightbox__content video {
    max-width: 100%;
    max-height: 85vh;
    border-radius: var(--radius-md);
    box-shadow: 0 0 40px rgba(0,0,0,0.5);
}
.lightbox__close {
    position: absolute;
    top: -50px;
    right: 0;
    width: 44px;
    height: 44px;
    border: none;
    background: rgba(255,255,255,0.2);
    color: white;
    font-size: 1.5rem;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}
.lightbox__nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 48px;
    height: 48px;
    border: none;
    background: rgba(255,255,255,0.2);
    color: white;
    font-size: 1.5rem;
    border-radius: 50%;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}
.lightbox__nav--prev { left: -60px; }
.lightbox__nav--next { right: -60px; }
.lightbox__counter {
    position: absolute;
    bottom: -40px;
    left: 50%;
    transform: translateX(-50%);
    color: rgba(255,255,255,0.7);
    font-size: 0.875rem;
}

/* ============================================================
   BUSCADORES AUTOCOMPLETE (Servicios/Productos)
   ============================================================ */
.search-modal .modal__content { max-width: 100%; }
.search-input-wrapper { position: relative; }
.search-input {
    width: 100%;
    padding: 14px 16px;
    font-size: 1rem;
    border: 2px solid var(--border-color);
    border-radius: var(--radius-lg);
    background: var(--bg-input, #fff);
    min-height: var(--touch-target-lg);
}
.search-input:focus { border-color: var(--color-primary); outline: none; box-shadow: 0 0 0 3px var(--color-primary-light); }
.search-results {
    list-style: none;
    margin: 0;
    padding: 0;
    max-height: 50vh;
    overflow-y: auto;
}
.search-result-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: var(--space-md) var(--space-lg);
    border-bottom: 1px solid var(--border-color);
    min-height: var(--touch-target-lg);
    transition: background var(--transition-fast);
}
.search-result-item:last-child { border-bottom: none; }
.search-result-item:active { background: var(--bg-tertiary); }
.search-result-info { flex: 1; min-width: 0; }
.search-result-name { font-weight: 500; font-size: 0.9375rem; }
.search-result-meta { display: flex; gap: var(--space-md); margin-top: 2px; font-size: 0.75rem; color: var(--text-muted); }
.search-result-price { font-weight: 600; color: var(--color-primary); }
.search-result-stock { color: var(--color-success); font-weight: 500; }
.search-result-stock--low { color: var(--color-warning); }
.search-result-stock--none { color: var(--color-danger); }
.search-empty { padding: var(--space-xl); text-align: center; color: var(--text-muted); }
.search-loading { padding: var(--space-xl); text-align: center; color: var(--text-muted); }

/* Confirm price modal */
.confirm-price-form { display: flex; flex-direction: column; gap: var(--space-md); }
.confirm-price-field { display: flex; flex-direction: column; gap: var(--space-xs); }
.confirm-price-field label { font-weight: 500; font-size: 0.875rem; }
.confirm-price-field input { padding: 12px 14px; font-size: 1rem; border: 1px solid var(--border-color); border-radius: var(--radius-md); min-height: var(--touch-target); }

/* ============================================================
   SELECTOR MÉTODO DE PAGO
   ============================================================ */
.payment-method-selector { display: flex; flex-direction: column; gap: var(--space-sm); }
.payment-method-option {
    display: flex;
    align-items: center;
    gap: var(--space-md);
    padding: var(--space-md) var(--space-lg);
    border: 2px solid var(--border-color);
    border-radius: var(--radius-lg);
    cursor: pointer;
    transition: border-color var(--transition-fast), background var(--transition-fast);
    min-height: var(--touch-target-lg);
}
.payment-method-option:hover { border-color: var(--color-primary); background: var(--color-primary-light); }
.payment-method-option input { position: absolute; opacity: 0; pointer-events: none; }
.payment-method-option:has(input:checked) {
    border-color: var(--color-primary);
    background: var(--color-primary-light);
}
.payment-method-icon {
    width: 40px;
    height: 40px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    background: var(--bg-tertiary);
    border-radius: var(--radius-md);
    flex-shrink: 0;
}
.payment-method-info { flex: 1; }
.payment-method-label { font-weight: 600; font-size: 0.9375rem; }
.payment-method-desc { font-size: 0.75rem; color: var(--text-muted); }
.payment-method-check {
    width: 24px;
    height: 24px;
    border: 2px solid var(--border-color);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--color-primary);
    flex-shrink: 0;
}
.payment-method-option:has(input:checked) .payment-method-check {
    background: var(--color-primary);
    border-color: var(--color-primary);
    color: white;
}
.payment-method-check::before { content: '✓'; font-size: 0.875rem; font-weight: bold; }
.payment-method-mixto { border-color: var(--color-purple); }
.payment-method-mixto:hover { background: var(--color-purple-light); border-color: var(--color-purple); }
.payment-method-mixto:has(input:checked) { background: var(--color-purple-light); border-color: var(--color-purple); }
.mixto-details { display: none; padding: var(--space-md); background: var(--bg-tertiary); border-radius: var(--radius-md); margin-top: var(--space-sm); }
.payment-method-mixto:has(input:checked) .mixto-details { display: block; }
.mixto-row { display: grid; grid-template-columns: 1fr 1fr; gap: var(--space-md); margin-bottom: var(--space-sm); }
.mixto-row:last-child { margin-bottom: 0; }

/* ============================================================
   INDICADORES VISUALES IN_PROGRESS
   ============================================================ */
.badge--in-progress {
    background: var(--in-progress-light);
    color: var(--in-progress);
    border-color: var(--in-progress-border);
    animation: pulse 2s infinite;
}
@media (prefers-reduced-motion: reduce) {
    .badge--in-progress,
    .live-indicator,
    .en-atencion-badge { animation: none; }
}

/* ============================================================
   ACCESIBILIDAD
   ============================================================ */
.sr-only {
    position: absolute;
    width: 1px;
    height: 1px;
    padding: 0;
    margin: -1px;
    overflow: hidden;
    clip: rect(0, 0, 0, 0);
    white-space: nowrap;
    border: 0;
}
[role="dialog"] { outline: none; }
[role="dialog"]:focus-visible { outline: 2px solid var(--color-primary); outline-offset: -2px; }
.icon { display: inline-block; vertical-align: middle; }
.icon[aria-hidden="true"] { speak: never; }

/* Reducir animaciones si el usuario lo prefiere */
@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation-duration: 0.01ms !important;
        animation-iteration-count: 1 !important;
        transition-duration: 0.01ms !important;
    }
}
CSS;

ob_start();
?>

<!-- Indicadores rápidos del día -->
<section class="metrics-grid" style="margin-bottom: 24px;">
    <div class="card metric-card" style="border-left-color: var(--color-accent);">
        <span class="metric-card__label">Citas Hoy</span>
        <div class="metric-card__value" id="totalHoy">0</div>
    </div>
    <div class="card metric-card" style="border-left-color: #d4a373;">
        <span class="metric-card__label">En Atención</span>
        <div class="metric-card__value" id="enAtencion">0</div>
    </div>
    <div class="card metric-card" style="border-left-color: var(--color-success);">
        <span class="metric-card__label">Completadas</span>
        <div class="metric-card__value" id="completadas">0</div>
    </div>
    <div class="card metric-card" style="border-left-color: var(--color-danger);">
        <span class="metric-card__label">No Asistieron</span>
        <div class="metric-card__value" id="noAsistieron">0</div>
    </div>
</section>

<!-- Pull-to-refresh indicator -->
<div class="pull-to-refresh hidden" id="pullToRefresh" aria-live="polite">
    <span class="pull-icon" style="display:inline-block;transition:transform 0.3s;">↓</span>
    <span class="pull-text">Soltar para actualizar</span>
</div>

<!-- Connectivity indicator & En Atención Badge -->
<div style="position: relative; margin-bottom: 40px; min-height: 40px;">
    <div>
        <span class="live-indicator" id="liveIndicator" style="display:none;">
            <span class="live-dot" style="width:8px;height:8px;border-radius:50%;background:currentColor;display:inline-block;"></span>
            <span>EN VIVO</span>
        </span>
    </div>
    <div style="position: absolute; top: 0; right: 0; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
        <span class="connectivity-indicator connectivity-indicator--online" id="connectivityIndicator" style="display:none;">
            <span class="wifi-icon">📶</span>
            <span>En línea</span>
        </span>
        <span class="en-atencion-badge" id="enAtencionBadge" style="display:none;" aria-label="Citas en atención">0</span>
    </div>
</div>

<!-- Tabla de citas del día (Desktop) -->
<section class="card recepcion-table">
    <div class="recepcion-header" style="margin-bottom: 16px;">
        <h3 class="card__title" style="margin: 0; border: none; padding: 0;">Agenda</h3>
        <input type="date" id="fechaSelector" class="form-control" style="width: auto; max-width: 180px;" value="<?= date('Y-m-d') ?>">
        <span class="fecha-badge" id="fechaHoy"></span>
    </div>
    <div class="recepcion-header" style="margin-bottom: 16px; gap: 8px;">
        <button type="button" class="btn btn--outline btn--sm" data-action="nav-fecha" data-delta="-1" title="Día anterior">← Ayer</button>
        <button type="button" class="btn btn--primary btn--sm" data-action="ir-hoy" title="Volver a hoy">Hoy</button>
        <button type="button" class="btn btn--outline btn--sm" data-action="nav-fecha" data-delta="1" title="Día siguiente">Mañana →</button>
    </div>
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th>Hora</th>
                    <th>Cliente</th>
                    <th>Servicio</th>
                    <th>Especialista</th>
                    <th>Estado</th>
                    <th style="text-align: center;">Acción de Flujo</th>
                </tr>
            </thead>
            <tbody id="tablaRecepcion">
                <tr>
                    <td colspan="6" class="text-center text-muted p-5">Cargando citas del día...</td>
                </tr>
            </tbody>
        </table>
    </div>
</section>

<!-- Vista de tarjetas (Mobile) -->
<div class="recepcion-cards" id="recepcionCards" role="list" aria-label="Citas del día">
    <!-- Las tarjetas se renderizan dinámicamente -->
</div>

<?php
$pageContent = ob_get_clean();

$extraJS = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const api = window.adminApi;
    const alerts = window.adminAlerts;
    const modals = window.adminModal;

    const STATUS_MAP = {
        'PENDING':     { label: 'Programada',     class: 'badge--info',     flujo: 'llego',     icon: '📅' },
        'CONFIRMED':   { label: 'Confirmada',     class: 'badge--info',     flujo: 'llego',     icon: '✅' },
        'IN_PROGRESS': { label: 'En Atención',    class: 'badge--warning',  flujo: 'completado', icon: '🔄' },
        'COMPLETED':   { label: 'Completada',     class: 'badge--success',  flujo: null,        icon: '🏁' },
        'CANCELLED':   { label: 'Cancelada',      class: 'badge--danger',   flujo: null,        icon: '❌' },
        'NOSHOW':      { label: 'No Asistió',     class: 'badge--neutral',  flujo: null,        icon: '⚠️' },
    };

    let citas = [];
    let fechaSeleccionada = new Date();
    let pullStartY = 0;
    let pullCurrentY = 0;
    let isPulling = false;
    let liveUpdateInterval = null;
    let isOnline = navigator.onLine;

    // --- Pull to Refresh ---
    const pullToRefreshEl = document.getElementById('pullToRefresh');
    const mainContent = document.querySelector('main') || document.body;

    function updatePullIndicator(state) {
        pullToRefreshEl.classList.remove('hidden', 'pulling', 'refreshing');
        if (state === 'pulling') {
            pullToRefreshEl.classList.add('pulling');
            pullToRefreshEl.querySelector('.pull-icon').style.transform = 'rotate(180deg)';
            pullToRefreshEl.querySelector('.pull-text').textContent = 'Soltar para actualizar';
        } else if (state === 'refreshing') {
            pullToRefreshEl.classList.add('refreshing');
            pullToRefreshEl.querySelector('.pull-icon').style.transform = 'rotate(0deg)';
            pullToRefreshEl.querySelector('.pull-text').textContent = 'Actualizando...';
        } else {
            pullToRefreshEl.classList.add('hidden');
            pullToRefreshEl.querySelector('.pull-icon').style.transform = 'rotate(0deg)';
            pullToRefreshEl.querySelector('.pull-text').textContent = 'Tirar para actualizar';
        }
    }

    mainContent.addEventListener('touchstart', (e) => {
        if (window.scrollY === 0) {
            pullStartY = e.touches[0].clientY;
            isPulling = true;
        }
    }, { passive: true });

    mainContent.addEventListener('touchmove', (e) => {
        if (!isPulling || window.scrollY > 0) return;
        pullCurrentY = e.touches[0].clientY;
        const delta = pullCurrentY - pullStartY;
        if (delta > 0 && delta < 120) {
            pullToRefreshEl.style.height = Math.min(delta, 80) + 'px';
            updatePullIndicator('pulling');
            e.preventDefault();
        }
    }, { passive: false });

    mainContent.addEventListener('touchend', async () => {
        if (!isPulling) return;
        const delta = pullCurrentY - pullStartY;
        isPulling = false;
        pullToRefreshEl.style.height = '60px';
        if (delta > 80) {
            updatePullIndicator('refreshing');
            await cargarCitasPorFecha();
        }
        updatePullIndicator('hidden');
    }, { passive: true });

    // --- Connectivity ---
    function updateConnectivityUI() {
        const indicator = document.getElementById('connectivityIndicator');
        if (isOnline) {
            indicator.className = 'connectivity-indicator connectivity-indicator--online';
            indicator.innerHTML = '<span class="wifi-icon">📶</span><span>En línea</span>';
        } else {
            indicator.className = 'connectivity-indicator connectivity-indicator--offline';
            indicator.innerHTML = '<span class="wifi-icon">📴</span><span>Sin conexión</span>';
        }
        indicator.style.display = 'inline-flex';
    }

    window.addEventListener('online', () => {
        isOnline = true;
        updateConnectivityUI();
        if (alerts) alerts.info('Conexión restaurada. Actualizando datos...');
        cargarCitasPorFecha();
    });

    window.addEventListener('offline', () => {
        isOnline = false;
        updateConnectivityUI();
        if (alerts) alerts.warning('Sin conexión. Los cambios se sincronizarán al volver.');
    });

    updateConnectivityUI();

    // --- Live Updates ---
    function startLiveUpdates() {
        if (liveUpdateInterval) return;
        liveUpdateInterval = setInterval(async () => {
            if (!document.hidden && isOnline) {
                const indicator = document.getElementById('liveIndicator');
                indicator.style.display = 'inline-flex';
                try {
                    const res = await api.get('/booking/appointments?date=' + encodeURIComponent(fechaSeleccionada.toISOString().split('T')[0]));
                    if (res.success && res.data) {
                        const newCitas = res.data;
                        if (JSON.stringify(newCitas) !== JSON.stringify(citas)) {
                            citas = newCitas;
                            renderCitas();
                            actualizarIndicadores();
                        }
                    }
                } catch (e) {
                    console.warn('[Recepcion] Live update failed:', e);
                }
                indicator.style.display = 'none';
            }
        }, 30000); // 30 segundos
    }

    function stopLiveUpdates() {
        if (liveUpdateInterval) {
            clearInterval(liveUpdateInterval);
            liveUpdateInterval = null;
            document.getElementById('liveIndicator').style.display = 'none';
        }
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) stopLiveUpdates();
        else startLiveUpdates();
    });

    // --- Fecha ---
    function actualizarFechaUI() {
        const fechaStr = fechaSeleccionada.toISOString().split('T')[0];
        document.getElementById('fechaSelector').value = fechaStr;
        const fechaFormateada = fechaSeleccionada.toLocaleDateString('es-CO', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        document.getElementById('fechaHoy').textContent = '📆 ' + fechaFormateada;
    }

    // --- Cargar Citas ---
    async function cargarCitasPorFecha(fechaOverride = null) {
        const fechaStr = fechaOverride || fechaSeleccionada.toISOString().split('T')[0];

        try {
            if (api) {
                const res = await api.get('/booking/appointments?date=' + encodeURIComponent(fechaStr));
                if (res.success && res.data) {
                    citas = res.data;
                    renderCitas();
                    actualizarIndicadores();
                    return;
                }
            }
        } catch (error) {
            console.warn('[Recepcion] API no disponible:', error.message);
        }

        citas = [];
        renderCitas();
        actualizarIndicadores();
    }

    // --- Navegación de fechas ---
    document.querySelector('section.card .recepcion-header + .recepcion-header').parentElement.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-action]');
        if (!btn) return;

        const action = btn.dataset.action;
        if (action === 'nav-fecha') {
            const delta = parseInt(btn.dataset.delta, 10);
            fechaSeleccionada.setDate(fechaSeleccionada.getDate() + delta);
            actualizarFechaUI();
            cargarCitasPorFecha();
        } else if (action === 'ir-hoy') {
            fechaSeleccionada = new Date();
            actualizarFechaUI();
            cargarCitasPorFecha();
        }
    });

    document.getElementById('fechaSelector').addEventListener('change', (e) => {
        fechaSeleccionada = new Date(e.target.value + 'T00:00:00');
        cargarCitasPorFecha();
    });

    // --- Render ---
    function renderCitas() {
        const tbody = document.getElementById('tablaRecepcion');
        const cardsContainer = document.getElementById('recepcionCards');

        if (!citas.length) {
            const fechaStr = fechaSeleccionada.toLocaleDateString('es-CO', { day: 'numeric', month: 'long' });
            const emptyMsg = '<tr><td colspan="6" class="text-center text-muted p-5">No hay citas programadas para ' + fechaStr + '.</td></tr>';
            tbody.innerHTML = emptyMsg;
            cardsContainer.innerHTML = '<div class="recepcion-card" style="text-align:center;padding:40px;color:var(--text-muted);">No hay citas programadas para ' + fechaStr + '.</div>';
            return;
        }

        // Render tabla (Desktop)
        tbody.innerHTML = citas.map(cita => renderCitaRow(cita)).join('');

        // Render tarjetas (Mobile)
        cardsContainer.innerHTML = citas.map(cita => renderCitaCard(cita)).join('');
    }

    function renderCitaRow(cita) {
        const status = STATUS_MAP[cita.status_code] || { label: cita.status_code, class: 'badge--neutral', flujo: null, icon: '❓' };
        const hora = new Date(cita.scheduled_timestamp.replace(' ', 'T')).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });

        let accionesHtml = '';
        if (status.flujo === 'llego') {
            accionesHtml = `
                <button class="btn-flujo btn-flujo--llego" data-id="${cita.appointment_id}" data-action="check-in" title="Registrar llegada">
                    ✅ Llegó
                </button>
                <button class="btn-flujo btn-flujo--cancelar" data-id="${cita.appointment_id}" data-action="cancel" title="Cancelar cita">
                    ❌ Cancelar
                </button>
            `;
        } else if (status.flujo === 'completado') {
            accionesHtml = `
                <button class="btn-flujo btn-flujo--completado" data-id="${cita.appointment_id}" data-action="complete" title="Finalizar servicio">
                    🏁 Finalizar
                </button>
                <button class="btn-flujo btn-flujo--cancelar" data-id="${cita.appointment_id}" data-action="noshow" title="Marcar como no asistió">
                    ⚠️ No Asistió
                </button>
            `;
        } else if (cita.status_code === 'COMPLETED') {
            accionesHtml = `
                <button class="btn-flujo btn-flujo--factura" data-id="${cita.appointment_id}" data-action="invoice" title="Generar/Ver factura">
                    🧾 Factura
                </button>
                <button class="btn-flujo btn-flujo--historial" data-id="${cita.appointment_id}" data-action="clinical" title="Ver historial clínico">
                    📋 Historial
                </button>
            `;
        } else {
            accionesHtml = '<span class="text-muted" style="font-size:0.85rem;">' + status.icon + ' ' + status.label + '</span>';
        }

        return `
            <tr id="recepcion-row-${cita.appointment_id}" class="swipe-container">
                <td class="fw-bold">${hora}</td>
                <td>${escapeHtml(cita.client_name)}</td>
                <td>${escapeHtml(cita.service_name)}</td>
                <td>${escapeHtml(cita.professional_name)}</td>
                <td><span class="badge ${status.class}">${status.icon} ${status.label}</span></td>
                <td style="text-align:center;white-space:nowrap;">${accionesHtml}</td>
            </tr>
        `;
    }

    function renderCitaCard(cita) {
        const status = STATUS_MAP[cita.status_code] || { label: cita.status_code, class: 'badge--neutral', flujo: null, icon: '❓' };
        const hora = new Date(cita.scheduled_timestamp.replace(' ', 'T')).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });
        const duracion = cita.duration_minutes ? `${cita.duration_minutes} min` : '—';

        let accionesHtml = '';
        if (status.flujo === 'llego') {
            accionesHtml = `
                <button class="btn-flujo btn-flujo--llego" data-id="${cita.appointment_id}" data-action="check-in">✅ Llegó</button>
                <button class="btn-flujo btn-flujo--cancelar" data-id="${cita.appointment_id}" data-action="cancel">❌ Cancelar</button>
            `;
        } else if (status.flujo === 'completado') {
            accionesHtml = `
                <button class="btn-flujo btn-flujo--completado" data-id="${cita.appointment_id}" data-action="complete">🏁 Finalizar</button>
                <button class="btn-flujo btn-flujo--cancelar" data-id="${cita.appointment_id}" data-action="noshow">⚠️ No Asistió</button>
            `;
        } else if (cita.status_code === 'COMPLETED') {
            accionesHtml = `
                <button class="btn-flujo btn-flujo--factura" data-id="${cita.appointment_id}" data-action="invoice">🧾 Factura</button>
                <button class="btn-flujo btn-flujo--historial" data-id="${cita.appointment_id}" data-action="clinical">📋 Historial</button>
            `;
        } else if (cita.status_code === 'IN_PROGRESS') {
            accionesHtml = `
                <button class="btn-flujo btn-flujo--servicios" data-id="${cita.appointment_id}" data-action="add-service">➕ Servicios</button>
                <button class="btn-flujo btn-flujo--productos" data-id="${cita.appointment_id}" data-action="add-product">📦 Productos</button>
                <button class="btn-flujo btn-flujo--historial" data-id="${cita.appointment_id}" data-action="clinical">📋 Historial</button>
            `;
        } else {
            accionesHtml = '<span class="text-muted" style="font-size:0.85rem;">' + status.icon + ' ' + status.label + '</span>';
        }

        return `
            <article class="recepcion-card swipe-container" id="recepcion-card-${cita.appointment_id}" role="listitem" data-appointment-id="${cita.appointment_id}">
                <div class="recepcion-card__header">
                    <div>
                        <div class="recepcion-card__time">${status.icon} ${hora}</div>
                        <span class="badge ${status.class}" style="margin-top:4px;">${status.label}</span>
                    </div>
                    <div class="recepcion-card__status">
                        <span class="badge ${status.class}" style="font-size:0.75rem;">${status.label}</span>
                    </div>
                </div>
                <div class="recepcion-card__body">
                    <div class="recepcion-card__field">
                        <span class="recepcion-card__label">Cliente</span>
                        <span class="recepcion-card__value">${escapeHtml(cita.client_name)}</span>
                    </div>
                    <div class="recepcion-card__field">
                        <span class="recepcion-card__label">Especialista</span>
                        <span class="recepcion-card__value">${escapeHtml(cita.professional_name)}</span>
                    </div>
                    <div class="recepcion-card__field">
                        <span class="recepcion-card__label">Servicio</span>
                        <span class="recepcion-card__value">${escapeHtml(cita.service_name)}</span>
                    </div>
                    <div class="recepcion-card__field">
                        <span class="recepcion-card__label">Duración</span>
                        <span class="recepcion-card__value">${duracion}</span>
                    </div>
                </div>
                <div class="recepcion-card__actions">
                    ${accionesHtml}
                </div>
            </article>
        `;
    }

    // --- Event Delegation (Tabla + Tarjetas) ---
    async function handleAction(e) {
        const btn = e.target.closest('button[data-action]');
        if (!btn) return;

        const action = btn.dataset.action;
        const citaId = parseInt(btn.dataset.id, 10);

        if (!['check-in', 'complete', 'cancel', 'noshow', 'invoice', 'clinical', 'add-service', 'add-product'].includes(action)) {
            return;
        }

        btn.disabled = true;

        try {
            switch (action) {
                case 'check-in':
                case 'complete':
                case 'cancel':
                case 'noshow':
                    await transicionarCita(citaId, action);
                    break;
                case 'invoice':
                    await generarFactura(citaId);
                    break;
                case 'clinical':
                    await abrirHistorialClinico(citaId);
                    break;
                case 'add-service':
                    await abrirBuscadorServicios(citaId);
                    break;
                case 'add-product':
                    await abrirBuscadorProductos(citaId);
                    break;
            }
        } finally {
            btn.disabled = false;
        }
    }

    document.getElementById('tablaRecepcion').addEventListener('click', handleAction);
    document.getElementById('recepcionCards').addEventListener('click', handleAction);

    // --- Transiciones de Estado ---
    async function transicionarCita(citaId, accion) {
        const endpointMap = {
            'check-in': `/booking/appointments/${citaId}/check-in`,
            'complete': `/booking/appointments/${citaId}/complete`,
            'cancel':   `/booking/appointments/${citaId}/cancel`,
            'noshow':   `/booking/appointments/${citaId}/noshow`,
        };

        const bodyMap = {
            'check-in': {},
            'complete': {},
            'cancel': { change_reason: 'Cancelación por recepción' },
            'noshow': { change_reason: 'Cliente no se presentó en la sucursal' },
        };

        try {
            if (api) {
                const res = await api.patch(endpointMap[accion], bodyMap[accion]);
                if (res.success) {
                    const mensajes = {
                        'check-in': 'Cliente registrado en recepción. Atención iniciada.',
                        'complete': 'Servicio finalizado. Proceder al cobro en caja.',
                        'cancel': 'Cita cancelada exitosamente.',
                        'noshow': 'Cita marcada como No Asistió.',
                    };
                    if (alerts) alerts.success(mensajes[accion]);
                    await cargarCitasPorFecha();
                    return;
                }
            }
            if (alerts) alerts.error('Error al actualizar el estado de la cita.');
        } catch (err) {
            if (alerts) alerts.error(err.message || 'Error al actualizar el estado de la cita.');
        }
    }

    // --- Generar Factura ---
    async function generarFactura(citaId) {
        if (!api) return;

        // Primero verificar si ya existe factura
        try {
            const res = await api.get('/billing/invoices/by-appointment/' + citaId);
            if (res.success && res.data) {
                // Ya existe factura - mostrar detalles
                await mostrarFactura(res.data);
                return;
            }
        } catch (e) {
            // No existe factura o error - proceder a crear
        }

        // Modal para seleccionar método de pago
        const html = `
            <form id="invoiceForm" style="display:flex;flex-direction:column;gap:16px;">
                <div>
                    <label class="form-label">Método de Pago *</label>
                    <select name="payment_method" class="form-control" required>
                        <option value="">Seleccionar...</option>
                        <option value="CASH">💵 Efectivo</option>
                        <option value="CREDIT_CARD">💳 Tarjeta Crédito</option>
                        <option value="DEBIT_CARD">💳 Tarjeta Débito</option>
                        <option value="TRANSFER">🏦 Transferencia</option>
                        <option value="PAYPAL">💙 PayPal</option>
                        <option value="OTHER">⚙️ Otro</option>
                    </select>
                </div>
                <div>
                    <label class="form-label">Referencia (opcional)</label>
                    <input type="text" name="gateway_ref" class="form-control" placeholder="Número de transacción, autorización, etc.">
                </div>
                <div>
                    <label class="form-label">Notas (opcional)</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Observaciones para la factura"></textarea>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px;">
                    <button type="button" class="btn btn--outline" data-modal-close>Cancelar</button>
                    <button type="submit" class="btn btn--primary">Generar Factura</button>
                </div>
            </form>
        `;

        const modal = modals.open({
            title: 'Generar Factura',
            content: html,
            size: 'md',
            onClose: () => {}
        });

        document.getElementById('invoiceForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Generando...';

            const formData = new FormData(form);
            const body = {
                appointment_id: citaId,
                payment_method: formData.get('payment_method'),
                gateway_ref: formData.get('gateway_ref') || null,
                notes: formData.get('notes') || null
            };

            try {
                const res = await api.post('/billing/invoices/from-appointment', body);
                if (res.success && res.data) {
                    if (alerts) alerts.success(res.data.already_exists ? 'Factura ya existía. Mostrando detalles.' : 'Factura generada exitosamente.');
                    modals.close(modal);
                    await mostrarFactura(res.data);
                } else {
                    if (alerts) alerts.error('Error al generar la factura.');
                }
            } catch (err) {
                if (alerts) alerts.error(err.message || 'Error al generar la factura.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Generar Factura';
            }
        });
    }

    async function mostrarFactura(invoice) {
        const formatMoney = (cents) => {
            return new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', minimumFractionDigits: 0 }).format(cents / 100);
        };

        const itemsHtml = (invoice.items || []).map(item => `
            <tr>
                <td>${escapeHtml(item.reference_code || '')}</td>
                <td>${escapeHtml(item.description || '')}</td>
                <td style="text-align:right;">${item.quantity || 1}</td>
                <td style="text-align:right;">${formatMoney(item.unit_price_cents || 0)}</td>
                <td style="text-align:right;">${formatMoney(item.discount_amount_cents || 0)}</td>
                <td style="text-align:right;">${(item.tax_rate || 0) * 100}%</td>
                <td style="text-align:right;">${formatMoney(item.tax_amount_cents || 0)}</td>
                <td style="text-align:right;font-weight:600;">${formatMoney(item.line_total_cents || 0)}</td>
            </tr>
        `).join('') || '<tr><td colspan="8" class="text-center text-muted">Sin ítems</td></tr>';

        const html = `
            <div style="max-height:70vh;overflow-y:auto;">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid var(--border-color);">
                    <div>
                        <h4 style="margin:0;">Factura #${escapeHtml(invoice.invoice_number || invoice.invoice_id)}</h4>
                        <p class="text-muted" style="margin:4px 0 0;">${escapeHtml(invoice.status)} • ${new Date(invoice.created_at).toLocaleString('es-CO')}</p>
                    </div>
                    <span class="badge badge--${invoice.status === 'PAID' ? 'success' : invoice.status === 'PENDING' ? 'info' : 'warning'}">${escapeHtml(invoice.status)}</span>
                </div>
                <div style="margin-bottom:16px;font-size:0.9rem;">
                    <div><strong>Método de pago:</strong> ${escapeHtml(invoice.payment_method)}</div>
                    ${invoice.gateway_ref ? `<div><strong>Referencia:</strong> ${escapeHtml(invoice.gateway_ref)}</div>` : ''}
                    ${invoice.notes ? `<div><strong>Notas:</strong> ${escapeHtml(invoice.notes)}</div>` : ''}
                </div>
                <table class="table" style="font-size:0.85rem;">
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Descripción</th>
                            <th style="text-align:right;">Cant.</th>
                            <th style="text-align:right;">Precio</th>
                            <th style="text-align:right;">Desc.</th>
                            <th style="text-align:right;">IVA</th>
                            <th style="text-align:right;">IVA $</th>
                            <th style="text-align:right;">Total</th>
                        </tr>
                    </thead>
                    <tbody>${itemsHtml}</tbody>
                </table>
                <div style="display:flex;justify-content:flex-end;margin-top:16px;padding-top:16px;border-top:2px solid var(--border-color);font-size:1.1rem;">
                    <div>
                        <div><strong>Subtotal:</strong> <span style="float:right;">${formatMoney(invoice.subtotal_cents)}</span></div>
                        <div><strong>IVA (${(invoice.tax_rate || 0) * 100}%):</strong> <span style="float:right;">${formatMoney(invoice.tax_amount_cents)}</span></div>
                        <div style="font-size:1.2rem;font-weight:700;margin-top:8px;"><strong>TOTAL:</strong> <span style="float:right;">${formatMoney(invoice.total_amount_cents)}</span></div>
                    </div>
                </div>
            </div>
        `;

        modals.open({
            title: 'Detalle de Factura',
            content: html,
            size: 'lg',
            onClose: () => {}
        });
    }

    // ============================================================
// FOCUS TRAP UTILITY (Accesibilidad)
// ============================================================
function trapFocus(element) {
    const focusableElements = element.querySelectorAll(
        'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])'
    );
    const firstElement = focusableElements[0];
    const lastElement = focusableElements[focusableElements.length - 1];

    function handleTab(e) {
        if (e.key !== 'Tab') return;
        if (e.shiftKey) {
            if (document.activeElement === firstElement) {
                e.preventDefault();
                lastElement.focus();
            }
        } else {
            if (document.activeElement === lastElement) {
                e.preventDefault();
                firstElement.focus();
            }
        }
    }
    element.addEventListener('keydown', handleTab);
    return () => element.removeEventListener('keydown', handleTab);
}

// ============================================================
// LIGHTBOX GLOBAL
// ============================================================
let lightboxState = {
    items: [],
    currentIndex: 0,
    isOpen: false
};

function openLightbox(items, startIndex = 0) {
    lightboxState.items = items;
    lightboxState.currentIndex = startIndex;
    lightboxState.isOpen = true;

    const lightbox = document.createElement('div');
    lightbox.className = 'lightbox';
    lightbox.id = 'lightbox';
    lightbox.setAttribute('role', 'dialog');
    lightbox.setAttribute('aria-modal', 'true');
    lightbox.setAttribute('aria-label', 'Visor de imágenes');
    lightbox.innerHTML = `
        <button class="lightbox__close" aria-label="Cerrar visor" title="Cerrar (Esc)">×</button>
        <button class="lightbox__nav lightbox__nav--prev" aria-label="Anterior" title="Anterior (←)">‹</button>
        <div class="lightbox__content"></div>
        <button class="lightbox__nav lightbox__nav--next" aria-label="Siguiente" title="Siguiente (→)">›</button>
        <div class="lightbox__counter" aria-live="polite"></div>
    `;
    document.body.appendChild(lightbox);
    document.body.style.overflow = 'hidden';

    const cleanupFocus = trapFocus(lightbox);
    lightbox.dataset.cleanupFocus = 'true';

    updateLightboxContent();

    lightbox.querySelector('.lightbox__close').addEventListener('click', closeLightbox);
    lightbox.querySelector('.lightbox__nav--prev').addEventListener('click', () => navigateLightbox(-1));
    lightbox.querySelector('.lightbox__nav--next').addEventListener('click', () => navigateLightbox(1));
    lightbox.addEventListener('click', (e) => { if (e.target === lightbox) closeLightbox(); });

    const handleKeydown = (e) => {
        if (e.key === 'Escape') closeLightbox();
        else if (e.key === 'ArrowLeft') navigateLightbox(-1);
        else if (e.key === 'ArrowRight') navigateLightbox(1);
    };
    lightbox.addEventListener('keydown', handleKeydown);
    lightbox.dataset.keydownHandler = 'true';

    // Focus first focusable element
    lightbox.querySelector('.lightbox__close').focus();
}

function updateLightboxContent() {
    const { items, currentIndex } = lightboxState;
    const content = document.querySelector('.lightbox__content');
    const counter = document.querySelector('.lightbox__counter');
    if (!content || !items.length) return;

    const item = items[currentIndex];
    const isVideo = item.type === 'video';

    content.innerHTML = isVideo
        ? `<video src="${item.url}" controls style="max-width:100%;max-height:85vh;border-radius:var(--radius-md);"></video>`
        : `<img src="${item.url}" alt="${escapeHtml(item.alt || '')}" style="max-width:100%;max-height:85vh;border-radius:var(--radius-md);">`;

    if (counter) {
        counter.textContent = `${currentIndex + 1} / ${items.length}`;
    }

    document.querySelector('.lightbox__nav--prev').style.display = currentIndex === 0 ? 'none' : 'flex';
    document.querySelector('.lightbox__nav--next').style.display = currentIndex === items.length - 1 ? 'none' : 'flex';
}

function navigateLightbox(direction) {
    const newIndex = lightboxState.currentIndex + direction;
    if (newIndex >= 0 && newIndex < lightboxState.items.length) {
        lightboxState.currentIndex = newIndex;
        updateLightboxContent();
    }
}

function closeLightbox() {
    const lightbox = document.getElementById('lightbox');
    if (!lightbox) return;

    if (lightbox.dataset.cleanupFocus) {
        // The trapFocus cleanup function would be called here if we stored it
        // For simplicity, we just remove the element
    }
    if (lightbox.dataset.keydownHandler) {
        // keydown handler removed with element
    }
    lightbox.remove();
    document.body.style.overflow = '';
    lightboxState.isOpen = false;
}

// ============================================================
// MEDIA UPLOAD HANDLER
// ============================================================
async function uploadMedia(file) {
    const formData = new FormData();
    formData.append('file', file);
    formData.append('context', 'clinical_history');

    try {
        const res = await api.post('/media/upload', formData, { isFormData: true });
        if (res.success && res.data) {
            return res.data; // { media_id, url, type }
        }
    } catch (e) {
        console.error('Upload failed:', e);
    }
    return null;
}

// ============================================================
// HISTORIAL CLÍNICO MEJORADO (FASE 5.3)
// ============================================================
async function abrirHistorialClinico(citaId) {
    if (!api) return;

    // Primero buscar historial existente
    let existingHistory = null;
    try {
        const res = await api.get('/clinical/history/appointment/' + citaId);
        if (res.success && res.data) {
            existingHistory = res.data;
        }
    } catch (e) {
        // No existe o error
    }

    // Parsear fotos existentes
    let existingFotos = [];
    if (existingHistory?.fotos_antes_despues) {
        try {
            existingFotos = typeof existingHistory.fotos_antes_despues === 'string'
                ? JSON.parse(existingHistory.fotos_antes_despues)
                : existingHistory.fotos_antes_despues;
        } catch (e) {
            existingFotos = [];
        }
    }

    const html = `
        <form id="clinicalForm" style="display:flex;flex-direction:column;gap:20px;">
            <input type="hidden" name="appointment_id" value="${citaId}">
            ${existingHistory ? `<input type="hidden" name="history_id" value="${existingHistory.clinical_history_id}">` : ''}

            <div>
                <label class="form-label" for="hallazgos">Hallazgos / Diagnóstico <span aria-hidden="true">*</span></label>
                <textarea name="hallazgos" id="hallazgos" class="form-control" rows="4" required placeholder="Describa los hallazgos clínicos, diagnóstico, observaciones físicas..." aria-required="true">${escapeHtml(existingHistory?.hallazgos || '')}</textarea>
            </div>

            <div>
                <label class="form-label" for="plan_tratamiento">Plan de Tratamiento <span aria-hidden="true">*</span></label>
                <textarea name="plan_tratamiento" id="plan_tratamiento" class="form-control" rows="4" required placeholder="Procedimientos recomendados, productos indicados, frecuencia, seguimiento..." aria-required="true">${escapeHtml(existingHistory?.plan_tratamiento || '')}</textarea>
            </div>

            <div>
                <label class="form-label" for="evolucion">Evolución / Observaciones</label>
                <textarea name="evolucion" id="evolucion" class="form-control" rows="3" placeholder="Evolución del paciente, cambios desde última visita, notas adicionales...">${escapeHtml(existingHistory?.evolucion || '')}</textarea>
            </div>

            <!-- GALERÍA DE MEDIOS -->
            <fieldset>
                <legend class="form-label">Fotos y Videos Antes/Después</legend>

                <div class="media-gallery" id="mediaGallery" role="list" aria-label="Galería de medios clínicos">
                    ${existingFotos.map((foto, idx) => `
                        <div class="media-gallery-item" role="listitem" data-idx="${idx}" data-media-id="${escapeHtml(foto.media_id || '')}" data-tipo="${escapeHtml(foto.tipo || 'ANTES')}">
                            ${foto.media_id ? `
                                <img src="/storage/media/images/${foto.media_id}.webp" alt="${escapeHtml(foto.tipo)} - ${escapeHtml(foto.descripcion || '')}" loading="lazy">
                            ` : `
                                <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:0.75rem;">${escapeHtml(foto.tipo || 'ANTES')}</div>
                            `}
                            <span class="media-gallery-badge media-gallery-badge--${(foto.tipo || 'ANTES').toLowerCase()}">${escapeHtml(foto.tipo || 'ANTES')}</span>
                            <button type="button" class="media-gallery-remove" aria-label="Eliminar ${escapeHtml(foto.tipo || 'ANTES')}" title="Eliminar">×</button>
                        </div>
                    `).join('')}
                </div>

                <div class="media-upload-row">
                    <button type="button" class="btn btn--outline" id="btnAddMediaCamera" aria-label="Tomar foto con cámara">
                        <svg class="icon" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"/><circle cx="12" cy="12" r="4"/></svg>
                        <span>Cámara</span>
                    </button>
                    <button type="button" class="btn btn--outline" id="btnAddMediaGallery" aria-label="Seleccionar de galería">
                        <svg class="icon" aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        <span>Galería</span>
                    </button>
                    <input type="file" id="mediaInputCamera" name="media_nuevas" accept="image/*,video/*" capture="environment" multiple style="display:none;" aria-label="Archivos de cámara">
                    <input type="file" id="mediaInputGallery" name="media_nuevas" accept="image/*,video/*" multiple style="display:none;" aria-label="Archivos de galería">
                    <select id="mediaTipoSelect" class="form-control" style="width:auto;min-width:140px;" aria-label="Tipo de medio">
                        <option value="ANTES">📸 ANTES</option>
                        <option value="DESPUES">✨ DESPUÉS</option>
                    </select>
                </div>

                <p class="form-hint">Máx. 10 archivos. Fotos: JPG, PNG, WebP. Videos: MP4, WebM (máx. 50MB cada uno).</p>
            </fieldset>

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px;">
                <button type="button" class="btn btn--outline" data-modal-close>Cancelar</button>
                <button type="submit" class="btn btn--primary">${existingHistory ? 'Actualizar' : 'Guardar'}</button>
            </div>
        </form>
    `;

    const modal = modals.open({
        title: existingHistory ? 'Editar Historial Clínico' : 'Nuevo Historial Clínico',
        content: html,
        size: 'lg',
        fullscreenMobile: true,
        onClose: () => {}
    });

    const modalEl = document.getElementById(modal);
    if (modalEl) {
        modalEl.classList.add('modal--fullscreen-mobile');
        modalEl.querySelector('.modal__content').classList.add('modal--fullscreen-mobile');
    }

    // Focus trap para accesibilidad
    const cleanupFocus = trapFocus(modalEl?.querySelector('.modal__content') || document.body);

    // Referencias a elementos
    const gallery = document.getElementById('mediaGallery');
    const mediaInputCamera = document.getElementById('mediaInputCamera');
    const mediaInputGallery = document.getElementById('mediaInputGallery');
    const btnAddMediaCamera = document.getElementById('btnAddMediaCamera');
    const btnAddMediaGallery = document.getElementById('btnAddMediaGallery');
    const mediaTipoSelect = document.getElementById('mediaTipoSelect');

    // Agregar medios desde input
    function handleMediaFiles(files, tipo) {
        Array.from(files).forEach(file => {
            if (!file.type.startsWith('image/') && !file.type.startsWith('video/')) return;
            if (file.size > 50 * 1024 * 1024) {
                alerts?.warning(`"${file.name}" excede 50MB.`);
                return;
            }

            const reader = new FileReader();
            reader.onload = (ev) => {
                const idx = gallery.children.length;
                const div = document.createElement('div');
                div.className = 'media-gallery-item new-media';
                div.dataset.idx = idx;
                div.dataset.tipo = tipo;
                div.dataset.file = ''; // Marcador para archivos nuevos
                div.setAttribute('role', 'listitem');

                const isVideo = file.type.startsWith('video/');
                div.innerHTML = isVideo
                    ? `<video src="${ev.target.result}" muted playsinline style="width:100%;height:100%;object-fit:cover;"></video>`
                    : `<img src="${ev.target.result}" alt="${escapeHtml(tipo)}" style="width:100%;height:100%;object-fit:cover;">`;
                div.innerHTML += `
                    <span class="media-gallery-badge media-gallery-badge--${tipo.toLowerCase()}">${escapeHtml(tipo)}</span>
                    <button type="button" class="media-gallery-remove" aria-label="Eliminar ${escapeHtml(tipo)}" title="Eliminar">×</button>
                `;
                gallery.appendChild(div);

                // Guardar referencia al archivo para upload posterior
                div._file = file;
                div._tipo = tipo;
            };
            reader.readAsDataURL(file);
        });
    }

    btnAddMediaCamera?.addEventListener('click', () => mediaInputCamera.click());
    btnAddMediaGallery?.addEventListener('click', () => mediaInputGallery.click());

    mediaInputCamera?.addEventListener('change', (e) => {
        handleMediaFiles(e.target.files, mediaTipoSelect.value);
        e.target.value = '';
    });

    mediaInputGallery?.addEventListener('change', (e) => {
        handleMediaFiles(e.target.files, mediaTipoSelect.value);
        e.target.value = '';
    });

    // Cambiar tipo en items existentes
    gallery?.addEventListener('click', (e) => {
        const badge = e.target.closest('.media-gallery-badge');
        if (badge) {
            const item = badge.closest('.media-gallery-item');
            const currentTipo = item.dataset.tipo;
            const newTipo = currentTipo === 'ANTES' ? 'DESPUES' : 'ANTES';
            item.dataset.tipo = newTipo;
            badge.className = `media-gallery-badge media-gallery-badge--${newTipo.toLowerCase()}`;
            badge.textContent = newTipo;
        }

        // Eliminar item
        if (e.target.classList.contains('media-gallery-remove')) {
            e.target.closest('.media-gallery-item').remove();
        }

        // Abrir lightbox al click en imagen/video
        const item = e.target.closest('.media-gallery-item');
        if (item && !e.target.classList.contains('media-gallery-remove') && !e.target.classList.contains('media-gallery-badge')) {
            openLightboxFromGallery(item);
        }
    });

    function openLightboxFromGallery(clickedItem) {
        const items = Array.from(gallery.querySelectorAll('.media-gallery-item')).map((el, idx) => {
            const tipo = el.dataset.tipo;
            const isVideo = el.querySelector('video') !== null;
            const mediaEl = el.querySelector('img, video');
            return {
                url: mediaEl?.src || '',
                type: isVideo ? 'video' : 'image',
                alt: `${tipo} - ${el.dataset.descripcion || ''}`,
                mediaId: el.dataset.mediaId,
                originalIndex: idx
            };
        });
        const startIndex = items.findIndex(i => i.originalIndex === parseInt(clickedItem.dataset.idx, 10));
        openLightbox(items, Math.max(0, startIndex));
    }

    // Submit form
    document.getElementById('clinicalForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const form = e.target;
        const submitBtn = form.querySelector('button[type="submit"]');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Guardando...';

        const formData = new FormData(form);

        // Subir archivos nuevos primero
        const newMediaItems = Array.from(gallery.querySelectorAll('.media-gallery-item.new-media'));
        const uploadedMedia = [];

        for (const item of newMediaItems) {
            if (item._file) {
                const result = await uploadMedia(item._file);
                if (result) {
                    uploadedMedia.push({
                        media_id: result.media_id,
                        tipo: item._tipo,
                        descripcion: '',
                        fecha: new Date().toISOString().split('T')[0]
                    });
                }
            }
        }

        // Preparar fotos_antes_despues finales
        const allItems = Array.from(gallery.querySelectorAll('.media-gallery-item'));
        const fotosData = [];

        for (const item of allItems) {
            if (item.classList.contains('new-media')) {
                // Ya subidos arriba
                const uploaded = uploadedMedia.find(u => u.tipo === item._tipo && !u._used);
                if (uploaded) {
                    uploaded._used = true;
                    fotosData.push(uploaded);
                }
            } else {
                // Existentes - mantener media_id
                fotosData.push({
                    media_id: item.dataset.mediaId,
                    tipo: item.dataset.tipo,
                    descripcion: '',
                    fecha: new Date().toISOString().split('T')[0]
                });
            }
        }

        const body = {
            appointment_id: citaId,
            hallazgos: formData.get('hallazgos'),
            plan_tratamiento: formData.get('plan_tratamiento'),
            evolucion: formData.get('evolucion') || '',
            fotos_antes_despues: fotosData
        };

        if (existingHistory) {
            body.history_id = existingHistory.clinical_history_id;
        }

        try {
            const endpoint = existingHistory ? '/clinical/history/' + existingHistory.clinical_history_id : '/clinical/history';
            const method = existingHistory ? 'put' : 'post';
            const res = await api[method](endpoint, body);
            if (res.success) {
                if (alerts) alerts.success(existingHistory ? 'Historial clínico actualizado.' : 'Historial clínico guardado.');
                modals.close(modal);
                cleanupFocus();
            } else {
                if (alerts) alerts.error('Error al guardar el historial clínico.');
            }
        } catch (err) {
            if (alerts) alerts.error(err.message || 'Error al guardar el historial clínico.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = existingHistory ? 'Actualizar' : 'Guardar';
        }
    });
}

    // --- Agregar Servicio Durante Cita ---
    async function agregarServicio(citaId) {
        if (!api || !modals) return;

        // Obtener servicios disponibles
        let servicios = [];
        try {
            const res = await api.get('/catalog/services');
            if (res.success && res.data) servicios = res.data;
        } catch (e) {}

        const html = `
            <form id="addServiceForm" style="display:flex;flex-direction:column;gap:16px;">
                <input type="hidden" name="appointment_id" value="${citaId}">

                <div>
                    <label class="form-label">Servicio *</label>
                    <select name="service_id" class="form-control" required>
                        <option value="">Seleccionar servicio...</option>
                        ${servicios.map(s => `<option value="${s.service_id}">${escapeHtml(s.name)} - ${new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',minimumFractionDigits:0}).format((s.base_price_cents||0)/100)}</option>`).join('')}
                    </select>
                </div>

                <div>
                    <label class="form-label">Especialista *</label>
                    <select name="professional_profile_id" class="form-control" required>
                        <option value="">Seleccionar especialista...</option>
                    </select>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div>
                        <label class="form-label">Precio Acordado (COP) *</label>
                        <input type="number" name="agreed_price_cents" class="form-control" required min="0" step="100" placeholder="0">
                    </div>
                    <div>
                        <label class="form-label">Duración (min) *</label>
                        <input type="number" name="duration_minutes" class="form-control" required min="1" placeholder="30">
                    </div>
                </div>

                <div>
                    <label class="form-label">Notas</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Observaciones del servicio extra"></textarea>
                </div>

                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px;">
                    <button type="button" class="btn btn--outline" data-modal-close>Cancelar</button>
                    <button type="submit" class="btn btn--primary">Agregar Servicio</button>
                </div>
            </form>
        `;

        const modal = modals.open({
            title: 'Agregar Servicio Durante Cita',
            content: html,
            size: 'md',
            onClose: () => {}
        });

        // Cargar especialistas al cambiar servicio
        document.querySelector('select[name="service_id"]').addEventListener('change', async (e) => {
            const serviceId = e.target.value;
            const profSelect = document.querySelector('select[name="professional_profile_id"]');
            profSelect.innerHTML = '<option value="">Cargando...</option>';
            if (!serviceId) {
                profSelect.innerHTML = '<option value="">Seleccionar especialista...</option>';
                return;
            }
            try {
                const res = await api.get('/catalog/services/' + serviceId + '/professionals');
                if (res.success && res.data) {
                    profSelect.innerHTML = '<option value="">Seleccionar especialista...</option>' +
                        res.data.map(p => `<option value="${p.professional_profile_id}">${escapeHtml(p.full_name)} (${escapeHtml(p.specialty || 'General')})</option>`).join('');
                }
            } catch (err) {
                profSelect.innerHTML = '<option value="">Error al cargar</option>';
            }
        });

        document.getElementById('addServiceForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Agregando...';

            const formData = new FormData(form);
            const body = {
                appointment_id: citaId,
                service_id: parseInt(formData.get('service_id'), 10),
                professional_profile_id: parseInt(formData.get('professional_profile_id'), 10),
                agreed_price_cents: parseInt(formData.get('agreed_price_cents'), 10),
                duration_minutes: parseInt(formData.get('duration_minutes'), 10),
                notes: formData.get('notes') || ''
            };

            try {
                const res = await api.post('/booking/appointments/' + citaId + '/services', body);
                if (res.success) {
                    if (alerts) alerts.success('Servicio agregado a la cita.');
                    modals.close(modal);
                    await cargarCitasPorFecha();
                } else {
                    if (alerts) alerts.error('Error al agregar el servicio.');
                }
            } catch (err) {
                if (alerts) alerts.error(err.message || 'Error al agregar el servicio.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Agregar Servicio';
            }
        });
    }

    // --- Agregar Producto Durante Cita ---
    async function agregarProducto(citaId) {
        if (!api || !modals) return;

        // Obtener productos disponibles
        let productos = [];
        try {
            const res = await api.get('/catalog/products');
            if (res.success && res.data) productos = res.data;
        } catch (e) {}

        const html = `
            <form id="addProductForm" style="display:flex;flex-direction:column;gap:16px;">
                <input type="hidden" name="appointment_id" value="${citaId}">

                <div>
                    <label class="form-label">Producto *</label>
                    <select name="product_id" class="form-control" required>
                        <option value="">Seleccionar producto...</option>
                        ${productos.map(p => `<option value="${p.product_id}">${escapeHtml(p.name)} - ${new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',minimumFractionDigits:0}).format((p.sale_price_cents||0)/100)} (Stock: ${p.stock_quantity || 0})</option>`).join('')}
                    </select>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div>
                        <label class="form-label">Cantidad *</label>
                        <input type="number" name="quantity" class="form-control" required min="1" value="1">
                    </div>
                    <div>
                        <label class="form-label">Precio Unitario (COP) *</label>
                        <input type="number" name="unit_price_cents" class="form-control" required min="0" step="100" placeholder="0">
                    </div>
                </div>

                <div>
                    <label class="form-label">Notas</label>
                    <textarea name="notes" class="form-control" rows="2" placeholder="Observaciones del producto"></textarea>
                </div>

                <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px;">
                    <button type="button" class="btn btn--outline" data-modal-close>Cancelar</button>
                    <button type="submit" class="btn btn--primary">Agregar Producto</button>
                </div>
            </form>
        `;

        const modal = modals.open({
            title: 'Agregar Producto Durante Cita',
            content: html,
            size: 'md',
            onClose: () => {}
        });

        // Auto-llenar precio al seleccionar producto
        document.querySelector('select[name="product_id"]').addEventListener('change', (e) => {
            const option = e.target.selectedOptions[0];
            if (option && option.dataset.price) {
                document.querySelector('input[name="unit_price_cents"]').value = option.dataset.price;
            }
        });

        document.getElementById('addProductForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const form = e.target;
            const submitBtn = form.querySelector('button[type="submit"]');
            submitBtn.disabled = true;
            submitBtn.textContent = 'Agregando...';

            const formData = new FormData(form);
            const body = {
                appointment_id: citaId,
                product_id: parseInt(formData.get('product_id'), 10),
                quantity: parseFloat(formData.get('quantity')),
                unit_price_cents: parseInt(formData.get('unit_price_cents'), 10),
                notes: formData.get('notes') || ''
            };

            try {
                const res = await api.post('/booking/appointments/' + citaId + '/products', body);
                if (res.success) {
                    if (alerts) alerts.success('Producto agregado a la cita.');
                    modals.close(modal);
                    await cargarCitasPorFecha();
                } else {
                    if (alerts) alerts.error('Error al agregar el producto.');
                }
            } catch (err) {
                if (alerts) alerts.error(err.message || 'Error al agregar el producto.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Agregar Producto';
            }
        });
    }

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // ============================================================
// FASE 5.5 - MODAL BUSCADOR DE SERVICIOS (AUTOCOMPLETAR)
// ============================================================
let serviceSearchDebounceTimer = null;
const SERVICE_SEARCH_DEBOUNCE_MS = 300;

async function abrirBuscadorServicios(citaId) {
    if (!api || !modals) return;

    const html = `
        <form id="serviceSearchForm" style="display:flex;flex-direction:column;gap:16px;">
            <input type="hidden" name="appointment_id" value="${citaId}">

            <div>
                <label class="form-label" for="serviceSearchInput">Buscar Servicio</label>
                <div class="search-input-wrapper" style="position:relative;">
                    <svg class="search-icon" aria-hidden="true" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:20px;height:20px;color:var(--text-muted);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                    <input type="search" id="serviceSearchInput" name="service_query" class="form-control" placeholder="Escriba para buscar servicios..." autocomplete="off" aria-autocomplete="list" aria-controls="serviceResults" style="padding-left:44px;" required>
                </div>
                <p class="form-hint">Mínimo 2 caracteres. Resultados: servicios activos.</p>
            </div>

            <div id="serviceResults" class="search-results" role="listbox" aria-label="Resultados de búsqueda de servicios" style="max-height:300px;overflow-y:auto;border:1px solid var(--border-color);border-radius:var(--radius-md);display:none;">
                <div class="search-results-empty" style="padding:24px;text-align:center;color:var(--text-muted);">Escriba para buscar servicios...</div>
            </div>

            <div id="serviceSelected" style="display:none;padding:16px;background:var(--bg-tertiary);border-radius:var(--radius-md);border:1px solid var(--border-color);">
                <h4 style="margin:0 0 12px 0;font-size:0.9rem;">Servicio Seleccionado</h4>
                <div id="serviceSelectedDetails" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:12px;"></div>
                <div style="display:flex;gap:8px;justify-content:flex-end;">
                    <button type="button" class="btn btn--outline btn--sm" id="btnChangeService">Cambiar</button>
                    <button type="button" class="btn btn--primary btn--sm" id="btnConfirmService">Confirmar y Agregar</button>
                </div>
            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px;">
                <button type="button" class="btn btn--outline" data-modal-close>Cancelar</button>
            </div>
        </form>
    `;

    const modal = modals.open({
        title: 'Agregar Servicio a Cita',
        content: html,
        size: 'lg',
        fullscreenMobile: true,
        onClose: () => {}
    });

    const modalEl = document.getElementById(modal);
    if (modalEl) {
        modalEl.classList.add('modal--fullscreen-mobile');
    }

    const cleanupFocus = trapFocus(modalEl?.querySelector('.modal__content') || document.body);

    const searchInput = document.getElementById('serviceSearchInput');
    const resultsContainer = document.getElementById('serviceResults');
    const selectedContainer = document.getElementById('serviceSelected');
    const selectedDetails = document.getElementById('serviceSelectedDetails');
    const btnChangeService = document.getElementById('btnChangeService');
    const btnConfirmService = document.getElementById('btnConfirmService');

    let selectedService = null;

    // Debounced search
    searchInput?.addEventListener('input', (e) => {
        clearTimeout(serviceSearchDebounceTimer);
        const query = e.target.value.trim();

        if (query.length < 2) {
            resultsContainer.style.display = 'none';
            resultsContainer.innerHTML = '<div class="search-results-empty" style="padding:24px;text-align:center;color:var(--text-muted);">Escriba al menos 2 caracteres...</div>';
            return;
        }

        resultsContainer.style.display = 'block';
        resultsContainer.innerHTML = '<div class="search-results-loading" style="padding:24px;text-align:center;color:var(--text-muted);">Buscando...</div>';

        serviceSearchDebounceTimer = setTimeout(async () => {
            try {
                const res = await api.get(`/catalog/services?q=${encodeURIComponent(query)}&active=1`);
                if (res.success && res.data && res.data.length > 0) {
                    resultsContainer.innerHTML = res.data.map(service => `
                        <button type="button" class="search-result-item" role="option" data-service='${escapeHtml(JSON.stringify(service))}' style="display:flex;justify-content:space-between;align-items:center;padding:14px 16px;border-bottom:1px solid var(--border-color);background:transparent;border:none;width:100%;text-align:left;cursor:pointer;min-height:48px;transition:background 0.15s;">
                            <div>
                                <div style="font-weight:500;color:var(--text-primary);">${escapeHtml(service.name)}</div>
                                <div style="font-size:0.8rem;color:var(--text-muted);">${escapeHtml(service.category_name || 'Sin categoría')}</div>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-weight:600;color:var(--primary);">${new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',minimumFractionDigits:0}).format((service.price_cents||0)/100)}</div>
                                <div style="font-size:0.7rem;color:var(--text-muted);">${service.duration_min || 0} min</div>
                            </div>
                        </button>
                    `).join('');
                } else {
                    resultsContainer.innerHTML = '<div class="search-results-empty" style="padding:24px;text-align:center;color:var(--text-muted);">No se encontraron servicios.</div>';
                }
            } catch (err) {
                resultsContainer.innerHTML = '<div class="search-results-empty" style="padding:24px;text-align:center;color:var(--error);">Error al buscar servicios.</div>';
            }
        }, SERVICE_SEARCH_DEBOUNCE_MS);
    });

    // Delegación de click en resultados
    resultsContainer?.addEventListener('click', (e) => {
        const item = e.target.closest('.search-result-item');
        if (!item) return;

        selectedService = JSON.parse(item.dataset.service);
        searchInput.value = selectedService.name;
        resultsContainer.style.display = 'none';
        selectedContainer.style.display = 'block';

        selectedDetails.innerHTML = `
            <div>
                <div style="font-weight:500;">${escapeHtml(selectedService.name)}</div>
                <div style="font-size:0.8rem;color:var(--text-muted);">${escapeHtml(selectedService.category_name || 'Sin categoría')} · ${selectedService.duration_min || 0} min</div>
            </div>
            <div style="font-weight:600;color:var(--primary);font-size:1.1rem;">${new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',minimumFractionDigits:0}).format((selectedService.price_cents||0)/100)}</div>
        `;
    });

    // Cambiar servicio
    btnChangeService?.addEventListener('click', () => {
        selectedService = null;
        searchInput.value = '';
        selectedContainer.style.display = 'none';
        resultsContainer.style.display = 'none';
        searchInput.focus();
    });

    // Confirmar y agregar servicio
    btnConfirmService?.addEventListener('click', async () => {
        if (!selectedService) return;

        btnConfirmService.disabled = true;
        btnConfirmService.textContent = 'Agregando...';

        try {
            const res = await api.post('/booking/appointments/' + citaId + '/services', {
                appointment_id: citaId,
                service_id: selectedService.service_id,
                unit_price_cents: selectedService.price_cents || 0,
                notes: ''
            });

            if (res.success) {
                if (alerts) alerts.success('Servicio agregado a la cita.');
                modals.close(modal);
                await cargarCitasPorFecha();
            } else {
                if (alerts) alerts.error('Error al agregar el servicio.');
            }
        } catch (err) {
            if (alerts) alerts.error(err.message || 'Error al agregar el servicio.');
        } finally {
            btnConfirmService.disabled = false;
            btnConfirmService.textContent = 'Confirmar y Agregar';
        }
    });

    // Focus inicial
    setTimeout(() => searchInput?.focus(), 100);
}

// ============================================================
// FASE 5.6 - MODAL BUSCADOR DE PRODUCTOS (CON STOCK)
// ============================================================
let productSearchDebounceTimer = null;
const PRODUCT_SEARCH_DEBOUNCE_MS = 300;

async function abrirBuscadorProductos(citaId) {
    if (!api || !modals) return;

    const html = `
        <form id="productSearchForm" style="display:flex;flex-direction:column;gap:16px;">
            <input type="hidden" name="appointment_id" value="${citaId}">

            <div>
                <label class="form-label" for="productSearchInput">Buscar Producto</label>
                <div class="search-input-wrapper" style="position:relative;">
                    <svg class="search-icon" aria-hidden="true" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:20px;height:20px;color:var(--text-muted);" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                    <input type="search" id="productSearchInput" name="product_query" class="form-control" placeholder="Escriba para buscar productos..." autocomplete="off" aria-autocomplete="list" aria-controls="productResults" style="padding-left:44px;" required>
                </div>
                <p class="form-hint">Mínimo 2 caracteres. Resultados: productos activos con stock > 0.</p>
            </div>

            <div id="productResults" class="search-results" role="listbox" aria-label="Resultados de búsqueda de productos" style="max-height:300px;overflow-y:auto;border:1px solid var(--border-color);border-radius:var(--radius-md);display:none;">
                <div class="search-results-empty" style="padding:24px;text-align:center;color:var(--text-muted);">Escriba para buscar productos...</div>
            </div>

            <div id="productSelected" style="display:none;padding:16px;background:var(--bg-tertiary);border-radius:var(--radius-md);border:1px solid var(--border-color);">
                <h4 style="margin:0 0 12px 0;font-size:0.9rem;">Producto Seleccionado</h4>
                <div id="productSelectedDetails" style="margin-bottom:12px;"></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;">
                    <div>
                        <label class="form-label" for="productQuantity">Cantidad *</label>
                        <input type="number" id="productQuantity" name="quantity" class="form-control" required min="1" value="1" style="min-height:44px;">
                    </div>
                    <div>
                        <label class="form-label" for="productUnitPrice">Precio Unitario (COP) *</label>
                        <input type="number" id="productUnitPrice" name="unit_price_cents" class="form-control" required min="0" step="100" placeholder="0" style="min-height:44px;">
                    </div>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;">
                    <button type="button" class="btn btn--outline btn--sm" id="btnChangeProduct">Cambiar</button>
                    <button type="button" class="btn btn--primary btn--sm" id="btnConfirmProduct">Confirmar y Agregar</button>
                </div>
            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px;">
                <button type="button" class="btn btn--outline" data-modal-close>Cancelar</button>
            </div>
        </form>
    `;

    const modal = modals.open({
        title: 'Agregar Producto a Cita',
        content: html,
        size: 'lg',
        fullscreenMobile: true,
        onClose: () => {}
    });

    const modalEl = document.getElementById(modal);
    if (modalEl) {
        modalEl.classList.add('modal--fullscreen-mobile');
    }

    const cleanupFocus = trapFocus(modalEl?.querySelector('.modal__content') || document.body);

    const searchInput = document.getElementById('productSearchInput');
    const resultsContainer = document.getElementById('productResults');
    const selectedContainer = document.getElementById('productSelected');
    const selectedDetails = document.getElementById('productSelectedDetails');
    const quantityInput = document.getElementById('productQuantity');
    const unitPriceInput = document.getElementById('productUnitPrice');
    const btnChangeProduct = document.getElementById('btnChangeProduct');
    const btnConfirmProduct = document.getElementById('btnConfirmProduct');

    let selectedProduct = null;

    // Debounced search
    searchInput?.addEventListener('input', (e) => {
        clearTimeout(productSearchDebounceTimer);
        const query = e.target.value.trim();

        if (query.length < 2) {
            resultsContainer.style.display = 'none';
            resultsContainer.innerHTML = '<div class="search-results-empty" style="padding:24px;text-align:center;color:var(--text-muted);">Escriba al menos 2 caracteres...</div>';
            return;
        }

        resultsContainer.style.display = 'block';
        resultsContainer.innerHTML = '<div class="search-results-loading" style="padding:24px;text-align:center;color:var(--text-muted);">Buscando...</div>';

        productSearchDebounceTimer = setTimeout(async () => {
            try {
                const res = await api.get(`/catalog/products?q=${encodeURIComponent(query)}&active=1&stock_gt=0`);
                if (res.success && res.data && res.data.length > 0) {
                    resultsContainer.innerHTML = res.data.map(product => `
                        <button type="button" class="search-result-item" role="option" data-product='${escapeHtml(JSON.stringify(product))}' style="display:flex;justify-content:space-between;align-items:center;padding:14px 16px;border-bottom:1px solid var(--border-color);background:transparent;border:none;width:100%;text-align:left;cursor:pointer;min-height:48px;transition:background 0.15s;">
                            <div>
                                <div style="font-weight:500;color:var(--text-primary);">${escapeHtml(product.name)}</div>
                                <div style="font-size:0.8rem;color:var(--text-muted);">${escapeHtml(product.category_name || 'Sin categoría')} · Stock: ${product.stock_quantity || 0}</div>
                            </div>
                            <div style="text-align:right;">
                                <div style="font-weight:600;color:var(--primary);">${new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',minimumFractionDigits:0}).format((product.sale_price_cents||0)/100)}</div>
                                <div style="font-size:0.7rem;color:var(--success);">${product.stock_quantity || 0} disponibles</div>
                            </div>
                        </button>
                    `).join('');
                } else {
                    resultsContainer.innerHTML = '<div class="search-results-empty" style="padding:24px;text-align:center;color:var(--text-muted);">No se encontraron productos con stock.</div>';
                }
            } catch (err) {
                resultsContainer.innerHTML = '<div class="search-results-empty" style="padding:24px;text-align:center;color:var(--error);">Error al buscar productos.</div>';
            }
        }, PRODUCT_SEARCH_DEBOUNCE_MS);
    });

    // Delegación de click en resultados
    resultsContainer?.addEventListener('click', (e) => {
        const item = e.target.closest('.search-result-item');
        if (!item) return;

        selectedProduct = JSON.parse(item.dataset.product);
        searchInput.value = selectedProduct.name;
        resultsContainer.style.display = 'none';
        selectedContainer.style.display = 'block';

        quantityInput.max = selectedProduct.stock_quantity || 999;
        quantityInput.value = 1;
        unitPriceInput.value = selectedProduct.sale_price_cents || 0;

        selectedDetails.innerHTML = `
            <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;">
                <div>
                    <div style="font-weight:500;">${escapeHtml(selectedProduct.name)}</div>
                    <div style="font-size:0.8rem;color:var(--text-muted);">${escapeHtml(selectedProduct.category_name || 'Sin categoría')}</div>
                </div>
                <div style="text-align:right;">
                    <div style="font-weight:600;color:var(--primary);font-size:1.1rem;">${new Intl.NumberFormat('es-CO',{style:'currency',currency:'COP',minimumFractionDigits:0}).format((selectedProduct.sale_price_cents||0)/100)}</div>
                    <div style="font-size:0.75rem;color:var(--success);">Stock: ${selectedProduct.stock_quantity || 0}</div>
                </div>
            </div>
        `;
    });

    // Cambiar producto
    btnChangeProduct?.addEventListener('click', () => {
        selectedProduct = null;
        searchInput.value = '';
        selectedContainer.style.display = 'none';
        resultsContainer.style.display = 'none';
        searchInput.focus();
    });

    // Confirmar y agregar producto
    btnConfirmProduct?.addEventListener('click', async () => {
        if (!selectedProduct) return;

        const quantity = parseInt(quantityInput.value, 10);
        const unitPrice = parseInt(unitPriceInput.value, 10);

        if (quantity < 1 || quantity > (selectedProduct.stock_quantity || 999)) {
            if (alerts) alerts.error(`Cantidad inválida. Stock disponible: ${selectedProduct.stock_quantity || 0}`);
            return;
        }
        if (unitPrice < 0) {
            if (alerts) alerts.error('Precio inválido.');
            return;
        }

        btnConfirmProduct.disabled = true;
        btnConfirmProduct.textContent = 'Agregando...';

        try {
            const res = await api.post('/booking/appointments/' + citaId + '/products', {
                appointment_id: citaId,
                product_id: selectedProduct.product_id,
                quantity: quantity,
                unit_price_cents: unitPrice,
                notes: ''
            });

            if (res.success) {
                if (alerts) alerts.success('Producto agregado a la cita.');
                modals.close(modal);
                await cargarCitasPorFecha();
            } else {
                if (alerts) alerts.error('Error al agregar el producto.');
            }
        } catch (err) {
            if (alerts) alerts.error(err.message || 'Error al agregar el producto.');
        } finally {
            btnConfirmProduct.disabled = false;
            btnConfirmProduct.textContent = 'Confirmar y Agregar';
        }
    });

    // Focus inicial
    setTimeout(() => searchInput?.focus(), 100);
}

// ============================================================
// ACTUALIZAR INDICADORES (FASE 5.8)
// ============================================================
function actualizarIndicadores() {
    if (!citas || !Array.isArray(citas)) {
        document.getElementById('totalHoy').textContent = '0';
        document.getElementById('enAtencion').textContent = '0';
        document.getElementById('completadas').textContent = '0';
        document.getElementById('noAsistieron').textContent = '0';
        return;
    }

    const total = citas.length;
    const enAtencion = citas.filter(c => c.status_code === 'IN_PROGRESS').length;
    const completadas = citas.filter(c => c.status_code === 'COMPLETED').length;
    const noAsistieron = citas.filter(c => c.status_code === 'NO_SHOW').length;

    document.getElementById('totalHoy').textContent = total;
    document.getElementById('enAtencion').textContent = enAtencion;
    document.getElementById('completadas').textContent = completadas;
    document.getElementById('noAsistieron').textContent = noAsistieron;

    // Actualizar badge en header si existe
    const enAtencionBadge = document.getElementById('enAtencionBadge');
    if (enAtencionBadge) {
        enAtencionBadge.textContent = enAtencion;
        enAtencionBadge.style.display = enAtencion > 0 ? 'inline-flex' : 'none';
    }
}

// ============================================================
// FASE 5.7 - MODAL SELECTOR MÉTODO DE PAGO MEJORADO
// ============================================================
async function abrirModalPago(citaId, montoTotal) {
    if (!modals) return null;

    const html = `
        <form id="paymentMethodForm" style="display:flex;flex-direction:column;gap:16px;">
            <input type="hidden" name="appointment_id" value="${citaId}">

            <div style="padding:16px;background:var(--bg-tertiary);border-radius:var(--radius-lg);border:1px solid var(--border-color);">
                <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
                    <span style="font-weight:600;font-size:1.1rem;">Total a Pagar</span>
                </div>
                <div style="font-size:2rem;font-weight:700;color:var(--primary);text-align:center;">
                    ${new Intl.NumberFormat('es-CO', {style:'currency',currency:'COP',minimumFractionDigits:0}).format(montoTotal / 100)}
                </div>
            </div>

            <legend class="form-label" style="margin-bottom:8px;">Seleccionar Método de Pago</legend>

            <div class="payment-method-selector" id="paymentOptions" role="radiogroup" aria-label="Métodos de pago">
                <label class="payment-method-option" data-method="CASH">
                    <input type="radio" name="payment_method" value="CASH" required aria-label="Efectivo">
                    <span class="payment-method-icon" aria-hidden="true">💵</span>
                    <div class="payment-method-info">
                        <div class="payment-method-label">Efectivo</div>
                        <div class="payment-method-desc">Pago en efectivo en caja</div>
                    </div>
                    <span class="payment-method-check" aria-hidden="true"></span>
                </label>

                <label class="payment-method-option" data-method="CARD">
                    <input type="radio" name="payment_method" value="CARD" aria-label="Tarjeta Crédito/Débito">
                    <span class="payment-method-icon" aria-hidden="true">💳</span>
                    <div class="payment-method-info">
                        <div class="payment-method-label">Tarjeta Crédito/Débito</div>
                        <div class="payment-method-desc">POS terminal - Terminal de pago</div>
                    </div>
                    <span class="payment-method-check" aria-hidden="true"></span>
                </label>

                <label class="payment-method-option" data-method="TRANSFER">
                    <input type="radio" name="payment_method" value="TRANSFER" aria-label="Transferencia Bancaria">
                    <span class="payment-method-icon" aria-hidden="true">🏦</span>
                    <div class="payment-method-info">
                        <div class="payment-method-label">Transferencia Bancaria</div>
                        <div class="payment-method-desc">Nequi, Daviplata, transferencia interbancaria</div>
                    </div>
                    <span class="payment-method-check" aria-hidden="true"></span>
                </label>

                <label class="payment-method-option payment-method-mixto" data-method="MIXTO">
                    <input type="radio" name="payment_method" value="MIXTO" aria-label="Pago Mixto">
                    <span class="payment-method-icon" aria-hidden="true">🔀</span>
                    <div class="payment-method-info">
                        <div class="payment-method-label">Pago Mixto</div>
                        <div class="payment-method-desc">Combinar múltiples métodos de pago</div>
                    </div>
                    <span class="payment-method-check" aria-hidden="true"></span>
                    <div class="mixto-details" id="mixtoDetails" style="display:none;">
                        <div class="mixto-row">
                            <div>
                                <label class="form-label" for="mixtoCash">Efectivo (COP)</label>
                                <input type="number" id="mixtoCash" name="mixto_cash" class="form-control" min="0" step="100" placeholder="0" style="min-height:44px;">
                            </div>
                            <div>
                                <label class="form-label" for="mixtoCard">Tarjeta (COP)</label>
                                <input type="number" id="mixtoCard" name="mixto_card" class="form-control" min="0" step="100" placeholder="0" style="min-height:44px;">
                            </div>
                        </div>
                        <div class="mixto-row">
                            <div>
                                <label class="form-label" for="mixtoTransfer">Transferencia (COP)</label>
                                <input type="number" id="mixtoTransfer" name="mixto_transfer" class="form-control" min="0" step="100" placeholder="0" style="min-height:44px;">
                            </div>
                            <div>
                                <label class="form-label" for="mixtoOther">Otro (COP)</label>
                                <input type="number" id="mixtoOther" name="mixto_other" class="form-control" min="0" step="100" placeholder="0" style="min-height:44px;">
                            </div>
                        </div>
                        <div style="margin-top:12px;padding:12px;background:var(--bg-input);border-radius:var(--radius-md);font-size:0.85rem;">
                            <div><strong>Total Mixto:</strong> <span id="mixtoTotal">0</span> COP</div>
                            <div><strong>Faltante:</strong> <span id="mixtoRemaining" style="color:var(--error);">${new Intl.NumberFormat('es-CO', {minimumFractionDigits:0}).format(montoTotal)}</span> COP</div>
                        </div>
                    </div>
                </label>
            </div>

            <div style="display:flex;gap:8px;justify-content:flex-end;margin-top:8px;">
                <button type="button" class="btn btn--outline" data-modal-close>Cancelar</button>
                <button type="submit" class="btn btn--primary" id="btnConfirmPayment">Confirmar y Generar Factura</button>
            </div>
        </form>
    `;

    const modal = modals.open({
        title: 'Método de Pago y Facturación',
        content: html,
        size: 'lg',
        fullscreenMobile: true,
        onClose: () => {}
    });

    const modalEl = document.getElementById(modal);
    if (modalEl) {
        modalEl.classList.add('modal--fullscreen-mobile');
    }

    const cleanupFocus = trapFocus(modalEl?.querySelector('.modal__content') || document.body);

    const form = document.getElementById('paymentMethodForm');
    const paymentOptions = document.getElementById('paymentOptions');
    const mixtoDetails = document.getElementById('mixtoDetails');
    const mixtoCash = document.getElementById('mixtoCash');
    const mixtoCard = document.getElementById('mixtoCard');
    const mixtoTransfer = document.getElementById('mixtoTransfer');
    const mixtoOther = document.getElementById('mixtoOther');
    const mixtoTotalEl = document.getElementById('mixtoTotal');
    const mixtoRemainingEl = document.getElementById('mixtoRemaining');
    const btnConfirmPayment = document.getElementById('btnConfirmPayment');

    let selectedMethod = null;

    // Radio button selection handling
    paymentOptions?.addEventListener('change', (e) => {
        const radio = e.target.closest('input[type="radio"]');
        if (!radio) return;

        selectedMethod = radio.value;

        // Update UI
        paymentOptions.querySelectorAll('.payment-method-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        radio.closest('.payment-method-option').classList.add('selected');

        // Show/hide mixto details
        if (selectedMethod === 'MIXTO') {
            mixtoDetails.style.display = 'block';
        } else {
            mixtoDetails.style.display = 'none';
        }
    });

    // Mixto amount calculation
    function updateMixtoTotals() {
        const cash = parseInt(mixtoCash?.value || '0', 10);
        const card = parseInt(mixtoCard?.value || '0', 10);
        const transfer = parseInt(mixtoTransfer?.value || '0', 10);
        const other = parseInt(mixtoOther?.value || '0', 10);
        const total = cash + card + transfer + other;
        const remaining = montoTotal - total;

        if (mixtoTotalEl) mixtoTotalEl.textContent = new Intl.NumberFormat('es-CO', {minimumFractionDigits:0}).format(total);
        if (mixtoRemainingEl) {
            mixtoRemainingEl.textContent = new Intl.NumberFormat('es-CO', {minimumFractionDigits:0}).format(Math.max(0, remaining));
            mixtoRemainingEl.style.color = remaining <= 0 ? 'var(--success)' : 'var(--error)';
        }

        btnConfirmPayment.disabled = remaining !== 0;
    }

    [mixtoCash, mixtoCard, mixtoTransfer, mixtoOther].forEach(input => {
        input?.addEventListener('input', updateMixtoTotals);
    });

    // Pre-select CASH by default
    const defaultRadio = paymentOptions?.querySelector('input[value="CASH"]');
    if (defaultRadio) {
        defaultRadio.checked = true;
        defaultRadio.closest('.payment-method-option').classList.add('selected');
        selectedMethod = 'CASH';
    }

    // Form submit
    form?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!selectedMethod) {
            alerts?.warning('Seleccione un método de pago');
            return;
        }

        if (selectedMethod === 'MIXTO') {
            const cash = parseInt(mixtoCash?.value || '0', 10);
            const card = parseInt(mixtoCard?.value || '0', 10);
            const transfer = parseInt(mixtoTransfer?.value || '0', 10);
            const other = parseInt(mixtoOther?.value || '0', 10);
            const total = cash + card + transfer + other;

            if (total !== montoTotal) {
                alerts?.error(`El total mixto (${new Intl.NumberFormat('es-CO', {minimumFractionDigits:0}).format(total)}) debe igualar el monto de la factura (${new Intl.NumberFormat('es-CO', {minimumFractionDigits:0}).format(montoTotal)})`);
                return;
            }
        }

        btnConfirmPayment.disabled = true;
        btnConfirmPayment.textContent = 'Generando Factura...';

        // Build payment method string
        let paymentMethod = selectedMethod;
        let gatewayRef = null;

        if (selectedMethod === 'MIXTO') {
            const parts = [];
            if (parseInt(mixtoCash?.value || '0', 10) > 0) parts.push(`EFECTIVO:${mixtoCash.value}`);
            if (parseInt(mixtoCard?.value || '0', 10) > 0) parts.push(`TARJETA:${mixtoCard.value}`);
            if (parseInt(mixtoTransfer?.value || '0', 10) > 0) parts.push(`TRANSFERENCIA:${mixtoTransfer.value}`);
            if (parseInt(mixtoOther?.value || '0', 10) > 0) parts.push(`OTRO:${mixtoOther.value}`);
            paymentMethod = 'MIXTO';
            gatewayRef = parts.join('|');
        }

        try {
            const res = await api.post('/billing/invoices/from-appointment', {
                appointment_id: citaId,
                payment_method: paymentMethod,
                gateway_ref: gatewayRef,
                notes: `Pago: ${paymentMethod}${gatewayRef ? ' - ' + gatewayRef : ''}`
            });

            if (res.success && res.data) {
                if (alerts) alerts.success(res.data.already_exists ? 'Factura ya existía. Mostrando detalles.' : 'Factura generada exitosamente.');
                modals.close(modal);
                cleanupFocus();
                await mostrarFactura(res.data);
                await cargarCitasPorFecha();
            } else {
                if (alerts) alerts.error('Error al generar la factura.');
            }
        } catch (err) {
            if (alerts) alerts.error(err.message || 'Error al generar la factura.');
        } finally {
            btnConfirmPayment.disabled = false;
            btnConfirmPayment.textContent = 'Confirmar y Generar Factura';
        }
    });

    // Focus inicial
    setTimeout(() => defaultRadio?.focus(), 100);

    return modal;
}

// Inicializar
actualizarFechaUI();
cargarCitasPorFecha();
startLiveUpdates();
});
JS;

require_once __DIR__ . '/../layouts/admin-layout.php';

