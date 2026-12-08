<?php
/**
 * Módulo de Pacientes e Historias Clínicas
 * Estética Carolina Mora - CarolinaMoraEstetica
 */

$pageTitle = 'Pacientes e Historias Clínicas';
$pageSubtitle = 'Gestiona fichas, datos de contacto y evolución clínica desde un solo lugar.';
$activeModule = 'pacientes';

ob_start();
?>

<style>
.patients-grid {
    display: grid;
    grid-template-columns: minmax(0, 360px) minmax(0, 1fr);
    gap: 18px;
    align-items: start;
}
.p-card {
    min-width: 0;
    padding: 16px;
    background: #FFFFFF;
    border: 1px solid var(--color-border-light);
    border-radius: 14px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}
.patient-list-heading,
.patient-detail-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
}
.patient-list-heading {
    margin-bottom: 14px;
}
.patient-list-heading h2,
.patient-detail-header h2 {
    margin: 0;
    color: #0F172A;
}
.patient-list-heading p {
    margin: 4px 0 0;
    color: #64748B;
    font-size: 0.82rem;
}
.patient-search-field,
.patient-list-filters {
    margin-bottom: 10px;
}
.patient-search-field label,
.patient-profile-field label {
    display: block;
    margin-bottom: 6px;
    color: #334155;
    font-size: 0.84rem;
    font-weight: 700;
}
#patientSearchInput,
#patientDetailContainer .form-input {
    display: block;
    width: 100%;
    min-width: 0;
    min-height: 48px;
    padding: 11px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 9px;
    background: #FFFFFF;
    color: #0F172A;
    font: inherit;
    font-size: 16px;
    line-height: 1.4;
}
#patientSearchInput {
    padding: 12px 14px;
}
#patientDetailContainer textarea.form-input {
    min-height: 100px;
    resize: vertical;
}
#patientSearchInput:focus,
.patient-list-item:focus-visible,
.patient-mobile-back:focus-visible,
#patientDetailContainer .form-input:focus,
#patientDetailContainer button:focus-visible,
#patientDetailContainer a:focus-visible {
    outline: 2px solid #0EA5E9;
    outline-offset: 2px;
    border-color: #0EA5E9;
}
.patient-list-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px 14px;
    color: #475569;
    font-size: 0.84rem;
}
.patient-list-filters label {
    display: inline-flex;
    min-height: 40px;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}
