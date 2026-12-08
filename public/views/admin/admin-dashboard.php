<?php
use App\Infrastructure\Shared\Utils\AppPath;

/**
 * Dashboard Principal del Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Vista adaptada para supervisión operativa y del rol de Recepción.
 */

define('ADMIN_LAYOUT_LOADED', true);

$pageTitle = 'Dashboard Operativo';
$pageSubtitle = 'Resumen de la actividad diaria y acceso rápido al control de recepción.';
$activeModule = 'dashboard';

$extraCSS = <<<CSS
.dashboard-page {
    width: 100%;
    min-width: 0;
}

.dashboard-actions {
    display: flex;
    gap: 12px;
    margin-bottom: 24px;
    flex-wrap: wrap;
}
.btn-action-quick {
    background-color: var(--color-primary-light);
    color: var(--color-accent);
    padding: 10px 20px;
    border-radius: var(--radius-md);
    font-weight: var(--font-weight-bold);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    min-height: 48px;
    min-width: 0;
    transition: all var(--transition-fast);
}
.btn-action-quick:hover {
    background-color: #007a91;
    color: white;
}
.btn-action-quick:focus-visible,
.dashboard-appointments__link:focus-visible {
    outline: 3px solid #0f766e;
    outline-offset: 3px;
}
.dashboard-page .btn-action-quick {
    color: #007a91;
}
.dashboard-page .btn-action-quick--calendar {
    background-color: var(--color-info-light);
    color: #176792;
}
.dashboard-page .btn-action-quick--calendar:hover {
    background-color: #176792;
    color: #fff;
}
.dashboard-page .metric-card {
    min-width: 0;
}
.dashboard-page .metric-card__label {
    display: block;
    line-height: 1.35;
}
.dashboard-page .metric-card__value {
    overflow-wrap: anywhere;
}
.dashboard-appointments {
    width: 100%;
    min-width: 0;
}
.dashboard-appointments__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 16px;
}
.dashboard-appointments__header .card__title {
    min-width: 0;
    font-size: 1.2rem;
}
.dashboard-appointments__link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-height: 44px;
    padding: 8px 12px;
    border-radius: var(--radius-md);
    color: #007a91;
    font-size: 0.875rem;
    font-weight: var(--font-weight-semibold);
    text-align: center;
    text-decoration: none;
}
.dashboard-appointments__link:hover {
    background: var(--color-primary-light);
    color: #005f73;
}
.dashboard-appointments__table-wrap {
    width: 100%;
    min-width: 0;
}
.dashboard-appointments__table {
    min-width: 680px;
}
.dashboard-appointments__mobile-list {
    display: none;
}

@media (max-width: 992px) {
    .dashboard-page .dashboard-actions {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 8px;
        margin-bottom: 16px;
    }
    .dashboard-page .hide-mobile {
        display: none;
    }
    .dashboard-page .show-mobile {
        display: inline-block;
    }
    .dashboard-page .btn-action-quick {
        justify-content: center;
        padding: 10px 8px;
        font-size: 0.8rem;
        line-height: 1.3;
        text-align: center;
        white-space: normal;
    }
    .dashboard-page .metrics-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
        margin-bottom: 16px;
    }
    .dashboard-page .metric-card {
        padding: 12px !important;
    }
    .dashboard-page .metric-card__label {
        overflow: visible;
        text-overflow: clip;
        white-space: normal;
    }
    .dashboard-page .metric-card__value {
        font-size: clamp(1.1rem, 4vw, 1.5rem) !important;
        line-height: 1.15 !important;
    }
    .dashboard-page .metric-card__trend {
        display: block;
        line-height: 1.3;
        overflow-wrap: anywhere;
        white-space: normal;
    }
    .dashboard-appointments {
        margin-bottom: 0 !important;
    }
    .dashboard-appointments__header {
        align-items: stretch;
        flex-direction: column;
        gap: 8px;
        margin-bottom: 12px;
    }
    .dashboard-appointments__header .card__title {
        font-size: 1.05rem;
    }
    .dashboard-appointments__link {
        width: 100%;
    }
    .dashboard-appointments__table-wrap {
        display: none;
    }
    .dashboard-appointments__mobile-list {
        display: grid;
        gap: 10px;
    }
    .dashboard-appointment-card {
        min-width: 0;
        padding: 12px;
        border: 1px solid var(--color-border);
        border-radius: var(--radius-md);
        background: #fff;
    }
    .dashboard-appointment-card__top {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
    }
    .dashboard-appointment-card__time {
        color: var(--color-text-dark);
        font-size: 1rem;
        font-weight: var(--font-weight-bold);
    }
    .dashboard-appointment-card__details {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px 12px;
    }
    .dashboard-appointment-card__field {
        min-width: 0;
    }
    .dashboard-appointment-card__field:last-child {
        grid-column: 1 / -1;
    }
    .dashboard-appointment-card__field dt {
        margin-bottom: 2px;
        color: var(--color-text-muted);
        font-size: 0.7rem;
        font-weight: var(--font-weight-semibold);
        text-transform: uppercase;
    }
    .dashboard-appointment-card__field dd {
        color: var(--color-text-dark);
        font-size: 0.85rem;
        overflow-wrap: anywhere;
    }
    .dashboard-appointment-message {
        padding: 16px 12px;
        border: 1px dashed var(--color-border);
        border-radius: var(--radius-md);
        color: var(--color-text-muted);
        text-align: center;
    }
}
CSS;
ob_start();
?>

