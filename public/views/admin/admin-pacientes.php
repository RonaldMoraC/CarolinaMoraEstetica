<?php
/**
 * Módulo de Pacientes e Historias Clínicas
 * Estética Carolina Mora - CarolinaMoraEstetica
 */

$pageTitle = 'Pacientes e Historias Clínicas';
$pageSubtitle = 'Consulta de fichas clínicas, alergias, intervenciones previas y evolución por paciente.';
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
    background: #FFFFFF;
    border-radius: 14px;
    border: 1px solid var(--color-border-light);
    padding: 16px;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
}
.patient-list-heading {
    margin-bottom: 12px;
}
.patient-list-heading h2 {
    color: #0F172A;
    font-size: 1rem;
}
.patient-list-heading p {
    margin-top: 2px;
    color: #64748B;
    font-size: 0.82rem;
}
.patient-search-field {
    margin-bottom: 10px;
}
.patient-search-field label,
.patient-profile-field label {
    display: block;
    margin-bottom: 6px;
    color: #334155;
    font-size: 0.82rem;
    font-weight: 700;
}
#patientSearchInput {
    display: block;
    width: 100%;
    min-height: 48px;
    padding: 12px 14px;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    background: #FFFFFF;
    color: #0F172A;
    font: inherit;
    font-size: 1rem;
}
#patientSearchInput:focus,
.patient-list-item:focus-visible,
.patient-mobile-back:focus-visible,
#patientDetailContainer .form-input:focus,
#patientDetailContainer button:focus-visible {
    outline: 2px solid #0EA5E9;
    outline-offset: 2px;
    border-color: #0EA5E9;
}
.patient-list-status {
    min-height: 20px;
    margin-bottom: 8px;
    color: #64748B;
    font-size: 0.78rem;
}
.patient-list-container {
    max-height: 68vh;
    overflow-y: auto;
    overscroll-behavior: contain;
    list-style: none;
}
.patient-list-item {
    display: block;
    width: 100%;
    min-height: 64px;
    margin-bottom: 8px;
    padding: 12px;
    border: 1px solid #E2E8F0;
    border-radius: 10px;
    background: #FFFFFF;
    color: #0F172A;
    font: inherit;
    text-align: left;
    cursor: pointer;
    transition: all 0.15s ease;
}
.patient-list-item:hover,
.patient-list-item[aria-pressed="true"] {
    border-color: #0EA5E9;
    background: #F0F9FF;
}
.patient-list-item__heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}
.patient-list-item__meta {
    margin-top: 3px;
    color: #64748B;
    font-size: 0.8rem;
}
.patient-list-empty {
    padding: 20px 12px;
    color: #64748B;
    text-align: center;
}
.patient-detail-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 14px;
    padding-bottom: 12px;
    border-bottom: 1px solid #E2E8F0;
}
.patient-mobile-back {
    display: none;
    min-height: 44px;
    margin-bottom: 10px;
    padding: 8px 12px;
    align-items: center;
    gap: 6px;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    background: #F8FAFC;
    color: #334155;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
}
.patient-detail-header h2 {
    margin: 0;
    color: #0F172A;
    font-size: 1.2rem;
    overflow-wrap: anywhere;
}
.patient-detail-meta {
    margin-top: 4px;
    color: #64748B;
    font-size: 0.84rem;
    overflow-wrap: anywhere;
}
.patient-profile-form {
    margin-bottom: 16px;
    padding: 14px;
    border: 1px solid #FECACA;
    border-radius: 12px;
    background: #FEF2F2;
}
.patient-profile-title {
    display: block;
    margin-bottom: 10px;
    color: #991B1B;
}
.patient-profile-grid,
.patient-profile-actions {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 10px;
    margin-bottom: 10px;
}
.patient-profile-field {
    min-width: 0;
}
#patientDetailContainer .form-input {
    display: block;
    width: 100%;
    min-width: 0;
    min-height: 48px;
    padding: 11px 12px;
    border: 1px solid #CBD5E1;
    border-radius: 8px;
    background: #FFFFFF;
    color: #0F172A;
    font: inherit;
    font-size: 16px;
    line-height: 1.4;
}
#patientDetailContainer textarea.form-input {
    min-height: 104px;
    resize: vertical;
}
.patient-profile-actions button {
    width: 100%;
    min-height: 48px;
}
.patient-timeline-heading {
    margin: 0 0 10px;
    color: #0F172A;
    font-size: 1rem;
}
.p-timeline-item {
    border-left: 3px solid #0EA5E9;
    padding: 10px 14px;
    margin-bottom: 12px;
    background: #F8FAFC;
    border-radius: 0 10px 10px 0;
}
@media (min-width: 640px) {
    .patient-profile-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    .patient-profile-actions {
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: end;
    }
    .patient-profile-actions button {
        width: auto;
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
        overscroll-behavior: contain;
    }
}
</style>