.patient-list-filters input {
    width: 18px;
    height: 18px;
    accent-color: #0284C7;
}
.patient-list-status {
    min-height: 20px;
    margin-bottom: 8px;
    color: #64748B;
    font-size: 0.8rem;
}
.patient-list-container {
    max-height: 68vh;
    overflow-y: auto;
    overscroll-behavior: contain;
    list-style: none;
    margin: 0;
    padding: 0;
}
.patient-list-item {
    display: block;
    width: 100%;
    min-height: 72px;
    margin-bottom: 8px;
    padding: 12px;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    background: #FFFFFF;
    color: #0F172A;
    font: inherit;
    text-align: left;
    cursor: pointer;
    transition: border-color 0.15s ease, background 0.15s ease;
}
.patient-list-item:hover,
.patient-list-item[aria-pressed="true"] {
    border-color: #0EA5E9;
    background: #F0F9FF;
}
.patient-list-item__heading {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
}
.patient-list-item__heading strong {
    overflow-wrap: anywhere;
}
.patient-list-item__meta {
    display: block;
    margin-top: 5px;
    color: #64748B;
    font-size: 0.8rem;
    overflow-wrap: anywhere;
}
.patient-list-empty {
    padding: 22px 12px;
    color: #64748B;
    text-align: center;
}
.patient-load-more {
    display: block;
    width: 100%;
    min-height: 48px;
    margin-top: 8px;
}
.patient-load-more[hidden] {
    display: none;
}
.patient-detail-header {
    margin-bottom: 14px;
    padding-bottom: 14px;
    border-bottom: 1px solid #E2E8F0;
}
.patient-detail-header h2 {
    font-size: 1.2rem;
    overflow-wrap: anywhere;
}
.patient-detail-meta {
    margin-top: 5px;
    color: #64748B;
    font-size: 0.86rem;
    line-height: 1.5;
    overflow-wrap: anywhere;
}
.patient-mobile-back {
    display: none;
    min-height: 44px;
    margin-bottom: 12px;
    padding: 8px 12px;
    align-items: center;
    gap: 6px;
    border: 1px solid #CBD5E1;
    border-radius: 9px;
    background: #F8FAFC;
    color: #334155;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
}
.patient-quick-actions,
.patient-form-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin: 12px 0 16px;
}
.patient-quick-actions a,
.patient-form-actions button {
    display: inline-flex;
    min-height: 46px;
    align-items: center;
    justify-content: center;
    padding: 9px 13px;
    border: 1px solid #CBD5E1;
    border-radius: 9px;
    background: #FFFFFF;
    color: #0F172A;
    font: inherit;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
}
.patient-quick-actions a:hover,
.patient-form-actions button:hover {
    background: #F8FAFC;
}
.patient-quick-actions .patient-action-primary,
.patient-form-actions .patient-save {
    border-color: #0284C7;
    background: #0284C7;
    color: #FFFFFF;
}
.patient-form-actions .patient-save:hover {
    background: #0369A1;
}
.patient-form-actions .patient-archive {
    border-color: #FECACA;
    color: #B91C1C;
}
.patient-form-actions .patient-restore {
    border-color: #BBF7D0;
    color: #166534;
}
.patient-profile-form {
    margin: 0 0 18px;
    padding: 14px;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    background: #F8FAFC;
}
.patient-profile-form h3,
.patient-timeline-heading {
    margin: 0 0 12px;
    color: #0F172A;
    font-size: 1rem;
}
.patient-profile-section-title {
    margin: 16px 0 10px;
    padding-bottom: 7px;
    border-bottom: 1px solid #E2E8F0;
    color: #334155;
    font-size: 0.9rem;
}
.patient-profile-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 12px;
}
.patient-profile-field {
    min-width: 0;
}
.patient-field-help {
    display: block;
    margin-top: 4px;
    color: #64748B;
    font-size: 0.76rem;
}
.patient-form-message {
    margin: 10px 0;
    color: #475569;
    font-size: 0.84rem;
}
.patient-summary-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 8px;
    margin-bottom: 16px;
}
.patient-summary-card {
    min-width: 0;
    padding: 11px;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    background: #FFFFFF;
}
.patient-summary-card span {
    display: block;
    color: #64748B;
    font-size: 0.76rem;
}
.patient-summary-card strong {
    display: block;
    margin-top: 4px;
    color: #0F172A;
    font-size: 0.9rem;
    overflow-wrap: anywhere;
}
.patient-alert {
    margin: 0 0 16px;
    padding: 12px;
    border: 1px solid #FECACA;
    border-radius: 10px;
    background: #FEF2F2;
    color: #991B1B;
    overflow-wrap: anywhere;
}
.patient-alert strong {
    display: block;
    margin-bottom: 3px;
}
.p-timeline-item {
    margin-bottom: 12px;
    padding: 13px;
    border-left: 3px solid #0EA5E9;
    border-radius: 0 10px 10px 0;
    background: #F8FAFC;
    overflow-wrap: anywhere;
}
.patient-timeline-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 8px;
    margin-bottom: 5px;
}
.patient-timeline-meta,
.patient-timeline-clinical {
    margin-top: 5px;
    color: #475569;
    font-size: 0.84rem;
    line-height: 1.5;
}
.patient-timeline-clinical p {
    margin: 6px 0 0;
    white-space: pre-wrap;
}
.patient-photo-list {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
    gap: 8px;
    margin-top: 10px;
}
.patient-photo-card {
    display: block;
    min-width: 0;
    overflow: hidden;
    border: 1px solid #CBD5E1;
    border-radius: 9px;
    background: #FFFFFF;
    color: #334155;
    font-size: 0.75rem;
    text-decoration: none;
}
.patient-photo-card img {
    display: block;
    width: 100%;
    height: 100px;
    object-fit: cover;
    background: #E2E8F0;
}
.patient-photo-card span {
    display: block;
    padding: 6px;
    overflow-wrap: anywhere;
}
.patient-timeline-badges {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: 8px;
}
.patient-empty-detail {
    padding: 48px 16px;
    color: #64748B;
    text-align: center;
}
.patient-empty-detail strong {
    display: block;
    margin-bottom: 6px;
    color: #0F172A;
    font-size: 1.05rem;
}
@media (min-width: 640px) {
    .patient-profile-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .patient-summary-grid {
        grid-template-columns: repeat(4, minmax(0, 1fr));
    }
}
@media (max-width: 960px) {
    .patients-grid {
        grid-template-columns: minmax(0, 1fr);
        gap: 12px;
    }
    .patients-grid:not(.patients-grid--detail-active) #patientDetailContainer,
    .patients-grid--detail-active #patientListPanel {
        display: none;
    }
    .patient-mobile-back {
        display: inline-flex;
    }
    .patient-list-container {
        max-height: 55vh;
    }
    .patient-list-heading {
        align-items: center;
    }
}
@media (max-width: 420px) {
    .p-card {
        padding: 12px;
    }
    .patient-list-heading {
        align-items: flex-start;
    }
    .patient-list-heading .btn {
        min-height: 44px;
        padding: 8px 10px;
        white-space: nowrap;
    }
    .patient-quick-actions a,
    .patient-form-actions button {
        flex: 1 1 calc(50% - 8px);
    }
}
@media (prefers-reduced-motion: reduce) {
    .patient-list-item {
        transition: none;
    }
}
</style>

