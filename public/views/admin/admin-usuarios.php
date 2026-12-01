<?php

/**
 * Control de Usuarios y Roles - Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Administración de niveles de autorización y RBAC para el personal.
 */

define('ADMIN_LAYOUT_LOADED', true);

use App\Infrastructure\Shared\Utils\AppPath;

// Extraer rol de la cookie para validación perimetral anticipada
$userRole = $_COOKIE['user_role'] ?? '';

// Verificación de acceso estricta para Admin
$isAdmin = ($userRole === 'SUPER_ADMIN' || $userRole === 'MANAGER');
if (!$isAdmin) {
    header('Location: ' . AppPath::url('/admin/dashboard'));
    exit;
}

$pageTitle = 'Control de Usuarios y Roles';
$pageSubtitle = 'Administre los niveles de autorización y el acceso a módulos para el personal de la estética.';
$activeModule = 'usuarios';

$extraCSS = <<<CSS
.select-role {
    padding: 6px 12px;
    font-size: 0.85rem;
    font-weight: 600;
    border-radius: 6px;
    border: 1px solid var(--color-border);
    background-color: #fff;
    cursor: pointer;
    min-width: 180px;
}
.select-role:focus {
    border-color: var(--color-accent);
    outline: none;
    box-shadow: 0 0 0 3px var(--color-primary-light);
}
.user-status {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.8rem;
    font-weight: 600;
}
.user-status::before {
    content: '';
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
}
.user-status--active::before { background-color: var(--color-success); }
.user-status--inactive::before { background-color: var(--color-danger); }

