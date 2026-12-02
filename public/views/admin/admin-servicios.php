<?php

/**
 * Gestión de Servicios - Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * CRUD de servicios del catálogo de la estética.
 * Todos los datos provienen de la base de datos real vía API.
 * NO hay datos simulados. Si la BD está vacía → se muestra "No hay servicios".
 */

define('ADMIN_LAYOUT_LOADED', true);

$pageTitle = 'Inventario de Servicios';
$pageSubtitle = 'Crea, edita o administra la oferta comercial visible para los clientes.';
$activeModule = 'servicios';

$extraCSS = <<<'CSS'
.service-form-aside { position: sticky; top: 24px; min-width: 0; }
.services-table-section { flex: 2; min-width: 0; }
.search-bar { display: flex; gap: 12px; align-items: center; margin-bottom: 16px; flex-wrap: wrap; }
.search-bar input { flex: 1; min-width: 200px; }
.search-bar__actions { display: flex; gap: 8px; }
.pagination-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-top: 16px; padding: 12px 4px 4px; border-top: 1px solid var(--color-border, #e5e7eb); }
.pagination-bar .page-info { font-size: 0.9em; color: var(--color-text-muted, #64748b); }
.pagination-bar .page-controls { display: flex; align-items: center; gap: 8px; }
.pagination-bar .page-controls button { padding: 6px 14px; }
.pagination-bar .page-indicator { font-size: 0.85rem; font-weight: 600; color: var(--color-text-body, #475569); padding: 0 6px; }
.srv-action-btns { display: inline-flex; gap: 6px; justify-content: center; }
.srv-btn-label { display: none; }

/* ── Acceso contextual a gestión de categorías ──────────────── */
.cat-label-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 6px;
}
.cat-manage-trigger {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 4px 10px;
    font-size: 0.78rem;
    font-weight: 600;
    color: var(--color-primary, #6b21a8);
    background: rgba(107, 33, 168, 0.08);
    border: 1px solid rgba(107, 33, 168, 0.22);
    border-radius: 999px;
    cursor: pointer;
    transition: background 0.15s ease, border-color 0.15s ease, transform 0.1s ease;
    min-height: 28px;
    white-space: nowrap;
}
.cat-manage-trigger:hover {
    background: rgba(107, 33, 168, 0.15);
    border-color: rgba(107, 33, 168, 0.4);
}
.cat-manage-trigger:active { transform: scale(0.98); }

/* ── Modal de Gestión de Categorías ─────────────────────────── */
.modal--categories {
    max-width: 600px;
    width: 94%;
    max-height: 90dvh;
    padding: 0;
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.modal--categories .modal__header {
    padding: 18px 22px 14px;
    margin-bottom: 0;
    flex-shrink: 0;
}
.modal--categories .modal__close {
    min-width: 36px;
    min-height: 36px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
}
.cat-modal-body {
    padding: 18px 22px 22px;
    overflow-y: auto;
    overscroll-behavior: contain;
    flex: 1;
}
.cat-form-card {
    background: #f8fafc;
    border: 1px solid var(--color-border, #e2e8f0);
    border-radius: 10px;
    padding: 16px;
    margin-bottom: 20px;
}
.cat-form-card__title {
    margin: 0 0 12px 0;
    font-size: 0.92rem;
    font-weight: 700;
    color: var(--color-text-dark, #1e293b);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
}
.cat-form-grid {
    display: grid;
    grid-template-columns: 1fr;
    gap: 12px;
}
.cat-form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 12px;
    flex-wrap: wrap;
}
.cat-inline-error {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 0.82rem;
    margin-top: 10px;
    display: none;
}
.cat-inline-error.is-visible { display: block; }
.cat-list-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 10px;
}
.cat-list-title {
    font-size: 0.85rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: var(--color-text-muted, #64748b);
    margin: 0;
}
.cat-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.cat-item {
    border: 1px solid var(--color-border, #e2e8f0);
    border-radius: 10px;
    padding: 12px 14px;
    background: #ffffff;
    transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.cat-item--editing {
    border-color: var(--color-primary, #6b21a8);
    box-shadow: 0 0 0 2px rgba(107, 33, 168, 0.12);
}
.cat-item__main {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}
.cat-item__info { min-width: 0; flex: 1; }
.cat-item__title-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}
.cat-item__name {
    font-weight: 700;
    font-size: 0.95rem;
    color: var(--color-text-dark, #0f172a);
    word-break: break-word;
}
.cat-item__desc {
    margin: 4px 0 0 0;
    font-size: 0.82rem;
    color: var(--color-text-muted, #64748b);
    word-break: break-word;
}
.cat-item__actions {
    display: flex;
    gap: 6px;
    flex-shrink: 0;
}
.cat-delete-confirm {
    margin-top: 12px;
    padding: 12px;
    border-radius: 8px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    font-size: 0.84rem;
    color: #92400e;
}
.cat-delete-confirm--danger {
    background: #fef2f2;
    border-color: #fecaca;
    color: #991b1b;
}
.cat-delete-confirm__actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 10px;
    flex-wrap: wrap;
}

@media (max-width: 992px) {
    .service-form-aside { position: static; width: 100%; }
}

@media (max-width: 768px) {
    .search-bar { flex-direction: column; align-items: stretch; gap: 8px; }
    .search-bar input { width: 100%; min-width: 0; flex: none; }
    .search-bar__actions { width: 100%; }
    .search-bar__actions .btn { flex: 1; justify-content: center; min-height: 38px; }

    .services-table-section .table-container { border: none; overflow: visible; }
    .srv-table, .srv-table tbody, .srv-table tr, .srv-table td { display: block; width: 100%; }
    .srv-table thead { display: none; }
    .srv-table tbody tr {
        background: #fff;
        border: 1px solid var(--color-border, #e2e8f0);
        border-radius: 10px;
        padding: 12px;
        margin-bottom: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .srv-table tbody tr:last-child { margin-bottom: 0; }
    .srv-table tbody td {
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
    .srv-table tbody td::before {
        content: attr(data-label);
        font-weight: 600;
        color: var(--color-text-muted, #64748b);
        font-size: 0.75rem;
        text-align: left;
        flex-shrink: 0;
    }
    .srv-table tbody td.srv-cell-primary {
        flex-direction: column;
        align-items: flex-start;
        text-align: left !important;
        font-size: 0.96rem !important;
        padding-bottom: 8px !important;
    }
    .srv-table tbody td.srv-cell-primary::before { margin-bottom: 2px; }
    .srv-table tbody td.srv-cell-actions {
        border-bottom: none;
        padding-top: 10px !important;
        padding-bottom: 0 !important;
        justify-content: flex-end;
    }
    .srv-table tbody td.srv-cell-actions::before { display: none; }
    .srv-table tbody td.srv-cell-empty {
        display: block;
        text-align: center !important;
        border-bottom: none;
        padding: 16px 8px !important;
    }
    .srv-table tbody td.srv-cell-empty::before { display: none; }

    .srv-action-btns { width: 100%; }
    .srv-action-btns .btn {
        flex: 1;
        min-height: 36px;
        justify-content: center;
        border: 1px solid var(--color-border, #e2e8f0);
        background: #f8fafc;
    }
    .srv-btn-label { display: inline; margin-left: 4px; font-size: 0.8rem; font-weight: 600; }

    .pagination-bar { flex-direction: column; align-items: stretch; text-align: center; }
    .pagination-bar .page-controls { justify-content: center; flex-wrap: wrap; }
    .pagination-bar .page-controls .btn { flex: 1; min-height: 38px; justify-content: center; }
    .service-form-aside .btn { min-height: 40px; }

    .cat-manage-trigger { min-height: 36px; padding: 6px 12px; font-size: 0.82rem; }
    .modal--categories { width: 96%; max-height: 92dvh; border-radius: 14px; }
    .modal--categories .modal__header { padding: 14px 16px 12px; }
    .cat-modal-body { padding: 14px 16px 18px; }
    .cat-form-actions { flex-direction: column-reverse; }
    .cat-form-actions .btn { width: 100%; min-height: 42px; justify-content: center; }
    .cat-item__main { flex-direction: column; align-items: stretch; gap: 10px; }
    .cat-item__actions { width: 100%; }
    .cat-item__actions .btn { flex: 1; min-height: 40px; justify-content: center; }
    .cat-delete-confirm__actions { flex-direction: column-reverse; }
    .cat-delete-confirm__actions .btn { width: 100%; min-height: 40px; justify-content: center; }
}
CSS;

ob_start();
?>

<!-- Barra de búsqueda -->
<div class="search-bar">
    <input type="text" id="searchInput" class="form-control" placeholder="Buscar servicio por nombre...">
    <div class="search-bar__actions">
        <button type="button" class="btn btn--primary btn--sm" onclick="buscarServicios()">Buscar</button>
        <button type="button" class="btn btn--outline btn--sm" onclick="limpiarBusqueda()">Limpiar</button>
    </div>
</div>

<div class="layout-split">
    <!-- Tabla de servicios -->
    <section class="card services-table-section">
        <div class="table-container">
            <table class="table srv-table" id="tablaServicios">
                <thead>
                    <tr>
                        <th>Nombre del Servicio</th>
                        <th>Categoría</th>
                        <th>Precio</th>
                        <th>Duración</th>
                        <th>Estado</th>
                        <th style="text-align: center;">Acciones</th>
                    </tr>
                </thead>
                <tbody id="serviciosTbody">
                    <tr>
                        <td colspan="6" class="srv-cell-empty text-center text-muted p-5">Cargando servicios...</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        <div class="pagination-bar" id="paginationBar">
            <span class="page-info" id="pageInfo">—</span>
            <div class="page-controls" id="pageControls"></div>
        </div>
    </section>

    <!-- Formulario lateral -->
    <aside class="card service-form-aside" style="flex: 1;">
        <h3 class="card__title" id="formTitle">Agregar Nuevo Servicio</h3>
        <form id="servicioForm" novalidate>
            <input type="hidden" id="servicio_id" value="">

            <div class="form-group">
                <label for="nombre" class="form-label">Nombre del Servicio</label>
                <input type="text" id="nombre" class="form-control" placeholder="Ej. Pedicure Spa" required maxlength="150">
            </div>

            <div class="form-group">
                <div class="cat-label-row">
                    <label for="categoria" class="form-label" style="margin-bottom: 0;">Categoría</label>
                    <button type="button" id="btnOpenCategoriesModal" class="cat-manage-trigger" title="Crear, editar o eliminar categorías">
                        <span>+ Gestionar categorías</span>
                    </button>
                </div>
                <select id="categoria" class="form-control" required>
                    <option value="">Seleccionar categoría...</option>
                </select>
            </div>

            <div class="form-group">
                <label for="precio" class="form-label">Precio ($)</label>
                <input type="number" step="0.01" min="0" id="precio" class="form-control" placeholder="Ej. 20.00" required oninput="this.value = !!this.value && Math.abs(this.value) >= 0 ? parseFloat(this.value).toFixed(2) : null">
            </div>

            <div class="form-group">
                <label for="duracion" class="form-label">Duración (Minutos)</label>
                <select id="duracion" class="form-control" required>
                    <option value="">Seleccionar duración...</option>
                    <option value="15">15 minutos</option>
                    <option value="30">30 minutos</option>
                    <option value="45">45 minutos</option>
                    <option value="60">60 minutos</option>
                    <option value="90">90 minutos</option>
                    <option value="120">120 minutos</option>
                </select>
            </div>

            <div class="form-group">
                <label for="descripcion" class="form-label">Descripción (opcional)</label>
                <textarea id="descripcion" class="form-control" rows="3" placeholder="Breve descripción del servicio..." maxlength="500"></textarea>
            </div>

            <div class="d-flex gap-2">
                <button type="button" class="btn btn--outline" style="flex: 1;" onclick="limpiarFormulario()">Limpiar</button>
                <button type="submit" class="btn btn--primary" style="flex: 1;" id="btnGuardar">Guardar</button>
            </div>
        </form>
        <div id="serviceMediaPanel"></div>
        <div id="serviceRecommendationsPanel"></div>
    </aside>
</div>

<!-- Modal: Gestión Integral de Categorías -->
<div class="modal-overlay" id="modalCategories" role="dialog" aria-modal="true" aria-labelledby="modalCategoriesTitle">
    <div class="modal modal--categories">
        <div class="modal__header">
            <h3 class="modal__title" id="modalCategoriesTitle">Gestionar Categorías</h3>
            <button type="button" class="modal__close" id="btnCloseCategoriesModal" aria-label="Cerrar modal">&times;</button>
        </div>
        <div class="cat-modal-body">
            <!-- Formulario Crear / Editar Categoría -->
            <form id="categoryForm" class="cat-form-card" novalidate>
                <input type="hidden" id="catEditId" value="">
                <div class="cat-form-card__title">
                    <span id="catFormTitle">Nueva Categoría</span>
                    <span id="catFormBadge" class="badge badge--info" style="display:none;">Modo edición</span>
                </div>
                <div class="cat-form-grid">
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="catNameInput" class="form-label">Nombre de la Categoría <span style="color:#dc2626;">*</span></label>
                        <input type="text" id="catNameInput" class="form-control" placeholder="Ej. Cejas y Pestañas" maxlength="100" required>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <label for="catDescInput" class="form-label">Descripción (opcional)</label>
                        <input type="text" id="catDescInput" class="form-control" placeholder="Breve descripción de los tratamientos..." maxlength="255">
                    </div>
                </div>
                <div id="catFormError" class="cat-inline-error" role="alert"></div>
                <div class="cat-form-actions">
                    <button type="button" id="btnCancelCatEdit" class="btn btn--outline btn--sm" style="display:none;">Cancelar edición</button>
                    <button type="submit" id="btnSaveCategory" class="btn btn--primary btn--sm">Crear Categoría</button>
                </div>
            </form>

            <!-- Listado de Categorías Existentes -->
            <div class="cat-list-header">
                <h4 class="cat-list-title" id="catListTitle">Categorías existentes</h4>
            </div>
            <div id="categoriesModalList" class="cat-list">
                <p class="text-center text-muted" style="padding: 20px;">Cargando categorías...</p>
            </div>
        </div>
    </div>
</div>

<?php
$pageContent = ob_get_clean();

// ── JS específico — Se inyecta via $extraJS dentro del <body> ─────
$extraJS = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const api = window.adminApi;
    const alerts = window.adminAlerts;

    // ── Estado local ────────────────────────────────────────────
    let currentPage = 1;
    let totalPages = 1;
    let totalRecords = 0;
    let perPage = 15;
    let currentSearch = '';
    let editandoId = null;
    if (window.AdminMediaManager) {
        window.__serviceMediaMgr = new window.AdminMediaManager({ containerId: 'serviceMediaPanel', ownerType: 'service' });
        window.__serviceMediaMgr.clear();
    }
    if (window.AdminRecommendationsManager) {
        window.__serviceRecMgr = new window.AdminRecommendationsManager({ containerId: 'serviceRecommendationsPanel' });
    }

    // ── Cargar datos al iniciar ─────────────────────────────────
    cargarCategorias(); // Cargar categorías primero
    cargarServicios();

    // ── Debounce en la barra de búsqueda ──────────────────────
    document.getElementById('searchInput').addEventListener('input', (e) => {
        clearTimeout(window._searchTimeout);
        window._searchTimeout = setTimeout(() => {
            currentSearch = e.target.value.trim();
            currentPage = 1;
            cargarServicios();
        }, 400);
    });

    // ── Submit del formulario ──────────────────────────────────
    document.getElementById('servicioForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!api) { if (alerts) alerts.error('No hay conexión con la API.'); return; }

        const payload = {
            name: document.getElementById('nombre').value.trim(),
            category_id: parseInt(document.getElementById('categoria').value, 10),
            base_price: parseFloat(document.getElementById('precio').value),
            duration_minutes: parseInt(document.getElementById('duracion').value, 10),
            description: document.getElementById('descripcion').value.trim()
        };

        if (!payload.name) { alerts.error('El nombre del servicio es obligatorio.'); return; }
        if (!payload.category_id) { alerts.error('Seleccione una categoría.'); return; }
        if (isNaN(payload.base_price) || payload.base_price <= 0) { alerts.error('El precio debe ser mayor a 0.'); return; }
        if (!payload.duration_minutes || payload.duration_minutes <= 0) { alerts.error('Seleccione una duración válida.'); return; }

        const btn = document.getElementById('btnGuardar');
        btn.disabled = true;
        btn.textContent = 'Procesando...';

        try {
            let response;
            if (editandoId) {
                response = await api.put('/catalog/services/' + editandoId, payload);
            } else {
                response = await api.post('/catalog/services', payload);
            }

            if (!response.success) {
                throw new Error(response.detail || 'No se pudo actualizar el servicio.');
            }

            alerts.success(editandoId ? 'Servicio actualizado correctamente.' : 'Nuevo servicio creado.');
            limpiarFormulario();
            await cargarServicios();

        } catch (error) {
            alerts.error(error.message || 'Error al guardar el servicio.');
        } finally {
            btn.disabled = false;
            btn.textContent = editandoId ? 'Actualizar' : 'Guardar';
        }
    });

    // ── Funciones de carga ──────────────────────────────────────

    async function cargarServicios() {
        try {
            if (!api) { renderEmptyState(); return; }

            const queryParams = '?page=' + currentPage + '&per_page=' + perPage + '&search=' + encodeURIComponent(currentSearch);
            const response = await api.get('/catalog/services' + queryParams);

            if (response.success) {
                const servicios = response.data ?? [];
                const meta = response.meta ?? {};
                totalPages = meta.total_pages ?? 1;
                totalRecords = meta.total_records ?? 0;
                currentPage = meta.current_page ?? 1;

                // Si por eliminación o paginación la página actual supera el total de páginas, re-ajustar
                if (currentPage > totalPages && totalPages > 0) {
                    currentPage = totalPages;
                    await cargarServicios();
                    return;
                }

                renderServicios(servicios);
                renderPaginacion();
                return;
            }
        } catch (error) {
            console.warn('[Servicios] Error:', error.message);
        }
        renderEmptyState();
    }

    // ── Cargar categorías para el select ──────────────────────
    let categorias = []; // Almacenar categorías para uso posterior

    function populateCategorySelect(cats, preferredId = null) {
        const select = document.getElementById('categoria');
        const prevValue = preferredId !== null ? String(preferredId) : select.value;

        select.innerHTML = '<option value="">Seleccionar categoría...</option>';
        cats.forEach(cat => {
            const option = document.createElement('option');
            const id = String(cat.category_id ?? cat.id);
            option.value = id;
            option.textContent = cat.name ?? '';
            select.appendChild(option);
        });

        if (prevValue && Array.from(select.options).some(opt => opt.value === prevValue)) {
            select.value = prevValue;
        }
    }

    async function cargarCategorias(preferredId = null) {
        try {
            if (!api) { console.warn('[Servicios] API no disponible para categorías.'); return; }
            const response = await api.get('/catalog/categories');
            if (response.success && response.data) {
                categorias = response.data;
                populateCategorySelect(categorias, preferredId);
            }
        } catch (error) {
            console.error('[Servicios] Error al cargar categorías:', error.message);
            if (alerts) alerts.error('Error al cargar las categorías de servicios.');
        }
    }

    // ── Renderizado ────────────────────────────────────────────

    function renderServicios(servicios) {
        const tbody = document.getElementById('serviciosTbody');

        if (!servicios || !servicios.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="srv-cell-empty text-center text-muted p-5">No hay servicios registrados.</td></tr>';
            return;
        }

        const statusMap = { 1: { label: 'Activo', class: 'badge--success' }, 0: { label: 'Inactivo', class: 'badge--neutral' } };

        tbody.innerHTML = servicios.map(s => {
            const status = statusMap[s.is_active ?? 0] || { label: '—', class: 'badge--neutral' };
            const price = new Intl.NumberFormat('es-CO', {
                style: 'currency',
                currency: 'COP',
                minimumFractionDigits: 0
            }).format(s.base_price ?? 0);
            const dur = (s.duration_minutes ?? 0) + ' min';
            const catName = escapeHtml(s.category_name ?? '—');
            const isActive = !!s.is_active;

            return `<tr id="service-row-${s.service_id}">
                <td data-label="Servicio" class="srv-cell-primary fw-bold">${escapeHtml(s.name ?? '')}</td>
                <td data-label="Categoría">${catName}</td>
                <td data-label="Precio">${price}</td>
                <td data-label="Duración">${dur}</td>
                <td data-label="Estado"><span class="badge ${status.class}">${status.label}</span></td>
                <td data-label="Acciones" class="srv-cell-actions" style="text-align: center;">
                    <div class="srv-action-btns">
                        <button type="button" class="btn btn--ghost btn--sm" data-action="edit" title="Editar" aria-label="Editar">✏️<span class="srv-btn-label">Editar</span></button>
                        <button type="button" class="btn btn--ghost btn--sm" data-action="toggle" data-active="${isActive ? '1' : '0'}" title="Cambiar estado" aria-label="Cambiar estado">${isActive ? '⏸️' : '▶️'}<span class="srv-btn-label">${isActive ? 'Pausar' : 'Activar'}</span></button>
                    </div>
                </td>
            </tr>`;
        }).join('');
    }

    // Listener delegado para las acciones de la tabla
    document.getElementById('serviciosTbody').addEventListener('click', (e) => {
        const btn = e.target.closest('button');
        if (!btn) return;

        const row = btn.closest('tr');
        const id = row.id.split('-')[2];
        const action = btn.dataset.action;

        if (action === 'edit') {
            editarServicio(id);
        } else if (action === 'toggle') {
            const isActive = btn.dataset.active === '1';
            toggleEstadoServicio(id, isActive ? 0 : 1);
        }
    });

    function renderPaginacion() {
        const info = document.getElementById('pageInfo');
        const controls = document.getElementById('pageControls');

        if (totalRecords === 0) { info.textContent = '— Sin resultados'; controls.innerHTML = ''; return; }

        const start = (currentPage - 1) * perPage + 1;
        const end = Math.min(currentPage * perPage, totalRecords);
        info.textContent = 'Mostrando ' + start + '–' + end + ' de ' + totalRecords + ' servicios';

        let html = '<button class="btn btn--outline btn--sm" onclick="irPagina(' + (currentPage - 1) + ')" ' + (currentPage <= 1 ? 'disabled' : '') + '>← Anterior</button>';
        html += '<span class="page-indicator">Página ' + currentPage + ' de ' + totalPages + '</span>';
        html += '<button class="btn btn--outline btn--sm" onclick="irPagina(' + (currentPage + 1) + ')" ' + (currentPage >= totalPages ? 'disabled' : '') + '>Siguiente →</button>';
        controls.innerHTML = html;
    }

    function renderEmptyState() {
        document.getElementById('serviciosTbody').innerHTML = '<tr><td colspan="6" class="srv-cell-empty text-center text-muted p-5">No hay servicios registrados.</td></tr>';
        document.getElementById('pageInfo').textContent = '— Sin resultados';
        document.getElementById('pageControls').innerHTML = '';
    }

    // ── Acciones del usuario ────────────────────────────────────

    window.buscarServicios = function() {
        currentSearch = document.getElementById('searchInput').value.trim();
        currentPage = 1;
        cargarServicios();
    };

    window.limpiarBusqueda = function() {
        document.getElementById('searchInput').value = '';
        currentSearch = '';
        currentPage = 1;
        cargarServicios();
    };

    window.irPagina = function(page) {
        if (page < 1 || page > totalPages) return;
        currentPage = page;
        cargarServicios();
    };

    window.editarServicio = async function(id) {
        if (!api) return;
        try {
            const response = await api.get('/catalog/services/' + id);
            if (response.success && response.data) {
                const s = response.data;
                editandoId = s.service_id;
                document.getElementById('servicio_id').value = s.service_id;
                document.getElementById('nombre').value = s.name ?? '';
                document.getElementById('categoria').value = s.category_id ?? '';
                document.getElementById('precio').value = s.base_price ?? '';
                document.getElementById('duracion').value = s.duration_minutes ?? '';
                document.getElementById('descripcion').value = s.description ?? '';
                document.getElementById('formTitle').textContent = 'Modificar Servicio';
                document.getElementById('btnGuardar').textContent = 'Actualizar';
                document.getElementById('nombre').focus();
                if (window.__serviceMediaMgr) window.__serviceMediaMgr.setOwner('service', s.service_id);
                if (window.__serviceRecMgr) window.__serviceRecMgr.setService(s.service_id);
                
                // Scroll suave al formulario para mejor UX
                document.querySelector('.service-form-aside').scrollIntoView({ behavior: 'smooth' });
            }
        } catch (error) {
            console.error('[Servicios] Error al obtener detalle:', error);
            if (alerts) alerts.error('Error al cargar el servicio para editar.');
        }
    };

    window.toggleEstadoServicio = async function(id, nuevoEstado) {
        const action = nuevoEstado ? 'activar' : 'desactivar';
        if (!confirm(`¿Está seguro de que desea ${action} este servicio?`)) return;

        if (!api) return;
        try {
            const response = await api.patch('/catalog/services/' + id, { is_active: nuevoEstado });
            if (response.success) {
                if (alerts) alerts.success(nuevoEstado ? 'Servicio activado.' : 'Servicio desactivado.');
                await cargarServicios();
            } else {
                throw new Error(response.detail || 'No se pudo cambiar el estado.');
            }
        } catch (error) {
            if (alerts) alerts.error(error.message || 'Error al cambiar el estado.');
        }
    };

    window.limpiarFormulario = function() {
        document.getElementById('servicioForm').reset();
        document.getElementById('servicio_id').value = '';
        editandoId = null;
        document.getElementById('formTitle').textContent = 'Agregar Nuevo Servicio';
        document.getElementById('btnGuardar').textContent = 'Guardar';
        if (window.__serviceMediaMgr) window.__serviceMediaMgr.clear();
        if (window.__serviceRecMgr) window.__serviceRecMgr.clear();
    };

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // ── Gestión Integral de Categorías (Modal CRUD) ────────────
    const modalCategories = document.getElementById('modalCategories');
    const categoryForm = document.getElementById('categoryForm');
    const catEditIdInput = document.getElementById('catEditId');
    const catNameInput = document.getElementById('catNameInput');
    const catDescInput = document.getElementById('catDescInput');
    const catFormTitle = document.getElementById('catFormTitle');
    const catFormBadge = document.getElementById('catFormBadge');
    const catFormError = document.getElementById('catFormError');
    const btnCancelCatEdit = document.getElementById('btnCancelCatEdit');
    const btnSaveCategory = document.getElementById('btnSaveCategory');
    const categoriesModalList = document.getElementById('categoriesModalList');
    const catListTitle = document.getElementById('catListTitle');

    let modalCategoriesData = [];
    let pendingDeleteCategoryId = null;

    function showCatFormError(msg) {
        if (!msg) {
            catFormError.textContent = '';
            catFormError.classList.remove('is-visible');
            return;
        }
        catFormError.textContent = msg;
        catFormError.classList.add('is-visible');
    }

    function resetCategoryForm() {
        categoryForm.reset();
        catEditIdInput.value = '';
        catFormTitle.textContent = 'Nueva Categoría';
        catFormBadge.style.display = 'none';
        btnCancelCatEdit.style.display = 'none';
        btnSaveCategory.textContent = 'Crear Categoría';
        showCatFormError('');
        renderCategoriesModalList();
    }

    function startEditCategory(categoryId) {
        const cat = modalCategoriesData.find(c => Number(c.category_id) === Number(categoryId));
        if (!cat) return;

        pendingDeleteCategoryId = null;
        catEditIdInput.value = cat.category_id;
        catNameInput.value = cat.name ?? '';
        catDescInput.value = cat.description ?? '';
        catFormTitle.textContent = 'Editando: ' + (cat.name ?? '');
        catFormBadge.style.display = 'inline-block';
        btnCancelCatEdit.style.display = 'inline-flex';
        btnSaveCategory.textContent = 'Guardar Cambios';
        showCatFormError('');
        renderCategoriesModalList();
        catNameInput.focus();
    }

    async function cargarCategoriasModal(preferredSelectId = null) {
        if (!api) return;
        categoriesModalList.innerHTML = '<p class="text-center text-muted" style="padding: 18px;">Cargando categorías...</p>';
        try {
            const response = await api.get('/admin/catalog/categories');
            if (response.success && Array.isArray(response.data)) {
                modalCategoriesData = response.data;
                categorias = response.data;
                populateCategorySelect(categorias, preferredSelectId);
                catListTitle.textContent = `Categorías existentes (${modalCategoriesData.length})`;
                renderCategoriesModalList();
                return;
            }
            throw new Error(response.detail || 'No se pudieron cargar las categorías.');
        } catch (error) {
            categoriesModalList.innerHTML = `<div class="cat-inline-error is-visible">${escapeHtml(error.message || 'Error al cargar categorías.')}</div>`;
        }
    }

    function renderCategoriesModalList() {
        const editingId = catEditIdInput.value ? Number(catEditIdInput.value) : null;

        if (!modalCategoriesData.length) {
            categoriesModalList.innerHTML = '<p class="text-center text-muted" style="padding: 20px;">No hay categorías registradas aún. Crea la primera arriba.</p>';
            return;
        }

        categoriesModalList.innerHTML = modalCategoriesData.map(cat => {
            const id = Number(cat.category_id);
            const count = Number(cat.services_count ?? 0);
            const isEditingThis = editingId === id;
            const isConfirmingDelete = pendingDeleteCategoryId === id;

            const badgeClass = count > 0 ? 'badge--info' : 'badge--neutral';
            const countLabel = count === 1 ? '1 servicio' : `${count} servicios`;
            const descHtml = cat.description
                ? `<p class="cat-item__desc">${escapeHtml(cat.description)}</p>`
                : '';

            let deleteConfirmHtml = '';
            if (isConfirmingDelete) {
                if (count > 0) {
                    const otherCats = modalCategoriesData.filter(c => Number(c.category_id) !== id);
                    if (otherCats.length > 0) {
                        const optionsHtml = otherCats
                            .map(c => `<option value="${Number(c.category_id)}">${escapeHtml(c.name)}</option>`)
                            .join('');
                        deleteConfirmHtml = `
                            <div class="cat-delete-confirm">
                                <strong>⚠️ Atención:</strong> Esta categoría tiene <strong>${count}</strong> servicio(s) asociado(s). Para evitar registros huérfanos, selecciona a qué categoría reasignarlos antes de eliminarla:
                                <div class="form-group" style="margin: 10px 0 0 0;">
                                    <select class="form-control cat-reassign-select" data-source-id="${id}">
                                        <option value="">Seleccionar categoría destino...</option>
                                        ${optionsHtml}
                                    </select>
                                </div>
                                <div class="cat-delete-confirm__actions">
                                    <button type="button" class="btn btn--outline btn--sm" data-cat-action="cancel-delete">Cancelar</button>
                                    <button type="button" class="btn btn--danger btn--sm" data-cat-action="confirm-delete" data-id="${id}">Reasignar y Eliminar</button>
                                </div>
                            </div>
                        `;
                    } else {
                        deleteConfirmHtml = `
                            <div class="cat-delete-confirm cat-delete-confirm--danger">
                                <strong>No se puede eliminar:</strong> Es la única categoría existente y tiene ${count} servicio(s) asociado(s). Crea otra categoría primero para poder reasignarlos.
                                <div class="cat-delete-confirm__actions">
                                    <button type="button" class="btn btn--outline btn--sm" data-cat-action="cancel-delete">Entendido</button>
                                </div>
                            </div>
                        `;
                    }
                } else {
                    deleteConfirmHtml = `
                        <div class="cat-delete-confirm cat-delete-confirm--danger">
                            ¿Seguro que deseas eliminar la categoría <strong>${escapeHtml(cat.name)}</strong>? Esta acción no se puede deshacer.
                            <div class="cat-delete-confirm__actions">
                                <button type="button" class="btn btn--outline btn--sm" data-cat-action="cancel-delete">Cancelar</button>
                                <button type="button" class="btn btn--danger btn--sm" data-cat-action="confirm-delete" data-id="${id}">Sí, eliminar</button>
                            </div>
                        </div>
                    `;
                }
            }

            return `
                <div class="cat-item ${isEditingThis ? 'cat-item--editing' : ''}" data-cat-id="${id}">
                    <div class="cat-item__main">
                        <div class="cat-item__info">
                            <div class="cat-item__title-row">
                                <span class="cat-item__name">${escapeHtml(cat.name)}</span>
                                <span class="badge ${badgeClass}">${countLabel}</span>
                            </div>
                            ${descHtml}
                        </div>
                        <div class="cat-item__actions">
                            <button type="button" class="btn btn--outline btn--sm" data-cat-action="edit" data-id="${id}" title="Editar categoría">✏️ Editar</button>
                            <button type="button" class="btn btn--outline-danger btn--sm" data-cat-action="ask-delete" data-id="${id}" title="Eliminar categoría">🗑️ Eliminar</button>
                        </div>
                    </div>
                    ${deleteConfirmHtml}
                </div>
            `;
        }).join('');
    }

    function openCategoriesModal() {
        pendingDeleteCategoryId = null;
        resetCategoryForm();
        modalCategories.classList.add('modal-overlay--visible');
        cargarCategoriasModal();
        setTimeout(() => catNameInput.focus(), 120);
    }

    function closeCategoriesModal() {
        modalCategories.classList.remove('modal-overlay--visible');
        pendingDeleteCategoryId = null;
        resetCategoryForm();
    }

    document.getElementById('btnOpenCategoriesModal')?.addEventListener('click', openCategoriesModal);
    document.getElementById('btnCloseCategoriesModal')?.addEventListener('click', closeCategoriesModal);
    btnCancelCatEdit?.addEventListener('click', resetCategoryForm);

    modalCategories?.addEventListener('click', (e) => {
        if (e.target === modalCategories) closeCategoriesModal();
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modalCategories?.classList.contains('modal-overlay--visible')) {
            closeCategoriesModal();
        }
    });

    // Crear o Editar Categoría
    categoryForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        showCatFormError('');

        if (!api) { showCatFormError('No hay conexión con la API.'); return; }

        const editId = catEditIdInput.value ? Number(catEditIdInput.value) : null;
        const name = catNameInput.value.trim();
        const description = catDescInput.value.trim();

        if (name.length < 2) {
            showCatFormError('El nombre debe tener al menos 2 caracteres.');
            catNameInput.focus();
            return;
        }

        const originalBtnText = btnSaveCategory.textContent;
        btnSaveCategory.disabled = true;
        btnSaveCategory.textContent = 'Guardando...';

        try {
            const payload = { name, description };
            let response;

            if (editId) {
                response = await api.put('/admin/catalog/categories/' + editId, payload);
            } else {
                response = await api.post('/admin/catalog/categories', payload);
            }

            if (!response.success) {
                throw new Error(response.detail || 'No se pudo guardar la categoría.');
            }

            const savedCat = response.data || {};
            const preferredId = !editId && savedCat.category_id ? savedCat.category_id : null;

            resetCategoryForm();
            await cargarCategoriasModal(preferredId);
            await cargarServicios();

            if (alerts) {
                alerts.success(editId ? 'Categoría actualizada correctamente.' : 'Categoría creada y seleccionada en el formulario.');
            }
        } catch (error) {
            showCatFormError(error.message || 'Ocurrió un error al guardar la categoría.');
        } finally {
            btnSaveCategory.disabled = false;
            if (!catEditIdInput.value) {
                btnSaveCategory.textContent = 'Crear Categoría';
            } else {
                btnSaveCategory.textContent = originalBtnText;
            }
        }
    });

    // Acciones delegadas en la lista de categorías (Editar, Pedir eliminación, Confirmar eliminación)
    categoriesModalList?.addEventListener('click', async (e) => {
        const btn = e.target.closest('button[data-cat-action]');
        if (!btn) return;

        const action = btn.dataset.catAction;
        const id = btn.dataset.id ? Number(btn.dataset.id) : null;

        if (action === 'edit' && id) {
            startEditCategory(id);
            return;
        }

        if (action === 'ask-delete' && id) {
            pendingDeleteCategoryId = id;
            renderCategoriesModalList();
            return;
        }

        if (action === 'cancel-delete') {
            pendingDeleteCategoryId = null;
            renderCategoriesModalList();
            return;
        }

        if (action === 'confirm-delete' && id) {
            const card = btn.closest('.cat-item');
            const reassignSelect = card?.querySelector('.cat-reassign-select');
            let query = '';

            if (reassignSelect) {
                const targetId = Number(reassignSelect.value);
                if (!targetId) {
                    if (alerts) alerts.error('Selecciona una categoría destino para reasignar los servicios.');
                    reassignSelect.focus();
                    return;
                }
                query = '?reassign_to_category_id=' + encodeURIComponent(targetId);
            }

            btn.disabled = true;
            btn.textContent = 'Eliminando...';

            try {
                const response = await api.delete('/admin/catalog/categories/' + id + query);
                if (!response.success) {
                    throw new Error(response.detail || 'No se pudo eliminar la categoría.');
                }

                // Si la categoría eliminada estaba seleccionada en el formulario de servicios, actualizarla
                const currentServiceCat = document.getElementById('categoria').value;
                let nextPreferred = null;
                if (Number(currentServiceCat) === id) {
                    nextPreferred = reassignSelect ? Number(reassignSelect.value) : '';
                }

                pendingDeleteCategoryId = null;
                if (Number(catEditIdInput.value) === id) {
                    resetCategoryForm();
                }

                await cargarCategoriasModal(nextPreferred);
                await cargarServicios();

                if (alerts) {
                    alerts.success(response.message || 'Categoría eliminada correctamente.');
                }
            } catch (error) {
                if (alerts) alerts.error(error.message || 'Error al eliminar la categoría.');
                btn.disabled = false;
                btn.textContent = reassignSelect ? 'Reasignar y Eliminar' : 'Sí, eliminar';
            }
        }
    });
});
JS;

// ── Incluir el layout — $extraJS ya está configurado ──────────────
require_once __DIR__ . '/../layouts/admin-layout.php';