<div class="patients-grid" id="patientsGrid">
    <section class="p-card" id="patientListPanel" aria-label="Lista de pacientes">
        <div class="patient-list-heading">
            <div>
                <h2>Pacientes</h2>
                <p id="patientListStatus" role="status" aria-live="polite">Cargando pacientes...</p>
            </div>
            <button type="button" class="btn btn--primary" id="btnNewPatient">+ Nuevo paciente</button>
        </div>
        <div class="patient-search-field">
            <label for="patientSearchInput">Buscar paciente</label>
            <input type="search" id="patientSearchInput" placeholder="Nombre, teléfono, correo o documento..." aria-describedby="patientListStatus" autocomplete="off">
        </div>
        <div class="patient-list-filters">
            <label><input type="checkbox" id="patientOnlyAllergies"> Con alertas de alergias</label>
            <label><input type="checkbox" id="patientWithoutUpcoming"> Sin próxima cita</label>
            <label><input type="checkbox" id="patientIncludeArchived"> Incluir archivados</label>
        </div>
        <ul id="patientListContainer" class="patient-list-container" aria-label="Resultados de pacientes">
            <li class="patient-list-empty">Cargando pacientes...</li>
        </ul>
        <button type="button" class="btn patient-load-more" id="patientLoadMore" hidden>Cargar más pacientes</button>
    </section>

    <section class="p-card" id="patientDetailContainer" aria-label="Ficha del paciente">
        <div class="patient-empty-detail">
            <strong>Selecciona un paciente o crea una ficha</strong>
            Aquí encontrarás sus datos, alertas clínicas, citas, tratamientos, valoraciones y facturas.
        </div>
    </section>
</div>

