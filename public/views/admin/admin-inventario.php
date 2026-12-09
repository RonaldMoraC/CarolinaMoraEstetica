<?php

/**
 * Gestión de Inventario - Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Módulo para control integral de productos, existencias, trazabilidad de movimientos
 * y borrado lógico con protección de integridad referencial.
 */

define('ADMIN_LAYOUT_LOADED', true);

$userRole = $_COOKIE['user_role'] ?? 'CLIENT';
$canEdit = in_array($userRole, ['SUPER_ADMIN', 'MANAGER'], true);

$pageTitle = 'Gestión de Inventario';
$pageSubtitle = 'Control de catálogo de productos, existencias en tiempo real y trazabilidad de movimientos.';
$activeModule = 'inventario';

$extraCSS = <<<'CSS'
.metrics-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px; margin-bottom: 24px; }
.metric-card { background: var(--color-surface, #fff); padding: 20px; border-radius: 12px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); display: flex; align-items: center; gap: 16px; min-width: 0; }
.metric-card__body { min-width: 0; flex: 1; }
.metric-icon { width: 48px; height: 48px; flex-shrink: 0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 1.25rem; }
.inv-actions-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; flex-wrap: wrap; gap: 12px; }
.inv-actions-buttons { display: flex; gap: 8px; flex-wrap: wrap; }
.search-filter-bar { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
.search-filter-bar input, .search-filter-bar select { flex: 1; min-width: 170px; }
.inv-tabs { display: flex; gap: 8px; margin-bottom: 16px; border-bottom: 2px solid var(--color-border, #e5e7eb); overflow-x: auto; -webkit-overflow-scrolling: touch; }
.inv-tab-btn { background: none; border: none; border-bottom: 3px solid transparent; padding: 10px 16px; font-weight: 600; cursor: pointer; white-space: nowrap; font-size: 0.92rem; }
.inv-tab-btn--active { border-bottom-color: var(--color-primary, #0284c7); color: inherit; }
.inv-tab-btn--inactive { color: #6b7280; }
.badge-stock { padding: 4px 10px; border-radius: 6px; font-size: 0.82rem; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; }
.badge-ok { background: #DCFCE7; color: #166534; }
.badge-bajo { background: #FEF3C7; color: #92400E; }
.badge-cero { background: #FEE2E2; color: #991B1B; }
.badge-inactivo { background: #F3F4F6; color: #4B5563; border: 1px solid #E5E7EB; }
.pagination-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-top: 16px; padding: 12px 4px 4px; border-top: 1px solid var(--color-border, #e5e7eb); }
.pagination-bar .page-info { font-size: 0.88rem; color: var(--color-text-muted, #64748b); }
.pagination-bar .page-controls { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
.pagination-bar .page-indicator { font-size: 0.85rem; font-weight: 600; color: var(--color-text-body, #475569); padding: 0 6px; }
.inv-modal-overlay { display: none; position: fixed; inset: 0; background: rgba(15,23,42,0.55); z-index: 1100; align-items: center; justify-content: center; padding: 16px; }
.inv-modal-card { width: 100%; max-width: 620px; max-height: 90vh; overflow-y: auto; padding: 24px; background: #fff; }
.inv-modal-card--sm { max-width: 500px; }
.inv-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 12px; }
.inv-form-grid--sku { grid-template-columns: 1fr 2fr; }
.inv-action-btns { display: inline-flex; gap: 6px; justify-content: center; }
.inv-field-hint { font-size: 0.72rem; font-weight: 500; color: var(--color-text-muted, #64748b); margin-left: 4px; }

/* ── Accesos contextuales y Gestor Unificado de Catálogos (Mobile First) ── */
.inv-cat-label-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 6px;
}
.inv-cat-trigger {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 10px;
    font-size: 0.76rem;
    font-weight: 600;
    color: var(--color-primary, #6b21a8);
    background: rgba(107, 33, 168, 0.08);
    border: 1px solid rgba(107, 33, 168, 0.22);
    border-radius: 999px;
    cursor: pointer;
    min-height: 26px;
    white-space: nowrap;
    transition: background 0.15s ease, border-color 0.15s ease;
}
.inv-cat-trigger:hover { background: rgba(107, 33, 168, 0.15); border-color: rgba(107, 33, 168, 0.4); }

.inv-catalogs-overlay {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.6);
    backdrop-filter: blur(2px);
    z-index: 1200;
    align-items: center;
    justify-content: center;
    padding: 16px;
}
.inv-catalogs-overlay.is-open { display: flex; }
.inv-catalogs-modal {
    width: 100%;
    max-width: 660px;
    max-height: 90dvh;
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 25px 50px -12px rgba(0,0,0,0.25);
    display: flex;
    flex-direction: column;
    overflow: hidden;
}
.inv-catalogs-header {
    padding: 16px 20px;
    border-bottom: 1px solid var(--color-border, #e2e8f0);
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    flex-shrink: 0;
}
.inv-catalogs-header h3 { margin: 0; font-size: 1.1rem; font-weight: 700; }
.inv-catalogs-close {
    background: none;
    border: none;
    font-size: 1.4rem;
    line-height: 1;
    color: #64748b;
    cursor: pointer;
    min-width: 40px;
    min-height: 40px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}
.inv-catalogs-close:hover { background: #f1f5f9; color: #0f172a; }
.inv-catalogs-tabs {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 6px;
    padding: 10px 20px;
    background: #f8fafc;
    border-bottom: 1px solid var(--color-border, #e2e8f0);
    flex-shrink: 0;
}
.inv-cat-tab {
    border: 1px solid transparent;
    background: transparent;
    border-radius: 8px;
    padding: 8px 10px;
    min-height: 40px;
    font-size: 0.85rem;
    font-weight: 600;
    color: #64748b;
    cursor: pointer;
    transition: all 0.15s ease;
    text-align: center;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.inv-cat-tab.is-active {
    background: #fff;
    color: var(--color-primary, #6b21a8);
    border-color: var(--color-border, #e2e8f0);
    box-shadow: 0 1px 2px rgba(0,0,0,0.06);
}
.inv-catalogs-body {
    padding: 18px 20px 22px;
    overflow-y: auto;
    overscroll-behavior: contain;
    flex: 1;
}
.inv-cat-form-card {
    background: #f8fafc;
    border: 1px solid var(--color-border, #e2e8f0);
    border-radius: 12px;
    padding: 14px 16px;
    margin-bottom: 18px;
}
.inv-cat-form-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    margin-bottom: 10px;
}
.inv-cat-form-header h4 { margin: 0; font-size: 0.92rem; font-weight: 700; }
.inv-cat-fields-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
}
.inv-cat-fields-grid .is-full { grid-column: 1 / -1; }
.inv-cat-inline-error {
    display: none;
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
    border-radius: 8px;
    padding: 8px 12px;
    font-size: 0.82rem;
    margin-top: 10px;
}
.inv-cat-inline-error.is-visible { display: block; }
.inv-cat-form-actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 12px;
    flex-wrap: wrap;
}
.inv-cat-list-meta {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 10px;
    flex-wrap: wrap;
}
.inv-cat-list-meta h4 {
    margin: 0;
    font-size: 0.82rem;
    text-transform: uppercase;
    letter-spacing: 0.04em;
    color: #64748b;
}
.inv-cat-search {
    max-width: 220px;
    min-height: 34px;
    font-size: 0.84rem;
    padding: 4px 10px;
}
.inv-cat-list { display: flex; flex-direction: column; gap: 10px; }
.inv-cat-card {
    border: 1px solid var(--color-border, #e2e8f0);
    border-radius: 10px;
    padding: 12px 14px;
    background: #fff;
}
.inv-cat-card.is-editing {
    border-color: var(--color-primary, #6b21a8);
    box-shadow: 0 0 0 2px rgba(107, 33, 168, 0.12);
}
.inv-cat-card__top {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
}
.inv-cat-card__info { min-width: 0; flex: 1; }
.inv-cat-card__title {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    font-weight: 700;
    font-size: 0.94rem;
    color: #0f172a;
    word-break: break-word;
}
.inv-cat-card__meta {
    margin: 4px 0 0 0;
    font-size: 0.81rem;
    color: #64748b;
    line-height: 1.4;
    word-break: break-word;
}
.inv-cat-card__actions { display: flex; gap: 6px; flex-shrink: 0; }
.inv-cat-delete-box {
    margin-top: 12px;
    padding: 12px;
    border-radius: 8px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    font-size: 0.83rem;
    color: #92400e;
}
.inv-cat-delete-box--danger {
    background: #fef2f2;
    border-color: #fecaca;
    color: #991b1b;
}
.inv-cat-delete-box__actions {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 10px;
    flex-wrap: wrap;
}
.inv-cat-unassign-opt {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    margin-top: 10px;
    font-size: 0.8rem;
    cursor: pointer;
}

@media (max-width: 768px) {
    .metric-card { gap: 10px; }
    .metric-icon { width: 38px; height: 38px; }
    .metric-card h3 { font-size: 1.15rem !important; }
    .inv-actions-header { flex-direction: column; align-items: stretch; }
    .inv-actions-buttons {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 8px;
        width: 100%;
    }
    .inv-actions-buttons .btn { justify-content: center; min-height: 42px; }
    .inv-actions-buttons .btn--primary { grid-column: 1 / -1; }
    .search-filter-bar { flex-direction: column; align-items: stretch; gap: 10px; }
    .search-filter-bar input, .search-filter-bar select, .search-filter-bar .btn { width: 100%; min-width: 0; flex: none; }
    .inv-tabs { gap: 4px; }
    .inv-tab-btn { flex: 1; text-align: center; padding: 10px 12px; font-size: 0.85rem; }

    #tab-productos .table-container,
    #tab-movimientos .table-container { border: none; overflow: visible; }
    .inv-table, .inv-table tbody, .inv-table tr, .inv-table td { display: block; width: 100%; }
    .inv-table thead { display: none; }
    .inv-table tbody tr {
        background: #fff;
        border: 1px solid var(--color-border, #e2e8f0);
        border-radius: 10px;
        padding: 12px;
        margin-bottom: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .inv-table tbody tr:last-child { margin-bottom: 0; }
    .inv-table tbody td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 6px 0 !important;
        border-bottom: 1px solid #f1f5f9;
        white-space: normal !important;
        text-align: right !important;
        font-size: 0.84rem !important;
    }
    .inv-table tbody td::before {
        content: attr(data-label);
        font-weight: 600;
        color: var(--color-text-muted, #64748b);
        font-size: 0.75rem;
        text-align: left;
        flex-shrink: 0;
    }
    .inv-table tbody td.inv-cell-primary {
        flex-direction: column;
        align-items: flex-start;
        text-align: left !important;
        font-size: 0.95rem !important;
        padding-bottom: 8px !important;
    }
    .inv-table tbody td.inv-cell-primary::before { margin-bottom: 2px; }
    .inv-table tbody td.inv-cell-actions {
        border-bottom: none;
        padding-top: 10px !important;
        padding-bottom: 0 !important;
        justify-content: flex-end;
    }
    .inv-table tbody td.inv-cell-actions::before { display: none; }
    .inv-table tbody td.inv-cell-empty {
        display: block;
        text-align: center !important;
        border-bottom: none;
        padding: 16px 8px !important;
    }
    .inv-table tbody td.inv-cell-empty::before { display: none; }
    .inv-action-btns { width: 100%; }
    .inv-action-btns .btn { flex: 1; min-height: 36px; justify-content: center; }

    .pagination-bar { flex-direction: column; align-items: stretch; text-align: center; }
    .pagination-bar .page-controls { justify-content: center; }
    .pagination-bar .page-controls .btn { flex: 1; min-height: 38px; justify-content: center; }
}

@media (max-width: 640px) {
    .inv-form-grid, .inv-form-grid--sku { grid-template-columns: 1fr; }
    .inv-modal-card { padding: 16px; }
    .inv-cat-trigger { min-height: 34px; padding: 5px 12px; font-size: 0.8rem; }
    .inv-catalogs-overlay { align-items: flex-end; padding: 0; }
    .inv-catalogs-modal {
        max-width: 100%;
        max-height: 92dvh;
        border-radius: 16px 16px 0 0;
    }
    .inv-catalogs-header { padding: 14px 16px; }
    .inv-catalogs-tabs { padding: 8px 12px; gap: 4px; }
    .inv-cat-tab { font-size: 0.8rem; padding: 8px 6px; min-height: 44px; }
    .inv-catalogs-body { padding: 14px 16px 20px; }
    .inv-cat-fields-grid { grid-template-columns: 1fr; }
    .inv-cat-form-actions { flex-direction: column-reverse; }
    .inv-cat-form-actions .btn { width: 100%; min-height: 42px; justify-content: center; }
    .inv-cat-search { max-width: 100%; width: 100%; min-height: 38px; }
    .inv-cat-card__top { flex-direction: column; align-items: stretch; gap: 10px; }
    .inv-cat-card__actions { width: 100%; }
    .inv-cat-card__actions .btn { flex: 1; min-height: 42px; justify-content: center; }
    .inv-cat-delete-box__actions { flex-direction: column-reverse; }
    .inv-cat-delete-box__actions .btn { width: 100%; min-height: 42px; justify-content: center; }
}
CSS;

ob_start();
?>

<!-- Métricas de Inventario -->
<div class="metrics-grid">
    <div class="metric-card">
        <div class="metric-icon" style="background: #E0F2FE; color: #0369A1;">
            <svg style="width:24px;height:24px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path></svg>
        </div>
        <div class="metric-card__body">
            <span class="text-muted" style="font-size: 0.8rem;">Productos Activos</span>
            <h3 id="metric-total" style="margin: 0; font-size: 1.5rem; font-weight: 700;">0</h3>
        </div>
    </div>
    <div class="metric-card">
        <div class="metric-icon" style="background: #FEF3C7; color: #B45309;">
            <svg style="width:24px;height:24px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
        </div>
        <div class="metric-card__body">
            <span class="text-muted" style="font-size: 0.8rem;">Stock Bajo</span>
            <h3 id="metric-bajo" style="margin: 0; font-size: 1.5rem; font-weight: 700; color: #B45309;">0</h3>
        </div>
    </div>
    <div class="metric-card">
        <div class="metric-icon" style="background: #DCFCE7; color: #166534;">
            <svg style="width:24px;height:24px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        </div>
        <div class="metric-card__body">
            <span class="text-muted" style="font-size: 0.8rem;">Valoración Stock</span>
            <h3 id="metric-valor" style="margin: 0; font-size: 1.5rem; font-weight: 700;">$0</h3>
        </div>
    </div>
    <div class="metric-card">
        <div class="metric-icon" style="background: #F3E8FF; color: #6B21A8;">
            <svg style="width:24px;height:24px;" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        </div>
        <div class="metric-card__body">
            <span class="text-muted" style="font-size: 0.8rem;">Movimientos Hoy</span>
            <h3 id="metric-movs" style="margin: 0; font-size: 1.5rem; font-weight: 700;">0</h3>
        </div>
    </div>
</div>

<!-- Barra de Acciones Principales y Filtros -->
<div class="card" style="margin-bottom: 24px; padding: 20px;">
    <div class="inv-actions-header">
        <h3 style="margin: 0; font-size: 1.15rem;">Búsqueda y Filtros</h3>
        <?php if ($canEdit): ?>
        <div class="inv-actions-buttons">
            <button type="button" class="btn btn--primary" onclick="abrirModalProducto()">+ Nuevo Producto</button>
            <button type="button" class="btn btn--outline" onclick="abrirModalMovimiento()">Registrar Movimiento</button>
            <button type="button" class="btn btn--outline" onclick="abrirGestorCatalogos('categories', false)">⚙️ Catálogos</button>
        </div>
        <?php endif; ?>
    </div>

    <div class="search-filter-bar">
        <input type="text" id="filtro-busqueda" class="form-control" placeholder="Buscar por nombre, SKU o descripción..." oninput="filtrarConDebounce()">
        <select id="filtro-categoria" class="form-control" onchange="cargarProductos(true)">
            <option value="">Todas las categorías</option>
        </select>
        <select id="filtro-stock" class="form-control" onchange="cargarProductos(true)">
            <option value="">Todos los niveles de stock</option>
            <option value="ok">Stock OK</option>
            <option value="bajo">Stock Bajo (Alerta)</option>
            <option value="cero">Agotado (0 unidades)</option>
        </select>
        <select id="filtro-estado-activo" class="form-control" onchange="cargarProductos(true)">
            <option value="activos">Solo Productos Activos</option>
            <option value="todos">Todos (incluye archivados)</option>
            <option value="inactivos">Solo Archivados (Borrado Lógico)</option>
        </select>
        <button type="button" class="btn btn--outline" onclick="limpiarFiltros()">Limpiar</button>
    </div>
</div>

<!-- Pestañas de Navegación -->
<div class="inv-tabs">
    <button type="button" id="tab-btn-productos" class="inv-tab-btn inv-tab-btn--active" onclick="cambiarTab('productos')">Catálogo de Productos</button>
    <button type="button" id="tab-btn-movimientos" class="inv-tab-btn inv-tab-btn--inactive" onclick="cambiarTab('movimientos')">Bitácora de Movimientos</button>
</div>

<!-- TAB 1: PRODUCTOS -->
<div id="tab-productos" class="card">
    <div class="table-container">
        <table class="table inv-table" id="tablaProductos">
            <thead>
                <tr>
                    <th>SKU</th>
                    <th>Producto</th>
                    <th>Categoría</th>
                    <th>Marca</th>
                    <th style="text-align: right;">Costo</th>
                    <th style="text-align: right;">Precio Venta</th>
                    <th style="text-align: center;">Stock</th>
                    <th style="text-align: center;">Estado</th>
                    <?php if ($canEdit): ?><th style="text-align: center;">Acciones</th><?php endif; ?>
                </tr>
            </thead>
            <tbody id="tbody-productos">
                <tr><td colspan="<?= $canEdit ? 9 : 8 ?>" class="inv-cell-empty text-center text-muted p-4">Cargando catálogo de inventario...</td></tr>
            </tbody>
        </table>
    </div>

    <!-- Paginación -->
    <div class="pagination-bar" id="paginationBar">
        <span class="page-info" id="pageInfo">—</span>
        <div class="page-controls" id="pageControls"></div>
    </div>
</div>

<!-- TAB 2: MOVIMIENTOS -->
<div id="tab-movimientos" class="card" style="display: none;">
    <div class="table-container">
        <table class="table inv-table" id="tablaMovimientos">
            <thead>
                <tr>
                    <th># ID</th>
                    <th>Fecha / Hora</th>
                    <th>Producto</th>
                    <th>Tipo de Movimiento</th>
                    <th style="text-align: center;">Cantidad</th>
                    <th>Motivo / Observación</th>
                </tr>
            </thead>
            <tbody id="tbody-movimientos">
                <tr><td colspan="6" class="inv-cell-empty text-center text-muted p-4">Cargando historial de movimientos...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- MODAL: PRODUCTO (CREAR / EDITAR) -->
<div id="modalProducto" class="inv-modal-overlay">
    <div class="card inv-modal-card">
        <h3 id="modalProductoTitulo" style="margin-top: 0; margin-bottom: 16px;">Nuevo Producto</h3>
        <form id="formProducto" onsubmit="guardarProducto(event)">
            <input type="hidden" id="product_id">
            <div class="inv-form-grid inv-form-grid--sku">
                <div>
                    <label class="form-label">SKU / Referencia</label>
                    <input type="text" id="sku" class="form-control" placeholder="Ej: PROD-001">
                </div>
                <div>
                    <label class="form-label">Nombre del Producto *</label>
                    <input type="text" id="inv_name" class="form-control" required placeholder="Ej: Gel Exfoliante Facial">
                </div>
            </div>
            <div style="margin-bottom: 12px;">
                <label class="form-label">Descripción</label>
                <textarea id="inv_description" class="form-control" rows="2" placeholder="Detalle técnico o indicaciones..."></textarea>
            </div>
            <div class="inv-form-grid">
                <div>
                    <div class="inv-cat-label-row">
                        <label for="category_id" class="form-label" style="margin-bottom:0;">Categoría</label>
                        <?php if ($canEdit): ?>
                        <button type="button" class="inv-cat-trigger" onclick="abrirGestorCatalogos('categories', true)" title="Gestionar categorías">+ Gestionar</button>
                        <?php endif; ?>
                    </div>
                    <select id="category_id" class="form-control"></select>
                </div>
                <div>
                    <div class="inv-cat-label-row">
                        <label for="brand_id" class="form-label" style="margin-bottom:0;">Marca</label>
                        <?php if ($canEdit): ?>
                        <button type="button" class="inv-cat-trigger" onclick="abrirGestorCatalogos('brands', true)" title="Gestionar marcas">+ Gestionar</button>
                        <?php endif; ?>
                    </div>
                    <select id="brand_id" class="form-control"></select>
                </div>
            </div>
            <div class="inv-form-grid">
                <div>
                    <div class="inv-cat-label-row">
                        <label for="supplier_id" class="form-label" style="margin-bottom:0;">Proveedor</label>
                        <?php if ($canEdit): ?>
                        <button type="button" class="inv-cat-trigger" onclick="abrirGestorCatalogos('suppliers', true)" title="Gestionar proveedores">+ Gestionar</button>
                        <?php endif; ?>
                    </div>
                    <select id="supplier_id" class="form-control"></select>
                </div>
                <div id="wrapper-is-active" style="display: none;">
                    <label class="form-label">Estado de Vigencia</label>
                    <select id="is_active" class="form-control">
                        <option value="1">Activo (Disponible)</option>
                        <option value="0">Archivado (Borrado Lógico)</option>
                    </select>
                </div>
            </div>
            <div class="inv-form-grid">
                <div>
                    <label class="form-label">Precio Costo ($) <span class="inv-field-hint">0 – 50.000</span></label>
                    <input type="number" step="0.01" min="0" max="50000" id="cost_price" class="form-control" value="0" required
                           oninput="clampInvField(this,0,50000)">
                </div>
                <div>
                    <label class="form-label">Precio Venta ($) <span class="inv-field-hint">0 – 50.000</span></label>
                    <input type="number" step="0.01" min="0" max="50000" id="unit_price" class="form-control" value="0" required
                           oninput="clampInvField(this,0,50000)">
                </div>
            </div>
            <div class="inv-form-grid" style="margin-bottom: 20px;">
                <div>
                    <label class="form-label" id="label-stock-inicial">Stock Inicial <span class="inv-field-hint">0 – 99.999</span></label>
                    <input type="number" step="1" id="current_stock" class="form-control" value="0" required
                           min="0" max="99999" oninput="clampInvField(this,0,99999,true)">
                    <small id="help-stock-inicial" class="text-muted" style="display: none; font-size: 0.75rem;">Para cambiar existencias use "Registrar Movimiento".</small>
                </div>
                <div>
                    <label class="form-label">Stock Mínimo Alerta <span class="inv-field-hint">0 – 9.999</span></label>
                    <input type="number" step="1" id="minimum_stock" class="form-control" value="5" required
                           min="0" max="9999" oninput="clampInvField(this,0,9999,true)">
                </div>
            </div>
            <div id="productMediaPanel" style="margin-bottom: 16px;"></div>
            <div style="display: flex; justify-content: flex-end; gap: 8px; flex-wrap: wrap;">
                <button type="button" class="btn btn--outline" onclick="cerrarModalProducto()">Cancelar</button>
                <button type="submit" class="btn btn--primary">Guardar Producto</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL: REGISTRAR MOVIMIENTO -->
<div id="modalMovimiento" class="inv-modal-overlay">
    <div class="card inv-modal-card inv-modal-card--sm">
        <h3 style="margin-top: 0; margin-bottom: 16px;">Registrar Movimiento de Stock</h3>
        <form id="formMovimiento" onsubmit="guardarMovimiento(event)">
            <div style="margin-bottom: 12px;">
                <label class="form-label">Producto *</label>
                <select id="mov_product_id" class="form-control" required></select>
            </div>
            <div style="margin-bottom: 12px;">
                <label class="form-label">Tipo de Movimiento *</label>
                <select id="movement_type" class="form-control" required>
                    <option value="ENTRADA_COMPRA">ENTRADA / COMPRA (+)</option>
                    <option value="SALIDA_VENTA">SALIDA / VENTA (-)</option>
                    <option value="CONSUMO_INTERNO">CONSUMO INTERNO / SERVICIO (-)</option>
                    <option value="MERMA">MERMA / MERMA O DAÑO (-)</option>
                    <option value="AJUSTE">AJUSTE DE INVENTARIO (+)</option>
                </select>
            </div>
            <div style="margin-bottom: 12px;">
                <label class="form-label">Cantidad * <span class="inv-field-hint">1 – 9.999</span></label>
                <input type="number" min="1" max="9999" step="1" id="quantity" class="form-control" value="1" required
                       oninput="clampInvField(this,1,9999,true)">
            </div>
            <div style="margin-bottom: 20px;">
                <label class="form-label">Motivo o Justificación</label>
                <textarea id="reason" class="form-control" rows="2" placeholder="Factura proveedor, merma, calibración..."></textarea>
            </div>
            <div style="display: flex; justify-content: flex-end; gap: 8px;">
                <button type="button" class="btn btn--outline" onclick="cerrarModalMovimiento()">Cancelar</button>
                <button type="submit" class="btn btn--primary">Registrar</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL / BOTTOM-SHEET: GESTOR UNIFICADO DE CATÁLOGOS (Categorías, Marcas, Proveedores) -->
<div id="modalInventoryCatalogs" class="inv-catalogs-overlay" role="dialog" aria-modal="true" aria-labelledby="invCatalogsModalTitle">
    <div class="inv-catalogs-modal">
        <div class="inv-catalogs-header">
            <h3 id="invCatalogsModalTitle">Gestionar Catálogos de Inventario</h3>
            <button type="button" class="inv-catalogs-close" id="btnCloseInvCatalogs" aria-label="Cerrar">&times;</button>
        </div>

        <div class="inv-catalogs-tabs" role="tablist">
            <button type="button" class="inv-cat-tab is-active" data-cat-tab="categories" role="tab">Categorías (<span id="tabCount-categories">0</span>)</button>
            <button type="button" class="inv-cat-tab" data-cat-tab="brands" role="tab">Marcas (<span id="tabCount-brands">0</span>)</button>
            <button type="button" class="inv-cat-tab" data-cat-tab="suppliers" role="tab">Proveedores (<span id="tabCount-suppliers">0</span>)</button>
        </div>

        <div class="inv-catalogs-body">
            <!-- Formulario dinámico Crear / Editar -->
            <form id="invCatalogForm" class="inv-cat-form-card" novalidate>
                <input type="hidden" id="invCatEditId" value="">
                <div class="inv-cat-form-header">
                    <h4 id="invCatFormTitle">Nueva Categoría</h4>
                    <span id="invCatEditBadge" class="badge badge--info" style="display:none;">Editando</span>
                </div>
                <div id="invCatFieldsContainer" class="inv-cat-fields-grid"></div>
                <div id="invCatFormError" class="inv-cat-inline-error" role="alert"></div>
                <div class="inv-cat-form-actions">
                    <button type="button" id="btnCancelInvCatEdit" class="btn btn--outline btn--sm" style="display:none;">Cancelar edición</button>
                    <button type="submit" id="btnSaveInvCatalog" class="btn btn--primary btn--sm">Crear</button>
                </div>
            </form>

            <!-- Listado responsive en tarjetas -->
            <div class="inv-cat-list-meta">
                <h4 id="invCatListHeading">Registros existentes</h4>
                <input type="search" id="invCatSearchInput" class="form-control inv-cat-search" placeholder="Filtrar por nombre...">
            </div>
            <div id="invCatalogsList" class="inv-cat-list">
                <p class="text-center text-muted" style="padding: 20px;">Cargando...</p>
            </div>
        </div>
    </div>
</div>

<?php
$pageContent = ob_get_clean();

$canEditJs = $canEdit ? 'true' : 'false';
$extraJS = "const CAN_EDIT_INVENTORY = {$canEditJs};\n" . <<<'JS'
let inventarioIniciado = false;
function iniciarModuloInventario() {
    if (inventarioIniciado) return;
    inventarioIniciado = true;
    cargarCatalogosIniciales();
    cargarProductos(true);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        setTimeout(iniciarModuloInventario, 50);
    });
} else {
    setTimeout(iniciarModuloInventario, 50);
}
window.addEventListener('admin-app-ready', iniciarModuloInventario);

function getApi() {
    return window.adminApi || null;
}

function getCookie(name) {
    const matches = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + '=([^;]*)'));
    return matches ? decodeURIComponent(matches[1]) : null;
}

/**
 * Cliente HTTP unificado y resiliente para la API de Inventario
 */
async function requestInventory(method, action, params = {}, body = null) {
    let queryParts = [`action=${encodeURIComponent(action)}`];
    for (const [k, v] of Object.entries(params)) {
        if (v !== undefined && v !== null && v !== '') {
            queryParts.push(`${encodeURIComponent(k)}=${encodeURIComponent(v)}`);
        }
    }
    const queryString = queryParts.join('&');
    const endpoint = `/admin/inventory?${queryString}`;

    // 1. Usar window.adminApi si está disponible
    const activeApi = getApi();
    if (activeApi && typeof activeApi.request === 'function') {
        try {
            return await activeApi.request(method, endpoint, body);
        } catch (e) {
            console.warn('Fallo en adminApi, intentando fallback fetch directo:', e);
        }
    }

    // 2. Fallback resiliente con JWT token desde localStorage o cookie
    const token = localStorage.getItem('auth_token') || getCookie('auth_token') || '';
    const headers = {
        'Content-Type': 'application/json'
    };
    if (token) {
        headers['Authorization'] = `Bearer ${token}`;
        headers['X-Authorization'] = `Bearer ${token}`;
    }

    const currentPath = window.location.pathname;
    const adminIndex = currentPath.indexOf('/admin');
    const projectRoot = adminIndex !== -1 ? currentPath.substring(0, adminIndex) : '/CarolinaMoraEstetica';
    const fullUrl = `${projectRoot}/api/v1${endpoint}`;

    const config = {
        method,
        headers,
        credentials: 'same-origin'
    };
    if (body && ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method.toUpperCase())) {
        config.body = JSON.stringify(body);
    }

    const resp = await fetch(fullUrl, config);
    return await resp.json();
}

let listaGlobalProductos = [];
let currentPage = 1;
let totalPages = 1;
let totalRecords = 0;
const perPage = 15;

async function cargarCatalogosIniciales() {
    try {
        const data = await requestInventory('GET', 'obtener_datos_iniciales');
        if (data && data.status === 'success') {
            poblarSelect('category_id', data.categories);
            poblarSelect('brand_id', data.brands);
            poblarSelect('supplier_id', data.suppliers);
            poblarFiltroCategoriasDesdeCatalogo(data.categories);
            if (Array.isArray(data.products)) {
                actualizarSelectProductos(data.products);
            }
        }
    } catch (err) {
        console.error('Error cargando catálogos iniciales:', err);
    }
}

function poblarFiltroCategoriasDesdeCatalogo(categories) {
    const sel = document.getElementById('filtro-categoria');
    if (!sel) return;
    const valorActual = sel.value;
    let html = '<option value="">Todas las categorías</option>';
    if (Array.isArray(categories)) {
        categories.forEach(c => {
            html += `<option value="${c.id}" ${valorActual == c.id ? 'selected' : ''}>${escapeHtml(c.name)}</option>`;
        });
    }
    sel.innerHTML = html;
}

function poblarSelect(id, items, preferredId = null) {
    const sel = document.getElementById(id);
    if (!sel) return;
    const prevValue = preferredId !== null ? String(preferredId) : sel.value;
    let html = '<option value="">-- Seleccionar --</option>';
    if (Array.isArray(items)) {
        items.forEach(i => {
            html += `<option value="${i.id}">${escapeHtml(i.name)}</option>`;
        });
    }
    sel.innerHTML = html;
    if (prevValue && Array.from(sel.options).some(opt => opt.value === prevValue)) {
        sel.value = prevValue;
    }
}

async function cargarProductos(resetPage = false) {
    if (resetPage) {
        currentPage = 1;
    }

    try {
        const busqueda = document.getElementById('filtro-busqueda').value.trim();
        const categoriaId = document.getElementById('filtro-categoria').value;
        const estadoStock = document.getElementById('filtro-stock').value;
        const estadoActivo = document.getElementById('filtro-estado-activo') ? document.getElementById('filtro-estado-activo').value : 'activos';

        const params = {
            page: currentPage,
            per_page: perPage
        };
        if (busqueda) params.busqueda = busqueda;
        if (categoriaId) params.categoria_id = categoriaId;
        if (estadoStock) params.estado_stock = estadoStock;

        if (estadoActivo === 'todos') {
            params.incluir_inactivos = '1';
        } else if (estadoActivo === 'inactivos') {
            params.estado_stock = 'inactivo';
            params.incluir_inactivos = '1';
        }

        const res = await requestInventory('GET', 'obtener_productos', params);

        if (res && res.status === 'success') {
            listaGlobalProductos = res.data || [];
            const meta = res.meta || {};
            totalPages = meta.total_pages || 1;
            totalRecords = meta.total_records !== undefined ? meta.total_records : listaGlobalProductos.length;
            currentPage = meta.current_page || currentPage;

            if (currentPage > totalPages && totalPages > 0) {
                currentPage = totalPages;
                await cargarProductos(false);
                return;
            }

            renderTablaProductos(listaGlobalProductos);
            renderPaginacion();
            actualizarMetricas(res.metrics || {});
        } else {
            const tbody = document.getElementById('tbody-productos');
            tbody.innerHTML = '<tr><td colspan="9" class="inv-cell-empty text-center text-muted p-4">No se pudo cargar la lista de productos.</td></tr>';
            renderPaginacionVacia();
        }
    } catch (err) {
        console.error('Error al cargar productos:', err);
        const tbody = document.getElementById('tbody-productos');
        tbody.innerHTML = '<tr><td colspan="9" class="inv-cell-empty text-center text-muted p-4">Error de conexión al cargar productos.</td></tr>';
        renderPaginacionVacia();
    }
}

function renderPaginacion() {
    const info = document.getElementById('pageInfo');
    const controls = document.getElementById('pageControls');
    if (!info || !controls) return;

    if (totalRecords === 0) {
        renderPaginacionVacia();
        return;
    }

    const start = (currentPage - 1) * perPage + 1;
    const end = Math.min(currentPage * perPage, totalRecords);
    info.textContent = `Mostrando ${start}–${end} de ${totalRecords} productos`;

    controls.innerHTML = `
        <button type="button" class="btn btn--outline btn--sm" onclick="irPagina(${currentPage - 1})" ${currentPage <= 1 ? 'disabled' : ''}>← Anterior</button>
        <span class="page-indicator">Página ${currentPage} de ${totalPages}</span>
        <button type="button" class="btn btn--outline btn--sm" onclick="irPagina(${currentPage + 1})" ${currentPage >= totalPages ? 'disabled' : ''}>Siguiente →</button>
    `;
}

function renderPaginacionVacia() {
    const info = document.getElementById('pageInfo');
    const controls = document.getElementById('pageControls');
    if (info) info.textContent = '— Sin resultados';
    if (controls) controls.innerHTML = '';
}

function irPagina(page) {
    if (page < 1 || page > totalPages || page === currentPage) return;
    currentPage = page;
    cargarProductos(false);
    const tabla = document.getElementById('tab-productos');
    if (tabla) {
        tabla.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }
}

function actualizarMetricas(m) {
    const fmt = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', minimumFractionDigits: 0 });
    document.getElementById('metric-total').innerText = m.total_productos || 0;
    document.getElementById('metric-bajo').innerText = m.stock_bajo || 0;
    document.getElementById('metric-valor').innerText = fmt.format(parseFloat(m.valor_inventario || 0));
    document.getElementById('metric-movs').innerText = m.movimientos_hoy || 0;
}

function renderTablaProductos(productos) {
    const tbody = document.getElementById('tbody-productos');
    if (!productos || productos.length === 0) {
        tbody.innerHTML = '<tr><td colspan="9" class="inv-cell-empty text-center text-muted p-4">No se encontraron productos con los filtros aplicados.</td></tr>';
        return;
    }

    const fmt = new Intl.NumberFormat('es-CO', { style: 'currency', currency: 'COP', minimumFractionDigits: 0 });
    let html = '';

    productos.forEach(p => {
        const stock = parseInt(p.current_stock, 10) || 0;
        const min = parseInt(p.minimum_stock, 10) || 0;
        const isActive = p.is_active !== undefined ? (parseInt(p.is_active, 10) === 1) : true;

        let badgeClass = 'badge-ok';
        let badgeText = 'Stock OK';

        if (!isActive) {
            badgeClass = 'badge-inactivo';
            badgeText = 'Archivado';
        } else if (stock === 0) {
            badgeClass = 'badge-cero';
            badgeText = 'Agotado';
        } else if (stock <= min) {
            badgeClass = 'badge-bajo';
            badgeText = 'Stock Bajo';
        }

        const safeSku = escapeHtml(p.sku || '');
        const safeName = escapeHtml(p.name || '');
        const safeDesc = escapeHtml(p.description || '');
        const safeCat = escapeHtml(p.categoria_nombre || 'General');
        const safeBrand = escapeHtml(p.marca_nombre || '-');
        const costVal = fmt.format(parseFloat(p.cost_price || 0));
        const priceVal = fmt.format(parseFloat(p.unit_price || 0));

        const rowStyle = !isActive ? 'style="opacity: 0.65; background-color: #f9fafb;"' : '';
        const pJson = JSON.stringify(p).replace(/'/g, '&#39;');

        const accionesHtml = CAN_EDIT_INVENTORY
            ? `<td data-label="Acciones" class="inv-cell-actions" style="text-align: center; white-space: nowrap;">
                    <div class="inv-action-btns">
                        <button type="button" class="btn btn--outline" style="padding: 4px 10px; font-size: 0.8rem;" onclick='editarProducto(${pJson})'>Editar</button>
                        <button type="button" class="btn" style="padding: 4px 10px; font-size: 0.8rem; background: #fee2e2; color: #991b1b; border: none;" onclick='eliminarProducto(${p.id}, "${escapeJs(p.name)}")' title="Eliminar definitivamente o archivar con borrado lógico">Eliminar</button>
                    </div>
                </td>`
            : `<td data-label="Acciones" style="text-align: center;">-</td>`;

        html += `
            <tr ${rowStyle}>
                <td data-label="SKU">${safeSku ? `<code>${safeSku}</code>` : '<span class="text-muted">S/N</span>'}</td>
                <td data-label="Producto" class="inv-cell-primary">
                    <strong>${safeName}</strong>
                    ${safeDesc ? `<small class="text-muted" style="display:block;">${safeDesc}</small>` : ''}
                </td>
                <td data-label="Categoría">${safeCat}</td>
                <td data-label="Marca">${safeBrand}</td>
                <td data-label="Costo" style="text-align: right;">${costVal}</td>
                <td data-label="Precio Venta" style="text-align: right;" class="fw-bold text-success">${priceVal}</td>
                <td data-label="Stock" style="text-align: center;"><strong>${stock}</strong></td>
                <td data-label="Estado" style="text-align: center;"><span class="badge-stock ${badgeClass}">${badgeText}</span></td>
                ${accionesHtml}
            </tr>
        `;
    });

    tbody.innerHTML = html;
}

function actualizarSelectProductos(productos) {
    const sel = document.getElementById('mov_product_id');
    if (!sel) return;
    let html = '<option value="">-- Seleccionar producto --</option>';
    if (Array.isArray(productos)) {
        productos.forEach(p => {
            const isActive = p.is_active !== undefined ? (parseInt(p.is_active, 10) === 1) : true;
            if (isActive) {
                html += `<option value="${p.id}">${escapeHtml(p.name)} (Stock actual: ${p.current_stock})</option>`;
            }
        });
    }
    sel.innerHTML = html;
}

let debounceTimer;
function filtrarConDebounce() {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => {
        cargarProductos(true);
    }, 350);
}

function limpiarFiltros() {
    document.getElementById('filtro-busqueda').value = '';
    document.getElementById('filtro-categoria').value = '';
    document.getElementById('filtro-stock').value = '';
    if (document.getElementById('filtro-estado-activo')) {
        document.getElementById('filtro-estado-activo').value = 'activos';
    }
    cargarProductos(true);
}

function cambiarTab(tab) {
    const btnProd = document.getElementById('tab-btn-productos');
    const btnMov = document.getElementById('tab-btn-movimientos');
    const paneProd = document.getElementById('tab-productos');
    const paneMov = document.getElementById('tab-movimientos');

    if (tab === 'productos') {
        btnProd.classList.add('inv-tab-btn--active');
        btnProd.classList.remove('inv-tab-btn--inactive');
        btnMov.classList.remove('inv-tab-btn--active');
        btnMov.classList.add('inv-tab-btn--inactive');
        paneProd.style.display = 'block';
        paneMov.style.display = 'none';
        cargarProductos(false);
    } else {
        btnMov.classList.add('inv-tab-btn--active');
        btnMov.classList.remove('inv-tab-btn--inactive');
        btnProd.classList.remove('inv-tab-btn--active');
        btnProd.classList.add('inv-tab-btn--inactive');
        paneMov.style.display = 'block';
        paneProd.style.display = 'none';
        cargarHistorialMovimientos();
    }
}

async function cargarHistorialMovimientos() {
    try {
        const res = await requestInventory('GET', 'obtener_movimientos');
        if (res && res.status === 'success') {
            const tbody = document.getElementById('tbody-movimientos');
            const movs = res.data || [];
            if (movs.length === 0) {
                tbody.innerHTML = '<tr><td colspan="6" class="inv-cell-empty text-center text-muted p-4">No hay movimientos registrados en la bitácora.</td></tr>';
                return;
            }
            let html = '';
            movs.forEach(m => {
                const safeProd = escapeHtml(m.producto_nombre || 'Producto eliminado');
                const safeType = escapeHtml(m.movement_type || '-');
                const safeReason = escapeHtml(m.reason || '-');
                const isEntrada = ['ENTRADA_COMPRA', 'AJUSTE'].includes(m.movement_type);
                const colorBadge = isEntrada ? '#166534' : '#991b1b';
                const sign = isEntrada ? '+' : '-';

                html += `
                    <tr>
                        <td data-label="# ID">#${m.id}</td>
                        <td data-label="Fecha / Hora">${escapeHtml(m.movement_date || m.created_at || '')}</td>
                        <td data-label="Producto" class="inv-cell-primary"><strong>${safeProd}</strong></td>
                        <td data-label="Tipo"><span style="font-weight: 600; color: #0369a1;">${safeType}</span></td>
                        <td data-label="Cantidad" style="text-align: center;"><strong style="color: ${colorBadge};">${sign}${m.quantity}</strong></td>
                        <td data-label="Motivo">${safeReason}</td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        }
    } catch (err) {
        console.error('Error cargando movimientos:', err);
    }
}

function abrirModalProducto() {
    document.getElementById('formProducto').reset();
    document.getElementById('product_id').value = '';
    document.getElementById('current_stock').disabled = false;
    document.getElementById('help-stock-inicial').style.display = 'none';
    document.getElementById('wrapper-is-active').style.display = 'none';
    document.getElementById('modalProductoTitulo').innerText = 'Nuevo Producto';
    document.getElementById('modalProducto').style.display = 'flex';
    if (!window.__productMediaMgr && window.AdminMediaManager) {
        window.__productMediaMgr = new window.AdminMediaManager({ containerId: 'productMediaPanel', ownerType: 'product' });
    }
    if (window.__productMediaMgr) window.__productMediaMgr.clear();
}

function cerrarModalProducto() {
    document.getElementById('modalProducto').style.display = 'none';
}

function editarProducto(p) {
    document.getElementById('product_id').value = p.id;
    document.getElementById('sku').value = p.sku || '';
    document.getElementById('inv_name').value = p.name || '';
    document.getElementById('inv_description').value = p.description || '';
    document.getElementById('category_id').value = p.category_id || '';
    document.getElementById('brand_id').value = p.brand_id || '';
    document.getElementById('supplier_id').value = p.supplier_id || '';
    document.getElementById('cost_price').value = String(Number(p.cost_price ?? 0));
    document.getElementById('unit_price').value = String(Number(p.unit_price ?? 0));
    document.getElementById('current_stock').value = p.current_stock || '0';
    document.getElementById('minimum_stock').value = p.minimum_stock || '5';

    // Al editar, el stock solo se modifica mediante la bitácora de movimientos
    document.getElementById('current_stock').disabled = true;
    document.getElementById('help-stock-inicial').style.display = 'block';

    // Mostrar estado de vigencia (Activo / Archivado)
    const wrapperActive = document.getElementById('wrapper-is-active');
    wrapperActive.style.display = 'block';
    document.getElementById('is_active').value = (p.is_active !== undefined) ? p.is_active : 1;

    document.getElementById('modalProductoTitulo').innerText = 'Editar Producto';
    document.getElementById('modalProducto').style.display = 'flex';
    if (!window.__productMediaMgr && window.AdminMediaManager) {
        window.__productMediaMgr = new window.AdminMediaManager({ containerId: 'productMediaPanel', ownerType: 'product' });
    }
    if (window.__productMediaMgr) window.__productMediaMgr.setOwner('product', p.id);
}

function clampInvField(input, min, max, integerOnly = false) {
    if (!input) return;
    let raw = String(input.value ?? '');
    if (raw === '') return;

    // Bloquear signo negativo explícitamente
    if (raw.includes('-')) {
        raw = raw.replace(/-/g, '');
        input.value = raw;
        if (raw === '') return;
    }

    let val = integerOnly ? parseInt(raw, 10) : parseFloat(raw);
    if (Number.isNaN(val)) {
        input.value = '';
        return;
    }

    if (integerOnly && String(raw).includes('.')) {
        val = Math.floor(val);
        input.value = String(val);
    }

    if (val < min) {
        input.value = String(min);
    } else if (val > max) {
        input.value = String(max);
    }
}

async function guardarProducto(e) {
    e.preventDefault();
    const productId = document.getElementById('product_id').value;
    const isEditing = Boolean(productId);
    const data = {
        product_id: productId,
        sku: document.getElementById('sku').value.trim(),
        name: document.getElementById('inv_name').value.trim(),
        description: document.getElementById('inv_description').value.trim(),
        category_id: document.getElementById('category_id').value,
        brand_id: document.getElementById('brand_id').value,
        supplier_id: document.getElementById('supplier_id').value,
        cost_price: document.getElementById('cost_price').value,
        unit_price: document.getElementById('unit_price').value,
        current_stock: document.getElementById('current_stock').value,
        minimum_stock: document.getElementById('minimum_stock').value,
        is_active: document.getElementById('is_active') ? document.getElementById('is_active').value : 1
    };

    if (!data.name || data.name.length < 2) {
        mostrarNotificacion('El nombre del producto es obligatorio (mínimo 2 caracteres).', 'error');
        document.getElementById('inv_name')?.focus();
        return;
    }

    if (data.sku.length > 50) {
        mostrarNotificacion('El SKU no puede superar los 50 caracteres.', 'error');
        document.getElementById('sku')?.focus();
        return;
    }

    const costPrice = Number(data.cost_price);
    const unitPrice = Number(data.unit_price);
    const minStock = Number(data.minimum_stock);
    const initStock = Number(data.current_stock);

    if (data.cost_price === '' || !Number.isFinite(costPrice) || costPrice < 0 || costPrice > 50000) {
        mostrarNotificacion('El precio de costo debe estar entre $0 y $50.000.', 'error');
        document.getElementById('cost_price')?.focus();
        return;
    }

    if (data.unit_price === '' || !Number.isFinite(unitPrice) || unitPrice < 0 || unitPrice > 50000) {
        mostrarNotificacion('El precio de venta debe estar entre $0 y $50.000.', 'error');
        document.getElementById('unit_price')?.focus();
        return;
    }

    if (!isEditing) {
        if (data.current_stock === '' || !Number.isInteger(initStock) || initStock < 0 || initStock > 99999) {
            mostrarNotificacion('El stock inicial debe ser un número entero entre 0 y 99.999.', 'error');
            document.getElementById('current_stock')?.focus();
            return;
        }
    }

    if (data.minimum_stock === '' || !Number.isInteger(minStock) || minStock < 0 || minStock > 9999) {
        mostrarNotificacion('El stock mínimo de alerta debe ser un número entero entre 0 y 9.999.', 'error');
        document.getElementById('minimum_stock')?.focus();
        return;
    }

    try {
        const res = await requestInventory('POST', 'guardar_producto', {}, data);
        if (res && res.status === 'success') {
            cerrarModalProducto();
            document.getElementById('current_stock').disabled = false;
            cargarProductos();
            cargarCatalogosIniciales();
            mostrarNotificacion(res.message || 'Producto guardado correctamente.', 'success');
        } else {
            const err = res?.message || res?.detail || 'Error al guardar el producto.';
            mostrarNotificacion(err, 'error');
        }
    } catch (err) {
        console.error('Error guardando producto:', err);
        mostrarNotificacion('Error de conexión al guardar el producto.', 'error');
    }
}

/**
 * Elimina un producto protegiendo la integridad referencial:
 * Si tiene movimientos asociados se realiza borrado lógico (is_active = 0).
 * Si no tiene movimientos se borra físicamente.
 */
async function eliminarProducto(id, nombre) {
    const msg = nombre
        ? `¿Confirmas la eliminación del producto "${nombre}"?\n\nNota de trazabilidad:\nSi el producto tiene movimientos registrados o historial contable, el sistema realizará automáticamente un borrado lógico (archivado) para proteger la integridad referencial.`
        : '¿Estás seguro de eliminar este producto?';

    if (!confirm(msg)) return;

    try {
        const res = await requestInventory('DELETE', 'eliminar_producto', { id });
        if (res && res.status === 'success') {
            cargarProductos();
            cargarCatalogosIniciales();
            mostrarNotificacion(res.message, 'success');
        } else {
            const err = res?.message || res?.detail || 'Error al eliminar el producto.';
            mostrarNotificacion(err, 'error');
        }
    } catch (err) {
        console.error('Error eliminando producto:', err);
        mostrarNotificacion('Error de conexión al procesar la eliminación.', 'error');
    }
}

function abrirModalMovimiento() {
    document.getElementById('formMovimiento').reset();
    document.getElementById('modalMovimiento').style.display = 'flex';
}

function cerrarModalMovimiento() {
    document.getElementById('modalMovimiento').style.display = 'none';
}

async function guardarMovimiento(e) {
    e.preventDefault();
    const data = {
        product_id: document.getElementById('mov_product_id').value,
        movement_type: document.getElementById('movement_type').value,
        quantity: document.getElementById('quantity').value,
        reason: document.getElementById('reason').value.trim()
    };

    if (!data.product_id) {
        mostrarNotificacion('Por favor seleccione un producto.', 'error');
        document.getElementById('mov_product_id')?.focus();
        return;
    }

    const qty = Number(data.quantity);
    if (data.quantity === '' || !Number.isInteger(qty) || qty < 1 || qty > 9999) {
        mostrarNotificacion('La cantidad del movimiento debe ser un número entero entre 1 y 9.999.', 'error');
        document.getElementById('quantity')?.focus();
        return;
    }

    try {
        const res = await requestInventory('POST', 'registrar_movimiento', {}, data);
        if (res && res.status === 'success') {
            cerrarModalMovimiento();
            cargarProductos();
            cargarCatalogosIniciales();
            mostrarNotificacion(res.message || 'Movimiento registrado con éxito.', 'success');
        } else {
            const err = res?.message || res?.detail || 'Error al registrar el movimiento.';
            mostrarNotificacion(err, 'error');
        }
    } catch (err) {
        console.error('Error registrando movimiento:', err);
        mostrarNotificacion('Error de conexión al registrar el movimiento.', 'error');
    }
}

function mostrarNotificacion(mensaje, tipo = 'info') {
    if (window.adminAlerts) {
        if (tipo === 'success') window.adminAlerts.success(mensaje);
        else if (tipo === 'error') window.adminAlerts.error(mensaje);
        else window.adminAlerts.info(mensaje);
    } else {
        alert(mensaje);
    }
}

function escapeHtml(str) {
    if (!str) return '';
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function escapeJs(str) {
    if (!str) return '';
    return String(str).replace(/"/g, '\\"').replace(/'/g, "\\'");
}

// ============================================================
// GESTOR UNIFICADO DE CATÁLOGOS (Categorías, Marcas, Proveedores)
// ============================================================
const invCatalogState = {
    activeType: 'categories',
    openedFromProduct: false,
    data: { categories: [], brands: [], suppliers: [] },
    pendingDeleteId: null,
    searchQuery: ''
};

const INV_CATALOG_CONFIG = {
    categories: {
        singular: 'Categoría',
        plural: 'Categorías',
        selectId: 'category_id',
        fields: [
            { name: 'name', label: 'Nombre de la Categoría *', type: 'text', max: 100, required: true, placeholder: 'Ej. Cuidado Capilar', full: true },
            { name: 'description', label: 'Descripción (opcional)', type: 'text', max: 1000, required: false, placeholder: 'Alcance o tipo de productos...', full: true }
        ]
    },
    brands: {
        singular: 'Marca',
        plural: 'Marcas',
        selectId: 'brand_id',
        fields: [
            { name: 'name', label: 'Nombre de la Marca *', type: 'text', max: 100, required: true, placeholder: 'Ej. Kerastase, Milagros...', full: true }
        ]
    },
    suppliers: {
        singular: 'Proveedor',
        plural: 'Proveedores',
        selectId: 'supplier_id',
        fields: [
            { name: 'name', label: 'Nombre Comercial / Razón Social *', type: 'text', max: 150, required: true, placeholder: 'Ej. Distribuidora Belleza SAS', full: true },
            { name: 'tax_id', label: 'NIT / Identificación Fiscal', type: 'text', max: 30, required: false, placeholder: 'Ej. 900.123.456-7', full: false },
            { name: 'contact_name', label: 'Persona de Contacto', type: 'text', max: 100, required: false, placeholder: 'Ej. Laura Gómez', full: false },
            { name: 'phone', label: 'Teléfono / WhatsApp', type: 'tel', max: 20, required: false, placeholder: 'Ej. 3001234567', full: false },
            { name: 'email', label: 'Correo Electrónico', type: 'email', max: 100, required: false, placeholder: 'ventas@proveedor.com', full: false },
            { name: 'address', label: 'Dirección', type: 'text', max: 255, required: false, placeholder: 'Dirección o ciudad de despacho', full: true },
            { name: 'notes', label: 'Observaciones', type: 'text', max: 500, required: false, placeholder: 'Condiciones de pago, días de entrega...', full: true }
        ]
    }
};

async function requestInventoryCatalogApi(method, path, body = null) {
    const activeApi = getApi();
    if (activeApi && typeof activeApi.request === 'function') {
        return await activeApi.request(method, path, body);
    }

    const currentPath = window.location.pathname;
    const adminIndex = currentPath.indexOf('/admin');
    const projectRoot = adminIndex > 0 ? currentPath.substring(0, adminIndex) : '';
    const token = localStorage.getItem('auth_token') || getCookie('auth_token') || '';
    const fetchMethod = ['GET', 'POST'].includes(method.toUpperCase()) ? method.toUpperCase() : 'POST';
    const headers = { 'Content-Type': 'application/json', 'Accept': 'application/json' };
    if (!['GET', 'POST'].includes(method.toUpperCase())) {
        headers['X-HTTP-Method-Override'] = method.toUpperCase();
    }
    if (token) {
        headers['Authorization'] = 'Bearer ' + token;
        headers['X-Authorization'] = 'Bearer ' + token;
    }

    const res = await fetch(`${projectRoot}/api/v1${path}`, {
        method: fetchMethod,
        headers,
        body: body !== null && ['POST', 'PUT', 'PATCH'].includes(method.toUpperCase()) ? JSON.stringify(body) : undefined
    });
    const json = await res.json().catch(() => ({}));
    if (!res.ok) {
        throw new Error(json.detail || json.title || json.message || `Error HTTP ${res.status}`);
    }
    return json;
}

function showInvCatFormError(msg) {
    const el = document.getElementById('invCatFormError');
    if (!el) return;
    if (!msg) {
        el.textContent = '';
        el.classList.remove('is-visible');
        return;
    }
    el.textContent = msg;
    el.classList.add('is-visible');
}

function renderCatalogFormFields(item = null) {
    const cfg = INV_CATALOG_CONFIG[invCatalogState.activeType];
    const container = document.getElementById('invCatFieldsContainer');
    if (!container || !cfg) return;

    container.innerHTML = cfg.fields.map(f => {
        const val = item && item[f.name] !== null && item[f.name] !== undefined ? String(item[f.name]) : '';
        return `
            <div class="${f.full ? 'is-full' : ''}">
                <label class="form-label" for="invCatField_${f.name}">${escapeHtml(f.label)}</label>
                <input
                    type="${f.type}"
                    id="invCatField_${f.name}"
                    name="${f.name}"
                    class="form-control"
                    value="${escapeHtml(val)}"
                    maxlength="${f.max}"
                    placeholder="${escapeHtml(f.placeholder)}"
                    ${f.required ? 'required' : ''}
                >
            </div>
        `;
    }).join('');
}

function resetInvCatalogForm() {
    const cfg = INV_CATALOG_CONFIG[invCatalogState.activeType];
    document.getElementById('invCatEditId').value = '';
    document.getElementById('invCatFormTitle').textContent = `Nuevo(a) ${cfg.singular}`;
    document.getElementById('invCatEditBadge').style.display = 'none';
    document.getElementById('btnCancelInvCatEdit').style.display = 'none';
    document.getElementById('btnSaveInvCatalog').textContent = `Crear ${cfg.singular}`;
    showInvCatFormError('');
    renderCatalogFormFields(null);
}

function updateCatalogTabBadges() {
    ['categories', 'brands', 'suppliers'].forEach(t => {
        const span = document.getElementById(`tabCount-${t}`);
        if (span) span.textContent = (invCatalogState.data[t] || []).length;
    });
}

function syncProductSelectsFromState(preferredMap = {}) {
    poblarSelect('category_id', invCatalogState.data.categories, preferredMap.categories ?? null);
    poblarSelect('brand_id', invCatalogState.data.brands, preferredMap.brands ?? null);
    poblarSelect('supplier_id', invCatalogState.data.suppliers, preferredMap.suppliers ?? null);
    poblarFiltroCategoriasDesdeCatalogo(invCatalogState.data.categories);
}

async function cargarCatalogosUnificados(preferredMap = {}) {
    const listEl = document.getElementById('invCatalogsList');
    if (listEl) {
        listEl.innerHTML = '<p class="text-center text-muted" style="padding: 18px;">Cargando registros...</p>';
    }
    try {
        const res = await requestInventoryCatalogApi('GET', '/admin/inventory/catalogs?type=all');
        if (res && res.success && res.data) {
            invCatalogState.data.categories = res.data.categories || [];
            invCatalogState.data.brands = res.data.brands || [];
            invCatalogState.data.suppliers = res.data.suppliers || [];
            updateCatalogTabBadges();
            syncProductSelectsFromState(preferredMap);
            renderCatalogsList();
            return;
        }
        throw new Error(res?.detail || 'No se pudieron cargar los catálogos.');
    } catch (err) {
        if (listEl) {
            listEl.innerHTML = `<div class="inv-cat-inline-error is-visible">${escapeHtml(err.message || 'Error al cargar catálogos.')}</div>`;
        }
    }
}

function cambiarPestanaCatalogo(type) {
    if (!INV_CATALOG_CONFIG[type]) return;
    invCatalogState.activeType = type;
    invCatalogState.pendingDeleteId = null;
    invCatalogState.searchQuery = '';
    const searchInput = document.getElementById('invCatSearchInput');
    if (searchInput) searchInput.value = '';

    document.querySelectorAll('.inv-cat-tab').forEach(btn => {
        btn.classList.toggle('is-active', btn.dataset.catTab === type);
    });

    resetInvCatalogForm();
    renderCatalogsList();
}

function renderCatalogsList() {
    const type = invCatalogState.activeType;
    const cfg = INV_CATALOG_CONFIG[type];
    const items = invCatalogState.data[type] || [];
    const listEl = document.getElementById('invCatalogsList');
    const headingEl = document.getElementById('invCatListHeading');
    const editingId = document.getElementById('invCatEditId').value ? Number(document.getElementById('invCatEditId').value) : null;

    const q = invCatalogState.searchQuery.trim().toLowerCase();
    const filtered = q
        ? items.filter(it => String(it.name || '').toLowerCase().includes(q) || String(it.tax_id || '').toLowerCase().includes(q))
        : items;

    if (headingEl) {
        headingEl.textContent = `${cfg.plural} registrados (${filtered.length})`;
    }

    if (!filtered.length) {
        listEl.innerHTML = `<p class="text-center text-muted" style="padding: 18px;">No se encontraron ${cfg.plural.toLowerCase()}.</p>`;
        return;
    }

    listEl.innerHTML = filtered.map(item => {
        const id = Number(item.id);
        const count = Number(item.products_count ?? 0);
        const countLabel = count === 1 ? '1 producto' : `${count} productos`;
        const badgeClass = count > 0 ? 'badge--info' : 'badge--neutral';

        let metaParts = [];
        if (type === 'categories' && item.description) {
            metaParts.push(escapeHtml(item.description));
        } else if (type === 'suppliers') {
            if (item.tax_id) metaParts.push(`NIT: ${escapeHtml(item.tax_id)}`);
            if (item.contact_name) metaParts.push(`Contacto: ${escapeHtml(item.contact_name)}`);
            if (item.phone) metaParts.push(`Tel: ${escapeHtml(item.phone)}`);
            if (item.email) metaParts.push(escapeHtml(item.email));
            if (item.address) metaParts.push(escapeHtml(item.address));
            if (item.notes) metaParts.push(`Obs: ${escapeHtml(item.notes)}`);
        }
        const metaHtml = metaParts.length ? `<p class="inv-cat-card__meta">${metaParts.join(' · ')}</p>` : '';

        let deleteBoxHtml = '';
        if (invCatalogState.pendingDeleteId === id) {
            if (count > 0) {
                const others = items.filter(o => Number(o.id) !== id);
                const reassignSelectHtml = others.length > 0
                    ? `<div style="margin-top: 8px;">
                           <select class="form-control inv-cat-reassign-select" data-source-id="${id}">
                               <option value="">-- Seleccionar ${cfg.singular.toLowerCase()} destino --</option>
                               ${others.map(o => `<option value="${Number(o.id)}">${escapeHtml(o.name)}</option>`).join('')}
                           </select>
                       </div>`
                    : '';

                deleteBoxHtml = `
                    <div class="inv-cat-delete-box">
                        <strong>⚠️ Integridad referencial:</strong> Este registro tiene <strong>${count}</strong> producto(s) asociado(s). Puedes reasignarlos a otro registro${others.length === 0 ? ' (crea otro primero)' : ''} o desvincularlos explícitamente:
                        ${reassignSelectHtml}
                        <label class="inv-cat-unassign-opt">
                            <input type="checkbox" class="inv-cat-unassign-check" data-source-id="${id}">
                            <span>Dejar los ${count} producto(s) sin ${cfg.singular.toLowerCase()} asignada (NULL) y eliminar.</span>
                        </label>
                        <div class="inv-cat-delete-box__actions">
                            <button type="button" class="btn btn--outline btn--sm" data-inv-cat-action="cancel-delete">Cancelar</button>
                            <button type="button" class="btn btn--danger btn--sm" data-inv-cat-action="confirm-delete" data-id="${id}">Confirmar eliminación</button>
                        </div>
                    </div>
                `;
            } else {
                deleteBoxHtml = `
                    <div class="inv-cat-delete-box inv-cat-delete-box--danger">
                        ¿Seguro que deseas eliminar <strong>${escapeHtml(item.name)}</strong>? Esta acción no se puede deshacer.
                        <div class="inv-cat-delete-box__actions">
                            <button type="button" class="btn btn--outline btn--sm" data-inv-cat-action="cancel-delete">Cancelar</button>
                            <button type="button" class="btn btn--danger btn--sm" data-inv-cat-action="confirm-delete" data-id="${id}">Sí, eliminar</button>
                        </div>
                    </div>
                `;
            }
        }

        return `
            <div class="inv-cat-card ${editingId === id ? 'is-editing' : ''}" data-item-id="${id}">
                <div class="inv-cat-card__top">
                    <div class="inv-cat-card__info">
                        <div class="inv-cat-card__title">
                            <span>${escapeHtml(item.name)}</span>
                            <span class="badge ${badgeClass}">${countLabel}</span>
                        </div>
                        ${metaHtml}
                    </div>
                    <div class="inv-cat-card__actions">
                        <button type="button" class="btn btn--outline btn--sm" data-inv-cat-action="edit" data-id="${id}">✏️ Editar</button>
                        <button type="button" class="btn btn--outline-danger btn--sm" data-inv-cat-action="ask-delete" data-id="${id}">🗑️ Eliminar</button>
                    </div>
                </div>
                ${deleteBoxHtml}
            </div>
        `;
    }).join('');
}

function abrirGestorCatalogos(type = 'categories', fromProductModal = false) {
    invCatalogState.openedFromProduct = !!fromProductModal;
    invCatalogState.pendingDeleteId = null;
    document.getElementById('modalInventoryCatalogs').classList.add('is-open');
    cambiarPestanaCatalogo(type);
    cargarCatalogosUnificados();
    setTimeout(() => document.getElementById('invCatField_name')?.focus(), 100);
}

function cerrarGestorCatalogos() {
    document.getElementById('modalInventoryCatalogs').classList.remove('is-open');
    invCatalogState.pendingDeleteId = null;
    invCatalogState.openedFromProduct = false;
}

document.getElementById('btnCloseInvCatalogs')?.addEventListener('click', cerrarGestorCatalogos);
document.getElementById('btnCancelInvCatEdit')?.addEventListener('click', () => {
    resetInvCatalogForm();
    renderCatalogsList();
});

document.getElementById('modalInventoryCatalogs')?.addEventListener('click', (e) => {
    if (e.target.id === 'modalInventoryCatalogs') cerrarGestorCatalogos();
});

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape' && document.getElementById('modalInventoryCatalogs')?.classList.contains('is-open')) {
        cerrarGestorCatalogos();
    }
});

document.querySelectorAll('.inv-cat-tab').forEach(btn => {
    btn.addEventListener('click', () => cambiarPestanaCatalogo(btn.dataset.catTab));
});

document.getElementById('invCatSearchInput')?.addEventListener('input', (e) => {
    invCatalogState.searchQuery = e.target.value || '';
    renderCatalogsList();
});

document.getElementById('invCatalogForm')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    showInvCatFormError('');

    const type = invCatalogState.activeType;
    const cfg = INV_CATALOG_CONFIG[type];
    const editId = document.getElementById('invCatEditId').value ? Number(document.getElementById('invCatEditId').value) : null;

    const payload = {};
    cfg.fields.forEach(f => {
        const el = document.getElementById(`invCatField_${f.name}`);
        payload[f.name] = el ? el.value.trim() : '';
    });

    if (!payload.name || payload.name.length < 2) {
        showInvCatFormError('El nombre es obligatorio y debe tener al menos 2 caracteres.');
        document.getElementById('invCatField_name')?.focus();
        return;
    }

    const btnSave = document.getElementById('btnSaveInvCatalog');
    btnSave.disabled = true;
    btnSave.textContent = 'Guardando...';

    try {
        let res;
        if (editId) {
            res = await requestInventoryCatalogApi('PUT', `/admin/inventory/catalogs/${type}/${editId}`, payload);
        } else {
            res = await requestInventoryCatalogApi('POST', `/admin/inventory/catalogs/${type}`, payload);
        }

        const saved = res?.data || {};
        const preferredMap = {};
        if (!editId && saved.id) {
            preferredMap[type] = saved.id;
        }

        resetInvCatalogForm();
        await cargarCatalogosUnificados(preferredMap);
        await cargarProductos(false);

        if (!editId && invCatalogState.openedFromProduct && saved.id) {
            mostrarNotificacion(`${cfg.singular} "${saved.name}" creada y seleccionada en el producto.`, 'success');
        } else {
            mostrarNotificacion(editId ? `${cfg.singular} actualizada correctamente.` : `${cfg.singular} creada correctamente.`, 'success');
        }
    } catch (err) {
        showInvCatFormError(err.message || 'No se pudo guardar el registro.');
    } finally {
        btnSave.disabled = false;
        btnSave.textContent = document.getElementById('invCatEditId').value ? 'Guardar Cambios' : `Crear ${cfg.singular}`;
    }
});

document.getElementById('invCatalogsList')?.addEventListener('click', async (e) => {
    const btn = e.target.closest('button[data-inv-cat-action]');
    if (!btn) return;

    const action = btn.dataset.invCatAction;
    const id = btn.dataset.id ? Number(btn.dataset.id) : null;
    const type = invCatalogState.activeType;
    const cfg = INV_CATALOG_CONFIG[type];

    if (action === 'edit' && id) {
        const item = (invCatalogState.data[type] || []).find(i => Number(i.id) === id);
        if (!item) return;

        invCatalogState.pendingDeleteId = null;
        document.getElementById('invCatEditId').value = id;
        document.getElementById('invCatFormTitle').textContent = `Editando ${cfg.singular}: ${item.name}`;
        document.getElementById('invCatEditBadge').style.display = 'inline-block';
        document.getElementById('btnCancelInvCatEdit').style.display = 'inline-flex';
        document.getElementById('btnSaveInvCatalog').textContent = 'Guardar Cambios';
        showInvCatFormError('');
        renderCatalogFormFields(item);
        renderCatalogsList();
        document.getElementById('invCatField_name')?.focus();
        return;
    }

    if (action === 'ask-delete' && id) {
        invCatalogState.pendingDeleteId = id;
        renderCatalogsList();
        return;
    }

    if (action === 'cancel-delete') {
        invCatalogState.pendingDeleteId = null;
        renderCatalogsList();
        return;
    }

    if (action === 'confirm-delete' && id) {
        const card = btn.closest('.inv-cat-card');
        const reassignSel = card?.querySelector('.inv-cat-reassign-select');
        const unassignChk = card?.querySelector('.inv-cat-unassign-check');
        const hasProducts = !!(reassignSel || unassignChk);

        let query = '';
        let nextPreferred = null;

        if (hasProducts) {
            const targetId = reassignSel ? Number(reassignSel.value) : 0;
            const doUnassign = !!(unassignChk && unassignChk.checked);

            if (!targetId && !doUnassign) {
                mostrarNotificacion('Selecciona un destino para reasignar los productos o marca la casilla para desvincularlos.', 'error');
                return;
            }
            if (targetId > 0) {
                query = `?reassign_to_id=${encodeURIComponent(targetId)}`;
                nextPreferred = targetId;
            } else if (doUnassign) {
                query = '?unassign=1';
                nextPreferred = '';
            }
        }

        btn.disabled = true;
        btn.textContent = 'Eliminando...';

        try {
            const res = await requestInventoryCatalogApi('DELETE', `/admin/inventory/catalogs/${type}/${id}${query}`);

            const productSelectEl = document.getElementById(cfg.selectId);
            const preferredMap = {};
            if (productSelectEl && Number(productSelectEl.value) === id) {
                preferredMap[type] = nextPreferred ?? '';
            }

            invCatalogState.pendingDeleteId = null;
            if (Number(document.getElementById('invCatEditId').value) === id) {
                resetInvCatalogForm();
            }

            await cargarCatalogosUnificados(preferredMap);
            await cargarProductos(false);
            mostrarNotificacion(res?.message || `${cfg.singular} eliminada correctamente.`, 'success');
        } catch (err) {
            mostrarNotificacion(err.message || 'No se pudo eliminar el registro.', 'error');
            btn.disabled = false;
            btn.textContent = 'Confirmar eliminación';
        }
    }
});
JS;

require __DIR__ . '/../layouts/admin-layout.php';
