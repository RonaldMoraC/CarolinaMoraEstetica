<?php

/**
 * Gestión del Programa de Fidelidad / VIP - Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Configuración dinámica de niveles (tiers), visitas mínimas, porcentajes de descuento y beneficios.
 * Consume: /api/v1/admin/loyalty/tiers (GET, PUT)
 *
 * Skill 1: Tipado estricto y separación de capas.
 * Skill 10: Sanitización perimetral y escape HTML en capa de salida.
 */

define('ADMIN_LAYOUT_LOADED', true);

$pageTitle = 'Programa de Fidelidad y Puntos VIP';
$pageSubtitle = 'Configure dinámicamente los escalafones de clientes frecuentes, visitas mínimas, descuentos y beneficios sin tocar código.';
$activeModule = 'fidelidad';

$extraCSS = <<<CSS
.loyalty-metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.loyalty-actions-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 16px;
}
.loyalty-actions-btns {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.loyalty-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr));
    gap: 20px;
    margin-top: 16px;
}
.tier-card {
    border-radius: var(--radius-md, 12px);
    border: 1px solid var(--color-border, #e5e7eb);
    background: var(--color-surface, #ffffff);
    padding: 24px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
    transition: transform 0.2s, box-shadow 0.2s;
    position: relative;
    overflow: hidden;
}
.tier-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.08);
}
.tier-card__header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
}
.tier-card__icon {
    font-size: 2.25rem;
    line-height: 1;
}
.tier-card__badge {
    padding: 4px 10px;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.tier-card__stats {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px;
    background: var(--color-bg, #f9fafb);
    padding: 12px 16px;
    border-radius: 8px;
    margin-bottom: 16px;
}
.tier-card__stat-item {
    display: flex;
    flex-direction: column;
}
.tier-card__stat-label {
    font-size: 0.75rem;
    color: var(--color-text-muted, #6b7280);
    text-transform: uppercase;
}
.tier-card__stat-value {
    font-size: 1.25rem;
    font-weight: 700;
    color: var(--color-text, #111827);
}
.tier-card__benefits {
    list-style: none;
    padding: 0;
    margin: 0 0 20px 0;
    flex-grow: 1;
}
.tier-card__benefit-item {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    font-size: 0.85rem;
    color: var(--color-text-muted, #4b5563);
    margin-bottom: 8px;
    line-height: 1.4;
}
.tier-card__benefit-item svg {
    width: 16px;
    height: 16px;
    color: #10b981;
    flex-shrink: 0;
    margin-top: 2px;
}
.modal-overlay {
    position: fixed;
    inset: 0;
    padding: 16px;
    background: rgba(0, 0, 0, 0.5);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 1000;
    backdrop-filter: blur(4px);
    opacity: 0;
    pointer-events: none;
    animation: none;
    transition: opacity 0.2s ease-in-out;
}
.modal-overlay.active {
    display: flex;
    opacity: 1;
    pointer-events: auto;
}
.modal-content {
    background: var(--color-surface, #ffffff);
    width: 100%;
    max-width: 540px;
    max-height: 90vh;
    overflow-y: auto;
    border-radius: var(--radius-lg, 16px);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.2);
    transform: scale(0.95);
    transition: transform 0.2s ease-in-out;
}
.modal-overlay.active .modal-content {
    transform: scale(1);
}
.loyalty-modal-row {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 16px;
    margin-bottom: 16px;
}
@media (max-width: 768px) {
    .loyalty-metrics-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
        margin-bottom: 16px;
    }
    .loyalty-grid {
        grid-template-columns: 1fr;
        gap: 14px;
    }
    .tier-card {
        padding: 16px;
    }
    .loyalty-actions-bar {
        flex-direction: column;
        align-items: stretch;
    }
    .loyalty-actions-btns {
        width: 100%;
    }
    .loyalty-actions-btns .btn {
        flex: 1;
        justify-content: center;
        min-height: 40px;
    }
}
@media (max-width: 480px) {
    .loyalty-metrics-grid {
        grid-template-columns: 1fr;
    }
    .loyalty-modal-row {
        grid-template-columns: 1fr;
        gap: 12px;
    }
}
CSS;

$userRole = $_COOKIE['user_role'] ?? '';
$isAdmin = in_array($userRole, ['SUPER_ADMIN', 'MANAGER'], true);

ob_start();
?>

<div class="loyalty-admin-container">
    <!-- Métricas generales -->
    <div class="loyalty-metrics-grid">
        <div class="card" style="padding:16px; margin:0;">
            <span style="font-size:0.8rem; color:var(--color-text-muted,#6b7280);">ESCALAFONES ACTIVOS</span>
            <div id="statTotalTiers" style="font-size:1.75rem; font-weight:700; color:var(--color-primary,#6b21a8);">4</div>
            <small style="color:#10b981;">Totalmente administrables</small>
        </div>
        <div class="card" style="padding:16px; margin:0;">
            <span style="font-size:0.8rem; color:var(--color-text-muted,#6b7280);">DESCUENTO MÁXIMO</span>
            <div id="statMaxDiscount" style="font-size:1.75rem; font-weight:700; color:var(--color-accent,#f59e0b);">15%</div>
            <small>Nivel Diamante actual</small>
        </div>
        <div class="card" style="padding:16px; margin:0;">
            <span style="font-size:0.8rem; color:var(--color-text-muted,#6b7280);">FACTOR DE PUNTOS</span>
            <div style="font-size:1.75rem; font-weight:700; color:#3b82f6;">1 pt</div>
            <small>por cada $1,000 COP en citas</small>
        </div>
        <div class="card" style="padding:16px; margin:0;">
            <span style="font-size:0.8rem; color:var(--color-text-muted,#6b7280);">ORIGEN DE CONFIGURACIÓN</span>
            <div style="font-size:1.25rem; font-weight:700; color:#10b981; margin-top:4px;">MySQL Dinámico</div>
            <small>Tabla loyalty_tier</small>
        </div>
    </div>

    <!-- Barra de acciones -->
    <div class="loyalty-actions-bar">
        <div>
            <h3 class="card__title" style="margin:0;border:none;padding:0;">Escalafones de Clientes Frecuentes</h3>
            <p style="margin:4px 0 0 0; color:var(--color-text-muted,#6b7280); font-size:0.9rem;">
                Los clientes ascienden automáticamente a medida que sus citas son marcadas como <strong>COMPLETADAS</strong>.
            </p>
        </div>
        <div class="loyalty-actions-btns">
            <?php if ($isAdmin): ?>
            <button id="btnNewTier" type="button" class="btn btn--primary" style="display:inline-flex; align-items:center; gap:6px;">
                <span>+ Nuevo Escalafón</span>
            </button>
            <?php endif; ?>
            <button id="btnRefreshTiers" type="button" class="btn btn--secondary" style="display:inline-flex; align-items:center; gap:8px;">
                <svg style="width:16px;height:16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
                </svg>
                Refrescar
            </button>
        </div>
    </div>

    <!-- Grid de Tiers -->
    <div id="loyaltyTiersGrid" class="loyalty-grid">
        <div style="grid-column: 1 / -1; text-align: center; padding: 48px; color: var(--color-text-muted, #6b7280);">
            <div style="display:inline-block; width:32px; height:32px; border:3px solid #ccc; border-top-color:var(--color-primary,#6b21a8); border-radius:50%; animation:spin 1s linear infinite;"></div>
            <p style="margin-top:12px;">Cargando escalafones del programa de fidelidad...</p>
        </div>
    </div>
</div>

<!-- Modal de Edición de Nivel -->
<div id="modalEditTier" class="modal-overlay">
    <div class="modal-content">
        <div style="padding:20px 24px; border-bottom:1px solid var(--color-border,#e5e7eb); display:flex; justify-content:space-between; align-items:center;">
            <h3 style="margin:0; font-size:1.15rem; font-weight:700;" id="modalTierTitle">Editar Escalafón</h3>
            <button type="button" id="btnCloseModal" style="background:none; border:none; cursor:pointer; color:#6b7280; font-size:1.25rem;">&times;</button>
        </div>
        <form id="tierEditForm" style="padding:24px;">
            <input type="hidden" id="editTierId" name="tier_id">

            <div style="display:grid; grid-template-columns: 80px 1fr; gap:16px; margin-bottom:16px;">
                <div>
                    <label class="form-label" for="editIcon" style="font-size:0.8rem; font-weight:600;">Icono</label>
                    <input type="text" id="editIcon" name="icon" class="form-control" style="text-align:center; font-size:1.5rem;" maxlength="4" required>
                </div>
                <div>
                    <label class="form-label" for="editName" style="font-size:0.8rem; font-weight:600;">Nombre del Nivel</label>
                    <input type="text" id="editName" name="name" class="form-control" required maxlength="100" placeholder="Ej. Nivel Platino">
                </div>
            </div>

            <div style="margin-bottom:16px;" id="groupTierCode">
                <label class="form-label" for="editCode" style="font-size:0.8rem; font-weight:600;">Código Único</label>
                <input type="text" id="editCode" name="code" class="form-control" maxlength="50" placeholder="Ej. PLATINO (se genera automáticamente si se deja vacío)">
                <small style="color:#6b7280; font-size:0.75rem;">Identificador interno en mayúsculas (letras, números y guion bajo).</small>
            </div>

            <div class="loyalty-modal-row">
                <div>
                    <label class="form-label" for="editMinVisits" style="font-size:0.8rem; font-weight:600;">Visitas Mínimas Requeridas</label>
                    <input type="number" id="editMinVisits" name="min_visits" class="form-control" min="0" max="500" required>
                    <small style="color:#6b7280; font-size:0.75rem;">Citas con estado COMPLETADA</small>
                </div>
                <div>
                    <label class="form-label" for="editDiscount" style="font-size:0.8rem; font-weight:600;">Descuento Automático (%)</label>
                    <input type="number" id="editDiscount" name="discount_percentage" class="form-control" min="0" max="100" required>
                    <small style="color:#6b7280; font-size:0.75rem;">Aplicado en checkout de reserva</small>
                </div>
            </div>

            <div style="margin-bottom:16px;">
                <label class="form-label" for="editBenefits" style="font-size:0.8rem; font-weight:600;">Beneficios VIP (un beneficio por línea)</label>
                <textarea id="editBenefits" name="benefits" class="form-control" rows="4" placeholder="Acceso al catálogo 24/7&#10;5% de descuento en tratamientos&#10;Regalo en cumpleaños"></textarea>
                <small style="color:#6b7280; font-size:0.75rem;">Escriba cada beneficio en una línea separada.</small>
            </div>

            <div style="margin-bottom:24px;">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" id="editIsActive" name="is_active" value="1" style="width:18px; height:18px;">
                    <span style="font-size:0.9rem; font-weight:600;">Escalafón Activo</span>
                </label>
                <small style="color:#6b7280; display:block; margin-left:26px;">Si está inactivo, ningún cliente nuevo será asignado a este escalafón.</small>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:12px; border-top:1px solid var(--color-border,#e5e7eb); padding-top:16px;">
                <button type="button" id="btnCancelEdit" class="btn btn--secondary">Cancelar</button>
                <button type="submit" id="btnSaveTier" class="btn btn--primary">Guardar Cambios</button>
            </div>
        </form>
    </div>
</div>

<style>
@keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
</style>

<?php
$pageContent = ob_get_clean();

$extraJS = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    let tiersData = [];
    const grid = document.getElementById('loyaltyTiersGrid');
    const modal = document.getElementById('modalEditTier');
    const form = document.getElementById('tierEditForm');
    const btnRefresh = document.getElementById('btnRefreshTiers');

    // Helper de Cookies para token JWT
    function getCookie(name) {
        const matches = document.cookie.match(new RegExp('(?:^|; )' + name.replace(/([\.$?*|{}\(\)\[\]\\\/\+^])/g, '\\$1') + '=([^;]*)'));
        return matches ? decodeURIComponent(matches[1]) : null;
    }

    const authToken = localStorage.getItem('auth_token') || getCookie('auth_token') || localStorage.getItem('token') || '';

    // Cargar Tiers desde API
    async function fetchTiers() {
        try {
            grid.innerHTML = `
                <div style="grid-column: 1 / -1; text-align: center; padding: 48px; color: var(--color-text-muted, #6b7280);">
                    <div style="display:inline-block; width:32px; height:32px; border:3px solid #ccc; border-top-color:var(--color-primary,#6b21a8); border-radius:50%; animation:spin 1s linear infinite;"></div>
                    <p style="margin-top:12px;">Cargando escalafones...</p>
                </div>
            `;

            let json;
            if (window.adminApi) {
                json = await window.adminApi.get('/admin/loyalty/tiers');
            } else {
                const apiBase = window.location.pathname.substring(0, window.location.pathname.indexOf('/views/admin')) || '/CarolinaMoraEstetica';
                const res = await fetch(`${apiBase}/api/v1/admin/loyalty/tiers`, {
                    headers: {
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    }
                });

                if (!res.ok) {
                    const err = await res.json().catch(() => ({}));
                    throw new Error(err.detail || 'No se pudieron recuperar los niveles de fidelidad.');
                }
                json = await res.json();
            }

            tiersData = json.data?.tiers || [];
            renderTiers(tiersData);
            updateStats(tiersData);
        } catch (error) {
            console.error('Error al cargar tiers:', error);
            grid.innerHTML = `
                <div style="grid-column: 1 / -1; background:#fee2e2; color:#991b1b; padding:20px; border-radius:8px; text-align:center;">
                    <p style="margin:0; font-weight:600;">Error: ${escapeHtml(error.message)}</p>
                    <button id="btnRetryLoad" class="btn btn--secondary mt-2" style="margin-top:10px;">Reintentar</button>
                </div>
            `;
            document.getElementById('btnRetryLoad')?.addEventListener('click', fetchTiers);
        }
    }

    function updateStats(tiers) {
        const activeTiers = tiers.filter(t => t.is_active);
        const maxDiscount = Math.max(0, ...tiers.map(t => t.discount_percentage || 0));
        
        document.getElementById('statTotalTiers').textContent = activeTiers.length;
        document.getElementById('statMaxDiscount').textContent = maxDiscount + '%';
    }

    function renderTiers(tiers) {
        if (!tiers.length) {
            grid.innerHTML = '<p style="grid-column: 1 / -1; text-align:center; color:#6b7280;">No se encontraron niveles de fidelidad registrados.</p>';
            return;
        }

        grid.innerHTML = tiers.map(tier => {
            const benefitsList = (tier.benefits || []).map(b => `
                <li class="tier-card__benefit-item">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                    </svg>
                    <span>${escapeHtml(b)}</span>
                </li>
            `).join('');

            const badgeBg = tier.is_active ? 'background:#dcfce7; color:#166534;' : 'background:#f3f4f6; color:#6b7280;';
            const statusText = tier.is_active ? 'Activo' : 'Inactivo';

            return `
                <div class="tier-card">
                    <div>
                        <div class="tier-card__header">
                            <span class="tier-card__icon">${escapeHtml(tier.icon || '🥉')}</span>
                            <span class="tier-card__badge" style="${badgeBg}">${statusText}</span>
                        </div>
                        <h4 style="margin:0 0 4px 0; font-size:1.2rem; font-weight:700;">${escapeHtml(tier.name)}</h4>
                        <span style="font-size:0.75rem; color:#9ca3af; text-transform:uppercase; font-weight:600; letter-spacing:0.05em;">Código: ${escapeHtml(tier.code)}</span>

                        <div class="tier-card__stats" style="margin-top:16px;">
                            <div class="tier-card__stat-item">
                                <span class="tier-card__stat-label">Visitas Mínimas</span>
                                <span class="tier-card__stat-value">${tier.min_visits}</span>
                            </div>
                            <div class="tier-card__stat-item">
                                <span class="tier-card__stat-label">Descuento</span>
                                <span class="tier-card__stat-value" style="color:var(--color-primary,#6b21a8);">${tier.discount_percentage}%</span>
                            </div>
                        </div>

                        <ul class="tier-card__benefits">
                            ${benefitsList || '<li style="color:#9ca3af; font-size:0.8rem;">Sin beneficios definidos.</li>'}
                        </ul>
                    </div>

                    <button class="btn btn--secondary btn--block btn-edit-tier" data-tier-id="${tier.tier_id}" style="margin-top:auto;">
                        <svg style="width:14px;height:14px;display:inline-block;margin-right:6px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                        </svg>
                        Editar Escalafón
                    </button>
                </div>
            `;
        }).join('');

        // Delegar eventos de edición
        grid.querySelectorAll('.btn-edit-tier').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = parseInt(btn.dataset.tierId, 10);
                openEditModal(id);
            });
        });
    }

    function openCreateModal() {
        form.reset();
        document.getElementById('modalTierTitle').textContent = 'Nuevo Escalafón';
        document.getElementById('editTierId').value = '';
        document.getElementById('editIcon').value = '⭐';
        document.getElementById('editName').value = '';
        const codeInput = document.getElementById('editCode');
        codeInput.value = '';
        codeInput.disabled = false;
        document.getElementById('editMinVisits').value = '0';
        document.getElementById('editDiscount').value = '0';
        document.getElementById('editBenefits').value = '';
        document.getElementById('editIsActive').checked = true;
        document.getElementById('btnSaveTier').textContent = 'Crear Escalafón';

        modal.classList.add('active');
    }

    function openEditModal(tierId) {
        const tier = tiersData.find(t => t.tier_id === tierId);
        if (!tier) return;

        document.getElementById('modalTierTitle').textContent = `Editar Escalafón: ${tier.name}`;
        document.getElementById('editTierId').value = tier.tier_id;
        document.getElementById('editIcon').value = tier.icon || '🥉';
        document.getElementById('editName').value = tier.name;
        const codeInput = document.getElementById('editCode');
        codeInput.value = tier.code || '';
        codeInput.disabled = true;
        document.getElementById('editMinVisits').value = tier.min_visits;
        document.getElementById('editDiscount').value = tier.discount_percentage;
        document.getElementById('editBenefits').value = (tier.benefits || []).join('\n');
        document.getElementById('editIsActive').checked = !!tier.is_active;
        document.getElementById('btnSaveTier').textContent = 'Guardar Cambios';

        modal.classList.add('active');
    }

    function closeModal() {
        modal.classList.remove('active');
        form.reset();
    }

    document.getElementById('btnNewTier')?.addEventListener('click', openCreateModal);
    document.getElementById('btnCloseModal')?.addEventListener('click', closeModal);
    document.getElementById('btnCancelEdit')?.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    // Guardar cambios via POST (crear) o PUT (editar)
    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const rawTierId = document.getElementById('editTierId').value.trim();
        const tierId = rawTierId ? parseInt(rawTierId, 10) : 0;
        const isCreating = tierId <= 0;

        const rawBenefits = document.getElementById('editBenefits').value;
        const benefitsArray = rawBenefits.split('\n').map(s => s.trim()).filter(s => s !== '');

        const payload = {
            name: document.getElementById('editName').value.trim(),
            icon: document.getElementById('editIcon').value.trim() || '⭐',
            min_visits: parseInt(document.getElementById('editMinVisits').value, 10) || 0,
            discount_percentage: parseInt(document.getElementById('editDiscount').value, 10) || 0,
            benefits: benefitsArray,
            is_active: document.getElementById('editIsActive').checked ? 1 : 0
        };

        if (isCreating) {
            const rawCode = document.getElementById('editCode').value.trim();
            if (rawCode) {
                payload.code = rawCode.toUpperCase();
            }
        }

        const btnSave = document.getElementById('btnSaveTier');
        const originalText = btnSave.textContent;
        btnSave.disabled = true;
        btnSave.textContent = isCreating ? 'Creando...' : 'Guardando...';

        try {
            if (window.adminApi) {
                if (isCreating) {
                    await window.adminApi.post('/admin/loyalty/tiers', payload);
                } else {
                    await window.adminApi.put(`/admin/loyalty/tiers/${tierId}`, payload);
                }
            } else {
                const apiBase = window.location.pathname.substring(0, window.location.pathname.indexOf('/views/admin')) || '/CarolinaMoraEstetica';
                const endpoint = isCreating
                    ? `${apiBase}/api/v1/admin/loyalty/tiers`
                    : `${apiBase}/api/v1/admin/loyalty/tiers/${tierId}`;
                const res = await fetch(endpoint, {
                    method: isCreating ? 'POST' : 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        'Authorization': 'Bearer ' + authToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(payload)
                });

                if (!res.ok) {
                    const err = await res.json().catch(() => ({}));
                    throw new Error(err.detail || (isCreating ? 'Error al crear el escalafón.' : 'Error al actualizar el escalafón.'));
                }
            }

            closeModal();
            await fetchTiers();
            if (window.adminAlerts) {
                window.adminAlerts.success(isCreating ? '¡Escalafón creado con éxito!' : '¡Escalafón actualizado con éxito!');
            } else {
                alert(isCreating ? '¡Escalafón creado con éxito!' : '¡Escalafón actualizado con éxito!');
            }
        } catch (error) {
            if (window.adminAlerts) {
                window.adminAlerts.error(error.message || 'Error al guardar el escalafón.');
            } else {
                alert('Error: ' + error.message);
            }
        } finally {
            btnSave.disabled = false;
            btnSave.textContent = originalText;
        }
    });

    btnRefresh?.addEventListener('click', fetchTiers);

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    // Inicializar
    fetchTiers();
});
JS;

require_once __DIR__ . '/../layouts/admin-layout.php';