<div class="dashboard-page">
<!-- Accesos Rápidos Operativos -->
<div class="dashboard-actions">
    <a href="<?php echo AppPath::url('/admin/recepcion'); ?>" class="btn-action-quick">
        <span class="hide-mobile">📋 Ir al Control de Recepción y Check-in</span>
        <span class="show-mobile">📋 Recepción & Check-in</span>
    </a>
    <a href="<?php echo AppPath::url('/admin/calendario'); ?>" class="btn-action-quick btn-action-quick--calendar">
        <span class="hide-mobile">📅 Ver Calendario General</span>
        <span class="show-mobile">📅 Ver Calendario</span>
    </a>
</div>

<!-- KPIs Operativos y Principales -->
<section class="metrics-grid">
    <div class="card metric-card" style="border-left-color: #2ecc71;">
        <span class="metric-card__label">Ingresos del Mes</span>
        <div class="metric-card__value" id="kpiIngresos">—</div>
        <span class="metric-card__trend text-success" id="kpiIngresosTrend">Cargando...</span>
    </div>

    <div class="card metric-card" style="border-left-color: var(--color-accent);">
        <span class="metric-card__label">Citas del mes</span>
        <div class="metric-card__value" id="kpiCitas">—</div>
        <span class="metric-card__trend text-info" id="kpiCitasTrend">Cargando...</span>
    </div>

    <div class="card metric-card" style="border-left-color: #9b59b6;">
        <span class="metric-card__label">Clientes Activos</span>
        <div class="metric-card__value" id="kpiClientes">—</div>
        <span class="metric-card__trend" style="color: #9b59b6;" id="kpiClientesTrend">Cargando...</span>
    </div>

    <div class="card metric-card" style="border-left-color: #f1c40f;">
        <span class="metric-card__label">Calificación Promedio</span>
        <div class="metric-card__value" id="kpiRating">—</div>
        <span class="metric-card__trend text-warning" id="kpiRatingTrend">Cargando...</span>
    </div>
</section>

<!-- Citas de hoy con acceso operativo -->
<section class="card dashboard-appointments">
        <div class="dashboard-appointments__header">
            <h3 class="card__title">Citas de hoy</h3>
            <a class="dashboard-appointments__link" href="<?php echo AppPath::url('/admin/recepcion'); ?>">Gestionar citas →</a>
        </div>
        <div class="table-container dashboard-appointments__table-wrap">
            <table class="table dashboard-appointments__table" aria-label="Citas de hoy">
                <thead>
                    <tr>
                        <th>Hora</th>
                        <th>Cliente</th>
                        <th>Servicio</th>
                        <th>Especialista</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody id="tablaCitasHoy">
                    <tr class="dashboard-empty-row">
                        <td colspan="5" class="text-center text-muted p-5">
                            Cargando citas del día...
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div id="citasHoyMobile" class="dashboard-appointments__mobile-list" aria-live="polite">
            <p class="dashboard-appointment-message">Cargando citas del día...</p>
        </div>
</section>
</div>

<?php
$pageContent = ob_get_clean();

// ── JS del Dashboard — inyectado via $extraJS dentro del <body> ──
$extraJS = <<<'JS'
async function loadDashboard() {
    const api = window.adminApi;
    const alerts = window.adminAlerts;

    try {
        if (!api) {
            console.warn('[Dashboard] AdminApp no inicializado.');
            renderUnavailableState();
            return;
        }

        // Pausa mínima para asegurar que los headers de Auth estén inyectados
        if (!window.dashboardInitialized) await new Promise(r => setTimeout(r, 100));
        window.dashboardInitialized = true;

        const metricsRes = await api.get('/admin/metrics');
        if (!metricsRes || !metricsRes.success) {
            throw new Error(metricsRes?.message || 'No se recibieron las métricas del dashboard.');
        }

        const payload = metricsRes.data || {};
        const data = payload.metrics || {};
        const citasHoy = Array.isArray(payload.appointments_today) ? payload.appointments_today : [];

        document.getElementById('kpiIngresos').textContent = window.formatCOP(data.total_ingresos).replace(/\u00a0/g, ' ');
        document.getElementById('kpiIngresosTrend').textContent = data.ingresos_trend || 'Sin tendencia disponible';
        document.getElementById('kpiCitas').textContent = data.total_citas || 0;
        document.getElementById('kpiCitasTrend').textContent = `${data.ocupacion ?? 0}% de ocupación`;
        document.getElementById('kpiClientes').textContent = data.total_clientes || 0;
        document.getElementById('kpiClientesTrend').textContent = data.clientes_trend || 'Clientes registrados';
        document.getElementById('kpiRating').textContent = Number(data.rating_promedio || 0).toFixed(1);
        document.getElementById('kpiRatingTrend').textContent = `${data.total_resenas || 0} reseñas`;

        renderAppointments(citasHoy);
    } catch (error) {
        if (alerts) alerts.error('Error al cargar métricas del dashboard: ' + error.message);
        renderUnavailableState();
    }
}