<script>
(function() {
    let patients = [];
    let selectedPatientId = null;
    let searchTimer = null;
    let patientOffset = 0;
    let patientHasMore = false;
    const patientPageSize = 50;

    function api() { return AdminApp.getApi(); }
    function alerts() { return AdminApp.getAlerts(); }

    function patientBackButtonMarkup() {
        return '<button type="button" class="patient-mobile-back" data-patient-back>← Volver a pacientes</button>';
    }

    function bindPatientBackButton(detail) {
        const backButton = detail.querySelector('[data-patient-back]');
        if (!backButton) return;
        backButton.addEventListener('click', () => {
            document.getElementById('patientsGrid').classList.remove('patients-grid--detail-active');
            document.getElementById('patientSearchInput').focus();
        });
    }

    function patientListUrl(offset) {
        const query = document.getElementById('patientSearchInput').value.trim();
        const params = new URLSearchParams();
        if (query) params.set('search', query);
        if (document.getElementById('patientIncludeArchived').checked) params.set('include_archived', '1');
        if (document.getElementById('patientOnlyAllergies').checked) params.set('with_allergies', '1');
        if (document.getElementById('patientWithoutUpcoming').checked) params.set('without_upcoming_appointment', '1');
        params.set('limit', String(patientPageSize));
        params.set('offset', String(offset));
        return '/api/v1/clinical/patients?' + params.toString();
    }

    async function loadPatients(append = false) {
        const box = document.getElementById('patientListContainer');
        const status = document.getElementById('patientListStatus');
        const loadMore = document.getElementById('patientLoadMore');
        if (!append) {
            patientOffset = 0;
            patients = [];
            patientHasMore = false;
        }
        status.textContent = append ? 'Cargando más pacientes...' : 'Cargando pacientes...';
        loadMore.disabled = true;
        try {
            const res = await api().get(patientListUrl(patientOffset));
            const rows = Array.isArray(res.data) ? res.data : (res.data?.patients || []);
            patients = append ? patients.concat(rows) : rows;
            patientOffset += rows.length;
            patientHasMore = Boolean(res.meta?.has_more);
            renderPatientList();
        } catch (err) {
            if (!append) {
                status.textContent = 'No se pudo cargar el directorio.';
                box.innerHTML = `<li class="patient-list-empty">${escapeHtml(err.message || 'Intenta nuevamente.')}</li>`;
            } else {
                status.textContent = 'No se pudieron cargar más resultados.';
            }
        } finally {
            loadMore.disabled = false;
        }
    }

    function formatDate(value, withTime = false) {
        if (!value) return 'Sin registro';
        const date = new Date(String(value).replace(' ', 'T'));
        if (Number.isNaN(date.getTime())) return String(value);
        return new Intl.DateTimeFormat('es-CO', withTime
            ? { dateStyle: 'medium', timeStyle: 'short' }
            : { dateStyle: 'medium' }).format(date);
    }

    function formatMoney(value) {
        const amount = Number(value);
        if (!Number.isFinite(amount)) return '—';
        return new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            maximumFractionDigits: 0
        }).format(amount);
    }

    function resolvePatientMediaUrl(path) {
        const value = String(path || '');
        if (/^https:\/\//i.test(value)) return value;
        if (/^http:\/\//i.test(value) || !value) return '';
        if (value.startsWith('/')) return `${window.location.origin}${value}`;
        const apiBase = AdminApp.api?.baseUrl || '';
        const root = apiBase ? apiBase.replace(/\/api\/v1\/?$/, '') : window.location.pathname.split('/admin')[0];
        return `${root}/${value.replace(/^\/+/, '')}`;
    }

    function renderPatientList() {
        const box = document.getElementById('patientListContainer');
        const status = document.getElementById('patientListStatus');
        const loadMore = document.getElementById('patientLoadMore');
        if (!patients.length) {
            const searching = document.getElementById('patientSearchInput').value.trim() !== '';
            status.textContent = searching ? 'No se encontraron pacientes.' : 'No hay pacientes para mostrar.';
            box.innerHTML = `<li class="patient-list-empty">${searching
                ? 'Prueba con otro nombre, teléfono, correo o documento.'
                : 'Puedes registrar un paciente con el botón “Nuevo paciente”.'}</li>`;
            loadMore.hidden = true;
            return;
        }

        status.textContent = `${patients.length} ${patients.length === 1 ? 'paciente' : 'pacientes'} mostrados${patientHasMore ? ' · hay más resultados' : ''}.`;
        loadMore.hidden = !patientHasMore;
        box.innerHTML = patients.map(patient => {
            const hasAllergy = String(patient.medical_notes_allergies || '').trim() !== '';
            const isArchived = Boolean(patient.archived_at);
            return `
                <li>
                    <button type="button" class="patient-list-item" data-pid="${Number(patient.client_profile_id)}"
                        aria-pressed="${Number(patient.client_profile_id) === Number(selectedPatientId)}">
                        <span class="patient-list-item__heading">
                            <strong>${escapeHtml(patient.full_name || `${patient.first_name || ''} ${patient.last_name || ''}`)}</strong>
                            ${isArchived ? '<span class="badge badge--secondary">Archivado</span>' : (hasAllergy ? '<span class="badge badge--danger">Alergia</span>' : '')}
                        </span>
                        <span class="patient-list-item__meta">
                            ${escapeHtml(patient.auth_phone || 'Sin teléfono')} · ${Number(patient.total_appointments || 0)} cita(s)
                            ${patient.next_appointment_at ? ` · Próxima: ${escapeHtml(formatDate(patient.next_appointment_at))}` : ''}
                        </span>
                    </button>
                </li>
            `;
        }).join('');

        box.querySelectorAll('.patient-list-item[data-pid]').forEach(element => {
            element.addEventListener('click', () => loadPatientDetail(Number(element.dataset.pid)));
        });
    }

    function profileFormMarkup(patient, isNew) {
        const value = (key) => escapeHtml(patient?.[key] ?? '');
        return `
            <form id="formPatientProfile" class="patient-profile-form">
                <h3>${isNew ? 'Nueva ficha de paciente' : 'Datos del paciente'}</h3>
                <div class="patient-profile-grid">
                    <div class="patient-profile-field">
                        <label for="patientFirstName">Nombre *</label>
                        <input id="patientFirstName" name="first_name" class="form-input" required maxlength="100" autocomplete="given-name" value="${value('first_name')}">
                    </div>
                    <div class="patient-profile-field">
                        <label for="patientLastName">Apellido *</label>
                        <input id="patientLastName" name="last_name" class="form-input" ${isNew ? 'required' : ''} maxlength="100" autocomplete="family-name" value="${value('last_name')}">
                    </div>
                    <div class="patient-profile-field">
                        <label for="patientPhone">Teléfono / WhatsApp *</label>
                        <input id="patientPhone" name="auth_phone" class="form-input" type="tel" required maxlength="20" inputmode="tel" autocomplete="tel" value="${value('auth_phone')}">
                    </div>
                    <div class="patient-profile-field">
                        <label for="patientEmail">Correo electrónico *</label>
                        <input id="patientEmail" name="email" class="form-input" type="email" required maxlength="191" inputmode="email" autocomplete="email" value="${value('email')}">
                    </div>
                    <div class="patient-profile-field">
                        <label for="patientBirthDate">Fecha de nacimiento</label>
                        <input id="patientBirthDate" name="birth_date" class="form-input" type="date" value="${value('birth_date')}">
                        <small class="patient-field-help">Opcional; puede dejarse sin diligenciar.</small>
                    </div>
                    <div class="patient-profile-field">
                        <label for="patientDocument">Documento de identidad</label>
                        <input id="patientDocument" name="document_id" class="form-input" maxlength="50" autocomplete="off" value="${value('document_id')}">
                    </div>
                </div>

                <h4 class="patient-profile-section-title">Información clínica y preferencias</h4>
                <div class="patient-profile-grid">
                    <div class="patient-profile-field">
                        <label for="patientAllergies">Alergias y alertas médicas</label>
                        <textarea id="patientAllergies" name="medical_notes_allergies" class="form-input" rows="3">${value('medical_notes_allergies')}</textarea>
                    </div>
                    <div class="patient-profile-field">
                        <label for="patientInterventions">Intervenciones previas</label>
                        <textarea id="patientInterventions" name="previous_interventions" class="form-input" rows="3">${value('previous_interventions')}</textarea>
                    </div>
                    <div class="patient-profile-field">
                        <label for="patientContraindications">Contraindicaciones</label>
                        <textarea id="patientContraindications" name="contraindications_notes" class="form-input" rows="3">${value('contraindications_notes')}</textarea>
                    </div>
                    <div class="patient-profile-field">
                        <label for="patientPreferences">Preferencias de atención</label>
                        <textarea id="patientPreferences" name="consumption_preferences" class="form-input" rows="3">${value('consumption_preferences')}</textarea>
                    </div>
                </div>
                ${isNew ? '<p class="patient-form-message">La ficha se crea sin habilitar el acceso de la paciente a la PWA.</p>' : ''}
                <div class="patient-form-actions">
                    <button type="submit" class="patient-save">${isNew ? 'Crear ficha' : 'Guardar cambios'}</button>
                    ${isNew ? '<button type="button" data-cancel-new>Cancelar</button>' : ''}
                    ${!isNew && patient.archived_at
                        ? '<button type="button" class="patient-restore" data-patient-action="restore">Reactivar paciente</button>'
                        : (!isNew ? '<button type="button" class="patient-archive" data-patient-action="archive">Archivar paciente</button>' : '')}
                </div>
                <div class="patient-form-message" id="patientFormMessage" role="status" aria-live="polite"></div>
            </form>
        `;
    }

    function timelineMarkup(timeline) {
        if (!timeline.length) {
            return '<p class="patient-form-message">Este paciente aún no tiene citas registradas.</p>';
        }
        return timeline.map(item => {
            const photos = Array.isArray(item.fotos_antes_despues) ? item.fotos_antes_despues : [];
            const rating = Number(item.service_rating || 0);
            const photoCards = photos.map(photo => {
                const url = resolvePatientMediaUrl(photo.display_url || '');
                if (!url) return '';
                const label = photo.tipo === 'ANTES' ? 'Antes' : (photo.tipo === 'DESPUES' ? 'Después' : 'Foto clínica');
                return `<a class="patient-photo-card" href="${escapeHtml(url)}" target="_blank" rel="noopener noreferrer">
                    <img src="${escapeHtml(url)}" alt="${escapeHtml(label)}" loading="lazy" referrerpolicy="no-referrer">
                    <span>${escapeHtml(label)}${photo.descripcion ? ` · ${escapeHtml(photo.descripcion)}` : ''}</span>
                </a>`;
            }).join('');
            return `
                <article class="p-timeline-item">
                    <div class="patient-timeline-top">
                        <strong>${escapeHtml(formatDate(item.scheduled_timestamp, true))} · ${escapeHtml(item.service_name || 'Consulta')}</strong>
                        <span class="badge badge--info">${escapeHtml(item.status_label || item.status_code || 'Cita')}</span>
                    </div>
                    <div class="patient-timeline-meta">
                        Especialista: ${escapeHtml(item.professional_name || 'Sin asignar')} ·
                        Valor: ${escapeHtml(formatMoney(item.final_price))}
                    </div>
                    ${item.anamnesis || item.diagnostico || item.tratamiento_plan || item.observaciones_evolucion ? `
                        <div class="patient-timeline-clinical">
                            ${item.anamnesis ? `<p><strong>Anamnesis:</strong> ${escapeHtml(item.anamnesis)}</p>` : ''}
                            ${item.diagnostico ? `<p><strong>Diagnóstico:</strong> ${escapeHtml(item.diagnostico)}</p>` : ''}
                            ${item.tratamiento_plan ? `<p><strong>Plan:</strong> ${escapeHtml(item.tratamiento_plan)}</p>` : ''}
                            ${item.observaciones_evolucion ? `<p><strong>Evolución:</strong> ${escapeHtml(item.observaciones_evolucion)}</p>` : ''}
                        </div>
                    ` : ''}
                    <div class="patient-timeline-badges">
                        ${item.invoice_id ? `<span class="badge badge--success">Factura ${escapeHtml(item.invoice_number || `#${item.invoice_id}`)} · ${escapeHtml(formatMoney(item.grand_total))} · ${escapeHtml(item.billing_status || '')}</span>` : ''}
                        ${photos.length ? `<span class="badge badge--secondary">${photos.length} foto(s) clínica(s)</span>` : ''}
                        ${item.clinical_history_id ? `<span class="badge badge--secondary">Historia clínica${item.firmado_por_cliente ? ' · Firmada por paciente' : ''}${item.firmado_por_especialista ? ' · Firmada por especialista' : ''}</span>` : ''}
                        ${rating ? `<span class="badge badge--secondary" aria-label="Calificación ${rating} de 5">${'★'.repeat(Math.min(5, rating))} ${rating}/5</span>` : ''}
                    </div>
                    ${item.service_rating_comments ? `<div class="patient-timeline-clinical"><p><strong>Comentario:</strong> ${escapeHtml(item.service_rating_comments)}</p></div>` : ''}
                    ${photoCards ? `<div class="patient-photo-list" aria-label="Fotografías clínicas">${photoCards}</div>` : ''}
                </article>
            `;
        }).join('');
    }

    async function openNewPatient() {
        selectedPatientId = null;
        document.getElementById('patientsGrid').classList.add('patients-grid--detail-active');
        const detail = document.getElementById('patientDetailContainer');
        detail.innerHTML = `${patientBackButtonMarkup()}${profileFormMarkup({}, true)}`;
        bindPatientBackButton(detail);
        bindPatientForm(detail, null);
        detail.querySelector('#patientFirstName').focus();
    }

    async function loadPatientDetail(patientId) {
        selectedPatientId = patientId;
        document.getElementById('patientsGrid').classList.add('patients-grid--detail-active');
        renderPatientList();
        const detail = document.getElementById('patientDetailContainer');
        detail.setAttribute('aria-busy', 'true');
        detail.innerHTML = `${patientBackButtonMarkup()}<div class="patient-empty-detail">Cargando ficha clínica...</div>`;
        bindPatientBackButton(detail);

        try {
            const res = await api().get(`/api/v1/clinical/patients/${patientId}`);
            const data = res.data || {};
            const patient = data.patient || data;
            const timeline = Array.isArray(data.timeline) ? data.timeline : [];
            const safePhone = String(patient.auth_phone || '').replace(/[^\d+]/g, '');
            const whatsappPhone = String(patient.auth_phone || '').replace(/\D/g, '');
            const statusMarkup = patient.archived_at
                ? '<span class="badge badge--secondary">Archivado</span>'
                : (patient.account_status === 'PENDING_VERIFICATION'
                    ? '<span class="badge badge--warning">Acceso PWA pendiente</span>'
                    : (patient.account_status === 'ACTIVE'
                        ? '<span class="badge badge--success">Activo</span>'
                        : '<span class="badge badge--danger">Acceso suspendido</span>'));
            const appointmentUrl = new URL(window.location.href);
            appointmentUrl.pathname = appointmentUrl.pathname.replace(/\/pacientes\/?$/i, '/recepcion');
            appointmentUrl.search = '';
            appointmentUrl.searchParams.set('client_id', String(patient.client_profile_id));
            appointmentUrl.hash = 'formNewAppointment';

            detail.innerHTML = `
                ${patientBackButtonMarkup()}
                <header class="patient-detail-header">
                    <div>
                        <h2>${escapeHtml(patient.full_name || `${patient.first_name || ''} ${patient.last_name || ''}`)}</h2>
                        <div class="patient-detail-meta">
                            Tel: ${escapeHtml(patient.auth_phone || '—')} · Correo: ${escapeHtml(patient.email || '—')}<br>
                            Documento: ${escapeHtml(patient.document_id || 'No registrado')} · Nacimiento: ${escapeHtml(formatDate(patient.birth_date))}
                        </div>
                        <div class="patient-timeline-badges">${statusMarkup}</div>
                    </div>
                </header>
                <nav class="patient-quick-actions" aria-label="Acciones rápidas">
                    ${safePhone ? `<a href="tel:${escapeHtml(safePhone)}">Llamar</a>` : ''}
                    ${whatsappPhone ? `<a href="https://wa.me/${encodeURIComponent(whatsappPhone)}" target="_blank" rel="noopener noreferrer">WhatsApp</a>` : ''}
                    ${patient.email ? `<a href="mailto:${escapeHtml(patient.email)}">Correo</a>` : ''}
                    ${!patient.archived_at ? `<a class="patient-action-primary" href="${escapeHtml(appointmentUrl.toString())}">Agendar cita</a>` : ''}
                </nav>
                <div class="patient-summary-grid" aria-label="Resumen del paciente">
                    <div class="patient-summary-card"><span>Citas</span><strong>${timeline.length}</strong></div>
                    <div class="patient-summary-card"><span>Historias clínicas</span><strong>${timeline.filter(item => item.clinical_history_id).length}</strong></div>
                    <div class="patient-summary-card"><span>Última visita</span><strong>${escapeHtml(formatDate(patient.last_appointment_at))}</strong></div>
                    <div class="patient-summary-card"><span>Próxima cita</span><strong>${escapeHtml(formatDate(patient.next_appointment_at))}</strong></div>
                </div>
                ${patient.medical_notes_allergies ? `<div class="patient-alert"><strong>⚠️ Alergias y alertas médicas</strong>${escapeHtml(patient.medical_notes_allergies)}</div>` : ''}
                ${profileFormMarkup(patient, false)}
                <h3 class="patient-timeline-heading">Citas e historia clínica (${timeline.length})</h3>
                ${timelineMarkup(timeline)}
            `;
            detail.removeAttribute('aria-busy');
            bindPatientBackButton(detail);
            bindPatientForm(detail, patientId);
            const actionButton = detail.querySelector('[data-patient-action]');
            if (actionButton) {
                actionButton.addEventListener('click', () => changeArchiveState(patientId, actionButton.dataset.patientAction));
            }
        } catch (err) {
            detail.removeAttribute('aria-busy');
            detail.innerHTML = `${patientBackButtonMarkup()}<div class="patient-empty-detail" role="alert">${escapeHtml(err.message || 'No se pudo cargar la ficha.')}</div>`;
            bindPatientBackButton(detail);
        }
    }

    function bindPatientForm(detail, patientId) {
        const form = detail.querySelector('#formPatientProfile');
        if (!form) return;
        const cancel = form.querySelector('[data-cancel-new]');
        if (cancel) cancel.addEventListener('click', () => {
            document.getElementById('patientsGrid').classList.remove('patients-grid--detail-active');
            detail.innerHTML = '<div class="patient-empty-detail"><strong>Selecciona un paciente o crea una ficha</strong>Consulta sus datos y su historia clínica.</div>';
        });

        form.addEventListener('submit', async event => {
            event.preventDefault();
            const saveButton = form.querySelector('.patient-save');
            const message = form.querySelector('#patientFormMessage');
            const body = Object.fromEntries(new FormData(form).entries());
            body.birth_date = body.birth_date || null;
            message.textContent = '';
            saveButton.disabled = true;
            saveButton.textContent = 'Guardando...';
            try {
                const result = patientId
                    ? await api().put(`/api/v1/clinical/patients/${patientId}`, body)
                    : await api().post('/api/v1/clinical/patients', body);
                const savedId = patientId || Number(result.data?.client_profile_id);
                alerts().success(patientId ? 'Ficha del paciente actualizada.' : 'Paciente registrado.');
                await loadPatients();
                if (savedId) await loadPatientDetail(savedId);
            } catch (err) {
                message.textContent = err.message || 'No se pudieron guardar los datos.';
                alerts().error(message.textContent);
            } finally {
                if (saveButton.isConnected) {
                    saveButton.disabled = false;
                    saveButton.textContent = patientId ? 'Guardar cambios' : 'Crear ficha';
                }
            }
        });
    }

    async function changeArchiveState(patientId, action) {
        const isArchive = action === 'archive';
        const confirmed = window.confirm(isArchive
            ? '¿Archivar este paciente? Se ocultará del directorio habitual, pero sus citas, facturas e historia clínica se conservarán.'
            : '¿Reactivar este paciente y mostrarlo nuevamente en el directorio?');
        if (!confirmed) return;
        try {
            const path = `/api/v1/clinical/patients/${patientId}`;
            if (isArchive) await api().delete(path);
            else await api().patch(`${path}/restore`, {});
            alerts().success(isArchive ? 'Paciente archivado; su historial se conserva.' : 'Paciente reactivado.');
            await loadPatients();
            if (!isArchive || document.getElementById('patientIncludeArchived').checked) {
                await loadPatientDetail(patientId);
            } else {
                selectedPatientId = null;
                document.getElementById('patientsGrid').classList.remove('patients-grid--detail-active');
                document.getElementById('patientDetailContainer').innerHTML =
                    '<div class="patient-empty-detail"><strong>Paciente archivado</strong>Su historial se conserva y puedes reactivarlo desde “Incluir archivados”.</div>';
            }
        } catch (err) {
            alerts().error(err.message || 'No se pudo cambiar el estado del paciente.');
        }
    }

    function init() {
        loadPatients();
        document.getElementById('patientSearchInput').addEventListener('input', () => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(loadPatients, 250);
        });
        ['patientOnlyAllergies', 'patientWithoutUpcoming', 'patientIncludeArchived'].forEach(id => {
            document.getElementById(id).addEventListener('change', loadPatients);
        });
        document.getElementById('btnNewPatient').addEventListener('click', openNewPatient);
        document.getElementById('patientLoadMore').addEventListener('click', () => loadPatients(true));
    }

    if (window.AdminApp) init();
    else window.addEventListener('admin-app-ready', init);
})();
</script>

<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layouts/admin-layout.php';
