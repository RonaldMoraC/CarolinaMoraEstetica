<?php

/**
 * Analíticas y Reportes - Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Visualización de KPIs financieros, volumen operativo y demanda por categoría.
 * Consume: /api/v1/admin/metrics
 *          /api/v1/billing/cash-desk/closing
 */

define('ADMIN_LAYOUT_LOADED', true);

// Leer el rol desde la cookie antes de cualquier verificación de acceso.
$userRole = $_COOKIE['user_role'] ?? '';

// Autorización: Módulo restringido a nivel administrativo.
$canViewAnalytics = in_array($userRole, ['SUPER_ADMIN', 'MANAGER'], true);
if (!$canViewAnalytics) {
    header('Location: ' . \App\Infrastructure\Shared\Utils\AppPath::url('/admin/dashboard'));
    exit;
}

$pageTitle = 'Analíticas del Negocio';
$pageSubtitle = 'Consulte el rendimiento financiero y el volumen operativo acumulado.';
$activeModule = 'analiticas';

$extraCSS = <<<CSS
.chart-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 24px;
    margin-top: 24px;
}
@media (max-width: 992px) {
    .chart-section {
        grid-template-columns: 1fr;
    }
}
.export-actions {
    display: flex;
    gap: 8px;
}
@media (max-width: 768px) {
    .chart-section {
        gap: 14px;
        margin-top: 14px;
    }
    .chart-row {
        grid-template-columns: 1fr auto;
        gap: 6px 10px;
        align-items: center;
    }
    .chart-row .bar-label {
        grid-column: 1;
        font-size: 0.82rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .chart-row .bar-value {
        grid-column: 2;
        font-size: 0.82rem;
        font-weight: 700;
        text-align: right;
        white-space: nowrap;
    }
    .chart-row .bar-track {
        grid-column: 1 / -1;
    }
    .analytics-card .table-container { border: none; overflow: visible; }
    .analytics-table, .analytics-table tbody, .analytics-table tr, .analytics-table td { display: block; width: 100%; }
    .analytics-table thead { display: none; }
    .analytics-table tbody tr {
        background: #f8fafc;
        border: 1px solid var(--color-border, #e2e8f0);
        border-radius: 10px;
        padding: 10px 12px;
        margin-bottom: 10px;
    }
    .analytics-table tbody tr:last-child { margin-bottom: 0; }
    .analytics-table tbody td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 5px 0 !important;
        border-bottom: 1px solid #e2e8f0;
        white-space: normal !important;
        text-align: right !important;
        font-size: 0.84rem !important;
    }
    .analytics-table tbody td:last-child { border-bottom: none; }
    .analytics-table tbody td::before {
        content: attr(data-label);
        font-weight: 600;
        color: var(--color-text-muted, #64748b);
        font-size: 0.75rem;
        text-align: left;
        flex-shrink: 0;
    }
    .analytics-table tbody td.analytics-cell-empty {
        display: block;
        text-align: center !important;
        border-bottom: none;
        padding: 14px 8px !important;
    }
    .analytics-table tbody td.analytics-cell-empty::before { display: none; }
}
CSS;

ob_start();
?>

<!-- KPIs principales -->
<section class="metrics-grid">
    <div class="card metric-card" style="border-left-color: #2ecc71;">
        <span class="metric-card__label">Ingresos Mensuales</span>
        <div class="metric-card__value" id="kpiIngresos">$0.00</div>
        <span class="metric-card__trend text-success" id="kpiIngresosTrend">—</span>
    </div>
    <div class="card metric-card" style="border-left-color: var(--color-accent);">
        <span class="metric-card__label">Citas Totales (Mes)</span>
        <div class="metric-card__value" id="kpiCitas">0</div>
        <span class="metric-card__trend text-info" id="kpiCitasTrend">—</span>
    </div>
    <div class="card metric-card" style="border-left-color: #9b59b6;">
        <span class="metric-card__label">Clientes Recurrentes</span>
        <div class="metric-card__value" id="kpiRecurrentes">0%</div>
        <span class="metric-card__trend" style="color:#9b59b6;" id="kpiRecurrentesTrend">—</span>
    </div>
    <div class="card metric-card" style="border-left-color: #e67e22;">
        <span class="metric-card__label">Ticket Promedio</span>
        <div class="metric-card__value" id="kpiTicket">$0.00</div>
        <span class="metric-card__trend text-warning" id="kpiTicketTrend">—</span>
    </div>
</section>

<!-- Sección de Reportes Personalizados -->
<section class="report-config-section" style="margin-top: 32px; padding: 24px; background: #f8f9fa; border-radius: 8px;">
    <h3 class="section__title" style="color: #6f42c1; margin-bottom: 20px;">Generar Reportes Personalizados</h3>

    <div class="export-actions" style="display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 20px; align-items: center;">
        <select id="reportType" style="padding: 8px 12px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 0.9rem;">
            <option value="income_summary">Resumen de Ingresos</option>
            <option value="professional_performance">Rendimiento Profesional</option>
            <option value="service_demand">Demanda de Servicios</option>
            <option value="client_retention">Retención de Clientes</option>
            <option value="appointments_detail">Detalle de Citas</option>
        </select>

        <label style="font-size: 0.8rem; color: #666; margin-right: 8px;">Desde:</label>
        <input type="date" id="startDate" style="padding: 8px 12px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 0.9rem;">

        <label style="font-size: 0.8rem; color: #666; margin-right: 8px;">Hasta:</label>
        <input type="date" id="endDate" style="padding: 8px 12px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 0.9rem;">

        <button id="generateReportBtn" style="padding: 8px 20px; background: #6f42c1; color: white; border: none; border-radius: 4px; font-size: 0.9rem; cursor: pointer;">Generar Reporte</button>

        <select id="exportFormat" style="padding: 8px 12px; border: 1px solid #dee2e6; border-radius: 4px; font-size: 0.9rem;">
            <option value="json">JSON</option>
            <option value="pdf">PDF</option>
            <option value="excel">Excel</option>
        </select>
    </div>

    <div id="reportResult" style="margin-top: 20px; min-height: 40px; display: none;"></div>
</section>

<!-- Gráficos -->
<div class="chart-section">
    <!-- Volumen por categoría -->
    <section class="chart-container">
        <h3 class="card__title">Volumen de Citas por Categoría</h3>
        <p class="text-muted mb-4" style="font-size:0.9rem;">Demanda comercial acumulada en el periodo vigente.</p>
        <div class="bar-chart" id="chartCategorias">
            <!-- Barras renderizadas por JS -->
        </div>
    </section>

    <!-- Desglose por método de pago -->
    <section class="chart-container">
        <h3 class="card__title">Desglose por Método de Pago</h3>
        <p class="text-muted mb-4" style="font-size:0.9rem;">Distribución de ingresos según forma de cobro.</p>
        <div class="bar-chart" id="chartMetodosPago">
            <!-- Barras renderizadas por JS -->
        </div>
    </section>
</div>

<!-- Top servicios y profesionales -->
<div class="chart-section" style="margin-top:24px;">
    <section class="card analytics-card">
        <h3 class="card__title">Top 5 Servicios Más Demandados</h3>
        <div class="table-container">
            <table class="table table--compact analytics-table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Servicio</th>
                        <th style="text-align:right;">Citas</th>
                        <th style="text-align:right;">Ingreso</th>
                    </tr>
                </thead>
                <tbody id="tablaTopServicios">
                    <tr><td colspan="4" class="analytics-cell-empty text-center text-muted p-4">Cargando...</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card analytics-card">
        <h3 class="card__title">Rendimiento por Profesional</h3>
        <div class="table-container">
            <table class="table table--compact analytics-table">
                <thead>
                    <tr>
                        <th>Profesional</th>
                        <th style="text-align:right;">Citas</th>
                        <th style="text-align:right;">Ingreso</th>
                        <th style="text-align:right;">Rating</th>
                    </tr>
                </thead>
                <tbody id="tablaProfesionales">
                    <tr><td colspan="4" class="analytics-cell-empty text-center text-muted p-4">Cargando...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php
$pageContent = ob_get_clean();

$extraJS = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const api = window.adminApi;
    const alerts = window.adminAlerts;

    cargarMetricas();

    /**
     * Carga todas las métricas desde la API
     */
    async function cargarMetricas() {
        try {
            if (api) {
                const res = await api.get('/admin/analytics');
                if (res.success && res.data) {
                    renderKPIS(res.data.kpis);
                    renderChartCategorias(res.data.categorias);
                    renderChartMetodosPago(res.data.metodos_pago);
                    renderTopServicios(res.data.top_servicios);
                    renderProfesionales(res.data.profesionales);
                    return;
                }
            }
        } catch (error) {
            console.warn('[Analiticas] API no disponible, usando fallback simulado:', error.message);
        }

        // Datos simulados
        renderKPIS({
            ingresos_mensuales: 4250.00, ingresos_trend: '▲ +12% vs mes anterior',
            citas_mes: 186, citas_trend: '🎯 Ocupación del 84%',
            clientes_recurrentes_pct: 72.4, clientes_trend: '⭐ Alta fidelidad',
            ticket_promedio: 22.85, ticket_trend: '▲ +$1.20 vs mes anterior'
        });

        renderChartCategorias([
            { nombre: '✂️ Cabello / Estilo', citas: 85, porcentaje: 85, color: '' },
            { nombre: '💅 Uñas / Manicure', citas: 60, porcentaje: 60, color: '#9b59b6' },
            { nombre: '🧴 Cuidado Facial', citas: 32, porcentaje: 32, color: '#e67e22' },
            { nombre: '✨ Otros Tratamientos', citas: 9, porcentaje: 10, color: '#7f8c8d' },
        ]);

        renderChartMetodosPago([
            { nombre: '💵 Efectivo', monto: 450.00, porcentaje: 31, color: '#2ecc71' },
            { nombre: '💳 Tarjeta Crédito', monto: 800.00, porcentaje: 55, color: '#3498db' },
            { nombre: '🏦 Transferencia', monto: 150.00, porcentaje: 10, color: '#9b59b6' },
            { nombre: '📱 Pasarela Online', monto: 50.00, porcentaje: 4, color: '#e67e22' },
        ]);

        renderTopServicios([
            { nombre: 'Corte de Cabello', citas: 52, ingreso: 1300.00 },
            { nombre: 'Manicure Premium', citas: 41, ingreso: 615.00 },
            { nombre: 'Limpieza Facial', citas: 28, ingreso: 1120.00 },
            { nombre: 'Balayage Profesional', citas: 15, ingreso: 1800.00 },
            { nombre: 'Pedicure Spa', citas: 12, ingreso: 264.00 },
        ]);

        renderProfesionales([
            { nombre: 'Carolina Mora', citas: 98, ingreso: 3200.00, rating: 4.9 },
            { nombre: 'Andrea Gómez', citas: 62, ingreso: 1800.00, rating: 4.7 },
            { nombre: 'Luis Martínez', citas: 26, ingreso: 650.00, rating: 4.6 },
        ]);
    }

    function renderKPIS(kpis) {
        document.getElementById('kpiIngresos').textContent = new Intl.NumberFormat('es-CO', {style: 'currency', currency: 'COP', minimumFractionDigits: 0}).format(kpis.ingresos_mensuales ?? 0);
        document.getElementById('kpiIngresosTrend').textContent = kpis.ingresos_trend || '—';
        document.getElementById('kpiCitas').textContent = (kpis.citas_mes ?? 0).toLocaleString();
        document.getElementById('kpiCitasTrend').textContent = kpis.citas_trend || '—';
        document.getElementById('kpiRecurrentes').textContent = (kpis.clientes_recurrentes_pct ?? 0) + '%';
        document.getElementById('kpiRecurrentesTrend').textContent = kpis.clientes_trend || '—';
        document.getElementById('kpiTicket').textContent = new Intl.NumberFormat('es-CO', {style: 'currency', currency: 'COP', minimumFractionDigits: 0}).format(kpis.ticket_promedio ?? 0);
        document.getElementById('kpiTicketTrend').textContent = kpis.ticket_trend || '—';
    }

    function renderChartCategorias(data) {
        const container = document.getElementById('chartCategorias');
        container.innerHTML = data.map(item => \`
            <div class="chart-row">
                <div class="bar-label">\${escapeHtml(item.nombre)}</div>
                <div class="bar-track">
                    <div class="bar-fill" style="width:\${item.porcentaje}%; \${item.color ? 'background-color:' + item.color : ''}"></div>
                </div>
                <div class="bar-value">\${item.citas} citas</div>
            </div>
        \`).join('');
    }

    function renderChartMetodosPago(data) {
        const container = document.getElementById('chartMetodosPago');
        container.innerHTML = data.map(item => `
            <div class="chart-row">
                <div class="bar-label">${escapeHtml(item.nombre)}</div>
                <div class="bar-track">
                    <div class="bar-fill" style="width:${item.porcentaje}%; ${item.color ? 'background-color:' + item.color : ''}"></div>
                </div>
                <div class="bar-value">${new Intl.NumberFormat('es-CO', {style: 'currency', currency: 'COP', minimumFractionDigits: 0}).format(item.monto)}</div>
            </div>
        `).join('');
    }

    function renderTopServicios(data) {
        const tbody = document.getElementById('tablaTopServicios');
        tbody.innerHTML = data.map((s, i) => `
            <tr>
                <td data-label="Posición" class="fw-bold">#${i + 1}</td>
                <td data-label="Servicio">${escapeHtml(s.nombre)}</td>
                <td data-label="Citas" style="text-align:right;">${s.citas}</td>
                <td data-label="Ingreso" style="text-align:right;" class="text-success fw-bold">${new Intl.NumberFormat('es-CO', {style: 'currency', currency: 'COP', minimumFractionDigits: 0}).format(s.ingreso)}</td>
            </tr>
        `).join('');
    }

    function renderProfesionales(data) {
        const tbody = document.getElementById('tablaProfesionales');
        tbody.innerHTML = data.map(p => `
            <tr>
                <td data-label="Profesional">${escapeHtml(p.nombre)}</td>
                <td data-label="Citas" style="text-align:right;">${p.citas}</td>
                <td data-label="Ingreso" style="text-align:right;" class="text-success fw-bold">${new Intl.NumberFormat('es-CO', {style: 'currency', currency: 'COP', minimumFractionDigits: 0}).format(p.ingreso)}</td>
                <td data-label="Rating" style="text-align:right;"><span class="stars">★</span> ${p.rating}</td>
            </tr>
        `).join('');
    }

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
});

/**
 * Generador de reportes personalizados con filtros y exportación
 */
document.addEventListener('DOMContentLoaded', () => {
    // Inicializar generador de reportes si la API está disponible
    const api = window.adminApi;
    const reportResultDiv = document.getElementById('reportResult');
    const generateReportBtn = document.getElementById('generateReportBtn');
    const reportTypeSelect = document.getElementById('reportType');
    const exportFormatSelect = document.getElementById('exportFormat');
    const startDateInput = document.getElementById('startDate');
    const endDateInput = document.getElementById('endDate');

    // Establecer fechas por defecto (último mes)
    const today = new Date();
    const firstDayOfLastMonth = new Date(today.getFullYear(), today.getMonth() - 1, 1);
    const lastDayOfLastMonth = new Date(today.getFullYear(), today.getMonth(), 0);

    startDateInput.value = firstDayOfLastMonth.toISOString().split('T')[0];
    endDateInput.value = lastDayOfLastMonth.toISOString().split('T')[0];

    /**
     * Formatea una fecha para envío a la API (America/Bogota timezone)
     */
    function formatDateForApi(dateInput) {
        const date = new Date(dateInput);
        const bogotaTz = new DateTimeZone('America/Bogota');
        const dateImmutable = new DateTimeImmutable(date.toISOString(), bogotaTz);
        return dateImmutable->format('Y-m-d');
    }

    /**
     * Genera un reporte personalizado con los filtros seleccionados
     */
    async function generarReportePersonalizado() {
        if (!api) {
            mostrarResultado('API no disponible', 'error');
            return;
        }

        const reportType = reportTypeSelect.value;
        const startDate = formatDateForApi(startDateInput.value);
        const endDate = formatDateForApi(endDateInput.value);

        // Validar rango de fechas
        if (new Date(startDate) > new Date(endDate)) {
            mostrarResultado('La fecha de inicio no puede ser posterior a la fecha de fin', 'error');
            return;
        }

        try {
            const res = await api.post('/api/v1/admin/reports/generate', {
                reportType,
                startDate,
                endDate,
                format: exportFormatSelect.value
            });

            if (res.success && res.data) {
                mostrarResultado(res.data, 'success');
            } else {
                mostrarResultado(res.error || 'Error desconocido al generar reporte', 'error');
            }
        } catch (error) {
            console.error('[Reportes] Error:', error);
            mostrarResultado('Error al conectar con el servidor', 'error');
        }
    }

    /**
     * Muestra el resultado del reporte
     */
    function mostrarResultado(resultado, tipo) {
        reportResultDiv.style.display = 'block';

        if (tipo === 'success') {
            reportResultDiv.style.background = '#d4edda';
            reportResultDiv.style.border = '1px solid #28a745';
            reportResultDiv.style.color = '#155724';

            if (resultado.hasError) {
                reportResultDiv.innerHTML = \`
                    <strong>Error:</strong> \${resultado.errorMessage || 'Error desconocido'}\n
                    <pre>\${JSON.stringify(resultado.data, null, 2)}</pre>
                \`;
            } else {
                // Determinar mensaje cuando no hay datos
                const noDataMessage = resultado.hasData === false || (resultado.data && Array.isArray(resultado.data) && resultado.data.length === 0)
                    ? '<div class="text-center text-muted p-3"><em>No hay información para mostrar en el periodo seleccionado</em></div>'
                    : '';

                reportResultDiv.innerHTML = \`
                    <strong>Reporte generado:</strong> \${resultado.fileName}\n
                    <strong>Formato:</strong> \${resultado.format}\n
                    <strong>MIME Type:</strong> \${resultado.contentType}\n
                    <strong>Disposición:</strong> \${resultado.contentDisposition}\n\n
                    \${resultado.hasData ? '<pre>' + JSON.stringify(resultado.data, null, 2) + '</pre>' : noDataMessage}
                \`;
            }
        } else {
            reportResultDiv.style.background = '#f8d7da';
            reportResultDiv.style.border = '1px solid #dc3545';
            reportResultDiv.style.color = '#721f21';
            reportResultDiv.innerHTML = \`<strong>Error:</strong> \${resultado}\`;
        }
    }

    /**
     * Descarga el archivo generado
     */
    function descargarArchivo(contentDisposition, fileName) {
        // Si el resultado tiene información para descargar
        const parts = contentDisposition.split(';');
        let disposition = 'inline';
        let file_name = fileName;

        parts.forEach(part => {
            part = part.trim();
            if (part.startsWith('attachment') || part.startsWith('inline')) {
                disposition = part;
            }
            if (part.startsWith('filename=')) {
                file_name = part.substring(9).replace(/"/g, '').trim();
            }
        });

        // Crear enlace de descarga
        const link = document.createElement('a');
        link.href = window.location.href; // URL base
        link.download = file_name;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    }

    // Event listeners
    generateReportBtn.addEventListener('click', generarReportePersonalizado);

    // Permitir Enter en los campos de fecha
    [startDateInput, endDateInput].forEach(input => {
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                generarReportePersonalizado();
            }
        });
    });
});
JS;

require_once __DIR__ . '/../layouts/admin-layout.php';