<div class="patients-grid" id="patientsGrid">
    <section class="p-card" id="patientListPanel" aria-label="Lista de pacientes">
        <div class="patient-list-heading">
            <h2>Pacientes</h2>
            <p id="patientListStatus" role="status" aria-live="polite">Cargando pacientes...</p>
        </div>
        <div class="patient-search-field">
            <label for="patientSearchInput">Buscar paciente</label>
            <input type="search" id="patientSearchInput" placeholder="Nombre, teléfono o correo..." aria-describedby="patientListStatus" autocomplete="off">
        </div>
        <ul id="patientListContainer" class="patient-list-container" aria-label="Resultados de pacientes">
            <li class="patient-list-empty">Cargando pacientes...</li>
        </ul>
    </section>

    <section class="p-card" id="patientDetailContainer">
        <div style="text-align:center;padding:48px 16px;color:#64748B;">
            <strong style="display:block;font-size:1.05rem;color:#0F172A;margin-bottom:6px;">Selecciona un paciente</strong>
            Aquí verás sus alergias, intervenciones estéticas previas, historial de citas, evolución clínica y facturas.
        </div>
    </section>
</div>

<script>
(function() {
    let patients = [];
    let selectedPatientId = null;
    let searchTimer = null;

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

    async function loadPatients(q = '') {
        try {
            const url = '/api/v1/clinical/patients' + (q ? `?search=${encodeURIComponent(q)}` : '');
            const res = await api().get(url);
            patients = Array.isArray(res.data) ? res.data : (res.data?.patients || []);
            renderPatientList();
        } catch (err) {
            alerts().error(err.message || 'No se pudo cargar la lista de pacientes.');
        }
    }

    function renderPatientList() {
        const box = document.getElementById('patientListContainer');
        const status = document.getElementById('patientListStatus');
        if (!patients.length) {
            status.textContent = document.getElementById('patientSearchInput').value.trim()
                ? 'No se encontraron pacientes con esa búsqueda.'
                : 'No hay pacientes registrados.';
            box.innerHTML = '<li class="patient-list-empty">Prueba con otro nombre o teléfono.</li>';
            return;
        }
        status.textContent = `${patients.length} ${patients.length === 1 ? 'paciente encontrado' : 'pacientes encontrados'}.`;
        box.innerHTML = patients.map(p => {
            const hasAllergy = String(p.medical_notes_allergies || '').trim() !== '';
            return `
                <li>
                    <button type="button" class="patient-list-item" data-pid="${p.client_profile_id}" aria-pressed="${Number(p.client_profile_id) === Number(selectedPatientId)}">
                    <span class="patient-list-item__heading">
                        <strong>${escapeHtml(p.full_name || ((p.first_name || '') + ' ' + (p.last_name || '')))}</strong>
                        ${hasAllergy ? '<span class="badge badge--danger" style="font-size:0.7rem;">⚠️ Alergias</span>' : ''}
                    </span>
                    <span class="patient-list-item__meta">
                        ${escapeHtml(p.auth_phone || '')} · ${p.total_appointments || 0} cita(s)
                    </span>
                    </button>
                </li>
            `;
        }).join('');

        box.querySelectorAll('.patient-list-item[data-pid]').forEach(el => {
            el.addEventListener('click', () => loadPatientDetail(parseInt(el.dataset.pid, 10)));
        });
    }

    async function loadPatientDetail(patientId) {
        selectedPatientId = patientId;
        document.getElementById('patientsGrid').classList.add('patients-grid--detail-active');
        renderPatientList();
        const detail = document.getElementById('patientDetailContainer');
        detail.setAttribute('aria-busy', 'true');
        detail.innerHTML = `${patientBackButtonMarkup()}<div style="padding:24px;color:#64748B;">Cargando ficha clínica...</div>`;
        bindPatientBackButton(detail);
        try {
            const res = await api().get(`/api/v1/clinical/patients/${patientId}`);
            const d = res.data;
            const p = d.patient || d;
            const timeline = d.timeline || d.appointments || [];

            detail.innerHTML = `
                <button type="button" class="patient-mobile-back" data-patient-back>← Volver a pacientes</button>
                <div class="patient-detail-header">
                    <div>
                        <h2>${escapeHtml(p.full_name || ((p.first_name || '') + ' ' + (p.last_name || '')))}</h2>
                        <div class="patient-detail-meta">Tel: ${escapeHtml(p.auth_phone || '-')} · Correo: ${escapeHtml(p.email || '-')} · Doc: ${escapeHtml(p.document_id || '-')}</div>
                    </div>
                </div>

                <form id="formPatientAntecedentes" class="patient-profile-form">
                    <strong class="patient-profile-title">⚠️ Alergias, Intervenciones Previas y Contraindicaciones</strong>
                    <div class="patient-profile-grid">
                        <div class="patient-profile-field">
                            <label for="pAllergies">Alergias</label>
                            <textarea id="pAllergies" class="form-input" rows="3">${escapeHtml(p.medical_notes_allergies || '')}</textarea>
                        </div>
                        <div class="patient-profile-field">
                            <label for="pPrevInt">Intervenciones previas</label>
                            <textarea id="pPrevInt" class="form-input" rows="3">${escapeHtml(p.previous_interventions || '')}</textarea>
                        </div>
                    </div>
                    <div class="patient-profile-actions">
                        <div class="patient-profile-field">
                            <label for="pContra">Contraindicaciones</label>
                            <input type="text" id="pContra" class="form-input" placeholder="Notas médicas o de cabina..." value="${escapeHtml(p.contraindications_notes || '')}">
                        </div>
                        <button type="submit" class="btn btn--primary">Guardar antecedentes</button>
                    </div>
                </form>

                <h3 class="patient-timeline-heading">Historial Clínico y Citas (${timeline.length})</h3>
                ${timeline.map(item => `
                    <div class="p-timeline-item">
                        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4px;">
                            <strong>${escapeHtml(item.scheduled_timestamp || '')} · ${escapeHtml(item.service_name || 'Consulta')}</strong>
                            <span class="badge badge--info">${escapeHtml(item.status_code || '')}</span>
                        </div>
                        <div style="font-size:0.82rem;color:#475569;margin-bottom:4px;">Especialista: ${escapeHtml(item.professional_name || '')}</div>
                        ${item.anamnesis ? `<div style="font-size:0.84rem;"><strong>Anamnesis:</strong> ${escapeHtml(item.anamnesis)}</div>` : ''}
                        ${item.diagnostico ? `<div style="font-size:0.84rem;"><strong>Diagnóstico:</strong> ${escapeHtml(item.diagnostico)}</div>` : ''}
                        ${item.tratamiento_plan ? `<div style="font-size:0.84rem;"><strong>Plan/Pigmentos:</strong> ${escapeHtml(item.tratamiento_plan)}</div>` : ''}
                        ${item.observaciones_evolucion ? `<div style="font-size:0.84rem;"><strong>Evolución:</strong> ${escapeHtml(item.observaciones_evolucion)}</div>` : ''}
                    </div>
                `).join('') || '<div style="color:#64748B;">Sin atenciones registradas aún.</div>'}
            `;
            detail.removeAttribute('aria-busy');
            bindPatientBackButton(detail);

            document.getElementById('formPatientAntecedentes').addEventListener('submit', async (e) => {
                e.preventDefault();
                try {
                    await api().put(`/api/v1/clinical/patients/${patientId}`, {
                        medical_notes_allergies: document.getElementById('pAllergies').value,
                        previous_interventions: document.getElementById('pPrevInt').value,
                        contraindications_notes: document.getElementById('pContra').value
                    });
                    alerts().success('Antecedentes clínicos actualizados.');
                    await loadPatients(document.getElementById('patientSearchInput').value.trim());
                } catch (err) { alerts().error(err.message || 'Error al guardar antecedentes.'); }
            });
        } catch (err) {
            detail.removeAttribute('aria-busy');
            detail.innerHTML = `${patientBackButtonMarkup()}<div style="color:#B91C1C;padding:18px;">${escapeHtml(err.message || 'Error al cargar ficha.')}</div>`;
            bindPatientBackButton(detail);
        }
    }

    function init() {
        loadPatients();
        document.getElementById('patientSearchInput').addEventListener('input', (e) => {
            clearTimeout(searchTimer);
            searchTimer = setTimeout(() => loadPatients(e.target.value.trim()), 250);
        });
    }

    if (window.AdminApp) init();
    else window.addEventListener('admin-app-ready', init);
})();
</script>

<?php
$pageContent = ob_get_clean();
require __DIR__ . '/../layouts/admin-layout.php';
