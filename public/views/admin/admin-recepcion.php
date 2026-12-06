<?php

/**
 * Control de Recepción - Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Monitoreo y transición de estados de citas del día (Check-in, En Curso, Completado).
 * Consume: /api/v1/booking/appointments/{id}/check-in
 *          /api/v1/booking/appointments/{id}/complete
 */

define('ADMIN_LAYOUT_LOADED', true);

$pageTitle = 'Control de Recepción';
$pageSubtitle = 'Monitoreo y actualización del estado de las citas del día de hoy.';
$activeModule = 'recepcion';

$extraCSS = <<<CSS
.recepcion-header {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
}
.fecha-badge {
    background-color: var(--color-info-light);
    color: var(--color-info);
    padding: 8px 16px;
    border-radius: var(--radius-md);
    font-weight: var(--font-weight-semibold);
    font-size: var(--font-size-sm);
}
.btn-flujo {
    padding: 6px 14px;
    font-size: 0.8rem;
    font-weight: var(--font-weight-bold);
    border-radius: var(--radius-md);
    border: 1px solid transparent;
    cursor: pointer;
    transition: all var(--transition-fast);
    font-family: var(--font-primary);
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

<!-- Tabla de citas del día -->
<section class="card">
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

<?php
$pageContent = ob_get_clean();

$extraJS = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const api = window.adminApi;
    const alerts = window.adminAlerts;

    const STATUS_MAP = {
        'PENDING':     { label: 'Programada',     class: 'badge--info',     flujo: 'llego' },
        'CONFIRMED':   { label: 'Confirmada',     class: 'badge--info',     flujo: 'llego' },
        'IN_PROGRESS': { label: 'En Atención',    class: 'badge--warning',  flujo: 'completado' },
        'COMPLETED':   { label: 'Completada',     class: 'badge--success',  flujo: null },
        'CANCELLED':   { label: 'Cancelada',      class: 'badge--danger',   flujo: null },
        'NOSHOW':      { label: 'No Asistió',     class: 'badge--neutral',  flujo: null },
    };

    let citas = [];

    // Fecha seleccionada (inicializa con hoy)
    let fechaSeleccionada = new Date();

    // Actualizar UI de fecha
    function actualizarFechaUI() {
        const fechaStr = fechaSeleccionada.toISOString().split('T')[0]; // YYYY-MM-DD
        document.getElementById('fechaSelector').value = fechaStr;
        const fechaFormateada = fechaSeleccionada.toLocaleDateString('es-CO', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
        document.getElementById('fechaHoy').textContent = '📆 ' + fechaFormateada;
    }

    // Cargar citas inicial
    actualizarFechaUI();
    cargarCitasPorFecha();

    /**
     * Carga las citas para una fecha específica
     * @param {string|null} fechaOverride - Formato YYYY-MM-DD, usa fechaSeleccionada si null
     */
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

    // Listener delegado para navegación de fechas (botones Ayer/Hoy/Mañana)
    // Usamos el contenedor padre que contiene los botones de navegación (segundo section.card)
    document.querySelector('section.card .recepcion-header + .recepcion-header').parentElement.addEventListener('click', (e) => {
        const btn = e.target.closest('button[data-action]');
        if (!btn) return;

        const action = btn.dataset.action;
        // Solo manejar acciones de navegación, ignorar acciones de tabla (check-in, complete, cancel, noshow)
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
        // Otras acciones (check-in, complete, cancel, noshow) son manejadas por el listener de la tabla
    });

    // Listener para cambio directo en el date picker
    document.getElementById('fechaSelector').addEventListener('change', (e) => {
        fechaSeleccionada = new Date(e.target.value + 'T00:00:00');
        cargarCitasPorFecha();
    });

    /**
     * Renderiza la tabla de citas
     */
    function renderCitas() {
        const tbody = document.getElementById('tablaRecepcion');

        if (!citas.length) {
            const fechaStr = fechaSeleccionada.toLocaleDateString('es-CO', { day: 'numeric', month: 'long' });
            tbody.innerHTML = '<tr><td colspan="6" class="text-center text-muted p-5">No hay citas programadas para ' + fechaStr + '.</td></tr>';
            return;
        }

        tbody.innerHTML = citas.map(cita => {
            const status = STATUS_MAP[cita.status_code] || { label: cita.status_code, class: 'badge--neutral', flujo: null };
            const hora = new Date(cita.scheduled_timestamp.replace(' ', 'T')).toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit' });

            let accionesHtml = '';
            if (status.flujo === 'llego') {
                accionesHtml = `
                    <button class="btn-flujo btn-flujo--llego" data-id="${cita.appointment_id}" data-action="check-in">
                        ✅ Llegó
                    </button>
                    <button class="btn-flujo btn-flujo--cancelar" style="margin-left:4px;" data-id="${cita.appointment_id}" data-action="cancel">
                        ❌ Cancelar
                    </button>
                `;
            } else if (status.flujo === 'completado') {
                accionesHtml = `
                    <button class="btn-flujo btn-flujo--completado" data-id="${cita.appointment_id}" data-action="complete">
                        🏁 Finalizar
                    </button>
                    <button class="btn-flujo btn-flujo--cancelar" style="margin-left:4px;" data-id="${cita.appointment_id}" data-action="noshow">
                        ⚠️ No Asistió
                    </button>
                `;
            } else {
                accionesHtml = '<span class="text-muted" style="font-size:0.85rem;">✅ Atendido</span>';
            }

            return `
                <tr id="recepcion-row-${cita.appointment_id}">
                    <td class="fw-bold">${hora}</td>
                    <td>${escapeHtml(cita.client_name)}</td>
                    <td>${escapeHtml(cita.service_name)}</td>
                    <td>${escapeHtml(cita.professional_name)}</td>
                    <td><span class="badge ${status.class}">${status.label}</span></td>
                    <td style="text-align:center;">${accionesHtml}</td>
                </tr>
            `;
        }).join('');
    }

    /**
     * Listener delegado para las acciones de la tabla (Event Delegation)
     */
    document.getElementById('tablaRecepcion').addEventListener('click', async (e) => {
        const btn = e.target.closest('button[data-action]');
        if (!btn) return;

        btn.disabled = true;
        await transicionarCita(btn.dataset.id, btn.dataset.action);
    });

    /**
     * Actualiza los indicadores de la parte superior
     */
    function actualizarIndicadores() {
        const total = citas.length;
        const enAtencion = citas.filter(c => c.status_code === 'IN_PROGRESS').length;
        const completadas = citas.filter(c => c.status_code === 'COMPLETED').length;
        const noAsistieron = citas.filter(c => c.status_code === 'NOSHOW').length;

        document.getElementById('totalHoy').textContent = total;
        document.getElementById('enAtencion').textContent = enAtencion;
        document.getElementById('completadas').textContent = completadas;
        document.getElementById('noAsistieron').textContent = noAsistieron;
    }

    /**
     * Ejecuta una transición de estado sobre una cita
     * @param {number} citaId
     * @param {string} accion - check-in, complete, cancel, noshow
     */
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

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
});
JS;

require_once __DIR__ . '/../layouts/admin-layout.php';