/* Modal System Styles */
.modal-overlay {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    padding: 16px;
    background: rgba(0, 0, 0, 0.6);
    backdrop-filter: blur(4px);
    display: none; /* Oculto por defecto */
    align-items: center;
    justify-content: center;
    z-index: 2000;
    opacity: 0;
    transition: opacity 0.3s ease;
}
.modal-overlay--visible {
    display: flex;
    opacity: 1;
}
.modal {
    background: white;
    width: 100%;
    max-width: 550px;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    border-radius: 8px;
    box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1);
}
.modal__body {
    overflow-y: auto;
    flex: 1;
}
.usr-table-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 16px;
}
.usr-toolbar {
    display: flex;
    flex-direction: column;
    gap: 12px;
    margin-bottom: 16px;
}
.usr-tabs {
    display: flex;
    gap: 6px;
    background: #f1f5f9;
    padding: 4px;
    border-radius: 10px;
    width: 100%;
}
.usr-tab {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 14px;
    border: none;
    border-radius: 8px;
    background: transparent;
    color: var(--color-text-muted, #64748b);
    font-size: 0.875rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s ease;
    min-height: 42px;
}
.usr-tab:hover {
    color: var(--color-text, #1e293b);
}
.usr-tab--active {
    background: #ffffff;
    color: var(--color-accent, #8b5cf6);
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.08);
}
.usr-tab__count {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 22px;
    height: 22px;
    padding: 0 7px;
    border-radius: 999px;
    font-size: 0.75rem;
    font-weight: 700;
    background: #e2e8f0;
    color: #475569;
}
.usr-tab--active .usr-tab__count {
    background: var(--color-primary-light, #ede9fe);
    color: var(--color-accent, #8b5cf6);
}
.usr-search-wrap {
    position: relative;
    width: 100%;
}
.usr-search-input {
    width: 100%;
    padding: 10px 14px 10px 38px;
    border: 1px solid var(--color-border, #e2e8f0);
    border-radius: 8px;
    font-size: 0.9rem;
    background: #fff;
    transition: border-color 0.2s ease, box-shadow 0.2s ease;
}
.usr-search-input:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px var(--color-primary-light);
}
.usr-search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: var(--color-text-muted, #94a3b8);
    pointer-events: none;
    font-size: 0.95rem;
}
@media (min-width: 769px) {
    .usr-toolbar {
        flex-direction: row;
        align-items: center;
        justify-content: space-between;
    }
    .usr-tabs {
        width: auto;
        min-width: 320px;
    }
    .usr-search-wrap {
        max-width: 300px;
    }
}
.usr-action-btns {
    display: inline-flex;
    gap: 6px;
    justify-content: center;
    flex-wrap: wrap;
}
.usr-btn-label { display: none; }

@media (max-width: 768px) {
    .usr-table-header { flex-direction: column; align-items: stretch; }
    .usr-table-header .btn { width: 100%; min-height: 40px; justify-content: center; }

    .usr-card .table-container { border: none; overflow: visible; }
    .usr-table, .usr-table tbody, .usr-table tr, .usr-table td { display: block; width: 100%; }
    .usr-table thead { display: none; }
    .usr-table tbody tr {
        background: #fff;
        border: 1px solid var(--color-border, #e2e8f0);
        border-radius: 10px;
        padding: 12px;
        margin-bottom: 12px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.04);
    }
    .usr-table tbody tr:last-child { margin-bottom: 0; }
    .usr-table tbody td {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        padding: 6px 0 !important;
        border-bottom: 1px solid #f1f5f9;
        white-space: normal !important;
        text-align: right !important;
        font-size: 0.85rem !important;
        word-break: break-word;
    }
    .usr-table tbody td::before {
        content: attr(data-label);
        font-weight: 600;
        color: var(--color-text-muted, #64748b);
        font-size: 0.75rem;
        text-align: left;
        flex-shrink: 0;
    }
    .usr-table tbody td.usr-cell-primary {
        flex-direction: column;
        align-items: flex-start;
        text-align: left !important;
        font-size: 0.96rem !important;
        font-weight: 700;
        padding-bottom: 8px !important;
    }
    .usr-table tbody td.usr-cell-primary::before { margin-bottom: 2px; }
    .usr-table tbody td.usr-cell-actions {
        border-bottom: none;
        padding-top: 10px !important;
        padding-bottom: 0 !important;
        justify-content: flex-end;
    }
    .usr-table tbody td.usr-cell-actions::before { display: none; }
    .usr-action-btns { width: 100%; }
    .usr-action-btns .btn {
        flex: 1;
        min-height: 36px;
        justify-content: center;
        border: 1px solid var(--color-border, #e2e8f0);
        background: #f8fafc;
    }
    .usr-btn-label { display: inline; margin-left: 4px; font-size: 0.78rem; font-weight: 600; }
    .usr-table tbody td.usr-cell-empty {
        display: block;
        text-align: center !important;
        border-bottom: none;
        padding: 16px 8px !important;
    }
    .usr-table tbody td.usr-cell-empty::before { display: none; }
}
CSS;

ob_start();
?>

<!-- Indicadores de usuarios -->
<section class="metrics-grid" style="margin-bottom:24px;">
    <div class="card metric-card" style="border-left-color: var(--color-accent);">
        <span class="metric-card__label" id="labelTotalUsuarios">Personal Total</span>
        <div class="metric-card__value" id="totalUsuarios">0</div>
    </div>
    <div class="card metric-card" style="border-left-color: var(--color-success);">
        <span class="metric-card__label" id="labelActivos">Personal Activo</span>
        <div class="metric-card__value" id="personalActivo">0</div>
    </div>
    <div class="card metric-card" style="border-left-color: #9b59b6;">
        <span class="metric-card__label" id="labelTercerKpi">Administradores</span>
        <div class="metric-card__value" id="totalAdmins">0</div>
    </div>
</section>

<!-- Tabla de usuarios (Staff y Clientes separados por pestañas) -->
<section class="card usr-card">
    <div class="usr-table-header">
        <h3 class="card__title" id="tituloTablaUsuarios" style="margin:0;border:none;padding:0;">Personal del Sistema</h3>
        <button class="btn btn--primary" onclick="abrirModalNuevoUsuario()">➕ Nuevo Usuario</button>
    </div>

    <div class="usr-toolbar">
        <div class="usr-tabs" role="tablist" aria-label="Tipo de usuarios">
            <button type="button" class="usr-tab usr-tab--active" id="tabStaff" role="tab" aria-selected="true" onclick="cambiarTabUsuarios('staff')">
                <span>👥 Personal (Staff)</span>
                <span class="usr-tab__count" id="countStaff">0</span>
            </button>
            <button type="button" class="usr-tab" id="tabClient" role="tab" aria-selected="false" onclick="cambiarTabUsuarios('client')">
                <span>✨ Clientes</span>
                <span class="usr-tab__count" id="countClient">0</span>
            </button>
        </div>
        <div class="usr-search-wrap">
            <span class="usr-search-icon" aria-hidden="true">🔍</span>
            <input type="search" id="buscarUsuario" class="usr-search-input" placeholder="Buscar por nombre, correo o teléfono..." oninput="filtrarUsuarios(this.value)">
        </div>
    </div>
    <div class="table-container">
        <table class="table usr-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre Completo</th>
                    <th>Correo</th>
                    <th>Rol Actual</th>
                    <th>Estado</th>
                    <th style="text-align:center;">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaUsuarios">
                <tr><td colspan="6" class="usr-cell-empty text-center text-muted p-5">Cargando usuarios...</td></tr>
            </tbody>
        </table>
    </div>
</section>

<!-- Modal para nuevo usuario / editar rol -->
<div class="modal-overlay" id="modalUsuario">
    <div class="modal">
        <div class="modal__header">
            <h3 class="modal__title" id="modalUsuarioTitulo">Nuevo Usuario</h3>
            <button class="modal__close" onclick="cerrarModalUsuario()">&times;</button>
        </div>
        <div class="modal__body">
            <form id="formUsuario" novalidate>
                <input type="hidden" id="usuarioId" value="">
                <div class="form-group">
                    <label for="inputNombre" class="form-label">Nombre Completo</label>
                    <input type="text" id="inputNombre" class="form-control" required maxlength="200">
                </div>
                <div class="form-group">
                    <label for="inputEmail" class="form-label">Correo Electrónico</label>
                    <input type="email" id="inputEmail" class="form-control" required>
                </div>
                <div class="form-group">
                    <label for="inputPhone" class="form-label">Teléfono (WhatsApp)</label>
                    <input type="tel" id="inputPhone" class="form-control" required placeholder="+573000000000">
                </div>
                <div class="form-group" id="groupPassword">
                    <label for="inputPassword" class="form-label">Contraseña</label>
                    <input type="password" id="inputPassword" class="form-control" minlength="8" autocomplete="new-password">
                    <span class="form-hint">Mínimo 8 caracteres. Dejar vacío para no cambiar.</span>
                </div>
                <div class="form-group">
                    <label for="inputRol" class="form-label">Asignar Rol</label>
                    <select id="inputRol" class="form-control" required>
                        <option value="" disabled selected>-- Seleccione un Rol --</option>
                        <option value="SUPER_ADMIN">Administrador Global</option>
                        <option value="MANAGER">Administrador de Sucursal</option>
                        <option value="RECEPTIONIST">Recepcionista</option>
                        <option value="ESPECIALIST">Especialista Técnico</option>
                        <option value="CLIENT">Cliente</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="checkbox-container">
                        <input type="checkbox" id="inputActivo" checked> Usuario Activo
                    </label>
                </div>
            </form>
        </div>
        <div class="modal__footer">
            <button class="btn btn--outline" onclick="cerrarModalUsuario()">Cancelar</button>
            <button class="btn btn--primary" onclick="guardarUsuario()">Guardar</button>
        </div>
    </div>
</div>

<!-- Modal para habilidades técnicas (Staff) -->
<div class="modal-overlay" id="modalHabilidades">
    <div class="modal">
        <div class="modal__header">
            <h3 class="modal__title">Habilidades Técnicas</h3>
            <button class="modal__close" onclick="cerrarModalHabilidades()">&times;</button>
        </div>
        <div class="modal__body" style="max-height: 400px; overflow-y: auto;">
            <p class="text-muted mb-4" style="font-size: 0.85rem;">Seleccione los servicios que este profesional está capacitado para realizar.</p>
            <input type="hidden" id="habilidadesUserId" value="">
            <div id="listaServiciosHabilidades" class="d-flex flex-column gap-2">
                <!-- Se llena vía JS -->
            </div>
        </div>
        <div class="modal__footer">
            <button class="btn btn--outline" onclick="cerrarModalHabilidades()">Cancelar</button>
            <button class="btn btn--primary" onclick="guardarHabilidades()">Guardar Cambios</button>
        </div>
    </div>
</div>

<?php
$pageContent = ob_get_clean();

$extraJS = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const api = window.adminApi;
    const alerts = window.adminAlerts;

    let staffUsers = [];
    let clientUsers = [];
    let usuarios = [];
    let activeTab = 'staff';
    let searchQuery = '';

    cargarUsuarios();

    async function cargarUsuarios() {
        try {
            if (api) {
                const [staffRes, clientRes] = await Promise.all([
                    api.get('/iam/users?role=staff'),
                    api.get('/iam/users?role=client')
                ]);

                staffUsers = staffRes?.success ? (staffRes.data ?? []) : [];
                clientUsers = clientRes?.success ? (clientRes.data ?? []) : [];

                document.getElementById('countStaff').textContent = staffUsers.length;
                document.getElementById('countClient').textContent = clientUsers.length;

                aplicarVistaActiva();
                return;
            }
        } catch (error) {
            console.warn('[Usuarios] API no disponible:', error.message);
        }

        staffUsers = [];
        clientUsers = [];
        document.getElementById('countStaff').textContent = '0';
        document.getElementById('countClient').textContent = '0';
        aplicarVistaActiva();
    }

    function aplicarVistaActiva() {
        const baseList = activeTab === 'staff' ? staffUsers : clientUsers;
        const q = searchQuery.trim().toLowerCase();

        usuarios = q
            ? baseList.filter(u => {
                const fullName = `${u.first_name || ''} ${u.last_name || ''}`.toLowerCase();
                const email = (u.email || '').toLowerCase();
                const phone = (u.auth_phone || '').toLowerCase();
                return fullName.includes(q) || email.includes(q) || phone.includes(q);
            })
            : baseList;

        renderUsuarios();
        actualizarIndicadores(baseList);
    }

    window.cambiarTabUsuarios = function(tab) {
        if (tab !== 'staff' && tab !== 'client') return;
        activeTab = tab;

        const tabStaff = document.getElementById('tabStaff');
        const tabClient = document.getElementById('tabClient');
        const titulo = document.getElementById('tituloTablaUsuarios');

        tabStaff.classList.toggle('usr-tab--active', tab === 'staff');
        tabStaff.setAttribute('aria-selected', tab === 'staff' ? 'true' : 'false');
        tabClient.classList.toggle('usr-tab--active', tab === 'client');
        tabClient.setAttribute('aria-selected', tab === 'client' ? 'true' : 'false');

        titulo.textContent = tab === 'staff' ? 'Personal del Sistema' : 'Clientes Registrados';
        aplicarVistaActiva();
    };

    window.filtrarUsuarios = function(valor) {
        searchQuery = valor || '';
        aplicarVistaActiva();
    };

    function actualizarIndicadores(baseList = []) {
        const activos = baseList.filter(u => u.is_active === 1);
        document.getElementById('totalUsuarios').textContent = baseList.length;
        document.getElementById('personalActivo').textContent = activos.length;

        if (activeTab === 'staff') {
            const admins = baseList.filter(u => u.role_name === 'SUPER_ADMIN' || u.role_name === 'MANAGER');
            document.getElementById('labelTotalUsuarios').textContent = 'Personal Total';
            document.getElementById('labelActivos').textContent = 'Personal Activo';
            document.getElementById('labelTercerKpi').textContent = 'Administradores';
            document.getElementById('totalAdmins').textContent = admins.length;
        } else {
            const inactivos = baseList.filter(u => u.is_active !== 1);
            document.getElementById('labelTotalUsuarios').textContent = 'Clientes Totales';
            document.getElementById('labelActivos').textContent = 'Clientes Activos';
            document.getElementById('labelTercerKpi').textContent = 'Clientes Inactivos';
            document.getElementById('totalAdmins').textContent = inactivos.length;
        }
    }

    function renderUsuarios() {
        const tbody = document.getElementById('tablaUsuarios');

        if (!usuarios.length) {
            const emptyMsg = searchQuery.trim()
                ? 'No se encontraron usuarios que coincidan con la búsqueda.'
                : (activeTab === 'client' ? 'No hay clientes registrados.' : 'No hay personal registrado.');
            tbody.innerHTML = `<tr><td colspan="6" class="usr-cell-empty text-center text-muted p-5">${emptyMsg}</td></tr>`;
            return;
        }

        const roleLabels = {
            'SUPER_ADMIN': { label: 'Admin Global', class: 'badge--danger' },
            'MANAGER': { label: 'Admin Sucursal', class: 'badge--warning' },
            'RECEPTIONIST': { label: 'Recepcionista', class: 'badge--info' },
            'ESPECIALIST': { label: 'Especialista', class: 'badge--success' },
            'CLIENT': { label: 'Cliente', class: 'badge--neutral' },
        };

        tbody.innerHTML = usuarios.map(u => {
            const role = roleLabels[u.role_name] || { label: u.role_name || 'Sin Rol', class: 'badge--neutral' };
            const statusClass = u.is_active ? 'user-status--active' : 'user-status--inactive';
            const statusText = u.is_active ? 'Activo' : 'Inactivo';

            // Skill: Botón condicional para personal técnico/admin
            // Visible para todos los roles EXCEPTO RECEPTIONIST y CLIENT
            const showHabilidades = !['RECEPTIONIST', 'CLIENT'].includes(u.role_name) && !!u.role_name;
            const habilidadesBtn = showHabilidades 
                ? `<button class="btn btn--ghost btn--sm" onclick="abrirModalHabilidades(${u.user_id})" title="Gestionar Habilidades Técnicas">💼<span class="usr-btn-label">Habilidades</span></button>`
                : '';

            return `
                <tr id="user-row-${u.user_id}">
                    <td data-label="ID" class="fw-bold">#${u.user_id}</td>
                    <td data-label="Nombre Completo" class="usr-cell-primary">${escapeHtml(u.first_name)} ${escapeHtml(u.last_name)}</td>
                    <td data-label="Correo" class="text-muted">${escapeHtml(u.email)}</td>
                    <td data-label="Rol Actual"><span class="badge ${role.class}">${role.label}</span></td>
                    <td data-label="Estado"><span class="user-status ${statusClass}">${statusText}</span></td>
                    <td data-label="Acciones" class="usr-cell-actions" style="text-align:center;">
                        <div class="usr-action-btns">
                            ${habilidadesBtn}
                            <button class="btn btn--ghost btn--sm" onclick="editarUsuario(${u.user_id})" title="Editar">✏️<span class="usr-btn-label">Editar</span></button>
                            <button class="btn btn--ghost btn--sm" onclick="toggleEstadoUsuario(${u.user_id})" title="Activar/Desactivar">
                                ${u.is_active ? '⏸️' : '▶️'}<span class="usr-btn-label">${u.is_active ? 'Pausar' : 'Activar'}</span>
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');
    }

    window.abrirModalNuevoUsuario = function() {
        document.getElementById('modalUsuarioTitulo').textContent = activeTab === 'client' ? 'Nuevo Cliente' : 'Nuevo Usuario';
        document.getElementById('usuarioId').value = '';
        document.getElementById('formUsuario').reset();
        document.getElementById('inputRol').value = activeTab === 'client' ? 'CLIENT' : '';
        document.getElementById('inputActivo').checked = true;
        document.getElementById('groupPassword').style.display = '';
        document.getElementById('inputPassword').required = true;
        document.getElementById('modalUsuario').classList.add('modal-overlay--visible');
    };

    window.editarUsuario = function(id) {
        const user = usuarios.find(u => u.user_id === id);
        if (!user) return;

        document.getElementById('modalUsuarioTitulo').textContent = 'Editar Usuario';
        document.getElementById('usuarioId').value = id;
        document.getElementById('inputNombre').value = `${user.first_name} ${user.last_name}`;
        document.getElementById('inputEmail').value = user.email;
        document.getElementById('inputPhone').value = user.auth_phone || '';
        document.getElementById('inputPassword').value = '';
        document.getElementById('inputPassword').required = false;
        document.getElementById('groupPassword').style.display = '';
        document.getElementById('inputRol').value = user.role_name || '';
        document.getElementById('inputActivo').checked = !!user.is_active;
        document.getElementById('modalUsuario').classList.add('modal-overlay--visible');
    };

    window.cerrarModalUsuario = function() {
        document.getElementById('modalUsuario').classList.remove('modal-overlay--visible');
    };

    window.guardarUsuario = async function() {
        const id = document.getElementById('usuarioId').value;
        const nombre = document.getElementById('inputNombre').value.trim();
        const email = document.getElementById('inputEmail').value.trim();
        const phone = document.getElementById('inputPhone').value.trim();
        const password = document.getElementById('inputPassword').value;
        const rol = document.getElementById('inputRol').value;
        const activo = document.getElementById('inputActivo').checked;

        if (!nombre || !email || !phone) {
            alerts.error('Nombre, correo y teléfono son obligatorios.');
            return;
        }

        const nameParts = nombre.split(/\s+/);
        const firstName = nameParts[0];
        const lastName = nameParts.length > 1 ? nameParts.slice(1).join(' ') : '';

        try {
            if (id) {
                // ── MODO EDICIÓN: Diff inteligente ──────────────────────────────
                // Solo se envían al backend los campos que realmente cambiaron.
                // Esto evita que restricciones UNIQUE (email, phone) se disparen
                // cuando el usuario no modificó esos campos.
                const original = usuarios.find(u => u.user_id == id);
                const originalFirstName = original ? (original.first_name || '').trim() : null;
                const originalLastName  = original ? (original.last_name  || '').trim() : null;
                const originalFullName  = originalFirstName !== null
                    ? `${originalFirstName} ${originalLastName}`.trim()
                    : null;
                const currentFullName   = `${firstName} ${lastName}`.trim();

                const payload = {};

                if (!original || currentFullName !== originalFullName) {
                    payload.first_name = firstName;
                    payload.last_name  = lastName;
                }
                if (!original || email !== (original.email || '').trim()) {
                    payload.email = email;
                }
                if (!original || phone !== (original.auth_phone || '').trim()) {
                    payload.phone = phone;
                }
                if (!original || rol !== (original.role_name || '')) {
                    payload.role = rol;
                }
                const originalIsActive = original ? (!!original.is_active) : null;
                if (original === null || (activo ? 1 : 0) !== (originalIsActive ? 1 : 0)) {
                    payload.is_active = activo ? 1 : 0;
                }
                if (password) {
                    payload.password = password;
                }

                // Si no hubo ningún cambio, avisar y no hacer el request
                if (Object.keys(payload).length === 0) {
                    alerts.error('No se detectaron cambios. Modifica al menos un campo antes de guardar.');
                    return;
                }

                if (api) {
                    const res = await api.put(`/iam/users/${id}`, payload);
                    if (!res.success) {
                        throw new Error(res.detail || 'El servidor no pudo procesar la actualización del usuario.');
                    }
                    alerts.success('Usuario actualizado correctamente.');
                    cerrarModalUsuario();
                    await cargarUsuarios();
                    return;
                }

                // Simulación sin API
                const index = usuarios.findIndex(u => u.user_id == id);
                if (index !== -1) {
                    usuarios[index] = {
                        ...usuarios[index],
                        first_name: firstName,
                        last_name:  lastName,
                        email:      email,
                        auth_phone: phone,
                        role_name:  rol,
                        is_active:  activo ? 1 : 0
                    };
                }
                renderUsuarios();
                actualizarIndicadores();
                alerts.success('Usuario actualizado correctamente (Modo Desarrollo).');
                cerrarModalUsuario();

            } else {
                // ── MODO CREACIÓN ────────────────────────────────────────────────
                if (!password) {
                    alerts.error('La contraseña es obligatoria para nuevos usuarios.');
                    return;
                }
                const payload = {
                    first_name: firstName,
                    last_name:  lastName,
                    email:      email,
                    phone:      phone,
                    role:       rol,
                    is_active:  activo ? 1 : 0,
                    password:   password,
                    username:   email.split('@')[0],
                };

                if (api) {
                    const res = await api.post('/iam/users', payload);
                    if (!res.success) {
                        throw new Error(res.detail || 'El servidor no pudo crear el usuario.');
                    }
                    alerts.success('Usuario creado exitosamente.');
                    cerrarModalUsuario();
                    await cargarUsuarios();
                    return;
                }

                // Simulación sin API
                usuarios.push({
                    user_id:    usuarios.length + 1,
                    first_name: firstName,
                    last_name:  lastName,
                    email:      email,
                    auth_phone: phone,
                    role_name:  rol,
                    is_active:  activo ? 1 : 0
                });
                renderUsuarios();
                actualizarIndicadores();
                alerts.success('Usuario creado exitosamente (Modo Desarrollo).');
                cerrarModalUsuario();
            }
        } catch (error) {
            alerts.error(error.message || 'Error al guardar el usuario.');
        }
    };

    window.toggleEstadoUsuario = async function(id) {
        const user = usuarios.find(u => u.user_id === id);
        if (!user) return;

        const nuevoEstado = user.is_active ? 0 : 1;
        const accion = nuevoEstado ? 'activar' : 'desactivar';

        if (!confirm(`¿Desea ${accion} al usuario ${user.first_name} ${user.last_name}?`)) return;

        try {
            if (api) {
                const res = await api.patch(`/iam/users/${id}`, { is_active: nuevoEstado });
                if (res.success) {
                    alerts.success(`Usuario ${nuevoEstado ? 'activado' : 'desactivado'} correctamente.`);
                    await cargarUsuarios();
                    return;
                }
            }

            user.is_active = nuevoEstado;
            renderUsuarios();
            actualizarIndicadores();
            alerts.success(`Usuario ${nuevoEstado ? 'activado' : 'desactivado'} (simulación).`);
        } catch (error) {
            alerts.error(error.message || 'Error al cambiar el estado del usuario.');
        }
    };

    // --- Gestión de Habilidades Técnicas (Fase 2 JS) ---
    window.abrirModalHabilidades = async function(id) {
        const user = usuarios.find(u => u.user_id === id);
        if (!user) return;

        document.getElementById('habilidadesUserId').value = id;
        const container = document.getElementById('listaServiciosHabilidades');
        container.innerHTML = '<p class="text-center p-4">Cargando catálogo...</p>';
        document.getElementById('modalHabilidades').classList.add('modal-overlay--visible');

        try {
            const res = await api.get(`/iam/professionals/${id}/services`);
            if (res.success && res.data) {
                const { all_services, assigned_ids } = res.data;
                
                if (all_services.length === 0) {
                    container.innerHTML = '<p class="text-center text-muted">No hay servicios activos en el catálogo.</p>';
                    return;
                }

                container.innerHTML = all_services.map(s => {
                    const isChecked = assigned_ids.includes(s.service_id) ? 'checked' : '';
                    return `
                        <label class="checkbox-container" style="padding: 8px; border-bottom: 1px solid var(--color-border-light);">
                            <input type="checkbox" name="servicio_habilidad" value="${s.service_id}" ${isChecked}>
                            ${escapeHtml(s.name)}
                        </label>
                    `;
                }).join('');
            }
        } catch (error) {
            alerts.error('Error al cargar servicios del profesional.');
            cerrarModalHabilidades();
        }
    };

    window.cerrarModalHabilidades = function() {
        document.getElementById('modalHabilidades').classList.remove('modal-overlay--visible');
    };

    window.guardarHabilidades = async function() {
        const id = document.getElementById('habilidadesUserId').value;
        const checkboxes = document.querySelectorAll('input[name="servicio_habilidad"]:checked');
        const serviceIds = Array.from(checkboxes).map(cb => parseInt(cb.value));

        try {
            const res = await api.post(`/iam/professionals/${id}/services`, { service_ids: serviceIds });
            if (res.success) {
                alerts.success('Habilidades técnicas actualizadas correctamente.');
                cerrarModalHabilidades();
            }
        } catch (error) {
            alerts.error(error.message || 'Error al guardar habilidades.');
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

