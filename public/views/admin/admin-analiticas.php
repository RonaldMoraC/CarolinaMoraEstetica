<?php

/**
 * Analíticas y Reportes - Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Visualización de KPIs financieros, volumen operativo y demanda por categoría.
 * Consume: /api/v1/admin/analytics
 *          /api/v1/admin/reports/generate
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
.analytics-page {
    display: grid;
    gap: 20px;
    min-width: 0;
}
.analytics-page .metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
    gap: 14px;
}
.analytics-page .metric-card {
    min-width: 0;
    padding: clamp(16px, 3vw, 24px);
}
.analytics-page .metric-card__value {
    overflow-wrap: anywhere;
}
.report-config-section {
    min-width: 0;
    padding: clamp(16px, 3vw, 24px);
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
}
.report-config-section__intro {
    margin: -10px 0 16px;
    color: #64748b;
    font-size: 0.9rem;
}
.report-controls {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
}
.report-field {
    display: flex;
    flex-direction: column;
    gap: 6px;
    min-width: 0;
}
.report-field label {
    color: #334155;
    font-size: 0.84rem;
    font-weight: 600;
}
.report-field input,
.report-field select,
.report-generate {
    width: 100%;
    min-width: 0;
    min-height: 48px;
    padding: 10px 12px;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #fff;
    color: #0f172a;
    font: inherit;
}
.report-field input:focus,
.report-field select:focus {
    outline: 3px solid rgb(111 66 193 / 18%);
    border-color: #6f42c1;
}
.report-generate {
    align-self: end;
    border-color: #6f42c1;
    background: #6f42c1;
    color: #fff;
    font-weight: 700;
    cursor: pointer;
}
.report-generate:disabled {
    opacity: 0.65;
    cursor: wait;
}
.report-result {
    display: grid;
    gap: 12px;
    margin-top: 16px;
    padding: 14px;
    overflow-wrap: anywhere;
    border: 1px solid #cbd5e1;
    border-radius: 10px;
    background: #fff;
}
.report-result[hidden] {
    display: none;
}
.report-result__actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.report-result__button {
    min-height: 44px;
    padding: 8px 14px;
    border: 1px solid #6f42c1;
    border-radius: 9px;
    background: #fff;
    color: #5b21b6;
    font: inherit;
    font-weight: 700;
}
.report-result__button--primary {
    background: #6f42c1;
    color: #fff;
}
.report-action {
    justify-self: start;
    min-height: 46px;
    padding: 9px 14px;
    border: 1px solid #6f42c1;
    border-radius: 9px;
    background: #6f42c1;
    color: #fff;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
}
.report-action:focus-visible {
    outline: 3px solid rgb(111 66 193 / 25%);
    outline-offset: 2px;
}
.report-json {
    max-height: 360px;
    margin: 0;
    padding: 12px;
    overflow: auto;
    border-radius: 8px;
    background: #0f172a;
    color: #f8fafc;
    font-size: 0.78rem;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.report-error {
    border-color: #fecaca;
    background: #fef2f2;
    color: #991b1b;
}
.analytics-status:not(:empty) {
    padding: 12px 14px;
    border-radius: 10px;
    background: #fef2f2;
    color: #991b1b;
    font-size: 0.9rem;
}
.report-result pre {
    max-height: 360px;
    margin: 0;
    padding: 12px;
    overflow: auto;
    border-radius: 8px;
    background: #0f172a;
    color: #f8fafc;
    font-size: 0.78rem;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}
.report-preview {
    width: 100%;
    min-height: 65vh;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    background: #fff;
}
.report-preview[hidden] {
    display: none;
}
.chart-section {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    min-width: 0;
}
.chart-container,
.analytics-card {
    min-width: 0;
    padding: clamp(16px, 3vw, 24px);
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    background: #fff;
    box-shadow: 0 1px 2px rgb(15 23 42 / 5%);
}
.chart-container .card__title,
.analytics-card .card__title {
    margin-bottom: 6px;
    color: #1e293b;
    font-size: 1.05rem;
}
.chart-container > p {
    margin-bottom: 14px;
    color: #64748b;
    font-size: 0.86rem;
}
.bar-chart {
    display: grid;
    gap: 14px;
    min-width: 0;
}
.chart-row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) minmax(80px, 1.2fr) auto;
    align-items: center;
    gap: 10px;
    min-width: 0;
}
.bar-label {
    min-width: 0;
    overflow: hidden;
    color: #334155;
    font-size: 0.84rem;
    text-overflow: ellipsis;
    white-space: nowrap;
}
.bar-track {
    height: 10px;
    overflow: hidden;
    border-radius: 999px;
    background: #e2e8f0;
}
.bar-fill {
    height: 100%;
    min-width: 2px;
    border-radius: inherit;
    background: #8b5cf6;
    transition: width 180ms ease;
}
.bar-value {
    color: #475569;
    font-size: 0.82rem;
    font-weight: 700;
    text-align: right;
    white-space: nowrap;
}
.analytics-empty,
.analytics-error {
    padding: 18px 12px;
    color: #64748b;
    text-align: center;
}
.analytics-error {
    color: #b91c1c;
}
.analytics-table {
    width: 100%;
}
.analytics-table .analytics-cell-empty {
    padding: 18px 12px;
    color: #64748b;
    text-align: center;
}
@media (max-width: 900px) {
    .chart-section {
        grid-template-columns: 1fr;
    }
}
@media (min-width: 640px) {
    .report-controls {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .report-generate {
        grid-column: 1 / -1;
    }
}
@media (max-width: 640px) {
    .chart-row {
        grid-template-columns: 1fr auto;
        gap: 6px 10px;
    }
    .chart-row .bar-label {
        grid-column: 1;
    }
    .chart-row .bar-value {
        grid-column: 2;
    }
    .chart-row .bar-track {
        grid-column: 1 / -1;
    }
    .analytics-card .table-container {
        overflow: visible;
    }
    .analytics-table,
    .analytics-table tbody,
    .analytics-table tr,
    .analytics-table td {
        display: block;
        width: 100%;
    }
    .analytics-table thead {
        display: none;
    }
    .analytics-table tbody tr {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 10px 12px;
        margin-bottom: 10px;
    }
    .analytics-table tbody tr:last-child {
        margin-bottom: 0;
    }
    .analytics-table tbody td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 7px 0;
        border-bottom: 1px solid #e2e8f0;
        text-align: right;
        font-size: 0.84rem;
    }
    .analytics-table tbody td:last-child {
        border-bottom: none;
    }
    .analytics-table tbody td::before {
        content: attr(data-label);
        font-weight: 600;
        color: #64748b;
        font-size: 0.75rem;
        text-align: left;
        flex-shrink: 0;
    }
    .analytics-table tbody td.analytics-cell-empty {
        display: block;
        text-align: center;
        border-bottom: none;
        padding: 14px 8px !important;
    }
    .analytics-table tbody td.analytics-cell-empty::before {
        display: none;
    }
}
CSS;

ob_start();
?>
<div class="analytics-page">
<!-- KPIs principales -->
<section class="metrics-grid" aria-label="Indicadores del periodo actual">
    <div class="card metric-card" style="border-left-color: #2ecc71;">
        <span class="metric-card__label">Ingresos Mensuales</span>
        <div class="metric-card__value" id="kpiIngresos">—</div>
        <span class="metric-card__trend text-success" id="kpiIngresosTrend">Cargando...</span>
    </div>
    <div class="card metric-card" style="border-left-color: var(--color-accent);">
        <span class="metric-card__label">Citas Totales (Mes)</span>
        <div class="metric-card__value" id="kpiCitas">—</div>
        <span class="metric-card__trend text-info" id="kpiCitasTrend">Cargando...</span>
    </div>
    <div class="card metric-card" style="border-left-color: #9b59b6;">
        <span class="metric-card__label">Clientes Recurrentes</span>
        <div class="metric-card__value" id="kpiRecurrentes">—</div>
        <span class="metric-card__trend" style="color:#9b59b6;" id="kpiRecurrentesTrend">Cargando...</span>
    </div>
    <div class="card metric-card" style="border-left-color: #e67e22;">
        <span class="metric-card__label">Ticket Promedio</span>
        <div class="metric-card__value" id="kpiTicket">—</div>
        <span class="metric-card__trend text-warning" id="kpiTicketTrend">Cargando...</span>
    </div>
</section>
<div id="analyticsStatus" class="analytics-status" role="status" aria-live="polite"></div>

<section class="report-config-section" aria-labelledby="reportSectionTitle">
    <h2 class="section__title" id="reportSectionTitle">Generar reportes</h2>
    <p class="report-config-section__intro">Elige el tipo, el periodo y el formato. Las fechas incluyen todo el día seleccionado.</p>

    <div class="report-controls">
        <div class="report-field">
            <label for="reportType">Tipo de reporte</label>
            <select id="reportType">
                <option value="income_summary">Resumen de ingresos</option>
                <option value="professional_performance">Rendimiento profesional</option>
                <option value="service_demand">Demanda de servicios</option>
                <option value="client_retention">Retención de clientes</option>
                <option value="appointments_detail">Detalle de citas</option>
            </select>
        </div>
        <div class="report-field">
            <label for="startDate">Desde</label>
            <input type="date" id="startDate" required>
        </div>
        <div class="report-field">
            <label for="endDate">Hasta</label>
            <input type="date" id="endDate" required>
        </div>
        <div class="report-field">
            <label for="exportFormat">Formato de salida</label>
            <select id="exportFormat">
                <option value="json">Vista de datos</option>
                <option value="pdf">Imprimir / guardar como PDF</option>
                <option value="excel">CSV compatible con Excel</option>
            </select>
        </div>
        <button type="button" class="report-generate" id="generateReportBtn">Generar reporte</button>
    </div>

    <div id="reportResult" class="report-result" role="status" aria-live="polite" hidden></div>
</section>

<!-- Gráficos -->
<div class="chart-section">
    <!-- Volumen por categoría -->
    <section class="chart-container" aria-labelledby="categoryChartTitle">
        <h3 class="card__title" id="categoryChartTitle">Citas por categoría este mes</h3>
        <p>Citas programadas desde el inicio del mes hasta hoy.</p>
        <div class="bar-chart" id="chartCategorias">
            <p class="analytics-empty">Cargando datos...</p>
        </div>
    </section>

    <!-- Desglose por método de pago -->
    <section class="chart-container" aria-labelledby="paymentChartTitle">
        <h3 class="card__title" id="paymentChartTitle">Pagos recibidos este mes</h3>
        <p>Distribución de los pagos registrados según su método.</p>
        <div class="bar-chart" id="chartMetodosPago">
            <p class="analytics-empty">Cargando datos...</p>
        </div>
    </section>
</div>

<!-- Top servicios y profesionales -->
<div class="chart-section">
    <section class="card analytics-card">
        <h3 class="card__title">Servicios más solicitados este mes</h3>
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
                    <tr><td colspan="4" class="analytics-cell-empty">Cargando datos...</td></tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card analytics-card">
        <h3 class="card__title">Rendimiento profesional este mes</h3>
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
                    <tr><td colspan="4" class="analytics-cell-empty">Cargando datos...</td></tr>
                </tbody>
            </table>
        </div>
    </section>
</div>
</div>

<?php
$pageContent = ob_get_clean();

$extraJS = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const api = window.adminApi;
    const status = document.getElementById('analyticsStatus');

    loadAnalytics();

    async function loadAnalytics() {
        try {
            if (!api) throw new Error('El cliente de la API no está disponible.');
            const response = await api.get('/admin/analytics?period=month');
            if (!response?.success || !response.data?.kpis) {
                throw new Error(response?.message || 'La API devolvió una respuesta incompleta.');
            }

            renderKpis(response.data.kpis);
            renderCategories(response.data.categorias);
            renderPayments(response.data.metodos_pago);
            renderTopServices(response.data.top_servicios);
            renderProfessionals(response.data.profesionales);
            status.textContent = '';
            status.className = 'analytics-status';
        } catch (error) {
            console.error('[Analíticas] No se pudieron cargar los datos:', error);
            renderUnavailableState();
            status.textContent = `No se pudieron cargar las analíticas. ${error.message}`;
            status.className = 'analytics-status analytics-error';
        }
    }

    function renderKpis(kpis) {
        document.getElementById('kpiIngresos').textContent = formatCurrency(kpis.ingresos_mensuales);
        document.getElementById('kpiIngresosTrend').textContent = kpis.ingresos_trend || 'Sin comparación disponible';
        document.getElementById('kpiCitas').textContent = Number(kpis.citas_mes || 0).toLocaleString('es-CO');
        document.getElementById('kpiCitasTrend').textContent = kpis.citas_trend || 'Citas registradas en el periodo';
        document.getElementById('kpiRecurrentes').textContent = `${Number(kpis.clientes_recurrentes_pct || 0).toLocaleString('es-CO')}%`;
        document.getElementById('kpiRecurrentesTrend').textContent = kpis.clientes_trend || 'Clientes con visitas recurrentes';
        document.getElementById('kpiTicket').textContent = formatCurrency(kpis.ticket_promedio);
        document.getElementById('kpiTicketTrend').textContent = kpis.ticket_trend || 'Promedio de facturas pagadas';
    }

    function renderCategories(data) {
        renderBars('chartCategorias', data, item => `${Number(item.citas || 0).toLocaleString('es-CO')} citas`);
    }

    function renderPayments(data) {
        renderBars('chartMetodosPago', data, item => formatCurrency(item.monto));
    }

    function renderBars(containerId, data, valueFormatter) {
        const container = document.getElementById(containerId);
        if (!Array.isArray(data) || data.length === 0) {
            container.innerHTML = '<p class="analytics-empty">No hay datos para mostrar en este periodo.</p>';
            return;
        }

        container.innerHTML = data.map(item => {
            const percentage = Math.min(100, Math.max(0, Number(item.porcentaje) || 0));
            const color = /^#[0-9a-f]{3,8}$/i.test(item.color || '') ? `background-color:${item.color};` : '';
            return `
                <div class="chart-row">
                    <div class="bar-label">${escapeHtml(item.nombre)}</div>
                    <div class="bar-track" aria-hidden="true">
                        <div class="bar-fill" style="width:${percentage}%;${color}"></div>
                    </div>
                    <div class="bar-value">${escapeHtml(valueFormatter(item))}</div>
                </div>
            `;
        }).join('');
    }

    function renderTopServices(data) {
        const rows = Array.isArray(data) ? data : [];
        const tbody = document.getElementById('tablaTopServicios');
        if (rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="analytics-cell-empty">No hay servicios atendidos este mes.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map((service, index) => `
            <tr>
                <td data-label="Posición">#${index + 1}</td>
                <td data-label="Servicio">${escapeHtml(service.nombre)}</td>
                <td data-label="Citas">${Number(service.citas || 0).toLocaleString('es-CO')}</td>
                <td data-label="Ingreso" class="text-success fw-bold">${formatCurrency(service.ingreso)}</td>
            </tr>
        `).join('');
    }

    function renderProfessionals(data) {
        const rows = Array.isArray(data) ? data : [];
        const tbody = document.getElementById('tablaProfesionales');
        if (rows.length === 0) {
            tbody.innerHTML = '<tr><td colspan="4" class="analytics-cell-empty">No hay profesionales para mostrar.</td></tr>';
            return;
        }

        tbody.innerHTML = rows.map(professional => `
            <tr>
                <td data-label="Profesional">${escapeHtml(professional.nombre)}</td>
                <td data-label="Citas">${Number(professional.citas || 0).toLocaleString('es-CO')}</td>
                <td data-label="Ingreso" class="text-success fw-bold">${formatCurrency(professional.ingreso)}</td>
                <td data-label="Calificación">${Number(professional.rating || 0).toLocaleString('es-CO', {minimumFractionDigits: 1, maximumFractionDigits: 1})}</td>
            </tr>
        `).join('');
    }

    function renderUnavailableState() {
        ['kpiIngresos', 'kpiCitas', 'kpiRecurrentes', 'kpiTicket'].forEach(id => {
            document.getElementById(id).textContent = '—';
        });
        ['kpiIngresosTrend', 'kpiCitasTrend', 'kpiRecurrentesTrend', 'kpiTicketTrend'].forEach(id => {
            document.getElementById(id).textContent = 'No disponible';
        });
        document.getElementById('chartCategorias').innerHTML = '<p class="analytics-error">No se pudo cargar el gráfico.</p>';
        document.getElementById('chartMetodosPago').innerHTML = '<p class="analytics-error">No se pudo cargar el gráfico.</p>';
        document.getElementById('tablaTopServicios').innerHTML = '<tr><td colspan="4" class="analytics-cell-empty analytics-error">No se pudieron cargar los servicios.</td></tr>';
        document.getElementById('tablaProfesionales').innerHTML = '<tr><td colspan="4" class="analytics-cell-empty analytics-error">No se pudo cargar el rendimiento.</td></tr>';
    }

    function formatCurrency(amount) {
        const formatted = typeof window.formatCOP === 'function'
            ? window.formatCOP(amount)
            : new Intl.NumberFormat('es-CO', {style: 'currency', currency: 'COP', maximumFractionDigits: 0}).format(Number(amount) || 0);
        return formatted.replace(/\u00a0/g, ' ');
    }

    function escapeHtml(value) {
        const element = document.createElement('span');
        element.textContent = String(value ?? '');
        return element.innerHTML;
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const api = window.adminApi;
    const result = document.getElementById('reportResult');
    const generateButton = document.getElementById('generateReportBtn');
    const reportType = document.getElementById('reportType');
    const format = document.getElementById('exportFormat');
    const startDate = document.getElementById('startDate');
    const endDate = document.getElementById('endDate');

    const today = new Date();
    const todayValue = toDateInputValue(today);
    startDate.value = `${today.getFullYear()}-${String(today.getMonth() + 1).padStart(2, '0')}-01`;
    endDate.value = todayValue;
    startDate.max = todayValue;
    endDate.max = todayValue;
    endDate.min = startDate.value;

    startDate.addEventListener('change', () => {
        endDate.min = startDate.value;
        if (endDate.value && endDate.value < startDate.value) endDate.value = startDate.value;
    });

    generateButton.addEventListener('click', generateReport);
    [startDate, endDate].forEach(input => {
        input.addEventListener('keydown', event => {
            if (event.key === 'Enter') generateReport();
        });
    });

    async function generateReport() {
        if (!startDate.value || !endDate.value) {
            showError('Selecciona las fechas de inicio y fin.');
            return;
        }
        if (startDate.value > endDate.value) {
            showError('La fecha de inicio no puede ser posterior a la fecha de fin.');
            return;
        }
        if (!api) {
            showError('El cliente de la API no está disponible. Recarga la página e inténtalo de nuevo.');
            return;
        }

        generateButton.disabled = true;
        generateButton.textContent = 'Generando...';
        result.hidden = false;
        result.className = 'report-result';
        result.textContent = 'Generando el reporte...';

        try {
            const response = await api.post('/admin/reports/generate', {
                reportType: reportType.value,
                startDate: startDate.value,
                endDate: endDate.value,
                format: format.value
            });
            if (!response?.success || !response.data) {
                throw new Error(response?.message || 'No se pudo generar el reporte.');
            }
            showReport(response.data);
        } catch (error) {
            console.error('[Analíticas] Error al generar el reporte:', error);
            showError(error.message || 'No se pudo generar el reporte.');
        } finally {
            generateButton.disabled = false;
            generateButton.textContent = 'Generar reporte';
        }
    }

    function showReport(report) {
        result.replaceChildren();
        result.hidden = false;
        result.className = 'report-result';

        const heading = document.createElement('strong');
        heading.textContent = `Reporte generado: ${report.fileName || report.reportType}`;
        result.appendChild(heading);

        if (report.hasData === false) {
            const emptyMessage = document.createElement('p');
            emptyMessage.textContent = 'No hay información para mostrar en el periodo seleccionado.';
            result.appendChild(emptyMessage);
        }

        if (report.format === 'excel' && typeof report.data?.csv === 'string') {
            const downloadButton = document.createElement('button');
            downloadButton.type = 'button';
            downloadButton.className = 'report-action';
            downloadButton.textContent = 'Descargar CSV para Excel';
            downloadButton.addEventListener('click', () => downloadCsv(report.data.csv, report.fileName));
            result.appendChild(downloadButton);
            return;
        }

        if (report.format === 'pdf' && typeof report.data?.html === 'string') {
            const printButton = document.createElement('button');
            printButton.type = 'button';
            printButton.className = 'report-action';
            printButton.textContent = 'Imprimir / Guardar como PDF';

            const preview = document.createElement('iframe');
            preview.className = 'report-preview';
            preview.title = 'Vista previa del reporte';
            preview.srcdoc = report.data.html;
            preview.hidden = true;

            printButton.addEventListener('click', () => {
                preview.hidden = false;
                preview.contentWindow?.focus();
                preview.contentWindow?.print();
            });
            result.append(printButton, preview);
            return;
        }

        const output = document.createElement('pre');
        output.className = 'report-json';
        output.textContent = JSON.stringify(report.data, null, 2);
        result.appendChild(output);
    }

    function showError(message) {
        result.replaceChildren();
        result.hidden = false;
        result.className = 'report-result report-error';
        result.textContent = message;
    }

    function downloadCsv(csv, fileName) {
        const blob = new Blob([csv], {type: 'text/csv;charset=utf-8'});
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = fileName || 'reporte.csv';
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.setTimeout(() => URL.revokeObjectURL(url), 1000);
    }

    function toDateInputValue(date) {
        return `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
    }
});
JS;

require_once __DIR__ . '/../layouts/admin-layout.php';

