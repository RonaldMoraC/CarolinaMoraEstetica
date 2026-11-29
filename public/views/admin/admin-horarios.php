<?php

/**
 * Configuración de Horarios - Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Gestión de jornadas laborales por profesional.
 */

define('ADMIN_LAYOUT_LOADED', true);

$pageTitle = 'Configuración de Horarios';
$pageSubtitle = 'Establezca y modifique las jornadas laborables y de descanso de cada profesional.';
$activeModule = 'horarios';

// CSS específico
$extraCSS = <<<CSS
.day-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    background-color: var(--color-bg-card);
    padding: 12px 16px;
    border-radius: var(--radius-md);
    border: 1px solid var(--color-border);
    transition: all var(--transition-fast);
}
.day-item--disabled {
    background-color: var(--color-bg-input-disabled);
    opacity: 0.7;
}
.time-range-group {
    display: flex;
    align-items: center;
    gap: 8px;
}
.time-range-group input[type="time"] {
    width: 110px;
}
.horarios-panel {
    min-width: 0;
}
.btn-guardar-horarios {
    min-width: 200px;
}
@media (max-width: 768px) {
    .horarios-panel {
        width: 100%;
    }
    .day-item {
        flex-direction: column;
        align-items: stretch;
        gap: 10px;
        padding: 12px;
    }
    .time-range-group {
        width: 100%;
    }
    .time-range-group input[type="time"] {
        flex: 1;
        width: auto;
        min-width: 0;
    }
    .btn-guardar-horarios {
        width: 100%;
        min-width: 0;
        min-height: 42px;
    }
    #modalExcepcion .modal {
        width: calc(100% - 24px);
        max-height: 90vh;
        overflow-y: auto;
    }
}
CSS;

// Contenido
ob_start();
?>

<div id="horario-alert-container"></div>

<div class="layout-split">
    <!-- Selector de profesional -->
    <section class="card horarios-panel" style="flex: 1;">
        <h3 class="card__title">1. Seleccionar Profesional</h3>
        <div class="form-group">
            <label for="profesionalSelect" class="form-label">Especialista disponible</label>
            <select id="profesionalSelect" class="form-control" required>
                <option value="" disabled selected>-- Seleccione un miembro del personal --</option>
            </select>
        </div>
        <p class="form-hint">💡 Al cambiar de profesional, se cargarán sus configuraciones de días vigentes.</p>

        <!-- Sección de excepciones de agenda -->
        <div style="margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--color-border);">
            <h3 class="card__title">2. Excepciones de Agenda</h3>
            <p class="form-hint mb-3">Registre vacaciones, incapacidades o cierres especiales.</p>
            <button class="btn btn--outline btn--block" onclick="abrirModalExcepcion()">
                ➕ Agregar Excepción
            </button>
            <div id="listaExcepciones" style="margin-top: 16px;"></div>
        </div>
    </section>

    <!-- Definición de jornada semanal -->
    <section class="card horarios-panel" style="flex: 2;">
        <h3 class="card__title">3. Definir Jornada Semanal</h3>
        <p class="text-muted mb-4">Marque los días activos y asigne la hora de apertura y cierre.</p>

        <div id="daysList" style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 24px;">
            <!-- Días generados por JS -->
        </div>

        <div class="text-center">
            <button type="button" class="btn btn--primary btn-guardar-horarios" id="btnGuardarHorarios" onclick="guardarHorarios(this)">
                Guardar Horario
            </button>
        </div>
    </section>
</div>

<!-- Modal para excepciones -->
<div class="modal-overlay" id="modalExcepcion">
    <div class="modal">
        <div class="modal__header">
            <h3 class="modal__title">Agregar Excepción de Agenda</h3>
            <button class="modal__close" onclick="cerrarModalExcepcion()">&times;</button>
        </div>
        <div class="modal__body">
            <div class="form-group">
                <label for="excFecha" class="form-label">Fecha</label>
                <input type="date" id="excFecha" class="form-control" required>
            </div>
            <div class="form-group">
                <label for="excDescripcion" class="form-label">Motivo</label>
                <input type="text" id="excDescripcion" class="form-control" placeholder="Ej. Vacaciones, Cierre por mantenimiento..." required maxlength="150">
            </div>
            <div class="form-group">
                <label class="checkbox-container">
                    <input type="checkbox" id="excGlobal"> Aplicar a toda la red de sucursales
                </label>
            </div>
        </div>
        <div class="modal__footer">
            <button class="btn btn--outline" onclick="cerrarModalExcepcion()">Cancelar</button>
            <button class="btn btn--primary" onclick="guardarExcepcion()">Guardar</button>
        </div>
    </div>
