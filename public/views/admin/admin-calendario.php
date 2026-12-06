<?php declare(strict_types=1);
/**
 * Calendario Maestro - Panel Administrativo
 * Estética Carolina Mora - Antigravity v2.0
 *
 * Vista global semanal de ocupación de agenda por profesional.
 */

define('ADMIN_LAYOUT_LOADED', true);

$pageTitle = 'Calendario Maestro';
$pageSubtitle = 'Vista global y semanal de la ocupación física y técnica de la estética.';
$activeModule = 'calendario';

$extraCSS = <<<CSS
.calendar-controls {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
.calendar-controls select {
    max-width: 240px;
}
.panel-detalles {
    flex: 1;
    height: fit-content;
    position: sticky;
    top: 24px;
}
.calendar-timeline {
    display: grid;
    grid-template-columns: 80px repeat(6, 1fr);
    background: var(--bg-card, #ffffff);
    border: 1px solid var(--border-color, #e2e8f0);
    border-radius: 8px;
    overflow-x: auto;
    box-shadow: var(--shadow-sm, 0 1px 2px rgba(0,0,0,0.05));
}
.calendar-header-cell {
    padding: 12px 8px;
    text-align: center;
    font-weight: 600;
    font-size: 0.85rem;
    background: var(--bg-hover, #f8fafc);
    border-bottom: 2px solid var(--border-color, #e2e8f0);
    border-right: 1px solid var(--border-color, #e2e8f0);
}
.calendar-time-cell {
    padding: 8px;
    text-align: right;
    font-size: 0.75rem;
    color: var(--text-muted, #64748b);
    border-bottom: 1px solid var(--border-color, #e2e8f0);
    border-right: 1px solid var(--border-color, #e2e8f0);
    background: var(--bg-hover, #f8fafc);
}
.calendar-slot {
    min-height: 60px;
    border-bottom: 1px solid var(--border-color, #e2e8f0);
    border-right: 1px solid var(--border-color, #e2e8f0);
    position: relative;
    padding: 2px;
}
.appointment-block {
    font-size: 0.75rem;
    padding: 4px 6px;
    border-radius: 4px;
    margin-bottom: 2px;
    cursor: pointer;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05);
    transition: transform 0.1s ease;
    min-height: 44px;
    touch-action: manipulation;
}
.appointment-block:hover {
    transform: scale(1.02);
}
.appointment-block--nail { background: linear-gradient(135deg, #fbcfe8 0%, #f9a8d4 100%); border-left: 3px solid #ec4899; color: #831843; }
.appointment-block--facial { background: linear-gradient(135deg, #dbeafe 0%, #93c5fd 100%); border-left: 3px solid #3b82f6; color: #1e3a8a; }
.appointment-block--brows { background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border-left: 3px solid #f59e0b; color: #78350f; }
.appointment-block--laser { background: linear-gradient(135deg, #e0e7ff 0%, #c7d2fe 100%); border-left: 3px solid #6366f1; color: #312e81; }

/* Mobile-first responsive calendar */
@media (max-width: 992px) {
    .calendar-layout {
        flex-direction: column;
    }
    .panel-detalles {
        position: static;
    }
}

/* Pull to refresh indicator */
.pull-to-refresh {
    height: 60px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: var(--text-muted);
    font-size: 0.85rem;
    transition: opacity 0.3s;
}
.pull-to-refresh.hidden {
    opacity: 0;
    pointer-events: none;
}
.pull-to-refresh.pulling {
    opacity: 1;
}
.pull-to-refresh.refreshing {
    opacity: 1;
}

/* Online/offline indicator */
.connectivity-indicator {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: var(--radius-full);
    font-size: 0.7rem;
    font-weight: 600;
    text-transform: uppercase;
}
.connectivity-indicator--online {
    background: var(--color-success-light);
    color: var(--color-success);
}
.connectivity-indicator--offline {
    background: var(--color-danger-light);
    color: var(--color-danger);
}

/* Live indicator */
.live-indicator {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: var(--radius-full);
    font-size: 0.7rem;
    font-weight: 600;
    background: var(--color-danger-light);
    color: var(--color-danger);
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.6; }
}

/* Touch-friendly buttons */
.btn-calendario {
    min-height: 44px;
    touch-action: manipulation;
    padding: 10px 16px;
}

/* Mobile card view for calendar */
@media (max-width: 768px) {
    .calendar-timeline {
        display: none;
    }
    .calendar-cards {
        display: block;
    }
    .calendar-day-card {
        background: var(--bg-card, #fff);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: var(--radius-lg);
        margin-bottom: 12px;
        box-shadow: var(--shadow-sm);
        overflow: hidden;
    }
    .calendar-day-card__header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        background: var(--bg-hover, #f8fafc);
        border-bottom: 1px solid var(--border-color, #e2e8f0);
        flex-wrap: wrap;
        gap: 8px;
    }
    .calendar-day-card__date {
        font-size: 1rem;
        font-weight: 700;
        color: var(--text-color);
    }
    .calendar-day-card__appointments {
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .calendar-appointment-card {
        background: var(--bg-card, #fff);
        border: 1px solid var(--border-color, #e2e8f0);
        border-radius: var(--radius-md);
        padding: 12px;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .calendar-appointment-card__time {
        font-weight: 700;
        font-size: 1rem;
    }
    .calendar-appointment-card__details {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 8px;
        font-size: 0.85rem;
    }
    .calendar-appointment-card__field {
        display: flex;
        flex-direction: column;
    }
    .calendar-appointment-card__label {
        font-size: 0.65rem;
        text-transform: uppercase;
        color: var(--text-muted);
        letter-spacing: 0.5px;
    }
    .calendar-appointment-card__value {
        font-weight: 500;
    }
    .calendar-appointment-card__actions {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 8px;
    }
    .calendar-appointment-card__actions .btn-calendario {
        flex: 1;
        min-width: 100px;
        text-align: center;
    }
}

/* Metrics cards */
.metrics-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.metric-card {
    border-left: 4px solid;
    padding: 16px;
}
.metric-card__label {
    font-size: 0.75rem;
    text-transform: uppercase;
    color: var(--text-muted);
    letter-spacing: 0.5px;
    margin-bottom: 4px;
    display: block;
}
.metric-card__value {
    font-size: 2rem;
    font-weight: 700;
    color: var(--text-color);
}

/* Swipe navigation hint */
.swipe-hint {
    display: none;
    text-align: center;
    padding: 8px;
    background: var(--bg-hover, #f8fafc);
    border: 1px solid var(--border-color, #e2e8f0);
    border-radius: var(--radius-md);
    font-size: 0.8rem;
    color: var(--text-muted);
    margin-bottom: 16px;
}
@media (max-width: 768px) {
    .swipe-hint {
        display: block;
    }
}

/* Calendar slot touch interactions */
.calendar-slot {
    transition: background-color 0.15s ease;
}
.calendar-slot.touch-active {
    background-color: var(--bg-hover, #f8fafc);
}
.calendar-slot:active {
    background-color: var(--bg-hover, #f8fafc);
}
CSS;

ob_start();
?>

<div class="layout-split calendar-layout">
    <!-- Calendario -->
    <section style="flex: 3;">
        <!-- Controles de filtro -->
        <div class="calendar-controls" style="margin-bottom: 16px;">
            <div>
                <select id="filtroProfesional" class="form-control">
                    <option value="todos">Todos los profesionales</option>
                </select>
            </div>
            <div class="d-flex gap-1">
                <button class="btn btn--outline btn--sm" onclick="cambiarSemana(-1)">← Anterior</button>
                <button class="btn btn--primary btn--sm" id="btnHoy">Hoy</button>
                <button class="btn btn--outline btn--sm" onclick="cambiarSemana(1)">Siguiente →</button>
                <button class="btn btn--success btn--sm" onclick="abrirModalNuevaCita()">+ Nueva Cita</button>
            </div>
            <span class="text-muted fw-semibold" id="rangoSemanal" style="margin-left: auto;"></span>
        </div>

        <!-- Timeline del calendario -->
        <div class="calendar-timeline" id="calendarTimeline">
            <!-- Headers generados por JS -->
        </div>
        <!-- Hint para menú contextual -->
        <div class="calendar-hint" style="margin-top: 8px; padding: 8px 12px; background: #fef3c7; border: 1px solid #fcd34d; border-radius: 6px; font-size: 0.8rem; color: #78350f; display: flex; align-items: center; gap: 8px;">
            <span style="font-size: 1rem;">💡</span>
            <span>Click derecho sobre una cita para ver acciones rápidas (Cancelar, Llegada, Finalizar, No Asistió, Ver Detalles)</span>
        </div>
    </section>

    <!-- Panel de detalles -->
    <aside class="card panel-detalles" id="panelDetalles">
        <h3 class="card__title">📋 Detalles de la Cita</h3>
        <div id="contenidoDetalles" class="text-muted text-center" style="padding: 20px 0;">
            <p>Seleccione una cita en el calendario para inspeccionar sus detalles.</p>
        </div>
    </aside>
</div>

<?php
$pageContent = ob_get_clean();

$extraJS = <<<'JS'
document.addEventListener('DOMContentLoaded', () => {
    const api = window.adminApi;
    const alerts = window.adminAlerts;
    const modal = window.adminModal;

    let fechaActual = new Date();
    let citasData = [];
    let profesionalesData = [];
    let cacheClientesList = [];
    let cacheServiciosList = [];
    let cacheServiciosMap = {};
    let cacheEstadosCita = []; // Catálogo dinámico de estados de cita
    let cacheEstadosCitaMap = {};
    let contextMenuUsed = false; // Track if user has used context menu

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }

    window.cambiarSemana = function(delta) {
        fechaActual.setDate(fechaActual.getDate() + (delta * 7));
        inicializarCalendario();
    };

    const btnHoy = document.getElementById('btnHoy');
    if (btnHoy) {
        btnHoy.addEventListener('click', () => {
            fechaActual = new Date();
            inicializarCalendario();
        });
    }

    const filtroProf = document.getElementById('filtroProfesional');
    if (filtroProf) {
        filtroProf.addEventListener('change', () => {
            renderCitas();
        });
    }

    async function cargarProfesionalesFiltro() {
        try {
            const res = await api.get('/staffing/professionals');
            if (res.success && res.data) {
                profesionalesData = res.data;
                const select = document.getElementById('filtroProfesional');
                if (select) {
                    let html = '<option value="todos">Todos los profesionales</option>';
                    profesionalesData.forEach(p => {
                        html += `<option value="${p.professional_profile_id}">${escapeHtml(p.display_name || p.first_name + ' ' + p.last_name)}</option>`;
                    });
                    select.innerHTML = html;
                }
            }
        } catch (e) {
            console.warn('No se pudieron cargar profesionales para el filtro', e);
        }
    }

    async function cargarEstadosCita() {
        try {
            const res = await api.get('/booking/appointment-statuses');
            if (res.success && res.data) {
                cacheEstadosCita = res.data;
                cacheEstadosCitaMap = {};
                res.data.forEach(s => { cacheEstadosCitaMap[s.status_code] = s; });
            }
        } catch (e) {
            console.warn('No se pudieron cargar estados de cita, usando fallback', e);
            // Fallback estático por compatibilidad
            cacheEstadosCita = [
                { status_code: 'PENDING', label: 'Pendiente', color_hex: '#f59e0b', display_order: 1, blocks_schedule: false, is_final_state: false },
                { status_code: 'CONFIRMED', label: 'Confirmada', color_hex: '#3b82f6', display_order: 2, blocks_schedule: true, is_final_state: false },
                { status_code: 'CHECKED_IN', label: 'Registrada', color_hex: '#8b5cf6', display_order: 3, blocks_schedule: true, is_final_state: false },
                { status_code: 'IN_PROGRESS', label: 'En Progreso', color_hex: '#ec4899', display_order: 4, blocks_schedule: true, is_final_state: false },
                { status_code: 'COMPLETED', label: 'Completada', color_hex: '#22c55e', display_order: 5, blocks_schedule: true, is_final_state: true },
                { status_code: 'RESCHEDULED', label: 'Reagendada', color_hex: '#06b6d4', display_order: 6, blocks_schedule: false, is_final_state: false },
                { status_code: 'CANCELLED', label: 'Cancelada', color_hex: '#ef4444', display_order: 7, blocks_schedule: false, is_final_state: true },
                { status_code: 'NOSHOW', label: 'No Asistió', color_hex: '#9ca3af', display_order: 8, blocks_schedule: false, is_final_state: true }
            ];
            cacheEstadosCitaMap = {};
            cacheEstadosCita.forEach(s => { cacheEstadosCitaMap[s.status_code] = s; });
        }
    }

    async function inicializarCalendario() {
        const timeline = document.getElementById('calendarTimeline');
        const rangoSemanal = document.getElementById('rangoSemanal');
        if (!timeline) return;

        // Calcular inicio de semana (Lunes)
        const curr = new Date(fechaActual);
        // Ajustamos la fecha para que inicie en Lunes correctamente según la zona horaria local
        const day = curr.getDay();
        const diff = curr.getDate() - day + (day === 0 ? -6 : 1);
        const inicioSemana = new Date(curr.getFullYear(), curr.getMonth(), diff);
        inicioSemana.setHours(0, 0, 0, 0);

        const finSemana = new Date(inicioSemana);
        finSemana.setDate(finSemana.getDate() + 5); // Sábado
        finSemana.setHours(23, 59, 59, 999);

        if (rangoSemanal) {
            const opciones = { day: 'numeric', month: 'short', year: 'numeric' };
            rangoSemanal.textContent = `${inicioSemana.toLocaleDateString('es-CO', opciones)} - ${finSemana.toLocaleDateString('es-CO', opciones)}`;
        }

        // Generar días (Lun-Sáb, 6 días)
        const dias = [];
        for (let i = 0; i < 6; i++) {
            const fecha = new Date(inicioSemana);
            fecha.setDate(fecha.getDate() + i);
            dias.push(fecha);
        }

        const horas = [8, 9, 10, 11, 12, 13, 14, 15, 16, 17, 18, 19];

        // Construir HTML del grid
        let html = '<div class="calendar-header-cell">Hora</div>';
        dias.forEach(d => {
            const nombreDia = d.toLocaleDateString('es-CO', { weekday: 'short', day: 'numeric', month: 'short' });
            html += `<div class="calendar-header-cell">${escapeHtml(nombreDia)}</div>`;
        });

        horas.forEach(h => {
            const horaLabel = h < 10 ? `0${h}:00 AM` : (h === 12 ? '12:00 PM' : (h > 12 ? `${h-12 < 10 ? '0'+(h-12) : h-12}:00 PM` : `${h}:00 AM`));
            html += `<div class="calendar-time-cell">${horaLabel}</div>`;
            dias.forEach((d, dIdx) => {
                const year = d.getFullYear();
                const month = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                const fechaIso = `${year}-${month}-${day}`;
                const slotId = `slot_${fechaIso}_${h}`;
                html += `<div class="calendar-slot" id="${slotId}" data-date="${fechaIso}" data-hour="${h}"></div>`;
            });
        });

        timeline.innerHTML = html;

        // Cargar citas del rango
        const startDateStr = `${inicioSemana.getFullYear()}-${String(inicioSemana.getMonth() + 1).padStart(2, '0')}-${String(inicioSemana.getDate()).padStart(2, '0')}`;
        const endDateStr = `${finSemana.getFullYear()}-${String(finSemana.getMonth() + 1).padStart(2, '0')}-${String(finSemana.getDate()).padStart(2, '0')}`;


        try {
            const profFiltroVal = filtroProf ? filtroProf.value : 'todos';
            let endpoint = `/booking/appointments?date_start=${startDateStr.split(' ')[0]}&date_end=${endDateStr.split(' ')[0]}`;
            if (profFiltroVal !== 'todos') {
                endpoint += `&professional_id=${profFiltroVal}`;
            }
            const res = await api.get(endpoint);
            if (res.success && res.data) {
                citasData = res.data;
            } else {
                citasData = [];
            }
        } catch (e) {
            console.error('Error al cargar citas:', e);
            citasData = [];
        }

        renderCitas();
        configurarClicsSlots();
    }

    function renderCitas() {
        // Limpiar bloques existentes en los slots
        document.querySelectorAll('.calendar-slot').forEach(slot => {
            slot.innerHTML = '';
        });

        const profFiltroVal = filtroProf ? filtroProf.value : 'todos';

        citasData.forEach(cita => {
            if (profFiltroVal !== 'todos' && String(cita.professional_profile_id) !== String(profFiltroVal)) {
                return;
            }

            // Parsear fecha (YYYY-MM-DD HH:MM:SS)
            // Usamos formato local para evitar desplazamiento por UTC
            const [datePart, timePart] = cita.scheduled_timestamp.split(' ');
            const [year, month, day] = datePart.split('-').map(Number);
            const [hour, minute] = timePart.split(':').map(Number);
            const fecha = new Date(year, month - 1, day, hour, minute);

            if (isNaN(fecha.getTime())) {
                console.error('Fecha inválida para cita:', cita.scheduled_timestamp);
                return;
            }

            // Obtener datos básicos para posición
            const dayOfWeek = fecha.getDay(); // 0 = Domingo, 1 = Lunes, ...
            const hora = fecha.getHours();

            // Validar rango visual (Solo queremos de Lunes a Sábado, horas 8 a 19)
            if (dayOfWeek === 0 || dayOfWeek > 6) return;
            if (hora < 8 || hora > 19) return;

            // Formato YYYY-MM-DD local
            const fechaIso = `${year}-${String(month).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
            const slotId = `slot_${fechaIso}_${hora}`;
            const cell = document.getElementById(slotId);
            if (!cell) {
                console.warn('Slot no encontrado:', slotId);
                return;
            }

            // Renderizado del bloque
            const catMap = {
                'Micropigmentación': 'appointment-block--nail',
                'Estética Facial y Avanzada': 'appointment-block--facial',
                'Cejas, Pestañas y Cera': 'appointment-block--brows',
                'Depilación Láser': 'appointment-block--laser'
            };
            const catClass = catMap[cita.service_category] || '';

            const block = document.createElement('div');
            block.className = `appointment-block ${catClass}`;

            // Cálculo de duración visual si es mayor a 60 min
            const duracion = parseInt(cita.duration_minutes || 60, 10);
            if (duracion > 60) {
                block.style.height = `${(duracion / 60) * 60}px`;
            }

            block.title = `${cita.service_name || 'Sin servicio'} - ${cita.client_name || 'Cliente'} (${cita.professional_name || 'Sin prof.'})`;

            const horaFormateada = fecha.toLocaleTimeString('es-CO', {hour: '2-digit', minute:'2-digit'});

            // Usar textContent para seguridad XSS
            const strong = document.createElement('strong');
            strong.textContent = horaFormateada;
            const span = document.createElement('span');
            span.textContent = ` ${cita.client_name || 'Cita'}`;

            block.appendChild(strong);
            block.appendChild(span);

            // Click izquierdo: ver detalles
            block.addEventListener('click', (e) => {
                e.stopPropagation();
                verDetallesCita(cita);
            });

            // Click derecho: menú contextual con acciones según estado
            block.addEventListener('contextmenu', (e) => {
                e.preventDefault();
                e.stopPropagation();
                mostrarMenuContextualCita(e, cita);
            });

            cell.appendChild(block);
        });
    }

    function configurarClicsSlots() {
        document.querySelectorAll('.calendar-slot').forEach(slot => {
            slot.addEventListener('click', () => {
                const date = slot.getAttribute('data-date');
                const hour = slot.getAttribute('data-hour');
                const timeFormatted = `${hour.padStart(2, '0')}:00`;
                abrirModalNuevaCita(date, timeFormatted);
            });
        });
    }

    function verDetallesCita(cita) {
        const panel = document.getElementById('contenidoDetalles');
        if (!panel) return;

        // Usar catálogo dinámico de estados
        const estadoInfo = cacheEstadosCitaMap[cita.status_code] || { label: cita.status_code, color_hex: '#9ca3af' };
        const estadoBadge = `<span class="badge" style="background: ${estadoInfo.color_hex}; color: white;">${escapeHtml(estadoInfo.label)}</span>`;

        // Mostrar servicios - si hay múltiples, los mostramos en lista
        let serviciosHtml = '';
        if (cita.services && Array.isArray(cita.services) && cita.services.length > 0) {
            serviciosHtml = `<div><strong>Servicios:</strong><ul style="margin: 4px 0; padding-left: 20px;">`;
            cita.services.forEach(s => {
                serviciosHtml += `<li>${escapeHtml(s.name)} (${s.duration_minutes} min - $${Number(s.base_price || 0).toLocaleString('es-CO')})</li>`;
            });
            serviciosHtml += `</ul></div>`;
        } else if (cita.service_name) {
            // Compatibilidad hacia atrás
            serviciosHtml = `<div><strong>Servicio:</strong> ${escapeHtml(cita.service_name)}</div>`;
        }

        panel.innerHTML = `
            <div style="text-align: left; display: flex; flex-direction: column; gap: 10px; font-size: 0.9rem;">
                ${serviciosHtml}
                ${cita.service_category ? `<div><strong>Categoría:</strong> ${escapeHtml(cita.service_category || 'General')}</div>` : ''}
                <div><strong>Cliente:</strong> ${escapeHtml(cita.client_name)} <br><small class="text-muted">${escapeHtml(cita.client_phone || '')}</small></div>
                <div><strong>Profesional:</strong> ${escapeHtml(cita.professional_name)}</div>
                <div><strong>Fecha y Hora:</strong> ${escapeHtml(cita.scheduled_timestamp)}</div>
                <div><strong>Duración:</strong> ${escapeHtml(String(cita.duration_minutes || 60))} mins</div>
                <div><strong>Precio:</strong> $${Number(cita.final_price || cita.total_price || 0).toLocaleString('es-CO')}</div>
                <div><strong>Estado:</strong> ${estadoBadge}</div>
                ${cita.notes ? `<div><strong>Notas:</strong> ${escapeHtml(cita.notes)}</div>` : ''}
                <div class="d-flex gap-1 mt-2">
                    ${cacheEstadosCitaMap[cita.status_code] && !cacheEstadosCitaMap[cita.status_code].is_final_state && (cacheEstadosCitaMap[cita.status_code].status_code === 'PENDING' || cacheEstadosCitaMap[cita.status_code].status_code === 'CONFIRMED') ? `<button class="btn btn--danger btn--sm" onclick="cancelarCita(${cita.appointment_id})">Cancelar Cita</button>` : ''}
                </div>
            </div>
        `;
    }

    window.cancelarCita = async function(citaId) {
        if (!confirm('¿Estás seguro de deseas cancelar esta cita?')) return;
        try {
            const res = await api.patch(`/booking/appointments/${citaId}/cancel`, { reason: 'Cancelada desde calendario administrativo' });
            if (res.success) {
                alerts.success('Cita cancelada correctamente');
                inicializarCalendario();
                const panel = document.getElementById('contenidoDetalles');
                if (panel) panel.innerHTML = '<p>Seleccione una cita en el calendario para inspeccionar sus detalles.</p>';
            } else {
                alerts.error(res.message || 'Error al cancelar la cita');
            }
        } catch (e) {
            alerts.error('Error de conexión al cancelar la cita');
        }
    };

    window.checkInCita = async function(citaId) {
        if (!confirm('¿Registrar la llegada del cliente?')) return;
        try {
            const res = await api.patch(`/booking/appointments/${citaId}/check-in`, {});
            if (res.success) {
                alerts.success('Cliente registrado. Atención iniciada.');
                inicializarCalendario();
                const panel = document.getElementById('contenidoDetalles');
                if (panel) panel.innerHTML = '<p>Seleccione una cita en el calendario para inspeccionar sus detalles.</p>';
            } else {
                alerts.error(res.message || 'Error al registrar llegada');
            }
        } catch (e) {
            alerts.error('Error de conexión al registrar llegada');
        }
    };

    window.completarCita = async function(citaId) {
        if (!confirm('¿Marcar el servicio como finalizado?')) return;
        try {
            const res = await api.patch(`/booking/appointments/${citaId}/complete`, {});
            if (res.success) {
                alerts.success('Servicio finalizado. Proceder al cobro en caja.');
                inicializarCalendario();
                const panel = document.getElementById('contenidoDetalles');
                if (panel) panel.innerHTML = '<p>Seleccione una cita en el calendario para inspeccionar sus detalles.</p>';
            } else {
                alerts.error(res.message || 'Error al finalizar servicio');
            }
        } catch (e) {
            alerts.error('Error de conexión al finalizar servicio');
        }
    };

    window.marcarNoShowCita = async function(citaId) {
        if (!confirm('¿Marcar esta cita como "No Asistió"?')) return;
        try {
            const res = await api.patch(`/booking/appointments/${citaId}/noshow`, { reason: 'Cliente no se presentó' });
            if (res.success) {
                alerts.success('Cita marcada como No Asistió.');
                inicializarCalendario();
                const panel = document.getElementById('contenidoDetalles');
                if (panel) panel.innerHTML = '<p>Seleccione una cita en el calendario para inspeccionar sus detalles.</p>';
            } else {
                alerts.error(res.message || 'Error al marcar No Asistió');
            }
        } catch (e) {
            alerts.error('Error de conexión al marcar No Asistió');
        }
    };

    /**
     * Menú contextual (click derecho) para acciones rápidas sobre una cita
     * @param {MouseEvent} e - Evento del mouse
     * @param {Object} cita - Objeto de la cita con datos completos
     */
    function mostrarMenuContextualCita(e, cita) {
        // Eliminar menú existente si hay
        const menuExistente = document.getElementById('contextMenuCita');
        if (menuExistente) menuExistente.remove();

        // Hide hint after first use
        if (!contextMenuUsed) {
            contextMenuUsed = true;
            const hint = document.querySelector('.calendar-hint');
            if (hint) {
                hint.style.transition = 'opacity 0.3s ease';
                hint.style.opacity = '0';
                setTimeout(() => hint.remove(), 300);
            }
        }

        const estadoInfo = cacheEstadosCitaMap[cita.status_code] || {
            label: cita.status_code,
            status_code: cita.status_code,
            is_final_state: true,
            blocks_schedule: false
        };

        const statusCode = estadoInfo.status_code;
        const isFinalState = estadoInfo.is_final_state;
        const blocksSchedule = estadoInfo.blocks_schedule;

        // Determinar qué acciones mostrar según el estado
        const puedeCancelar = !isFinalState && (statusCode === 'PENDING' || statusCode === 'CONFIRMED');
        const puedeCheckIn = !isFinalState && (statusCode === 'PENDING' || statusCode === 'CONFIRMED') && blocksSchedule;
        const puedeCompletar = statusCode === 'IN_PROGRESS';
        const puedeNoShow = !isFinalState && (statusCode === 'PENDING' || statusCode === 'CONFIRMED' || statusCode === 'IN_PROGRESS');

        if (!puedeCancelar && !puedeCheckIn && !puedeCompletar && !puedeNoShow) {
            // No hay acciones disponibles, solo ver detalles
        }

        const menu = document.createElement('div');
        menu.id = 'contextMenuCita';
        menu.className = 'context-menu-cita';
        menu.style.cssText = `
            position: fixed;
            top: ${e.clientY}px;
            left: ${e.clientX}px;
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.12);
            z-index: 9999;
            min-width: 200px;
            font-family: var(--font-primary);
            font-size: 0.85rem;
        `;

        let html = `
            <div class="context-menu-header" style="padding: 10px 12px; border-bottom: 1px solid #f1f5f9; font-weight: 600; font-size: 0.8rem; color: #475569;">
                ${escapeHtml(cita.client_name)} · ${escapeHtml(cita.service_name || 'Sin servicio')}
            </div>
            <div class="context-menu-body" style="padding: 4px 0;">
        `;

        if (puedeCancelar) {
            html += `
                <button class="context-menu-item" onclick="cancelarCita(${cita.appointment_id}); cerrarContextMenu()"
                    style="width: 100%; text-align: left; padding: 10px 12px; background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 8px; color: #dc2626; font-weight: 500; transition: background 0.15s;">
                    <span style="font-size: 1rem;">❌</span> Cancelar Cita
                </button>
            `;
        }

        if (puedeCheckIn) {
            html += `
                <button class="context-menu-item" onclick="checkInCita(${cita.appointment_id}); cerrarContextMenu()"
                    style="width: 100%; text-align: left; padding: 10px 12px; background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 8px; color: #2563eb; font-weight: 500; transition: background 0.15s;">
                    <span style="font-size: 1rem;">✅</span> Registrar Llegada
                </button>
            `;
        }

        if (puedeCompletar) {
            html += `
                <button class="context-menu-item" onclick="completarCita(${cita.appointment_id}); cerrarContextMenu()"
                    style="width: 100%; text-align: left; padding: 10px 12px; background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 8px; color: #16a34a; font-weight: 500; transition: background 0.15s;">
                    <span style="font-size: 1rem;">🏁</span> Finalizar Servicio
                </button>
            `;
        }

        if (puedeNoShow) {
            html += `
                <button class="context-menu-item" onclick="marcarNoShowCita(${cita.appointment_id}); cerrarContextMenu()"
                    style="width: 100%; text-align: left; padding: 10px 12px; background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 8px; color: #f59e0b; font-weight: 500; transition: background 0.15s;">
                    <span style="font-size: 1rem;">⚠️</span> Marcar No Asistió
                </button>
            `;
        }

        html += `
                <hr style="margin: 6px 0; border: none; border-top: 1px solid #f1f5f9;">
                <button class="context-menu-item" onclick="verDetallesCita(cita); cerrarContextMenu()"
                    style="width: 100%; text-align: left; padding: 10px 12px; background: none; border: none; cursor: pointer; display: flex; align-items: center; gap: 8px; color: #475569; font-weight: 500; transition: background 0.15s;">
                    <span style="font-size: 1rem;">👁</span> Ver Detalles
                </button>
            </div>
        `;

        menu.innerHTML = html;

        // Hover effect para items
        menu.querySelectorAll('.context-menu-item').forEach(item => {
            item.addEventListener('mouseenter', () => item.style.background = '#f8fafc');
            item.addEventListener('mouseleave', () => item.style.background = 'transparent');
        });

        document.body.appendChild(menu);

        // Función global para cerrar
        window.cerrarContextMenu = () => {
            const m = document.getElementById('contextMenuCita');
            if (m) m.remove();
            document.removeEventListener('click', window.cerrarContextMenu);
        };

        // Cerrar al hacer clic fuera (con pequeño delay para evitar cerrar inmediatamente)
        setTimeout(() => {
            document.addEventListener('click', window.cerrarContextMenu, { once: true });
        }, 0);
    }

    async function cargarServiciosParaCitaCompleta() {
        try {
            const res = await api.get('/catalog/services');
            if (res.success && res.data) {
                cacheServiciosList = res.data;
                cacheServiciosMap = {};
                res.data.forEach(s => { cacheServiciosMap[s.service_id] = s; });
            }
        } catch (e) {
            console.warn('No se pudieron cargar servicios', e);
        }
    }

    async function cargarTodosLosClientesParaBusqueda() {
        try {
            const res = await api.get('/admin/users');
            if (res.success && res.data) {
                cacheClientesList = res.data.filter(u => u.role_name === 'CLIENT' || String(u.role_id) === '3' || u.role === 'CLIENT' || u.role_id === 3);
            }
        } catch (e) {
            console.warn('No se pudieron cargar clientes', e);
        }
    }

    window.abrirModalNuevaCita = async function(prefillDate = '', prefillTime = '') {
        const fechaHoy = prefillDate || new Date().toISOString().split('T')[0];
        const horaSeleccionada = prefillTime || '09:00';

        modal.open({
            title: 'Registrar Nueva Cita',
            body: `
                <div id="formNuevaCita" style="display: flex; flex-direction: column; gap: 14px; font-size: 0.9rem;">
                    <div>
                        <div class="d-flex justify-between align-center mb-3">
                            <label class="form-label mb-0 fw-bold">Cliente</label>
                            <button type="button" class="btn btn--primary btn--sm" style="border-radius: var(--radius-full);" onclick="abrirModalNuevoClienteRapido()">+ Nuevo Cliente</button>
                        </div>
                        <input type="text" id="newCitaClientSearch" class="form-control" placeholder="Escriba para buscar cliente (nombre, teléfono)..." autocomplete="off">
                        <select id="newCitaClient" class="form-control mt-1" size="3" style="display:none; font-size:0.85rem; cursor:pointer;"></select>
                        <input type="hidden" id="newCitaClientId" value="">
                        <div id="clienteSeleccionadoBadge" class="text-success fw-semibold mt-1" style="font-size:0.8rem; display:none;"></div>
                    </div>
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label mb-0 fw-bold">Servicios <span class="text-muted" style="font-weight:normal; font-size:0.75rem;">(Toque para seleccionar varios)</span></label>
                            <span id="serviciosCountBadge" class="badge badge--info" style="font-size:0.75rem; display:none;">0 seleccionados</span>
                        </div>
                        <input type="text" id="newCitaServiceFilter" class="form-control mb-1" placeholder="Filtrar servicios..." autocomplete="off">
                        <div id="newCitaServicesContainer" class="form-control" style="max-height: 180px; overflow-y: auto; display: flex; flex-direction: column; gap: 6px; padding: 8px; background: var(--bg-hover, #f8fafc);">
                            <!-- Generado dinámicamente con checkboxes -->
                        </div>
                        <div id="slotConflictWarning" class="alert alert--danger mt-2" style="display:none; font-size:0.8rem; padding:8px; border:1px solid #fee2e2; background:#fef2f2; color:#b91c1c; border-radius:4px;"></div>
                    </div>
                    <div>
                        <label class="form-label mb-1 fw-bold">Profesional</label>
                        <select id="newCitaProf" class="form-control"><option value="">Seleccione profesional...</option></select>
                    </div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                        <div><label class="form-label mb-1 fw-bold">Fecha</label><input type="date" id="newCitaDate" class="form-control" value="${fechaHoy}"></div>
                        <div><label class="form-label mb-1 fw-bold">Hora</label><input type="time" id="newCitaTime" class="form-control" value="${horaSeleccionada}"></div>
                    </div>
                    <div><label class="form-label mb-1 fw-bold">Notas</label><textarea id="newCitaNotes" class="form-control" rows="2"></textarea></div>
                </div>
            `,
            buttons: [
                { label: 'Cancelar', class: 'btn--outline', close: true },
                { label: 'Guardar Cita', class: 'btn--primary', close: false, onClick: async () => await guardarNuevaCita() }
            ]
        });

        await cargarServiciosParaCitaCompleta();
        await cargarTodosLosClientesParaBusqueda();
        setupBusquedaClientePredictiva();
        setupServiciosCheckboxList();

        const profSelect = document.getElementById('newCitaProf');
        if (profSelect) {
            let profHtml = '<option value="">Cualquiera (Asignación automática)</option>';
            if (profesionalesData.length > 0) {
                profesionalesData.forEach(p => {
                    profHtml += `<option value="${p.professional_profile_id}">${escapeHtml(p.display_name || p.first_name + ' ' + p.last_name)}</option>`;
                });
            }
            profSelect.innerHTML = profHtml;
        }

        const timeInput = document.getElementById('newCitaTime');
        const dateInput = document.getElementById('newCitaDate');
        if (timeInput) timeInput.addEventListener('change', verificarConflictoHorarioEnVivo);
        if (dateInput) dateInput.addEventListener('change', verificarConflictoHorarioEnVivo);
    };

    function setupBusquedaClientePredictiva() {
        const searchInput = document.getElementById('newCitaClientSearch');
        const selectBox = document.getElementById('newCitaClient');
        const hiddenId = document.getElementById('newCitaClientId');
        const badge = document.getElementById('clienteSeleccionadoBadge');
        if (!searchInput || !selectBox) return;

        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase().trim();
            if (query === '') { hiddenId.value = ''; badge.style.display = 'none'; }
            if (query.length < 2) { selectBox.style.display = 'none'; return; }
            const filtrados = cacheClientesList.filter(u => {
                const nombre = `${u.first_name} ${u.last_name}`.toLowerCase();
                const telefono = String(u.auth_phone || '').toLowerCase();
                return nombre.includes(query) || telefono.includes(query);
            });
            if (filtrados.length === 0) { selectBox.innerHTML = '<option value="">No se encontraron clientes</option>'; selectBox.style.display = 'block'; return; }
            selectBox.innerHTML = filtrados.map(u => `<option value="${u.user_id}">${escapeHtml(u.first_name)} ${escapeHtml(u.last_name)} (${escapeHtml(u.auth_phone || 'Sin tel')})</option>`).join('');
            selectBox.style.display = 'block';
            selectBox.size = Math.min(filtrados.length, 5);
        });

        selectBox.addEventListener('click', () => {
            const selectedId = selectBox.value;
            if (!selectedId) return;
            const clienteObj = cacheClientesList.find(u => String(u.user_id) === String(selectedId));
            if (clienteObj) {
                hiddenId.value = clienteObj.user_id;
                searchInput.value = `${clienteObj.first_name} ${clienteObj.last_name}`;
                selectBox.style.display = 'none';
                badge.textContent = `✓ Seleccionado: ${clienteObj.first_name} ${clienteObj.last_name}`;
                badge.style.display = 'block';
            }
        });
    }

    function setupServiciosCheckboxList() {
        const container = document.getElementById('newCitaServicesContainer');
        const filterInput = document.getElementById('newCitaServiceFilter');
        if (!container) return;

        function renderList(filtro = '') {
            const query = filtro.toLowerCase().trim();
            const filtrados = cacheServiciosList.filter(s => {
                const nombre = s.name.toLowerCase();
                const cat = String(s.service_category || '').toLowerCase();
                return nombre.includes(query) || cat.includes(query);
            });

            if (filtrados.length === 0) {
                container.innerHTML = '<div class="text-muted text-center" style="padding: 10px; font-size:0.8rem;">No se encontraron servicios</div>';
                return;
            }

            container.innerHTML = filtrados.map(s => {
                const isChecked = window._selectedServiceIds && window._selectedServiceIds.has(s.service_id) ? 'checked' : '';
                return `
                    <label class="service-checkbox-item" style="display: flex; align-items: center; justify-content: space-between; padding: 6px 8px; background: #ffffff; border: 1px solid var(--border-color, #e2e8f0); border-radius: 6px; cursor: pointer; transition: background 0.1s;">
                        <div class="d-flex align-items-center gap-2">
                            <input type="checkbox" name="newCitaServiceCb" value="${s.service_id}" ${isChecked} style="width: 16px; height: 16px; cursor: pointer;">
                            <div>
                                <div class="fw-semibold" style="font-size: 0.85rem; color: var(--text-color, #1e293b);">${escapeHtml(s.name)}</div>
                                <div style="font-size: 0.75rem; color: var(--text-muted, #64748b);">${s.duration_minutes} mins</div>
                            </div>
                        </div>
                        <div class="fw-bold text-success" style="font-size: 0.85rem;">$${Number(s.base_price || 0).toLocaleString('es-CO')}</div>
                    </label>
                `;
            }).join('');

            container.querySelectorAll('input[name="newCitaServiceCb"]').forEach(cb => {
                cb.addEventListener('change', (e) => {
                    if (!window._selectedServiceIds) window._selectedServiceIds = new Set();
                    const sId = parseInt(e.target.value, 10);
                    if (e.target.checked) {
                        window._selectedServiceIds.add(sId);
                    } else {
                        window._selectedServiceIds.delete(sId);
                    }
                    actualizarContadorServicios();
                    verificarConflictoHorarioEnVivo();
                });
            });
        }

        if (!window._selectedServiceIds) window._selectedServiceIds = new Set();
        renderList();

        if (filterInput) {
            filterInput.addEventListener('input', (e) => {
                renderList(e.target.value);
            });
        }
    }

    function actualizarContadorServicios() {
        const countBadge = document.getElementById('serviciosCountBadge');
        if (!countBadge) return;
        const count = window._selectedServiceIds ? window._selectedServiceIds.size : 0;
        if (count > 0) {
            countBadge.textContent = `${count} seleccionado${count > 1 ? 's' : ''}`;
            countBadge.style.display = 'inline-block';
        } else {
            countBadge.style.display = 'none';
        }
    }

    /**
     * Calcula la duración total combinada de los servicios seleccionados.
     * Incluye duración de cada servicio + márgenes de limpieza entre servicios consecutivos.
     * @returns {number} Duración total en minutos
     */
    function calcularDuracionTotalServicios() {
        const serviceIds = window._selectedServiceIds ? Array.from(window._selectedServiceIds) : [];
        if (serviceIds.length === 0) return 0;

        let totalDuration = 0;
        serviceIds.forEach((serviceId, index) => {
            const service = cacheServiciosMap[serviceId];
            if (!service) return;

            const duration = parseInt(service.duration_minutes, 10) || 60;
            const cleanupMargin = parseInt(service.cleanup_margin_minutes, 10) || 0;

            totalDuration += duration;

            // Agregar margen de limpieza entre servicios (no después del último)
            if (index < serviceIds.length - 1) {
                totalDuration += cleanupMargin;
            }
        });

        return totalDuration;
    }

    /**
     * Verifica en vivo si el horario seleccionado tiene conflictos con citas existentes.
     * Considera la duración total combinada de todos los servicios seleccionados.
     */
    async function verificarConflictoHorarioEnVivo() {
        const dateInput = document.getElementById('newCitaDate');
        const timeInput = document.getElementById('newCitaTime');
        const profSelect = document.getElementById('newCitaProf');
        const warningDiv = document.getElementById('slotConflictWarning');

        if (!dateInput || !timeInput || !warningDiv) return;

        const date = dateInput.value;
        const time = timeInput.value;
        const profId = profSelect?.value ? parseInt(profSelect.value, 10) : null;

        if (!date || !time) {
            warningDiv.style.display = 'none';
            warningDiv.textContent = '';
            return;
        }

        const totalDuration = calcularDuracionTotalServicios();
        if (totalDuration === 0) {
            warningDiv.style.display = 'none';
            warningDiv.textContent = '';
            return;
        }

        // Calcular hora de inicio y fin estimada
        const [startHour, startMin] = time.split(':').map(Number);
        const startMinutes = startHour * 60 + startMin;
        const endMinutes = startMinutes + totalDuration;

        const startTimeStr = `${String(startHour).padStart(2, '0')}:${String(startMin).padStart(2, '0')}:00`;
        const endHour = Math.floor(endMinutes / 60);
        const endMin = endMinutes % 60;
        const endTimeStr = `${String(endHour).padStart(2, '0')}:${String(endMin).padStart(2, '0')}:00`;

        // Verificar solapamiento contra citasData
        let conflicto = false;
        let citaConflicto = null;

        for (const cita of citasData) {
            // Si hay profesional seleccionado, solo verificar contra ese profesional
            if (profId && cita.professional_profile_id !== profId) continue;

            // Parsear fecha/hora de la cita existente
            const [citaDatePart, citaTimePart] = cita.scheduled_timestamp.split(' ');
            if (citaDatePart !== date) continue;

            const [citaHour, citaMin] = citaTimePart.split(':').map(Number);
            const citaStartMinutes = citaHour * 60 + citaMin;

            // Duración de la cita existente (usar duration_minutes del backend)
            const citaDuration = parseInt(cita.duration_minutes, 10) || 60;
            const citaEndMinutes = citaStartMinutes + citaDuration;

            // Verificar solapamiento: [start, end) se solapa si start < citaEnd Y end > citaStart
            if (startMinutes < citaEndMinutes && endMinutes > citaStartMinutes) {
                conflicto = true;
                citaConflicto = cita;
                break;
            }
        }

        if (conflicto && citaConflicto) {
            const horaInicio = citaConflicto.scheduled_timestamp.split(' ')[1].substring(0, 5);
            const duracionCita = parseInt(citaConflicto.duration_minutes, 10) || 60;
            const horaFinMin = (parseInt(horaInicio.split(':')[0], 10) * 60 + parseInt(horaInicio.split(':')[1], 10)) + duracionCita;
            const horaFin = `${String(Math.floor(horaFinMin / 60)).padStart(2, '0')}:${String(horaFinMin % 60).padStart(2, '0')}`;

            warningDiv.textContent = `⚠ Conflicto: El horario se solapa con la cita de ${escapeHtml(citaConflicto.client_name || 'Cliente')} con ${escapeHtml(citaConflicto.professional_name || 'Profesional')} (${horaInicio} - ${horaFin})`;
            warningDiv.style.display = 'block';
        } else {
            warningDiv.style.display = 'none';
            warningDiv.textContent = '';
        }
    }


        async function guardarNuevaCita() {
        let clientId = document.getElementById('newCitaClientId')?.value;
        const clientSearchInput = document.getElementById('newCitaClientSearch')?.value;
        if (!clientId && clientSearchInput && cacheClientesList.length > 0) {
            const clienteEncontrado = cacheClientesList.find(u => {
                const nombreCompleto = `${u.first_name} ${u.last_name}`.toLowerCase();
                const telefono = String(u.auth_phone || '');
                return nombreCompleto.includes(clientSearchInput.toLowerCase()) || telefono.includes(clientSearchInput);
            });
            if (clienteEncontrado) clientId = clienteEncontrado.user_id;
        }

        // Obtener servicios seleccionados (Set global)
        const serviceIds = window._selectedServiceIds ? Array.from(window._selectedServiceIds) : [];

        let profId = document.getElementById('newCitaProf')?.value;
        const dateInput = document.getElementById('newCitaDate');
        const timeInput = document.getElementById('newCitaTime');
        const notesInput = document.getElementById('newCitaNotes');

        if (!clientId) { alerts.error('Por favor seleccione un cliente de la lista.'); return; }
        if (serviceIds.length === 0) { alerts.error('Por favor seleccione al menos un servicio de la lista.'); return; }
        if (!dateInput?.value || !timeInput?.value) { alerts.error('Por favor seleccione fecha y hora.'); return; }

        // Validación de fecha futura
        const selectedDateTime = new Date(`${dateInput.value}T${timeInput.value}`);
        const now = new Date();
        if (selectedDateTime < now) {
            if (!confirm('La fecha y hora seleccionada es anterior a la actual. ¿Estás seguro de que deseas continuar?')) {
                return;
            }
        }

        if (!profId || profId === '') profId = 1;

        const data = {
            client_profile_id: parseInt(clientId, 10),
            service_ids: serviceIds,
            professional_profile_id: parseInt(profId, 10),
            branch_id: 1,
            scheduled_date: dateInput.value,
            scheduled_time: timeInput.value,
            notes: notesInput ? notesInput.value : null,
            appointment_status: 'CONFIRMED'
        };

        try {
            const res = await api.post('/booking/appointments', data);
            if (res.success) {
                alerts.success('¡Cita agendada con éxito!');
                inicializarCalendario();
                modal.close();
            } else {
                alerts.error(res.message || 'Error al guardar la cita.');
            }
        } catch (e) {
            alerts.error(e.message || 'Error de conexión al guardar la cita.');
        }
    }

    window.abrirModalNuevoClienteRapido = function() {
        modal.open({
            title: 'Nuevo Cliente Rápido',
            body: `
                <div style="display:flex; flex-direction:column; gap:10px;">
                    <div><label class="form-label mb-1">Nombre</label><input type="text" id="rapidoFirstName" class="form-control"></div>
                    <div><label class="form-label mb-1">Apellido</label><input type="text" id="rapidoLastName" class="form-control"></div>
                    <div><label class="form-label mb-1">Teléfono</label><input type="text" id="rapidoPhone" class="form-control"></div>
                    <div><label class="form-label mb-1">Email</label><input type="email" id="rapidoEmail" class="form-control"></div>
                </div>
            `,
            buttons: [
                { label: 'Cancelar', class: 'btn--outline', close: true },
                { label: 'Crear Cliente', class: 'btn--primary', close: false, onClick: async () => {
                    const first_name = document.getElementById('rapidoFirstName').value;
                    const last_name = document.getElementById('rapidoLastName').value;
                    const auth_phone = document.getElementById('rapidoPhone').value;
                    const email = document.getElementById('rapidoEmail').value || `${auth_phone || Date.now()}@client.com`;
                    if (!first_name || !auth_phone) { alerts.error('Nombre y teléfono son obligatorios'); return; }
                    try {
                        const res = await api.post('/admin/users', { first_name, last_name, auth_phone, email, role_id: 3, password: 'ClientPassword123*' });
                        if (res.success) {
                            alerts.success('Cliente creado con éxito');
                            await cargarTodosLosClientesParaBusqueda();
                            modal.close();
                        } else {
                            alerts.error(res.message || 'Error al crear cliente');
                        }
                    } catch (e) {
                        alerts.error(e.message || 'Error de conexión');
                    }
                }}
            ]
        });
    };

    // Inicialización principal
    cargarProfesionalesFiltro().then(() => {
        cargarEstadosCita().then(() => {
            inicializarCalendario();
        });
    });
});
JS;

require_once __DIR__ . '/../layouts/admin-layout.php';
