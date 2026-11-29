<?php

/**
 * Gestión de Promociones - Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Creación y administración de campañas de descuento y códigos promocionales.
 * Consume: /api/v1/catalog/promotions
 */

define('ADMIN_LAYOUT_LOADED', true);

$pageTitle = 'Estrategias y Promociones';
$pageSubtitle = 'Diseñe campañas de marketing digital y códigos de descuento para el autoservicio del cliente.';
$activeModule = 'promociones';

$extraCSS = <<<CSS
.promo-form-section {
    flex: 1;
    height: fit-content;
    position: sticky;
    top: 24px;
    min-width: 0;
}
.promo-history-section {
    flex: 2;
    min-width: 0;
}
.promo-history-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 16px;
}
.promo-code {
    font-family: 'Courier New', monospace;
    font-weight: 700;
    letter-spacing: 1px;
    color: var(--color-accent);
    background-color: var(--color-primary-light);
    padding: 2px 8px;
    border-radius: var(--radius-sm);
    font-size: 0.9rem;
}
.promo-btn-label { display: none; }

@media (max-width: 992px) {
    .promo-form-section { position: static; width: 100%; }
    .promo-history-section { width: 100%; }
}

@media (max-width: 768px) {
    .promo-history-header { flex-direction: column; align-items: stretch; }
    .promo-history-header > div { width: 100%; }
    .promo-history-header select { width: 100% !important; }

    .promo-history-section .table-container { border: none; overflow: visible; }
    .promo-table, .promo-table tbody, .promo-table tr, .promo-table td { display: block; width: 100%; }
    .promo-table thead { display: none; }
    .promo-table tbody tr {
        background: #fff;
        border: 1px solid var(--color-border, #e2e8f0);
        border-radius: 10px;
        padding: 12px;
        margin-bottom: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .promo-table tbody tr:last-child { margin-bottom: 0; }
    .promo-table tbody td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 6px 0 !important;
        border-bottom: 1px solid #f1f5f9;
        white-space: normal !important;
        text-align: right !important;
        font-size: 0.85rem !important;
    }
    .promo-table tbody td::before {
        content: attr(data-label);
        font-weight: 600;
        color: var(--color-text-muted, #64748b);
        font-size: 0.75rem;
        text-align: left;
        flex-shrink: 0;
    }
    .promo-table tbody td.promo-cell-primary {
        flex-direction: column;
        align-items: flex-start;
        text-align: left !important;
        padding-bottom: 8px !important;
    }
    .promo-table tbody td.promo-cell-primary::before { margin-bottom: 4px; }
    .promo-table tbody td.promo-cell-actions {
        border-bottom: none;
        padding-top: 10px !important;
        padding-bottom: 0 !important;
        justify-content: flex-end;
    }
    .promo-table tbody td.promo-cell-actions::before { display: none; }
    .promo-table tbody td.promo-cell-actions .btn {
        width: 100%;
        min-height: 36px;
        justify-content: center;
        border: 1px solid var(--color-border, #e2e8f0);
        background: #f8fafc;
    }
    .promo-btn-label { display: inline; margin-left: 6px; font-size: 0.8rem; font-weight: 600; }
    .promo-table tbody td.promo-cell-empty {
        display: block;
        text-align: center !important;
        border-bottom: none;
        padding: 16px 8px !important;
    }
    .promo-table tbody td.promo-cell-empty::before { display: none; }
}
CSS;

// Leer el rol desde la cookie para verificar privilegios de edición.
$userRole = $_COOKIE['user_role'] ?? '';
$isAdmin = in_array($userRole, ['SUPER_ADMIN', 'MANAGER'], true);

ob_start();
?>

<div class="layout-split">
    <?php if ($isAdmin): ?>
    <!-- Formulario de creación (Solo Admin) -->
    <section class="card promo-form-section">
        <h3 class="card__title">Crear Nueva Campaña</h3>
        <form id="promoForm" novalidate>
            <!-- ... campos del formulario ... -->
            <button type="submit" class="btn btn--primary btn--block mt-4">Crear Campaña</button>
        </form>
    </section>
    <?php endif; ?>

    <!-- Historial de promociones -->
    <section class="card promo-history-section">
        <div class="promo-history-header">
            <h3 class="card__title" style="margin:0;border:none;padding:0;">Historial de Campañas</h3>
            <div>
                <select id="filtroEstado" class="form-control" style="width:auto;">
                    <option value="todos">Todas</option>
                    <option value="activas">Activas</option>
                    <option value="caducadas">Caducadas</option>
                    <option value="futuras">Futuras</option>
                </select>
            </div>
        </div>
        <div class="table-container">
            <table class="table promo-table">
                <thead>
                    <tr>
                        <th>Código</th>
                        <th>Descuento</th>
                        <th>Servicios</th>
                        <th>Periodo de Validez</th>
                        <th>Estado</th>
                        <?php if ($isAdmin): ?><th style="text-align:center;">Acciones</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody id="tablaPromociones">
                    <tr><td colspan="<?= $isAdmin ? 6 : 5 ?>" class="promo-cell-empty text-center text-muted p-5">Cargando promociones...</td></tr>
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

    let promociones = [];
    let servicios = [];

    // Inicializar
    cargarServiciosParaSelect();
    cargarPromociones();

        // Inyectar bandera de admin desde el contexto de la sesión o PHP
        const isAdmin = <?php echo json_encode($isAdmin); ?>;

        // Listener delegado para las acciones de la tabla
        if (isAdmin) {
            document.getElementById('tablaPromociones').addEventListener('click', (e) => {
                const btn = e.target.closest('button[title="Eliminar"]');
                if (!btn) return;
                const row = btn.closest('tr');
                const id = row.id.split('-')[2];
                eliminarPromocion(parseInt(id));
            });
        }

        // Validación dinámica de fechas
        const inputInicio = document.getElementById('fecha_inicio');
        const inputFin = document.getElementById('fecha_fin');

        inputInicio.addEventListener('change', () => {
            inputFin.min = inputInicio.value;
        });

        // Submit del formulario (Solo si es admin)
        if (isAdmin) {
            document.getElementById('promoForm').addEventListener('submit', async (e) => {
                e.preventDefault();

                const btnSubmit = e.target.querySelector('button[type="submit"]');
                const codigo = document.getElementById('codigo').value.toUpperCase().trim();
                const porcentaje = parseFloat(document.getElementById('porcentaje').value);
                const inicio = inputInicio.value;
                const fin = inputFin.value;

                if (!codigo || isNaN(porcentaje) || !inicio || !fin) {
                    alerts.error('Complete todos los campos obligatorios.');
                    return;
                }
                if (porcentaje < 1 || porcentaje > 100) {
                    alerts.error('El descuento debe estar entre 1% y 100%.');
                    return;
                }
                if (new Date(fin) < new Date(inicio)) {
                    alerts.error('La fecha de finalización no puede ser anterior a la de inicio.');
                    return;
                }

                // Obtener servicios seleccionados
                const selectEl = document.getElementById('serviciosSelect');
                const selectedServices = Array.from(selectEl.selectedOptions).map(o => parseInt(o.value));

                const payload = {
                    name: codigo,
                    discount_percentage: porcentaje,
                    start_date: inicio,
                    end_date: fin,
                    associated_services: selectedServices
                };

                btnSubmit.disabled = true;
                const textoOriginal = btnSubmit.textContent;
                btnSubmit.textContent = 'Registrando...';

                try {
                    if (api) {
                        const res = await api.post('/catalog/promotions', payload);
                        if (res.success) {
                            alerts.success('Campaña "' + codigo + '" registrada exitosamente.');
                            document.getElementById('promoForm').reset();
                            await cargarPromociones();
                            return;
                        } else {
                            throw new Error(res.detail || 'No se pudo registrar la campaña.');
                        }
                    }
                    alerts.success('Campaña "' + codigo + '" registrada (simulación).');
                    document.getElementById('promoForm').reset();
                } catch (error) {
                    alerts.error(error.message || 'Error al crear la campaña.');
                } finally {
                    btnSubmit.disabled = false;
                    btnSubmit.textContent = textoOriginal;
                }
            });
        }

    // Filtro de estado
    document.getElementById('filtroEstado').addEventListener('change', () => renderPromociones());

    /**
     * Carga servicios disponibles para el select
     */
    async function cargarServiciosParaSelect() {
        try {
            if (api) {
                const res = await api.get('/catalog/services');
                if (res.success && res.data) {
                    servicios = res.data;
                    renderServiciosSelect();
                    return;
                }
            }
        } catch (error) {
            console.warn('[Promociones] API servicios no disponible');
        }

        servicios = [
            { service_id: 1, name: 'Corte de Cabello' },
            { service_id: 2, name: 'Manicure Premium' },
            { service_id: 3, name: 'Limpieza Facial Completa' },
            { service_id: 4, name: 'Pedicure Spa' },
            { service_id: 5, name: 'Balayage Profesional' },
        ];
        renderServiciosSelect();
    }

    function renderServiciosSelect() {
        const select = document.getElementById('serviciosSelect');
        select.innerHTML = servicios.map(s =>
            \`<option value="\${s.service_id}">\${escapeHtml(s.name)}</option>\`
        ).join('');
    }

    /**
     * Carga las promociones desde la API
     */
    async function cargarPromociones() {
        try {
            if (api) {
                const res = await api.get('/catalog/promotions');
                if (res.success && res.data) {
                    promociones = res.data.map(p => ({
                        ...p,
                        status: calcularEstado(p.start_date, p.end_date),
                        services_count: p.associated_services_count || p.services_count || 0
                    }));
                    renderPromociones();
                    return;
                }
            }
        } catch (error) {
            console.warn('[Promociones] API no disponible:', error.message);
        }

        // Datos simulados
        promociones = [
            { promotion_id: 1, name: 'PRIMERACITA', discount_percentage: 10, start_date: '2026-01-01', end_date: '2026-12-31', services_count: 5, status: 'activa' },
            { promotion_id: 2, name: 'NAVIDADCM', discount_percentage: 25, start_date: '2025-12-15', end_date: '2025-12-30', services_count: 3, status: 'caducada' },
            { promotion_id: 3, name: 'VERANOCM26', discount_percentage: 15, start_date: '2026-07-01', end_date: '2026-08-31', services_count: 4, status: 'futura' },
            { promotion_id: 4, name: 'AMIGAS20', discount_percentage: 20, start_date: '2026-06-01', end_date: '2026-06-30', services_count: 2, status: 'activa' },
        ];
        renderPromociones();
    }

    /**
     * Calcula el estado de una promoción según sus fechas
     * @param {string} inicio
     * @param {string} fin
     * @returns {string}
     */
    function calcularEstado(inicio, fin) {
        const hoy = new Date();
        const ini = new Date(inicio);
        const fn = new Date(fin + 'T23:59:59');

        if (hoy < ini) return 'futura';
        if (hoy > fn) return 'caducada';
        return 'activa';
    }

    /**
     * Renderiza la tabla de promociones
     */
    function renderPromociones() {
        const tbody = document.getElementById('tablaPromociones');
        const filtro = document.getElementById('filtroEstado').value;

        let filtradas = promociones;
        if (filtro !== 'todos') {
            filtradas = promociones.filter(p => p.status === filtro);
        }

        if (!filtradas.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="promo-cell-empty text-center text-muted p-5">No hay promociones que coincidan con el filtro.</td></tr>';
            return;
        }

        const statusMap = {
            'activa':   { label: 'Activa',   class: 'badge--success' },
            'caducada': { label: 'Caducada', class: 'badge--neutral' },
            'futura':   { label: 'Futura',   class: 'badge--info' },
        };

        tbody.innerHTML = filtradas.map(p => {
            const status = statusMap[p.status] || { label: p.status, class: 'badge--neutral' };
            const fechaInicio = new Date(p.start_date).toLocaleDateString('es-CO');
            const fechaFin = new Date(p.end_date).toLocaleDateString('es-CO');

            return `
                <tr id="promo-row-\${p.promotion_id}">
                    <td class="promo-cell-primary" data-label="Código"><span class="promo-code">\${escapeHtml(p.name)}</span></td>
                    <td data-label="Descuento" class="fw-bold">\${p.discount_percentage}% OFF</td>
                    <td data-label="Servicios" class="text-muted">\${p.services_count} servicios</td>
                    <td data-label="Periodo de Validez" class="text-muted" style="font-size:0.85rem;">\${fechaInicio} — \${fechaFin}</td>
                    <td data-label="Estado"><span class="badge \${status.class}">\${status.label}</span></td>
                    \${isAdmin ? \`<td data-label="Acciones" class="promo-cell-actions" style="text-align:center;">
                        <button class="btn btn--ghost btn--sm" onclick="eliminarPromocion(\${p.promotion_id})" title="Eliminar">🗑️<span class="promo-btn-label">Eliminar</span></button>
                    </td>\` : ''}
                </tr>
            \`;
        }).join('');
    }

    /**
     * Elimina una promoción (baja lógica)
     * @param {number} id
     */
    window.eliminarPromocion = async function(id) {
        const promo = promociones.find(p => p.promotion_id === id);
        if (!promo) return;

        if (!confirm(\`¿Eliminar la campaña "\${promo.name}"? Esta acción desactivará el código de descuento permanentemente.\`)) return;

        try {
            if (api) {
                const res = await api.delete(\`/catalog/promotions/\${id}\`);
                if (res.success) {
                    alerts.success(\`Campaña "\${promo.name}" eliminada correctamente.\`);
                    promociones = promociones.filter(p => p.promotion_id !== id);
                    renderPromociones();
                    return;
                }
            }

            // Simulación
            promociones = promociones.filter(p => p.promotion_id !== id);
            renderPromociones();
            alerts.success(\`Campaña "\${promo.name}" eliminada (simulación).\`);
        } catch (error) {
            alerts.error(error.message || 'Error al eliminar la promoción.');
        }
    };

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
});
JS;

require_once __DIR__ . '/../layouts/admin-layout.php';