</div>

<?php
$pageContent = ob_get_clean();

// JS específico
$extraJS = <<<'JS'
function initHorarios() {
    var api    = window.adminApi;
    var alerts = window.adminAlerts;

    // Días de la semana (0 = Domingo, 1 = Lunes, etc.)
    var DIAS_SEMANA = [
        { key: 'lunes',     label: 'Lunes',                dayOfWeek: 1 },
        { key: 'martes',    label: 'Martes',               dayOfWeek: 2 },
        { key: 'miercoles', label: 'Miércoles',            dayOfWeek: 3 },
        { key: 'jueves',    label: 'Jueves',               dayOfWeek: 4 },
        { key: 'viernes',   label: 'Viernes',              dayOfWeek: 5 },
        { key: 'sabado',    label: 'Sábado',               dayOfWeek: 6 },
        { key: 'domingo',   label: 'Domingo (No Laborable)', dayOfWeek: 0 },
    ];

    var profesionales    = [];
    var horariosActuales = {};
    var currentBranchId  = 1;

    // Intentar resolver dinámicamente la sucursal activa
    if (api) {
        api.get('/catalog/branches')
            .then(function(res) {
                if (res && res.success && Array.isArray(res.data) && res.data.length > 0) {
                    currentBranchId = parseInt(res.data[0].branch_id) || 1;
                }
            })
            .catch(function() {});
    }

    /* ------------------------------------------------------------------
     * toggleDia — Habilita/deshabilita los inputs de tiempo de un día
     * ------------------------------------------------------------------ */
    window.toggleDia = function(key) {
        var chk   = document.getElementById('check-' + key);
        var item  = document.getElementById('day-item-' + key);
        var times = item.querySelectorAll('input[type="time"]');

        times.forEach(function(t) { t.disabled = !chk.checked; });
        item.classList.toggle('day-item--disabled', !chk.checked);
    };

    // Inicializar días y cargar profesionales
    renderDias();
    cargarProfesionales();

    document.getElementById('profesionalSelect').addEventListener('change', function(e) {
        cargarHorariosProfesional(e.target.value);
    });

    /* ------------------------------------------------------------------
     * renderDias — Construye la grilla de días usando métodos DOM puros
     * ------------------------------------------------------------------ */
    function renderDias() {
        var container = document.getElementById('daysList');
        container.innerHTML = '';

        DIAS_SEMANA.forEach(function(dia) {
            var item = document.createElement('div');
            item.className = 'day-item';
            item.id = 'day-item-' + dia.key;

            // Checkbox + etiqueta
            var lbl      = document.createElement('label');
            lbl.className = 'checkbox-container';

            var chk = document.createElement('input');
            chk.type = 'checkbox';
            chk.id   = 'check-' + dia.key;
            chk.setAttribute('data-day', dia.dayOfWeek);
            // Capturar diaKey en closure para evitar bug de referencia compartida
            var diaKey = dia.key;
            chk.addEventListener('change', function() { window.toggleDia(diaKey); });

            lbl.appendChild(chk);
            lbl.appendChild(document.createTextNode(' ' + dia.label));

            // Grupo de horas
            var grp = document.createElement('div');
            grp.className = 'time-range-group';

            var tInicio = document.createElement('input');
            tInicio.type = 'time';
            tInicio.id   = 'inicio-' + dia.key;
            tInicio.className = 'form-control';
            tInicio.value = '08:00';

            var sep = document.createElement('span');
            sep.className   = 'text-muted';
            sep.textContent = 'a';

            var tFin = document.createElement('input');
            tFin.type = 'time';
            tFin.id   = 'fin-' + dia.key;
            tFin.className = 'form-control';
            tFin.value = '18:00';

            grp.appendChild(tInicio);
            grp.appendChild(sep);
            grp.appendChild(tFin);

            item.appendChild(lbl);
            item.appendChild(grp);
            container.appendChild(item);
        });

        // Domingo inactivo por defecto
        document.getElementById('check-domingo').checked = false;
        window.toggleDia('domingo');
    }

    /* ------------------------------------------------------------------
     * cargarProfesionales — Llena el <select> desde la API REST
     * ------------------------------------------------------------------ */
    function cargarProfesionales() {
        var select = document.getElementById('profesionalSelect');
        select.innerHTML = '<option value="" disabled selected>-- Seleccione un miembro del personal --</option>';

        if (!api) {
            usarProfesionalesFallback(select);
            return;
        }

        api.get('/staffing/professionals')
            .then(function(res) {
                console.log('[Horarios] Respuesta API profesionales:', res);
                if (res.success && Array.isArray(res.data) && res.data.length > 0) {
                    profesionales = res.data;
                    profesionales.forEach(function(p, index) {
                        var opt = document.createElement('option');
                        opt.value       = p.professional_profile_id;
                        opt.textContent = p.first_name + ' ' + p.last_name
                                        + ' — ' + (p.public_biography || 'Esteticista');
                        select.appendChild(opt);
                    });

                    // Seleccionar automáticamente el primer profesional para mejorar la UX inicial
                    if (profesionales.length > 0) {
                        select.value = profesionales[0].professional_profile_id;
                        cargarHorariosProfesional(select.value);
                    }
                } else {
                    console.warn('[Horarios] API sin profesionales. Activando fallback.');
                    usarProfesionalesFallback(select);
                }
            })
            .catch(function(err) {
                console.warn('[Horarios] Error al consultar API:', err.message);
                usarProfesionalesFallback(select);
            });
    }

    function usarProfesionalesFallback(select) {
        profesionales = [
            { professional_profile_id: 1, first_name: 'Carolina', last_name: 'Mora',  public_biography: 'Estilista Principal'     },
            { professional_profile_id: 2, first_name: 'Andrea',   last_name: 'Gómez', public_biography: 'Especialista en Uñas'    },
        ];
        profesionales.forEach(function(p) {
            var opt = document.createElement('option');
            opt.value       = p.professional_profile_id;
            opt.textContent = p.first_name + ' ' + p.last_name
                            + ' — ' + (p.public_biography || 'Esteticista');
            select.appendChild(opt);
        });

        // Seleccionar por defecto el primer fallback
        if (profesionales.length > 0) {
            select.value = profesionales[0].professional_profile_id;
            cargarHorariosProfesional(select.value);
        }
    }

    /* ------------------------------------------------------------------
     * cargarHorariosProfesional — Carga los horarios del profesional
     * ------------------------------------------------------------------ */
    function cargarHorariosProfesional(profesionalId) {
        if (!api) { usarHorariosFallback(); return; }

        var container = document.getElementById('daysList');
        container.style.opacity = '0.5';

        api.get('/staffing/professionals/' + profesionalId + '/schedules')
            .then(function(res) {
                var horarios = (res && res.data && res.data.schedules) ? res.data.schedules
                             : (res && Array.isArray(res.data) ? res.data : []);
                if (horarios.length > 0) {
                    aplicarHorariosDesdeAPI(horarios);
                } else {
                    usarHorariosFallback();
                }
            })
            .catch(function(err) {
                console.warn('[Horarios] Error cargando horarios:', err.message);
                usarHorariosFallback();
            })
            .finally(function() {
                container.style.opacity = '1';
            });

        cargarExcepciones(profesionalId);
    }

    function usarHorariosFallback() {
        aplicarHorariosDesdeAPI([
            { day_of_week: 1, start_time: '08:00:00', end_time: '18:00:00' },
            { day_of_week: 2, start_time: '08:00:00', end_time: '18:00:00' },
            { day_of_week: 3, start_time: '08:00:00', end_time: '18:00:00' },
            { day_of_week: 4, start_time: '08:00:00', end_time: '18:00:00' },
            { day_of_week: 5, start_time: '08:00:00', end_time: '19:00:00' },
            { day_of_week: 6, start_time: '09:00:00', end_time: '16:00:00' },
        ]);
    }

    /* ------------------------------------------------------------------
     * Excepciones de Horario — Carga y renderizado
     * ------------------------------------------------------------------ */
    function cargarExcepciones(profesionalId) {
        var listaCont = document.getElementById('listaExcepciones');
        if (!listaCont) return;

        if (!api) {
            listaCont.innerHTML = '<p class="text-muted" style="font-size: 0.85rem;">No hay excepciones registradas.</p>';
            return;
        }

        api.get('/staffing/exceptions?professional_id=' + profesionalId)
            .then(function(res) {
                var excepciones = (res && res.data && res.data.exceptions) ? res.data.exceptions : [];
                renderExcepciones(excepciones);
            })
            .catch(function(err) {
                console.warn('[Horarios] Error cargando excepciones:', err.message);
                listaCont.innerHTML = '<p class="text-muted" style="font-size: 0.85rem;">No fue posible cargar las excepciones.</p>';
            });
    }

    function renderExcepciones(excepciones) {
        var listaCont = document.getElementById('listaExcepciones');
        if (!listaCont) return;
        listaCont.innerHTML = '';

        if (!excepciones || excepciones.length === 0) {
            listaCont.innerHTML = '<p class="text-muted" style="font-size: 0.85rem;">Sin bloqueos ni excepciones para este especialista.</p>';
            return;
        }

        var ul = document.createElement('ul');
        ul.style.listStyle = 'none';
        ul.style.padding = '0';
        ul.style.margin = '0';
        ul.style.display = 'flex';
        ul.style.flexDirection = 'column';
        ul.style.gap = '8px';

        excepciones.forEach(function(exc) {
            var li = document.createElement('li');
            li.style.display = 'flex';
            li.style.flexWrap = 'wrap';
            li.style.gap = '8px';
            li.style.justifyContent = 'space-between';
            li.style.alignItems = 'center';
            li.style.padding = '8px 12px';
            li.style.background = 'var(--bg-secondary, #f8fafc)';
            li.style.borderRadius = '6px';
            li.style.fontSize = '0.85rem';
            li.style.border = '1px solid var(--border-color, #e2e8f0)';

            var info = document.createElement('div');
            var startDate = (exc.start_datetime || '').substring(0, 10);
            var reasonBadge = exc.reason || 'PERSONAL_TIME';
            info.innerHTML = '<strong>📅 ' + escapeHtml(startDate) + '</strong> <span class="badge" style="font-size: 0.75rem; margin-left: 6px;">' + escapeHtml(reasonBadge) + '</span>';

            var btnDel = document.createElement('button');
            btnDel.type = 'button';
            btnDel.className = 'btn btn--outline btn--sm';
            btnDel.style.padding = '2px 8px';
            btnDel.style.color = '#ef4444';
            btnDel.style.borderColor = '#ef4444';
            btnDel.title = 'Eliminar excepción';
            btnDel.textContent = '✕';
            btnDel.onclick = function() {
                eliminarExcepcion(exc.schedule_exception_id);
            };

            li.appendChild(info);
            li.appendChild(btnDel);
            ul.appendChild(li);
        });

        listaCont.appendChild(ul);
    }

    function eliminarExcepcion(exceptionId) {
        if (!confirm('¿Confirma que desea eliminar este bloqueo de horario?')) return;
        if (!api) return;

        api.delete('/staffing/exceptions/' + exceptionId)
            .then(function(res) {
                if (res.success) {
                    alerts.success('Bloqueo eliminado correctamente.');
                    var profesionalId = document.getElementById('profesionalSelect').value;
                    cargarExcepciones(profesionalId);
                } else {
                    alerts.error(res.message || 'Error al eliminar la excepción.');
                }
            })
            .catch(function(err) {
                alerts.error(err.message || 'Error al eliminar la excepción.');
            });
    }

    /* ------------------------------------------------------------------
     * aplicarHorariosDesdeAPI — Refleja los datos en el formulario
     * ------------------------------------------------------------------ */
    function aplicarHorariosDesdeAPI(horarios) {
        horariosActuales = {};
        horarios.forEach(function(h) { horariosActuales[h.day_of_week] = h; });

        DIAS_SEMANA.forEach(function(dia) {
            var chk    = document.getElementById('check-'  + dia.key);
            var inicio = document.getElementById('inicio-' + dia.key);
            var fin    = document.getElementById('fin-'    + dia.key);
            var dato   = horariosActuales[dia.dayOfWeek];

            chk.checked = !!dato;
            inicio.value = dato ? dato.start_time.substring(0, 5) : '08:00';
            fin.value    = dato ? dato.end_time.substring(0, 5)   : '18:00';

            toggleDia(dia.key);
        });
    }

    /* ------------------------------------------------------------------
     * guardarHorarios — Persiste la jornada semanal en el servidor
     * ------------------------------------------------------------------ */
    window.guardarHorarios = function(btnGuardar) {
        var profesionalId = document.getElementById('profesionalSelect').value;
        if (!profesionalId) {
            alerts.error('Debe seleccionar un profesional primero.');
            return;
        }

        btnGuardar.disabled = true;
        var textoOriginal = btnGuardar.textContent;
        btnGuardar.textContent = 'Guardando...';

        var agenda = DIAS_SEMANA.map(function(dia) {
            var activo = document.getElementById('check-' + dia.key).checked;
            var inicio = document.getElementById('inicio-' + dia.key).value;
            var fin    = document.getElementById('fin-'    + dia.key).value;

            return {
                day_of_week: dia.dayOfWeek,
                active:      activo,
                start_time:  activo ? inicio + ':00' : null,
                end_time:    activo ? fin    + ':00' : null,
            };
        });

        // Validar cruce de horarios
        for (var i = 0; i < agenda.length; i++) {
            if (agenda[i].active && agenda[i].start_time >= agenda[i].end_time) {
                alerts.error('El horario de inicio debe ser anterior al de fin en ' + DIAS_SEMANA[i].label + '.');
                btnGuardar.disabled = false;
                btnGuardar.textContent = textoOriginal;
                return;
            }
        }

        var payload = {
            professional_profile_id: parseInt(profesionalId),
            branch_id: currentBranchId,
            schedules: agenda
        };

        if (!api) {
            alerts.success('Horarios guardados. (modo simulación)');
            btnGuardar.disabled = false;
            btnGuardar.textContent = textoOriginal;
            return;
        }

        api.post('/staffing/schedules', payload)
            .then(function(res) {
                if (res.success) {
                    alerts.success('Horarios semanales guardados y sincronizados correctamente.');
                } else {
                    alerts.error(res.message || 'Error al guardar los horarios.');
                }
            })
            .catch(function(err) {
                alerts.error(err.message || 'Error al guardar los horarios.');
            })
            .finally(function() {
                btnGuardar.disabled = false;
                btnGuardar.textContent = textoOriginal;
            });
    };

    /* ------------------------------------------------------------------
     * Modal de excepciones de agenda
     * ------------------------------------------------------------------ */
    window.abrirModalExcepcion = function() {
        document.getElementById('modalExcepcion').classList.add('modal-overlay--visible');
    };

    window.cerrarModalExcepcion = function() {
        document.getElementById('modalExcepcion').classList.remove('modal-overlay--visible');
        document.getElementById('excFecha').value        = '';
        document.getElementById('excDescripcion').value  = '';
        document.getElementById('excGlobal').checked     = false;
    };

    window.guardarExcepcion = function() {
        var profesionalId = document.getElementById('profesionalSelect').value;
        if (!profesionalId) {
            alerts.error('Debe seleccionar un profesional primero.');
            return;
        }

        var fecha       = document.getElementById('excFecha').value;
        var descripcion = document.getElementById('excDescripcion').value.trim();

        if (!fecha || !descripcion) {
            alerts.error('Complete todos los campos de la excepción.');
            return;
        }

        var payload = {
            professional_id:       parseInt(profesionalId),
            branch_id:             currentBranchId,
            holiday_date:          fecha,
            description:           descripcion,
            block_entire_network:  document.getElementById('excGlobal').checked ? 1 : 0
        };

        if (!api) {
            alerts.success('Excepción registrada para el ' + fecha + '. (modo simulación)');
            cerrarModalExcepcion();
            return;
        }

        api.post('/staffing/exceptions', payload)
            .then(function() {
                alerts.success('Excepción registrada para el ' + fecha + '.');
                cerrarModalExcepcion();
                cargarExcepciones(profesionalId);
            })
            .catch(function(err) {
                alerts.error(err.message || 'Error al registrar la excepción.');
            });
    };

    function escapeHtml(str) {
        if (!str) return '';
        var div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    }
}

// Arrancar cuando AdminApp esté listo
if (window.adminApi) {
    initHorarios();
} else {
    window.addEventListener('admin-app-ready', initHorarios, { once: true });
}
JS;

require_once __DIR__ . '/../layouts/admin-layout.php';