function renderAppointments(citasHoy) {
    const tbody = document.getElementById('tablaCitasHoy');
    const mobileList = document.getElementById('citasHoyMobile');
    const statusMap = {
        PENDING: { label: 'Pendiente', badge: 'badge--warning' },
        CONFIRMED: { label: 'Confirmada', badge: 'badge--success' },
        CHECKED_IN: { label: 'En recepción', badge: 'badge--info' },
        IN_PROGRESS: { label: 'En atención', badge: 'badge--purple' },
        COMPLETED: { label: 'Completada', badge: 'badge--success' },
        RESCHEDULED: { label: 'Reprogramada', badge: 'badge--info' },
        CANCELLED: { label: 'Cancelada', badge: 'badge--danger' },
        NOSHOW: { label: 'No asistió', badge: 'badge--danger' }
    };
    tbody.innerHTML = '';
    mobileList.innerHTML = '';

    if (citasHoy.length === 0) {
        renderAppointmentMessage('No hay citas para hoy.');
        return;
    }

    citasHoy.forEach(cita => {
        const hora = cita.time || cita.hora || '—';
        const cliente = cita.client_name || cita.cliente || 'Cliente';
        const servicio = cita.service_name || cita.servicio || 'Servicio';
        const especialista = cita.professional_name || cita.especialista || 'General';
        const statusCode = String(cita.appointment_status || cita.status || cita.estado || 'PENDING').toUpperCase();
        const statusInfo = statusMap[statusCode] || {
            label: statusCode.replace(/_/g, ' ').toLowerCase().replace(/^./, char => char.toUpperCase()),
            badge: ''
        };

        const row = document.createElement('tr');
        [hora, cliente, servicio, especialista].forEach(value => {
            const cell = document.createElement('td');
            cell.textContent = value;
            row.appendChild(cell);
        });
        const statusCell = document.createElement('td');
        const badge = document.createElement('span');
        badge.className = `badge ${statusInfo.badge}`.trim();
        badge.textContent = statusInfo.label;
        statusCell.appendChild(badge);
        row.appendChild(statusCell);
        tbody.appendChild(row);

        const card = document.createElement('article');
        card.className = 'dashboard-appointment-card';
        const cardTop = document.createElement('div');
        cardTop.className = 'dashboard-appointment-card__top';
        const time = document.createElement('strong');
        time.className = 'dashboard-appointment-card__time';
        time.textContent = hora;
        const cardBadge = document.createElement('span');
        cardBadge.className = `badge ${statusInfo.badge}`.trim();
        cardBadge.textContent = statusInfo.label;
        cardTop.append(time, cardBadge);
        card.appendChild(cardTop);

        const details = document.createElement('dl');
        details.className = 'dashboard-appointment-card__details';
        [[ 'Cliente', cliente ], [ 'Servicio', servicio ], [ 'Especialista', especialista ]].forEach(([label, value]) => {
            const field = document.createElement('div');
            field.className = 'dashboard-appointment-card__field';
            const term = document.createElement('dt');
            term.textContent = label;
            const description = document.createElement('dd');
            description.textContent = value;
            field.append(term, description);
            details.appendChild(field);
        });
        card.appendChild(details);
        mobileList.appendChild(card);
    });
}

function renderAppointmentMessage(message) {
    const tbody = document.getElementById('tablaCitasHoy');
    const mobileList = document.getElementById('citasHoyMobile');
    tbody.innerHTML = '';
    mobileList.innerHTML = '';

    const row = document.createElement('tr');
    row.className = 'dashboard-empty-row';
    const cell = document.createElement('td');
    cell.colSpan = 5;
    cell.className = 'text-center text-muted p-5';
    cell.textContent = message;
    row.appendChild(cell);
    tbody.appendChild(row);

    const mobileMessage = document.createElement('p');
    mobileMessage.className = 'dashboard-appointment-message';
    mobileMessage.textContent = message;
    mobileList.appendChild(mobileMessage);
}

function renderUnavailableState() {
    document.getElementById('kpiIngresos').textContent = '—';
    document.getElementById('kpiIngresosTrend').textContent = 'No disponible';
    document.getElementById('kpiCitas').textContent = '—';
    document.getElementById('kpiCitasTrend').textContent = 'No disponible';
    document.getElementById('kpiClientes').textContent = '—';
    document.getElementById('kpiClientesTrend').textContent = 'No disponible';
    document.getElementById('kpiRating').textContent = '—';
    document.getElementById('kpiRatingTrend').textContent = 'No disponible';
    renderAppointmentMessage('No fue posible cargar las citas.');
}

document.addEventListener('DOMContentLoaded', () => {
    loadDashboard();
});
JS;

include __DIR__ . '/../layouts/admin-layout.php';

