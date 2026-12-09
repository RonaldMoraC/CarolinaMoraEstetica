/**
 * Módulo Principal del Panel Cliente (PWA)
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Arquitectura JS modular separada del backend PHP.
 * Comunica con la API REST mediante fetch + JWT.
 * Incluye: ApiClient, AppStore, AlertManager, ModalManager,
 *          CatalogView, CitasView, ProfileView, AppRouter
 */

'use strict';

/* ============================================================
   0. HELPERS & FORMATTERS (Sanitization, Duration & Time)
   ============================================================ */
function escapeHtml(str) {
    if (typeof str !== 'string') return '';
    const div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
}

function formatCatalogPrice(amount) {
    const value = Number(amount);
    if (!Number.isFinite(value) || value <= 0) return 'Precio por confirmar';

    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        maximumFractionDigits: 0,
    }).format(value).replace(/\u00a0/g, ' ');
}

/**
 * Formatea una duración en minutos a formato amigable en español (MEDIO-07).
 * Ejemplos:
 *  30  -> "30 min"
 *  60  -> "1 hora" (o "1 h" si shortForm)
 *  90  -> "1 h 30 min"
 *  120 -> "2 horas" (o "2 h" si shortForm)
 *  180 -> "3 horas" (o "3 h" si shortForm)
 *
 * @param {number|string} minutes
 * @param {boolean} shortForm
 * @returns {string}
 */
function formatDuration(minutes, shortForm = false) {
    const mins = parseInt(minutes, 10);
    if (isNaN(mins) || mins <= 0) return '30 min';

    if (mins < 60) {
        return `${mins} min`;
    }

    const hours = Math.floor(mins / 60);
    const remainingMins = mins % 60;

    if (remainingMins === 0) {
        if (shortForm) {
            return `${hours} h`;
        }
        return hours === 1 ? '1 hora' : `${hours} horas`;
    }

    return `${hours} h ${remainingMins} min`;
}

/**
 * Calcula la hora estimada de finalización sumando una duración en minutos (MEDIO-07).
 *
 * @param {string} startTimeStr Formato "HH:MM" (ej. "10:30")
 * @param {number|string} durationMinutes Duración en minutos (ej. 90)
 * @returns {string} Formato "HH:MM" (ej. "12:00")
 */
function calculateEndTime(startTimeStr, durationMinutes) {
    if (!startTimeStr || typeof startTimeStr !== 'string') return '';
    const parts = startTimeStr.split(':');
    if (parts.length < 2) return startTimeStr;

    const startH = parseInt(parts[0], 10);
    const startM = parseInt(parts[1], 10);
    if (isNaN(startH) || isNaN(startM)) return startTimeStr;

    const duration = parseInt(durationMinutes, 10) || 30;
    const totalMinutes = (startH * 60) + startM + duration;

    const endH = Math.floor(totalMinutes / 60) % 24;
    const endM = totalMinutes % 60;

    return `${String(endH).padStart(2, '0')}:${String(endM).padStart(2, '0')}`;
}

/**
 * Convierte un string de hora militar "HH:MM" a formato legible con AM/PM (12 horas).
 *
 * @param {string} timeStr "HH:MM"
 * @returns {string} "10:30 AM"
 */
function formatTime12h(timeStr) {
    if (!timeStr || typeof timeStr !== 'string') return '';
    const parts = timeStr.split(':');
    if (parts.length < 2) return timeStr;

    let h = parseInt(parts[0], 10);
    const m = String(parseInt(parts[1], 10)).padStart(2, '0');
    if (isNaN(h)) return timeStr;

    const period = h >= 12 ? 'PM' : 'AM';
    h = h % 12;
    if (h === 0) h = 12;

    return `${h}:${m} ${period}`;
}

/* ============================================================
   1. CLIENTE API REST
   ============================================================ */
class ApiClient {
    constructor(baseUrl = null) {
        if (baseUrl === null) {
            const currentPath = window.location.pathname;
            const segments = currentPath.split('/').filter(Boolean);
            const projectIdx = segments.indexOf('CarolinaMoraEstetica');
            const projectRoot = projectIdx !== -1 ? '/' + segments.slice(0, projectIdx + 1).join('/') : '';
            this.baseUrl = projectRoot + '/api/v1';
        } else {
            this.baseUrl = baseUrl;
        }
    }

    getToken() {
        return localStorage.getItem('auth_token');
    }

    buildHeaders(extraHeaders = {}) {
        const headers = { 'Content-Type': 'application/json', ...extraHeaders };
        const token = this.getToken();
        if (token) headers['Authorization'] = 'Bearer ' + token;
        return headers;
    }

    async request(method, endpoint, body = null, isRetry = false) {
        const url = endpoint.startsWith('http') ? endpoint : this.baseUrl + endpoint;
        const config = { method: method.toUpperCase(), headers: this.buildHeaders() };
        if (body !== null && ['POST', 'PUT', 'PATCH', 'DELETE'].includes(method.toUpperCase())) {
            config.body = JSON.stringify(body);
        }

        try {
            const response = await fetch(url, config);

            // Manejo de expiración o token no válido con intento de Refresh Token automático
            if (response.status === 401 && !isRetry && !endpoint.includes('/auth/refresh') && !endpoint.includes('/login')) {
                const refreshed = await this.tryRefreshToken();
                if (refreshed) {
                    return this.request(method, endpoint, body, true);
                }
            }

            if (response.status === 401) {
                localStorage.removeItem('auth_token');
                localStorage.removeItem('user_role');
                localStorage.removeItem('user_name');
                localStorage.removeItem('user_email');
                window.location.href = basePath + '/login';
                return new Promise(() => {});
            }

            if (response.status === 403) {
                throw new Error('No tienes permisos para realizar esta acción.');
            }

            const data = await response.json();

            if (!response.ok) {
                const errorMsg = data.detail || data.title || 'Error ' + response.status;
                throw new Error(errorMsg);
            }

            return data;
        } catch (error) {
            if (error.name === 'TypeError' && error.message.includes('fetch')) {
                throw new Error('Error de conexión. Verifica tu red e intenta nuevamente.');
            }
            throw error;
        }
    }

    async tryRefreshToken() {
        try {
            const currentToken = this.getToken();
            const headers = { 'Content-Type': 'application/json' };
            if (currentToken) {
                headers['Authorization'] = 'Bearer ' + currentToken;
            }

            const response = await fetch(this.baseUrl + '/auth/refresh', {
                method: 'POST',
                headers: headers,
                body: JSON.stringify({ token: currentToken || '' }),
                credentials: 'include' // Envía la cookie HTTP-Only con el Refresh Token
            });

            if (response.ok) {
                const data = await response.json();
                const newToken = data?.data?.access_token || data?.access_token || data?.token || data?.data?.token;
                if (newToken) {
                    localStorage.setItem('auth_token', newToken);
                    return true;
                }
            }
            return false;
        } catch (e) {
            return false;
        }
    }

    async get(endpoint) { return this.request('GET', endpoint); }
    async post(endpoint, body) { return this.request('POST', endpoint, body); }
    async put(endpoint, body) { return this.request('PUT', endpoint, body); }
    async patch(endpoint, body) { return this.request('PATCH', endpoint, body); }
    async delete(endpoint, body = null) { return this.request('DELETE', endpoint, body); }
}

/* ============================================================
   2. STORE DE ESTADO GLOBAL
   ============================================================ */
class AppStore {
    constructor() {
        this.listeners = new Set();
        this.state = {
            user: null,
            role: localStorage.getItem('user_role'),
            isOnline: navigator.onLine,
            activeSection: 'Catalog',
            loading: false,
            error: null,
            services: [],
            categories: [],
            appointments: [],
            profile: null
        };

        window.addEventListener('online', () => this.state.isOnline = true);
        window.addEventListener('offline', () => this.state.isOnline = false);
        this.initFromStorage();
    }

    initFromStorage() {
        try {
            const storedName = localStorage.getItem('user_name');
            const storedEmail = localStorage.getItem('user_email');
            if (storedName) this.state.user = { name: storedName, email: storedEmail || '' };
        } catch (e) {
            console.warn('Error al restaurar estado:', e);
        }
    }

    subscribe(listener) {
        this.listeners.add(listener);
        return () => this.listeners.delete(listener);
    }

    notifyListeners() {
        this.listeners.forEach(listener => {
            try { listener(this.state); } catch (e) { console.error('Error en listener:', e); }
        });
    }

    setState(partialState) {
        Object.assign(this.state, partialState);
        this.notifyListeners();
    }

    getState() { return this.state; }
}

/* ============================================================
   3. GESTOR DE ALERTAS (Toast)
   ============================================================ */
class AlertManager {
    show(message, type = 'info', duration = 3000) {
        let alertEl = document.getElementById('globalAlert');
        if (!alertEl) return;

        alertEl.className = 'app-alert app-alert--' + type + ' app-alert--visible';
        alertEl.textContent = message;

        setTimeout(() => {
            alertEl.classList.remove('app-alert--visible');
            setTimeout(() => { alertEl.textContent = ''; }, 300);
        }, duration);
    }

    success(message, duration = 3000) { this.show(message, 'success', duration); }
    warning(message, duration = 4000) { this.show(message, 'warning', duration); }
    error(message, duration = 5000) { this.show(message, 'danger', duration); }
    info(message, duration = 3000) { this.show(message, 'info', duration); }
}

/* ============================================================
   4. GESTOR DE MODALES
   ============================================================ */
class ModalManager {
    constructor() {
        this.modalEl = null;
        this.previousFocus = null;
        this.previousBodyOverflow = '';
        this.closeOnOverlay = true;
    }

    open({ title, body, buttons = [], closeOnOverlay = true }) {
        this.closeOnOverlay = closeOnOverlay;
        if (!this.modalEl) {
            this.modalEl = document.createElement('div');
            this.modalEl.className = 'app-modal-overlay';
            this.modalEl.innerHTML = `
                <div class="app-modal" role="dialog" aria-modal="true" aria-labelledby="appModalTitle" tabindex="-1">
                    <div class="app-modal__header">
                        <h3 class="app-modal__title" id="appModalTitle"></h3>
                        <button type="button" class="app-modal__close" aria-label="Cerrar ventana">
                            <span aria-hidden="true">&times;</span>
                            <span class="app-modal__close-label">Cerrar</span>
                        </button>
                    </div>
                    <div class="app-modal__body"></div>
                    <div class="app-modal__footer"></div>
                </div>
            `;
            this.modalEl.querySelector('.app-modal__close').addEventListener('click', () => this.close());
            this.modalEl.addEventListener('click', (e) => {
                if (e.target === this.modalEl && this.closeOnOverlay) this.close();
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen()) this.close();
            });
            document.body.appendChild(this.modalEl);
        }

        const wasOpen = this.isOpen();
        if (!wasOpen) {
            this.previousFocus = document.activeElement;
            this.previousBodyOverflow = document.body.style.overflow;
        }

        this.modalEl.querySelector('.app-modal__title').textContent = title;
        this.modalEl.querySelector('.app-modal__body').innerHTML = body;

        const footer = this.modalEl.querySelector('.app-modal__footer');
        footer.innerHTML = '';
        buttons.forEach(btn => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = btn.class || 'px-4 py-2 bg-brand-cyan text-white font-semibold text-sm rounded-xl hover:bg-brand-cyanHover transition';
            button.innerHTML = btn.label;
            if (btn.id) button.id = btn.id;
            if (btn.disabled) {
                button.disabled = true;
                button.setAttribute('aria-disabled', 'true');
            }
            button.addEventListener('click', (e) => {
                if (button.disabled) {
                    e.preventDefault();
                    return;
                }
                if (btn.onClick) btn.onClick();
                if (btn.close !== false) this.close();
            });
            footer.appendChild(button);
        });

        this.modalEl.classList.add('app-modal-overlay--visible');
        document.body.style.overflow = 'hidden';
        if (!wasOpen) {
            this.modalEl.querySelector('.app-modal__close').focus();
        }
    }

    close() {
        if (!this.modalEl || !this.isOpen()) return;

        this.modalEl.classList.remove('app-modal-overlay--visible');
        document.body.style.overflow = this.previousBodyOverflow;
        this.previousBodyOverflow = '';
        if (this.previousFocus instanceof HTMLElement && this.previousFocus.isConnected) {
            this.previousFocus.focus();
        }
        this.previousFocus = null;
    }

    isOpen() {
        return this.modalEl && this.modalEl.classList.contains('app-modal-overlay--visible');
    }

    /**
     * F-09: Actualiza solo el body del modal ya abierto (usado tras cargar datos de la API).
     * Permite patrón Skeleton Loader → contenido real sin re-abrir el modal.
     * @param {string} htmlContent
     */
    setBody(htmlContent) {
        if (this.modalEl) {
            this.modalEl.querySelector('.app-modal__body').innerHTML = htmlContent;
        }
    }

    /**
     * F-09: Reemplaza los botones del footer del modal ya abierto.
     * @param {Array<{label: string, class?: string, onClick?: Function, close?: boolean}>} buttons
     */
    setButtons(buttons) {
        if (!this.modalEl) return;
        const footer = this.modalEl.querySelector('.app-modal__footer');
        footer.innerHTML = '';
        buttons.forEach(btn => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = btn.class || 'px-4 py-2 bg-brand-cyan text-white font-semibold text-sm rounded-xl hover:bg-brand-cyanHover transition';
            button.innerHTML = btn.label;
            button.addEventListener('click', () => {
                if (btn.onClick) btn.onClick();
                if (btn.close !== false) this.close();
            });
            footer.appendChild(button);
        });
    }
}

/* ============================================================
   5. SPINNER HELPER
   ============================================================ */
function createSpinner() {
    const wrapper = document.createElement('div');
    wrapper.className = 'app-spinner';
    wrapper.innerHTML = '<svg viewBox="0 0 50 50"><circle cx="25" cy="25" r="20"/></svg>';
    return wrapper;
}

/* ============================================================
   6. CATALOG VIEW
   ============================================================ */
class CatalogView {
    constructor(api, store, alerts, modal) {
        this.api = api;
        this.store = store;
        this.alerts = alerts;
        this.modal = modal;
        this.catalogLoaded = false;
        this.categoriesLoaded = false;
        this.currentCategory = 'todos';
        this.allCategories = [];
        // F-12: Estado de filtro por profesional / especialista
        this.currentProfessional = 'todos';
        this.allProfessionals = [];
        this.professionalsLoaded = false;
        // Sucursales activas (CRÍTICO-06: branch_id dinámico)
        this.branches = [];
        this.selectedBranchId = 1;
        this.branchesLoaded = false;
        // F-09: Cache en memoria para detalles de servicio — evita llamadas redundantes a la API
        this.serviceDetailsCache = {};
        this.productsLoaded = false;
        this.products = [];
        this.catalogMode = 'services';

        this.SERVICE_ICONS = {
            cabello: '💇', unas: '💅', facial: '✨', cuidado: '🌿',
            colorimetria: '🎨', estilismo: '💄', cejas: '👁️',
            'estetica facial y avanzada': '✨',
            micropigmentacion: '🖊️',
            'cejas pestañas y cera': '👁️',
            'cejas pestanas y cera': '👁️',
            depilacion: '💎',
            laser: '⚡',
            'depilacion laser': '⚡',
            default: '💆'
        };

        this.CATEGORY_ICONS = {
            cabello: '💇', unas: '💅', facial: '✨', cuidado: '🌿',
            colorimetria: '🎨', estilismo: '💄', cejas: '👁️',
            'estetica facial y avanzada': '✨',
            micropigmentacion: '🖊️',
            'cejas pestañas y cera': '👁️',
            'cejas pestanas y cera': '👁️',
            depilacion: '💎',
            laser: '⚡',
            'depilacion laser': '⚡',
            default: '💆'
        };

        // F-09: Gradientes hero por categoría para el modal de detalle
        this.CATEGORY_GRADIENTS = {
            cabello:                    'linear-gradient(135deg, #667eea 0%, #764ba2 100%)',
            colorimetria:               'linear-gradient(135deg, #f093fb 0%, #f5576c 100%)',
            estilismo:                  'linear-gradient(135deg, #4facfe 0%, #00f2fe 100%)',
            unas:                       'linear-gradient(135deg, #fa709a 0%, #fee140 100%)',
            facial:                     'linear-gradient(135deg, #a1ffce 0%, #faffd1 100%)',
            'estetica facial y avanzada': 'linear-gradient(135deg, #96fbc4 0%, #f9f586 100%)',
            cuidado:                    'linear-gradient(135deg, #84fab0 0%, #8fd3f4 100%)',
            micropigmentacion:          'linear-gradient(135deg, #e0c3fc 0%, #8ec5fc 100%)',
            cejas:                      'linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%)',
            'cejas pestañas y cera':    'linear-gradient(135deg, #d4fc79 0%, #96e6a1 100%)',
            depilacion:                 'linear-gradient(135deg, #fccb90 0%, #d57eeb 100%)',
            laser:                      'linear-gradient(135deg, #2af598 0%, #009efd 100%)',
            default:                    'linear-gradient(135deg, #00d0ff 0%, #0099cc 100%)',
        };

        // F-09: Consejos previos por categoría para el modal de detalle
        this.CATEGORY_TIPS = {
            cabello:        ['Llega con el cabello sin productos de peinado para mejores resultados.', 'Infórmanos de tratamientos químicos previos (tinte, keratina, etc.).'],
            colorimetria:   ['Haz una prueba de alergia 48h antes si es tu primer tinte.', 'Llega sin productos en el cabello para que el color tome mejor.'],
            estilismo:      ['Si deseas un cambio radical, trae inspiración o fotos de referencia.'],
            unas:           ['Retira el esmalte anterior antes de tu cita para optimizar el tiempo.', 'Hidrata tus manos o pies la noche antes.'],
            facial:         ['Llega con el rostro limpio y sin maquillaje.', 'Infórmanos si tienes piel sensible o alergias a cosméticos.'],
            'estetica facial y avanzada': ['Llega con el rostro limpio y sin maquillaje.', 'Evita la exposición solar directa 48h antes del tratamiento.'],
            cuidado:        ['Mantén buena hidratación el día del servicio.'],
            micropigmentacion: ['No consumas alcohol ni anticoagulantes 24h antes.', 'Llega descansado/a y con la zona limpia sin cremas.'],
            cejas:          ['No depiles las cejas al menos 2 semanas antes para que la especialista vea tu forma natural.'],
            'cejas pestañas y cera': ['No uses rímel o maquillaje en la zona el día de tu cita.'],
            depilacion:     ['El vello debe tener al menos 3 mm de longitud para una depilación efectiva.', 'Exfolia la zona 24h antes para mejores resultados.'],
            laser:          ['Evita la exposición solar al menos 2 semanas antes y después del tratamiento.', 'La zona debe estar limpia y sin bronceador artificial.'],
            default:        ['Llega puntual — llegadas tardías pueden reducir el tiempo de tu cita.', 'Si necesitas cancelar, hazlo con al menos 24h de anticipación.'],
        };
    }

    async loadCategories() {
        if (this.categoriesLoaded) return this.allCategories;

        try {
            const result = await this.api.get('/catalog/categories');
            const categories = Array.isArray(result) ? result : (result.data || []);
            this.allCategories = categories;
            this.categoriesLoaded = true;
            this.store.setState({ categories });
            return categories;
        } catch (error) {
            // Fallback: extract from services if categories API fails
            return [];
        }
    }

    // F-12: Carga los especialistas activos del centro para filtros
    async loadProfessionals() {
        if (this.professionalsLoaded) return this.allProfessionals;

        try {
            const result = await this.api.get('/catalog/professionals');
            const profs = Array.isArray(result) ? result : (result.data || []);
            this.allProfessionals = profs;
            this.professionalsLoaded = true;
            return profs;
        } catch (error) {
            console.warn('No fue posible cargar especialistas para filtros:', error);
            this.allProfessionals = [];
            return [];
        }
    }

    // CRÍTICO-06: Carga las sucursales / sedes activas para reservas dinámicas
    async loadBranches() {
        if (this.branchesLoaded) return this.branches;

        try {
            const result = await this.api.get('/catalog/branches');
            const branches = Array.isArray(result) ? result : (result.data || []);
            if (Array.isArray(branches) && branches.length > 0) {
                this.branches = branches;
                this.selectedBranchId = branches[0].branch_id || 1;
                this.branchesLoaded = true;
            }
            return this.branches;
        } catch (error) {
            console.warn('No fue posible cargar sucursales:', error);
            this.branches = [{ branch_id: 1, name: 'Carolina Mora Estética y SPA' }];
            this.selectedBranchId = 1;
            return this.branches;
        }
    }

    async load() {
        const grid = document.getElementById('servicesGrid');
        if (this.catalogLoaded) return;

        grid.innerHTML = '';
        grid.appendChild(createSpinner());

        try {
            // Cargar categorías, especialistas y sucursales en paralelo
            await Promise.all([
                this.loadCategories(),
                this.loadProfessionals(),
                this.loadBranches()
            ]);

            const firstPage = await this.api.get('/catalog/services?per_page=100&page=1');
            const services = Array.isArray(firstPage) ? firstPage : (firstPage.data || []);
            const totalPages = Math.max(1, Number(firstPage.meta?.total_pages) || 1);
            if (totalPages > 1) {
                const remainingPages = await Promise.all(
                    Array.from({length: totalPages - 1}, (_, index) =>
                        this.api.get(`/catalog/services?per_page=100&page=${index + 2}`)
                    )
                );
                remainingPages.forEach(page => {
                    services.push(...(Array.isArray(page) ? page : (page.data || [])));
                });
            }
            this.store.setState({ services });

            this.renderProfessionalFilters();
            this.renderCategoryFilters();

            if (services.length === 0) {
                grid.innerHTML = '<p class="text-center text-slate-400 dark:text-slate-500 py-8 text-sm">No hay servicios disponibles.</p>';
                return;
            }

            this.render(services);
            this.catalogLoaded = true;
            this.bindCatalogTabs();

            // Skill 8: Precargar portadas WebP de los servicios más populares en Service Worker
            if (navigator.serviceWorker && navigator.serviceWorker.controller && window.InstagramCarousel) {
                const topUrls = services
                    .filter(s => s.cover_media && s.cover_media.media_type === 'IMAGE')
                    .slice(0, 12)
                    .map(s => window.InstagramCarousel.resolveMediaUrl(s.cover_media.url_or_path));
                if (topUrls.length > 0) {
                    navigator.serviceWorker.controller.postMessage({ type: 'PRECACHE_TOP_MEDIA', urls: topUrls });
                }
            }
        } catch (error) {
            grid.innerHTML = '<p class="text-center text-red-400 py-8 text-sm">' + escapeHtml(error.message) + '</p>';
        }
    }

    // F-12: Umbral para cambiar de pills a dropdown con búsqueda
    static PROF_DROPDOWN_THRESHOLD = 6;

    // F-12: Renderiza el filtro de especialistas (pills o dropdown según cantidad)
    renderProfessionalFilters() {
        const container = document.getElementById('professionalFilters');
        if (!container) return;
        container.innerHTML = '';

        // Si hay muchos especialistas, usar dropdown con búsqueda
        if (this.allProfessionals.length > this.constructor.PROF_DROPDOWN_THRESHOLD) {
            // Dropdown necesita contenedor block, no flex
            container.className = 'w-full';
            this.renderProfessionalDropdown(container);
        } else {
            // Pills necesitan flex con scroll horizontal
            container.className = 'flex gap-2 overflow-x-auto pb-1.5 no-scrollbar';
            this.renderProfessionalPills(container);
        }
    }

    // F-12: Renderiza pills horizontales (pocos especialistas)
    renderProfessionalPills(container) {
        // Chip "Todos"
        const isTodosActive = this.currentProfessional === 'todos';
        const todosChip = document.createElement('button');
        todosChip.type = 'button';
        todosChip.className = 'prof-filter-chip flex items-center gap-2 px-3 py-1.5 rounded-full border text-xs font-semibold whitespace-nowrap transition cursor-pointer '
            + (isTodosActive
                ? 'border-primary-500 bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-300 ring-2 ring-primary-500/20'
                : 'border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 text-slate-700 dark:text-slate-300 hover:border-slate-300');
        todosChip.setAttribute('data-prof-id', 'todos');
        todosChip.setAttribute('aria-pressed', String(isTodosActive));
        todosChip.innerHTML = `<span class="w-5 h-5 rounded-full bg-slate-100 dark:bg-white/10 flex items-center justify-center text-[10px]">✨</span> <span>Todos los Especialistas</span>`;
        todosChip.addEventListener('click', () => this.filterByProfessional('todos', 'Todos'));
        container.appendChild(todosChip);

        // Chips por cada especialista activo
        this.allProfessionals.forEach(prof => {
            const profId = prof.professional_profile_id;
            const fullName = `${prof.first_name} ${prof.last_name}`.trim();
            const photo = prof.portfolio_photo_url;
            const isMatch = String(this.currentProfessional) === String(profId);

            const chip = document.createElement('button');
            chip.type = 'button';
            chip.className = 'prof-filter-chip flex items-center gap-2 px-3 py-1.5 rounded-full border text-xs font-semibold whitespace-nowrap transition cursor-pointer '
                + (isMatch
                    ? 'border-primary-500 bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-300 ring-2 ring-primary-500/20'
                    : 'border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 text-slate-700 dark:text-slate-300 hover:border-slate-300');
            chip.setAttribute('data-prof-id', String(profId));
            chip.setAttribute('aria-pressed', String(isMatch));

            const avatarHTML = photo
                ? `<img src="${escapeHtml(photo)}" alt="${escapeHtml(fullName)}" class="w-5 h-5 rounded-full object-cover">`
                : `<span class="w-5 h-5 rounded-full bg-primary-100 dark:bg-primary-900/50 text-primary-700 dark:text-primary-300 flex items-center justify-center text-[10px] font-bold">${escapeHtml(prof.first_name.charAt(0).toUpperCase())}</span>`;

            chip.innerHTML = `${avatarHTML} <span>${escapeHtml(fullName)}</span>`;
            chip.addEventListener('click', () => this.filterByProfessional(profId, fullName));
            container.appendChild(chip);
        });
    }

    // F-12: Renderiza dropdown con búsqueda (muchos especialistas)
    renderProfessionalDropdown(container) {
        const wrapper = document.createElement('div');
        wrapper.className = 'relative w-full max-w-xs';
        wrapper.innerHTML = `
            <button type="button" id="profDropdownBtn" class="w-full flex items-center justify-between gap-2 px-3 py-2 rounded-lg border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 text-sm font-medium text-slate-700 dark:text-slate-300 hover:border-slate-300 focus:outline-none focus:ring-2 focus:ring-primary-500/20" aria-haspopup="listbox" aria-expanded="false">
                <span id="profDropdownLabel" class="truncate flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full bg-slate-100 dark:bg-white/10 flex items-center justify-center text-[10px]">✨</span>
                    <span>Todos los Especialistas</span>
                </span>
                <i class="fas fa-chevron-down text-slate-400 text-xs transition-transform" id="profDropdownIcon"></i>
            </button>
            <div id="profDropdownMenu" class="absolute top-full left-0 right-0 mt-1 bg-white dark:bg-slate-800 border border-slate-200 dark:border-white/10 rounded-lg shadow-lg opacity-0 invisible transform translate-y-1 transition-all duration-150 z-20 max-h-60 overflow-auto" role="listbox" aria-label="Seleccionar especialista">
                <div class="p-2 border-b border-slate-100 dark:border-white/10">
                    <input type="search" id="profSearchInput" placeholder="Buscar especialista..." class="w-full px-3 py-2 text-sm border border-slate-200 dark:border-white/10 rounded-lg bg-slate-50 dark:bg-white/5 text-slate-900 dark:text-white placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary-500/20" autocomplete="off" aria-label="Buscar especialista">
                </div>
                <div id="profDropdownOptions" class="py-1" role="listbox"></div>
            </div>
        `;
        container.appendChild(wrapper);

        const btn = wrapper.querySelector('#profDropdownBtn');
        const menu = wrapper.querySelector('#profDropdownMenu');
        const icon = wrapper.querySelector('#profDropdownIcon');
        const searchInput = wrapper.querySelector('#profSearchInput');
        const optionsContainer = wrapper.querySelector('#profDropdownOptions');
        const label = wrapper.querySelector('#profDropdownLabel');

        // Populate options
        this.populateProfessionalDropdownOptions(optionsContainer);

        // Toggle dropdown
        let isOpen = false;
        const openDropdown = () => {
            isOpen = true;
            menu.classList.remove('opacity-0', 'invisible', 'translate-y-1');
            menu.classList.add('opacity-100', 'visible', 'translate-y-0');
            icon.style.transform = 'rotate(180deg)';
            btn.setAttribute('aria-expanded', 'true');
            searchInput.focus();
        };
        const closeDropdown = () => {
            isOpen = false;
            menu.classList.add('opacity-0', 'invisible', 'translate-y-1');
            menu.classList.remove('opacity-100', 'visible', 'translate-y-0');
            icon.style.transform = 'rotate(0deg)';
            btn.setAttribute('aria-expanded', 'false');
            searchInput.value = '';
            this.populateProfessionalDropdownOptions(optionsContainer); // reset filter
        };

        btn.addEventListener('click', (e) => {
            e.stopPropagation();
            isOpen ? closeDropdown() : openDropdown();
        });

        // Close on outside click
        document.addEventListener('click', (e) => {
            if (isOpen && !wrapper.contains(e.target)) {
                closeDropdown();
            }
        });

        // Search filter
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
            this.populateProfessionalDropdownOptions(optionsContainer, query);
        });

        // Keyboard navigation
        searchInput.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeDropdown();
                btn.focus();
            }
        });

        // Store references for updates
        this._profDropdownRefs = { wrapper, btn, menu, label, optionsContainer, searchInput };
    }

    // F-12: Pobla las opciones del dropdown de especialistas
    populateProfessionalDropdownOptions(container, query = '') {
        container.innerHTML = '';

        // Option "Todos"
        const todosOpt = document.createElement('button');
        todosOpt.type = 'button';
        todosOpt.className = 'prof-dropdown-option w-full flex items-center gap-3 px-3 py-2.5 text-sm font-medium text-left transition '
            + (this.currentProfessional === 'todos'
                ? 'bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-300'
                : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5');
        todosOpt.setAttribute('role', 'option');
        todosOpt.setAttribute('data-prof-id', 'todos');
        todosOpt.setAttribute('aria-selected', this.currentProfessional === 'todos');
        todosOpt.innerHTML = `<span class="w-5 h-5 rounded-full bg-slate-100 dark:bg-white/10 flex items-center justify-center text-[10px]">✨</span> <span>Todos los Especialistas</span>`;
        todosOpt.addEventListener('click', () => {
            this.filterByProfessional('todos', 'Todos');
            this.closeProfessionalDropdown();
        });
        container.appendChild(todosOpt);

        // Filter professionals
        const filtered = this.allProfessionals.filter(prof => {
            const fullName = `${prof.first_name} ${prof.last_name}`.trim().toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
            return fullName.includes(query);
        });

        if (filtered.length === 0 && query) {
            const emptyOpt = document.createElement('div');
            emptyOpt.className = 'px-3 py-2.5 text-sm text-slate-400 dark:text-slate-500 text-center';
            emptyOpt.textContent = 'No se encontraron especialistas';
            container.appendChild(emptyOpt);
        }

        filtered.forEach(prof => {
            const profId = prof.professional_profile_id;
            const fullName = `${prof.first_name} ${prof.last_name}`.trim();
            const photo = prof.portfolio_photo_url;
            const isMatch = String(this.currentProfessional) === String(profId);

            const opt = document.createElement('button');
            opt.type = 'button';
            opt.className = 'prof-dropdown-option w-full flex items-center gap-3 px-3 py-2.5 text-sm font-medium text-left transition '
                + (isMatch
                    ? 'bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-300'
                    : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5');
            opt.setAttribute('role', 'option');
            opt.setAttribute('data-prof-id', String(profId));
            opt.setAttribute('aria-selected', isMatch);

            const avatarHTML = photo
                ? `<img src="${escapeHtml(photo)}" alt="${escapeHtml(fullName)}" class="w-5 h-5 rounded-full object-cover">`
                : `<span class="w-5 h-5 rounded-full bg-primary-100 dark:bg-primary-900/50 text-primary-700 dark:text-primary-300 flex items-center justify-center text-[10px] font-bold">${escapeHtml(prof.first_name.charAt(0).toUpperCase())}</span>`;

            opt.innerHTML = `${avatarHTML} <span class="truncate">${escapeHtml(fullName)}</span>`;
            opt.addEventListener('click', () => {
                this.filterByProfessional(profId, fullName);
                this.closeProfessionalDropdown();
            });
            container.appendChild(opt);
        });
    }

    // F-12: Cierra el dropdown de especialistas
    closeProfessionalDropdown() {
        if (!this._profDropdownRefs) return;
        const { menu, icon, btn, searchInput } = this._profDropdownRefs;
        menu.classList.add('opacity-0', 'invisible', 'translate-y-1');
        menu.classList.remove('opacity-100', 'visible', 'translate-y-0');
        icon.style.transform = 'rotate(0deg)';
        btn.setAttribute('aria-expanded', 'false');
        searchInput.value = '';
    }

    // F-12: Selecciona un especialista y filtra el catálogo
    filterByProfessional(profId, profName) {
        this.currentProfessional = profId;

        // Update the active label (used by both pills and dropdown)
        const activeLabel = document.getElementById('activeProfLabel');
        if (activeLabel) {
            activeLabel.textContent = profName;
        }

        // Update pills UI (if rendered)
        document.querySelectorAll('.prof-filter-chip').forEach(chip => {
            const isMatch = chip.getAttribute('data-prof-id') === String(profId);
            chip.setAttribute('aria-pressed', String(isMatch));
            chip.classList.toggle('border-primary-500', isMatch);
            chip.classList.toggle('bg-primary-50', isMatch);
            chip.classList.toggle('dark:bg-primary-950/40', isMatch);
            chip.classList.toggle('text-primary-700', isMatch);
            chip.classList.toggle('dark:text-primary-300', isMatch);
            chip.classList.toggle('ring-2', isMatch);
            chip.classList.toggle('ring-primary-500/20', isMatch);

            chip.classList.toggle('border-slate-200', !isMatch);
            chip.classList.toggle('dark:border-white/10', !isMatch);
            chip.classList.toggle('bg-white', !isMatch);
            chip.classList.toggle('dark:bg-white/5', !isMatch);
            chip.classList.toggle('text-slate-700', !isMatch);
            chip.classList.toggle('dark:text-slate-300', !isMatch);
        });

        // Update dropdown label (if rendered)
        if (this._profDropdownRefs?.label) {
            const isTodos = profId === 'todos';
            const avatarHTML = isTodos
                ? `<span class="w-5 h-5 rounded-full bg-slate-100 dark:bg-white/10 flex items-center justify-center text-[10px]">✨</span>`
                : (() => {
                    const prof = this.allProfessionals.find(p => String(p.professional_profile_id) === String(profId));
                    if (!prof) return `<span class="w-5 h-5 rounded-full bg-primary-100 dark:bg-primary-900/50 text-primary-700 dark:text-primary-300 flex items-center justify-center text-[10px] font-bold">${escapeHtml(profName.charAt(0).toUpperCase())}</span>`;
                    const photo = prof.portfolio_photo_url;
                    return photo
                        ? `<img src="${escapeHtml(photo)}" alt="${escapeHtml(profName)}" class="w-5 h-5 rounded-full object-cover">`
                        : `<span class="w-5 h-5 rounded-full bg-primary-100 dark:bg-primary-900/50 text-primary-700 dark:text-primary-300 flex items-center justify-center text-[10px] font-bold">${escapeHtml(prof.first_name.charAt(0).toUpperCase())}</span>`;
                })();
            this._profDropdownRefs.label.innerHTML = `${avatarHTML} <span class="truncate">${escapeHtml(profName)}</span>`;
        }

        // Update dropdown options aria-selected (if rendered)
        document.querySelectorAll('.prof-dropdown-option').forEach(opt => {
            const isMatch = opt.getAttribute('data-prof-id') === String(profId);
            opt.setAttribute('aria-selected', isMatch);
            opt.classList.toggle('bg-primary-50', isMatch);
            opt.classList.toggle('dark:bg-primary-950/40', isMatch);
            opt.classList.toggle('text-primary-700', isMatch);
            opt.classList.toggle('dark:text-primary-300', isMatch);
            opt.classList.toggle('text-slate-700', !isMatch);
            opt.classList.toggle('dark:text-slate-300', !isMatch);
            opt.classList.toggle('hover:bg-slate-50', !isMatch);
            opt.classList.toggle('dark:hover:bg-white/5', !isMatch);
        });

        this.applyFilters();
    }

    renderCategoryFilters() {
        const container = document.getElementById('categoryFilters');
        container.innerHTML = '';

        // Short labels for categories with long names
        const SHORT_LABELS = {
            'estetica facial y avanzada': 'Facial',
            'micropigmentacion': 'Micropig.',
            'cejas pestanas y cera': 'Cejas y pestañas',
            'depilacion laser': 'Láser',
        };

        // Normalize for matching: strip accents and commas
        function normalize(str) {
            return str.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/,/g, '').trim();
        }

        // "Todos" button
        const todosBtn = document.createElement('button');
        todosBtn.type = 'button';
        todosBtn.className = 'cat-filter rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 text-sm font-semibold text-slate-700 dark:text-slate-300 text-center'
            + (this.currentCategory === 'todos' ? ' active' : '');
        todosBtn.setAttribute('data-cat', 'todos');
        todosBtn.setAttribute('aria-pressed', String(this.currentCategory === 'todos'));
        todosBtn.textContent = 'Todos los servicios';
        todosBtn.addEventListener('click', () => this.filterByCategory('todos'));
        container.appendChild(todosBtn);

        // Category buttons from API
        this.allCategories.forEach(cat => {
            const catName = normalize(cat.name || '');
            const catLabel = SHORT_LABELS[normalize(cat.name || '')] || SHORT_LABELS[catName] || cat.name || 'Categoría';
            const catIcon = this.CATEGORY_ICONS[catName] || this.CATEGORY_ICONS[normalize(cat.name || '')] || this.CATEGORY_ICONS.default;

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'cat-filter rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 text-sm font-semibold text-slate-700 dark:text-slate-300 text-center'
                + (this.currentCategory === catName ? ' active' : '');
            btn.setAttribute('data-cat', catName);
            btn.setAttribute('aria-pressed', String(this.currentCategory === catName));
            btn.textContent = catIcon + ' ' + catLabel;
            btn.addEventListener('click', () => this.filterByCategory(catName));
            container.appendChild(btn);
        });
    }

    render(services) {
        const grid = document.getElementById('servicesGrid');
        grid.innerHTML = '';

        services.forEach(service => {
            const catRaw = (service.category_name || service.category || service.categoria || '').toLowerCase();
            const cat = catRaw.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/,/g, '').trim();
            const icon = this.SERVICE_ICONS[cat] || this.SERVICE_ICONS[catRaw] || this.SERVICE_ICONS.default;
            const name = service.name || service.nombre || service.service_name || 'Servicio';
            const priceValue = Number(service.base_price ?? service.price ?? service.precio ?? 0);
            const numericPrice = Number.isFinite(priceValue) ? priceValue : 0;
            const price = numericPrice.toFixed(2);
            const id = service.service_id || service.id || 0;
            const durationMinutes = parseInt(service.duration_minutes || service.estimated_duration_minutes || service.duration || 30, 10);

            // F-09: Pre-poblar cache con datos del listado para carga instantánea en el modal de detalle
            if (id && !this.serviceDetailsCache[id]) {
                this.serviceDetailsCache[id] = service;
            }

            const card = document.createElement('article');
            card.className = 'service-card bg-white dark:bg-white/5 rounded-2xl shadow-sm border border-slate-200 dark:border-white/10';
            card.setAttribute('data-cat', cat);
            card.setAttribute('data-service-id', String(id));

            // F-12: Metadatos de especialistas capacitados para filtrado dinámico
            const profs = Array.isArray(service.professionals) ? service.professionals : [];
            const profIds = profs.map(p => p.professional_profile_id);
            const profNames = profs.map(p => p.full_name || `${p.first_name} ${p.last_name}`).join(' ').toLowerCase();
            card.setAttribute('data-profs', JSON.stringify(profIds));
            card.setAttribute('data-prof-names', profNames);
            card.setAttribute('data-desc', (service.description || '').toLowerCase());

            const detailsButton = document.createElement('button');
            detailsButton.type = 'button';
            detailsButton.className = 'service-card__details';
            detailsButton.setAttribute('aria-label', `Ver detalles de ${name}`);
            detailsButton.addEventListener('click', () => {
                this.showServiceDetail(id, name, price, cat, durationMinutes);
            });

            const iconDiv = document.createElement('div');
            iconDiv.className = 'service-card__image';
            iconDiv.setAttribute('aria-hidden', 'true');
            const coverMedia = service.cover_media;
            const thumbPath = coverMedia?.media_type === 'VIDEO'
                ? (coverMedia.thumbnail_path || '')
                : (coverMedia?.url_or_path || '');

            if (thumbPath && window.InstagramCarousel) {
                const image = document.createElement('img');
                image.src = coverMedia.media_type === 'VIDEO'
                    ? window.InstagramCarousel.resolveMediaUrl(thumbPath)
                    : window.InstagramCarousel.resolveMediaImageUrl(coverMedia);
                image.alt = '';
                image.loading = 'lazy';
                image.decoding = 'async';
                image.addEventListener('error', () => {
                    iconDiv.replaceChildren(document.createTextNode(icon));
                }, {once: true});
                iconDiv.appendChild(image);

                if (service.has_video || Number(service.media_count) > 1) {
                    const badge = document.createElement('span');
                    badge.className = 'service-card__image-badge';
                    badge.textContent = service.has_video ? '▶ Video' : `📷 ${service.media_count}`;
                    iconDiv.appendChild(badge);
                }
            } else {
                iconDiv.textContent = icon;
            }

            const infoDiv = document.createElement('div');
            infoDiv.className = 'service-card__info';

            const h3 = document.createElement('h3');
            h3.className = 'service-card__name';
            h3.textContent = name;

            const detailsHint = document.createElement('span');
            detailsHint.className = 'service-card__detail-hint';
            detailsHint.textContent = 'Ver detalles';

            const description = String(service.description || '').trim();
            if (description) {
                const descriptionText = document.createElement('p');
                descriptionText.className = 'service-card__description';
                descriptionText.textContent = description;
                infoDiv.append(h3, detailsHint, descriptionText);
            } else {
                infoDiv.append(h3, detailsHint);
            }

            const metaDiv = document.createElement('div');
            metaDiv.className = 'service-card__meta';

            const priceSpan = document.createElement('span');
            priceSpan.className = 'service-card__price';

            // F-11: Descuento de cliente frecuente
            const loyaltyDiscount = (window.AppClient && window.AppClient.loyaltyManager) ? window.AppClient.loyaltyManager.getDiscountPercentage() : 0;
            if (loyaltyDiscount > 0 && numericPrice > 0) {
                const originalPrice = document.createElement('span');
                originalPrice.className = 'line-through text-slate-400 font-normal mr-1 text-[11px]';
                originalPrice.textContent = formatCatalogPrice(numericPrice);

                const discountedPrice = document.createElement('span');
                discountedPrice.className = 'text-emerald-600 dark:text-emerald-400 font-extrabold';
                discountedPrice.textContent = formatCatalogPrice(Math.round(numericPrice * (1 - loyaltyDiscount / 100)));

                const discountBadge = document.createElement('span');
                discountBadge.className = 'text-[9px] font-extrabold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300';
                discountBadge.textContent = `VIP -${loyaltyDiscount}%`;

                priceSpan.append(originalPrice, discountedPrice, discountBadge);
            } else {
                priceSpan.textContent = formatCatalogPrice(numericPrice);
            }

            const durationBadge = document.createElement('span');
            durationBadge.className = 'service-card__duration';
            durationBadge.title = 'Duración estimada del servicio';
            durationBadge.textContent = `⏱ ${formatDuration(durationMinutes, true)}`;

            metaDiv.appendChild(priceSpan);
            metaDiv.appendChild(durationBadge);

            // F-12: Chip de especialista disponible
            if (profs.length > 0) {
                const profsBadge = document.createElement('span');
                profsBadge.className = 'service-card__professional';
                const firstName = profs[0].first_name || 'Especialista';
                const extra = profs.length > 1 ? ` +${profs.length - 1}` : '';
                profsBadge.textContent = `👤 ${firstName}${extra}`;
                profsBadge.title = 'Especialistas habilitados: ' + profs.map(p => p.full_name || p.first_name).join(', ');
                metaDiv.appendChild(profsBadge);
            }

            infoDiv.appendChild(metaDiv);
            detailsButton.append(iconDiv, infoDiv);

            const reserveBtn = document.createElement('button');
            reserveBtn.type = 'button';
            reserveBtn.className = 'service-card__reserve';
            reserveBtn.textContent = 'Reservar';
            reserveBtn.addEventListener('click', () => {
                this.selectService(id, name, price);
            });

            card.append(detailsButton, reserveBtn);
            grid.appendChild(card);
        });

        this.applyFilters();
    }

    /**
     * F-09: Muestra el modal de detalle completo de un servicio antes de reservar.
     * Implementa:
     *  - Cache en memoria (serviceDetailsCache) para carga instantánea en reaperturas.
     *  - Skeleton Loader inmediato mientras se consulta la API.
     *  - Hero visual con gradiente por categoría, métricas, descripción y consejos.
     *  - Botón "Reservar Cita Ahora" que transiciona fluidamente al modal de agendamiento.
     *
     * @param {number} id             ID del servicio
     * @param {string} name           Nombre del servicio (desde el listado)
     * @param {string|number} price   Precio base (desde el listado)
     * @param {string} cat            Categoría normalizada
     * @param {number} durationMinutes Duración en minutos (desde el listado)
     */
    async showServiceDetail(id, name, price, cat, durationMinutes) {
        const catNorm = (cat || 'default').toLowerCase();
        const icon     = this.SERVICE_ICONS[catNorm] || this.SERVICE_ICONS.default;
        const gradient = this.CATEGORY_GRADIENTS[catNorm] || this.CATEGORY_GRADIENTS.default;
        const tips     = this.CATEGORY_TIPS[catNorm] || this.CATEGORY_TIPS.default;

        // Skeleton Loader inmediato — el modal se abre en 0ms mientras carga la API
        this.modal.open({
            title: escapeHtml(name),
            body: `
                <div class="service-detail-skeleton animate-pulse">
                    <div class="rounded-2xl mb-4 h-36" style="background: ${escapeHtml(gradient)}; opacity: 0.6;"></div>
                    <div class="h-4 bg-slate-200 dark:bg-white/10 rounded mb-2 w-3/4"></div>
                    <div class="h-4 bg-slate-200 dark:bg-white/10 rounded mb-2 w-full"></div>
                    <div class="h-4 bg-slate-200 dark:bg-white/10 rounded mb-2 w-5/6"></div>
                    <div class="h-4 bg-slate-200 dark:bg-white/10 rounded mb-2 w-2/3"></div>
                    <p class="text-xs text-slate-400 text-center mt-4">Cargando detalle del servicio…</p>
                </div>
            `,
            buttons: [],
            closeOnOverlay: true,
        });

        try {
            // F-09: Cache en memoria — siempre consultar detalle completo si aún no trae galería media[]
            let serviceData = this.serviceDetailsCache[id];
            if (!serviceData || !Array.isArray(serviceData.media)) {
                const result  = await this.api.get('/catalog/services/' + id);
                serviceData   = result.data || result;
                this.serviceDetailsCache[id] = serviceData;
            }

            const descRaw        = serviceData.description || '';
            const descText       = descRaw.trim() || `Servicio profesional de ${name} en nuestra estética. Agenda tu cita y déjate cuidar por nuestras especialistas.`;
            const cleanupMin     = parseInt(serviceData.cleanup_margin_minutes || 0, 10);
            const durationReal   = parseInt(serviceData.duration_minutes || durationMinutes || 30, 10);
            const categoryLabel  = serviceData.category_name || cat || 'General';
            const priceAmount    = Number(serviceData.base_price ?? price) || 0;
            const priceReal      = formatCatalogPrice(priceAmount);

            const cleanupHTML = cleanupMin > 0
                ? `<div class="flex items-center gap-2 bg-amber-50 dark:bg-amber-900/20 border border-amber-100 dark:border-amber-800/30 rounded-xl px-3 py-2">
                     <span class="text-base">🧹</span>
                     <div>
                       <p class="text-[10px] font-semibold text-amber-700 dark:text-amber-400 uppercase tracking-wider">Preparación cabina</p>
                       <p class="text-sm font-bold text-amber-800 dark:text-amber-300">${escapeHtml(formatDuration(cleanupMin))}</p>
                     </div>
                   </div>`
                : '';

            const tipsHTML = tips.map(tip =>
                `<li class="flex items-start gap-2 text-xs text-slate-600 dark:text-slate-400">
                   <span class="text-brand-cyan mt-0.5 flex-shrink-0">✓</span>
                   <span>${escapeHtml(tip)}</span>
                 </li>`
            ).join('');

            const mediaItems = Array.isArray(serviceData.media) ? serviceData.media : [];
            const recProducts = Array.isArray(serviceData.recommended_products) ? serviceData.recommended_products : [];
            const heroHtml = (mediaItems.length > 0 && window.InstagramCarousel)
                ? `<div id="serviceDetailCarousel" class="service-detail-gallery">${window.InstagramCarousel.renderHtml(mediaItems, name)}</div>`
                : `<div class="service-detail-placeholder rounded-2xl mb-4 overflow-hidden relative" style="background: ${escapeHtml(gradient)};">
                    <div class="absolute inset-0 flex flex-col items-center justify-center p-4 text-center">
                        <span class="text-5xl mb-2 drop-shadow-sm">${icon}</span>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-white/20 backdrop-blur-sm rounded-full text-white text-xs font-semibold">
                            🏷️ ${escapeHtml(categoryLabel)}
                        </span>
                    </div>
                </div>`;

            const momentLabels = { BEFORE: 'Antes del servicio', AFTER: 'Post-cuidado', BOTH: 'Antes y Después' };
            const recHtml = recProducts.length > 0
                ? `<div class="mt-4 pt-3 border-t border-slate-200 dark:border-white/10">
                        <h4 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2.5">🧴 Productos Recomendados</h4>
                        <div class="flex gap-2.5 overflow-x-auto pb-1">
                            ${recProducts.map(rp => {
                                const rpImg = rp.cover_media && window.InstagramCarousel
                                    ? window.InstagramCarousel.resolveMediaUrl(rp.cover_media.thumbnail_path || rp.cover_media.url_or_path)
                                    : '';
                                return `
                                    <button type="button" class="rec-prod-card flex-shrink-0 w-36 text-left bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl p-2 hover:border-brand-cyan transition" data-rec-product-id="${rp.product_id}">
                                        ${rpImg ? `<img src="${escapeHtml(rpImg)}" alt="${escapeHtml(rp.name)}" class="w-full h-20 object-cover rounded-lg mb-1.5">` : `<div class="w-full h-20 rounded-lg bg-slate-100 dark:bg-white/10 flex items-center justify-center text-2xl mb-1.5">🧴</div>`}
                                        <p class="text-[11px] font-bold text-slate-800 dark:text-white truncate">${escapeHtml(rp.name)}</p>
                                        <p class="text-[10px] text-brand-cyan font-semibold">${escapeHtml(momentLabels[rp.usage_moment] || 'Recomendado')}</p>
                                        <p class="text-[11px] font-extrabold text-brand-gold">$${Number(rp.unit_price || 0).toLocaleString('es-CO')}</p>
                                    </button>
                                `;
                            }).join('')}
                        </div>
                   </div>`
                : '';

            // Actualiza el body del modal con el detalle enriquecido
            this.modal.setBody(`
                ${heroHtml}

                <!-- Precio + Duración destacados (F-11) -->
                <div class="service-detail-summary mb-4 px-1">
                    <div>
                        <p class="text-[10px] text-slate-400 uppercase tracking-wider font-semibold">Precio</p>
                        ${(() => {
                            const loyaltyDiscount = (window.AppClient && window.AppClient.loyaltyManager) ? window.AppClient.loyaltyManager.getDiscountPercentage() : 0;
                            if (loyaltyDiscount > 0 && priceAmount > 0) {
                                const finalPrice = formatCatalogPrice(Math.round(priceAmount * (1 - loyaltyDiscount / 100)));
                                return `
                                    <div class="flex items-baseline gap-1.5 flex-wrap">
                                        <span class="text-xs text-slate-400 line-through">${escapeHtml(priceReal)}</span>
                                        <span class="text-xl font-extrabold text-emerald-500 leading-tight">${escapeHtml(finalPrice)}</span>
                                        <span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">VIP -${loyaltyDiscount}%</span>
                                    </div>
                                `;
                            }
                            return `<p class="text-xl font-extrabold text-brand-gold leading-tight">${escapeHtml(priceReal)}</p>`;
                        })()}
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] text-slate-400 uppercase tracking-wider font-semibold">Duración estimada</p>
                        <p class="text-xl font-extrabold text-brand-cyan leading-tight">⏱️ ${escapeHtml(formatDuration(durationReal))}</p>
                    </div>
                </div>

                <!-- Métricas adicionales -->
                <div class="grid grid-cols-${cleanupMin > 0 ? '2' : '1'} gap-2 mb-4">
                    <div class="flex items-center gap-2 bg-cyan-50 dark:bg-cyan-900/20 border border-cyan-100 dark:border-cyan-800/30 rounded-xl px-3 py-2">
                        <span class="text-base">⏱️</span>
                        <div>
                            <p class="text-[10px] font-semibold text-cyan-700 dark:text-cyan-400 uppercase tracking-wider">Tiempo en silla</p>
                            <p class="text-sm font-bold text-cyan-800 dark:text-cyan-300">${escapeHtml(formatDuration(durationReal))}</p>
                        </div>
                    </div>
                    ${cleanupHTML}
                </div>

                <!-- Descripción completa -->
                <div class="mb-4">
                    <h4 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2">📋 Descripción</h4>
                    <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed">${escapeHtml(descText)}</p>
                </div>

                <!-- Consejos previos al servicio -->
                <div class="bg-slate-50 dark:bg-white/5 border border-slate-100 dark:border-white/10 rounded-2xl p-3 mb-2">
                    <h4 class="text-xs font-bold text-slate-500 dark:text-slate-400 uppercase tracking-widest mb-2.5">💡 Antes de tu cita</h4>
                    <ul class="space-y-1.5">${tipsHTML}</ul>
                </div>
                ${recHtml}
            `);

            if (mediaItems.length > 0 && window.InstagramCarousel) {
                window.InstagramCarousel.bind(
                    document.getElementById('serviceDetailCarousel'),
                    mediaItems,
                    name,
                    { enableLightbox: false }
                );
            }
            document.querySelectorAll('.rec-prod-card[data-rec-product-id]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    this.showProductDetail(Number(btn.getAttribute('data-rec-product-id')));
                });
            });

            // Botones de acción en el footer
            this.modal.setButtons([
                {
                    label: '← Volver al Catálogo',
                    class: 'px-4 py-2.5 bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-300 font-semibold text-sm rounded-xl hover:bg-slate-200 dark:hover:bg-white/20 transition',
                    onClick: () => { /* modal.close() se llama automaticamente */ },
                    close: true,
                },
                {
                    label: '📅 Reservar Cita Ahora',
                    class: 'px-4 py-2.5 bg-brand-cyan text-white font-bold text-sm rounded-xl hover:bg-brand-cyanHover transition shadow-sm',
                    onClick: () => {
                        this.modal.close();
                        this.selectService(id, name, parseFloat(price).toFixed(2));
                    },
                    close: false,
                },
            ]);

        } catch (err) {
            // Error de red o 404 — mostrar mensaje amigable sin romper el modal
            this.modal.setBody(`
                <div class="py-6 text-center">
                    <p class="text-4xl mb-3">😔</p>
                    <p class="font-semibold text-slate-700 dark:text-slate-300 mb-1">No se pudo cargar el detalle</p>
                    <p class="text-sm text-slate-500 dark:text-slate-400">Verifica tu conexión e inténtalo de nuevo.</p>
                </div>
            `);
            this.modal.setButtons([
                {
                    label: 'Cerrar',
                    class: 'px-4 py-2 bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-300 font-semibold text-sm rounded-xl hover:bg-slate-200 transition',
                    close: true,
                },
                {
                    label: 'Reservar de todas formas',
                    class: 'px-4 py-2 bg-brand-cyan text-white font-bold text-sm rounded-xl hover:bg-brand-cyanHover transition',
                    onClick: () => {
                        this.modal.close();
                        this.selectService(id, name, parseFloat(price).toFixed(2));
                    },
                    close: false,
                },
            ]);
        }
    }

    filterByCategory(cat) {
        this.currentCategory = cat;
        document.querySelectorAll('.cat-filter').forEach(btn => {
            const isActive = btn.getAttribute('data-cat') === cat;
            btn.classList.toggle('active', isActive);
            btn.setAttribute('aria-pressed', String(isActive));
        });
        this.applyFilters();
    }

    filterBySearch() {
        this.applyFilters();
    }

    applyFilters() {
        const searchInput = document.getElementById('searchService');
        const search = searchInput ? searchInput.value.toLowerCase().trim() : '';
        const cards = document.querySelectorAll('#servicesGrid .service-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const cardCat = card.getAttribute('data-cat') || '';
            const title = (card.querySelector('h3')?.textContent || '').toLowerCase();
            const profNames = card.getAttribute('data-prof-names') || '';
            const desc = card.getAttribute('data-desc') || '';
            const rawProfs = card.getAttribute('data-profs');
            const profIds = rawProfs ? JSON.parse(rawProfs) : [];

            const matchCat = this.currentCategory === 'todos' || cardCat === this.currentCategory;
            const matchProf = this.currentProfessional === 'todos' || profIds.includes(parseInt(this.currentProfessional, 10));
            const matchSearch = !search || title.includes(search) || profNames.includes(search) || desc.includes(search);

            const isVisible = matchCat && matchProf && matchSearch;
            card.style.display = isVisible ? 'grid' : 'none';
            if (isVisible) visibleCount++;
        });

        const countLabel = document.getElementById('serviceResultCount');
        if (countLabel) {
            countLabel.textContent = `${visibleCount} ${visibleCount === 1 ? 'servicio disponible' : 'servicios disponibles'}`;
        }

        // Feedback cuando no hay servicios con los filtros aplicados
        const grid = document.getElementById('servicesGrid');
        if (grid) {
            let noResultsMsg = document.getElementById('catalogNoResults');
            if (visibleCount === 0 && cards.length > 0) {
                if (!noResultsMsg) {
                    noResultsMsg = document.createElement('div');
                    noResultsMsg.id = 'catalogNoResults';
                    noResultsMsg.className = 'p-6 bg-slate-50 dark:bg-white/5 rounded-2xl border border-slate-200 dark:border-white/10 text-center text-sm text-slate-500 dark:text-slate-400';
                    noResultsMsg.innerHTML = '<span class="text-2xl block mb-2">🔍</span>No se encontraron servicios que coincidan con los filtros seleccionados.';
                    grid.appendChild(noResultsMsg);
                }
                noResultsMsg.style.display = 'block';
            } else if (noResultsMsg) {
                noResultsMsg.style.display = 'none';
            }
        }
    }

    async selectService(id, name, price) {
        sessionStorage.setItem('servicio_seleccionado_id', String(id));
        sessionStorage.setItem('servicio_seleccionado_nombre', name);
        sessionStorage.setItem('servicio_seleccionado_precio', String(price));

        const service = (this.store.getState().services || []).find(s => (s.id || s.service_id) === id);
        const duration = (service && service.duration_minutes) ? parseInt(service.duration_minutes, 10) : 30;
        this.currentServiceDuration = duration;

        const today = new Date();
        const minDate = today.toISOString().split('T')[0];
        const defaultDate = this.getNextWorkingDate(today);
        const maxDate = new Date(today.getTime() + 30 * 24 * 60 * 60 * 1000).toISOString().split('T')[0];

        // Fetch professionals for this service
        let professionals = [];
        let professionalsError = false;
        try {
            const result = await this.api.get('/catalog/services/' + id + '/professionals');
            const data = result.data || result;
            professionals = Array.isArray(data) ? data : (data.professionals || []);
        } catch (e) {
            professionalsError = true;
        }

        const hasProfessionals = professionals.length > 0;

        // Build professionals selector HTML
        let professionalsHTML = '';
        if (hasProfessionals) {
            professionalsHTML = `
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Profesional</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" id="bookingProfessionals">
                        ${professionals.map(prof => `
                            <button type="button" class="professional-btn px-3 py-2 border border-slate-200 dark:border-white/10 rounded-xl text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-brand-cyanLight hover:text-brand-cyan hover:border-brand-cyan transition text-left flex items-center gap-2"
                                data-prof-id="${prof.professional_profile_id}" onclick="AppClient.catalogView.selectProfessional(${prof.professional_profile_id}, '${escapeHtml(prof.display_name)}')">
                                <i class="fas fa-user-md text-brand-cyan"></i>
                                <span class="truncate">${escapeHtml(prof.display_name)}</span>
                            </button>
                        `).join('')}
                    </div>
                </div>
            `;
        } else if (professionalsError) {
            professionalsHTML = `
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Profesional</label>
                    <div class="p-3 bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800/30 rounded-xl text-center">
                        <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">
                            <i class="fas fa-exclamation-triangle mr-1"></i> No se pudo cargar la lista de profesionales
                        </p>
                        <p class="text-[11px] text-rose-600 dark:text-rose-400 mt-1">
                            Ocurrió un error de conexión al consultar el personal. Por favor intenta de nuevo más tarde.
                        </p>
                    </div>
                </div>
            `;
        } else {
            professionalsHTML = `
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Profesional</label>
                    <div class="p-3.5 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/30 rounded-xl text-center">
                        <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">
                            <i class="fas fa-user-clock mr-1"></i> Sin especialistas asignados actualmente
                        </p>
                        <p class="text-[11px] text-amber-700 dark:text-amber-400 mt-1">
                            No hay profesionales asignados para este servicio en este momento.
                        </p>
                        <a href="https://wa.me/573001234567?text=${encodeURIComponent('Hola, quisiera consultar disponibilidad para el servicio: ' + name)}" target="_blank"
                           class="inline-flex items-center gap-1.5 mt-2 px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg transition shadow-sm">
                            <i class="fab fa-whatsapp"></i> Consultar por WhatsApp
                        </a>
                    </div>
                </div>
            `;
        }

        const dateSectionHTML = hasProfessionals ? `
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Fecha (Lunes a Sábado)</label>
                <input type="date" id="bookingDate" min="${minDate}" max="${maxDate}" value="${defaultDate}"
                    class="app-input w-full px-4 py-3 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 font-medium">
            </div>
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Horarios Disponibles</label>
                    <span id="bookingDurationBadge" class="inline-flex items-center gap-1 text-[11px] font-semibold text-brand-cyan bg-brand-cyanLight/40 dark:bg-brand-cyan/20 px-2.5 py-0.5 rounded-full">
                        <i class="far fa-clock text-[10px]"></i> Duración: ${escapeHtml(formatDuration(duration))}
                    </span>
                </div>
                <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 max-h-48 overflow-y-auto p-1" id="bookingTimeSlots">
                    <div class="col-span-3 sm:col-span-4 text-center py-4 text-xs text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-white/5 rounded-xl border border-slate-200 dark:border-white/10">
                        <i class="fas fa-hand-pointer mr-1.5 text-brand-cyan"></i> Selecciona un profesional para consultar horarios disponibles
                    </div>
                </div>
                <!-- Resumen interactivo de confirmación de horario y duración (MEDIO-07) -->
                <div id="bookingSelectedTimeSummary" class="hidden mt-3 p-3 bg-brand-cyanLight/25 dark:bg-brand-cyan/15 border border-brand-cyan/30 rounded-xl text-xs"></div>
            </div>
        ` : `
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Fecha</label>
                <input type="date" id="bookingDate" disabled value="${defaultDate}"
                    class="app-input w-full px-4 py-3 bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-400 font-medium cursor-not-allowed opacity-60">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Horarios Disponibles</label>
                <div class="p-4 text-center text-xs text-slate-400 bg-slate-50 dark:bg-white/5 rounded-xl border border-dashed border-slate-200 dark:border-white/10">
                    <i class="fas fa-ban mr-1.5 text-slate-400"></i> No es posible consultar horarios sin un especialista asignado
                </div>
            </div>
        `;

        // CRÍTICO-06: Sección de Sucursal / Sede dinámica
        const branches = this.branches && this.branches.length > 0 ? this.branches : [{ branch_id: 1, name: 'Carolina Mora Estética y SPA' }];
        const branchSectionHTML = branches.length > 1 ? `
            <div>
                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Sede / Sucursal</label>
                <select id="bookingBranchSelect" class="app-input w-full px-4 py-2.5 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 text-sm font-medium">
                    ${branches.map(b => `<option value="${b.branch_id}" ${b.branch_id === this.selectedBranchId ? 'selected' : ''}>${escapeHtml(b.name || 'Sede ' + b.branch_id)}</option>`).join('')}
                </select>
            </div>
        ` : `
            <div class="flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                <i class="fas fa-map-marker-alt text-brand-cyan"></i>
                <span>Sede: <strong class="text-slate-700 dark:text-slate-200">${escapeHtml(branches[0]?.name || 'Carolina Mora Estética y SPA')}</strong></span>
            </div>
        `;

        const bodyHTML = `
            <div class="space-y-4">
                <div class="flex items-center gap-3 p-3 bg-brand-cyanLight dark:bg-brand-cyanLight/10 rounded-xl border border-brand-cyan/20">
                    <span class="text-2xl">${this.SERVICE_ICONS[(service?.category || '').toLowerCase()] || '✨'}</span>
                    <div class="flex-1 min-w-0">
                        <strong class="text-slate-900 dark:text-white block truncate">${escapeHtml(name)}</strong>
                        <div class="flex items-center gap-2 mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            ${(() => {
                                const loyaltyDiscount = (window.AppClient && window.AppClient.loyaltyManager) ? window.AppClient.loyaltyManager.getDiscountPercentage() : 0;
                                if (loyaltyDiscount > 0) {
                                    const numP = parseFloat(String(price).replace(/[^0-9.]/g, '')) || 0;
                                    const finalP = Math.round(numP * (1 - loyaltyDiscount / 100));
                                    return `<span class="line-through text-slate-400 font-normal text-[11px] mr-1">$${escapeHtml(String(price))}</span><span class="font-extrabold text-emerald-600 dark:text-emerald-400">$${finalP.toLocaleString('es-CO')}</span> <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold bg-emerald-100 text-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300">VIP -${loyaltyDiscount}%</span>`;
                                }
                                return `<span class="font-bold text-slate-700 dark:text-slate-200">$${escapeHtml(String(price))}</span>`;
                            })()}
                            <span>•</span>
                            <span class="inline-flex items-center gap-1 text-brand-cyan font-semibold">
                                <i class="far fa-clock"></i> ${escapeHtml(formatDuration(duration))}
                            </span>
                        </div>
                    </div>
                </div>
                ${branchSectionHTML}
                ${professionalsHTML}
                ${dateSectionHTML}
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Notas (opcional)</label>
                    <textarea id="bookingNotes" rows="2" placeholder="Observaciones especiales, alergias o preferencias..."
                        class="app-input w-full px-4 py-3 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 resize-none"></textarea>
                </div>
            </div>
        `;

        this.selectedBookingTime = null;
        this.selectedProfessionalId = null;

        const modalButtons = [
            { label: 'Cancelar', class: 'px-4 py-2 border-2 border-slate-300 dark:border-white/20 text-slate-600 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-slate-100 dark:hover:bg-white/10 transition' }
        ];

        if (hasProfessionals) {
            modalButtons.push({
                id: 'btnConfirmBooking',
                label: '<i class="fas fa-user-clock mr-1.5"></i>Selecciona un Profesional',
                class: 'px-4 py-2 bg-slate-300 dark:bg-white/10 text-slate-500 dark:text-slate-400 font-semibold text-sm rounded-xl cursor-not-allowed opacity-50 transition shadow-none',
                disabled: true,
                onClick: () => this.confirmBooking(id, name, price),
                close: false
            });
        } else {
            modalButtons.push({
                id: 'btnConfirmBooking',
                label: '<i class="fas fa-ban mr-1.5"></i>Sin Especialistas Disponibles',
                class: 'px-4 py-2 bg-slate-200 dark:bg-white/10 text-slate-400 font-semibold text-sm rounded-xl cursor-not-allowed opacity-40 transition shadow-none',
                disabled: true,
                close: false
            });
        }

        this.modal.open({
            title: 'Reservar: ' + escapeHtml(name),
            body: bodyHTML,
            buttons: modalButtons
        });

        // Configurar listener para selección de sucursal (CRÍTICO-06)
        const branchSelect = document.getElementById('bookingBranchSelect');
        if (branchSelect) {
            branchSelect.addEventListener('change', () => {
                this.selectedBranchId = parseInt(branchSelect.value, 10) || 1;
                if (this.selectedProfessionalId) {
                    const dateInput = document.getElementById('bookingDate');
                    this.loadAvailableSlots(this.selectedProfessionalId, dateInput ? dateInput.value : '', this.currentServiceDuration);
                }
            });
        }

        // Configurar listener reactivo para cambio de fecha
        const dateInput = document.getElementById('bookingDate');
        if (dateInput) {
            dateInput.addEventListener('change', () => {
                if (this.selectedProfessionalId) {
                    this.loadAvailableSlots(this.selectedProfessionalId, dateInput.value, this.currentServiceDuration);
                }
            });
        }

        // F-12: Si el usuario estaba filtrando por un especialista específico, preseleccionarlo automáticamente
        if (this.currentProfessional !== 'todos') {
            const targetProfId = parseInt(this.currentProfessional, 10);
            const matchedProf = professionals.find(p => p.professional_profile_id === targetProfId);
            if (matchedProf) {
                this.selectProfessional(matchedProf.professional_profile_id, matchedProf.display_name || `${matchedProf.first_name} ${matchedProf.last_name}`);
            } else if (professionals.length === 1) {
                this.selectProfessional(professionals[0].professional_profile_id, professionals[0].display_name || `${professionals[0].first_name} ${professionals[0].last_name}`);
            }
        } else if (professionals.length === 1) {
            this.selectProfessional(professionals[0].professional_profile_id, professionals[0].display_name || `${professionals[0].first_name} ${professionals[0].last_name}`);
        }
    }

    selectProfessional(profId, profName) {
        // F-01: Al cambiar de profesional, limpiar la hora seleccionada previamente
        // para evitar que el botón Confirmar quede activo con un slot de otro profesional
        this.selectedProfessionalId = profId;
        this.selectedBookingTime = null;

        // Limpiar visualmente el resumen de horario previo
        const summaryBox = document.getElementById('bookingSelectedTimeSummary');
        if (summaryBox) {
            summaryBox.classList.add('hidden');
            summaryBox.innerHTML = '';
        }

        document.querySelectorAll('.professional-btn').forEach(btn => {
            const isActive = parseInt(btn.getAttribute('data-prof-id'), 10) === profId;
            btn.classList.toggle('bg-brand-cyan', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('border-brand-cyan', isActive);
            btn.classList.toggle('bg-brand-cyanLight', false);
            if (!isActive) {
                btn.classList.remove('bg-brand-cyan', 'text-white', 'border-brand-cyan');
            }
        });

        // Actualizar estado del botón antes de cargar slots (quedará "Selecciona un Horario")
        this.updateBookingButtonState();

        const dateInput = document.getElementById('bookingDate');
        const selectedDate = dateInput ? dateInput.value : '';
        this.loadAvailableSlots(profId, selectedDate, this.currentServiceDuration);
    }

    /**
     * Actualiza reactivamente el estado y mensaje del botón Confirmar Cita (MEDIO-06).
     */
    updateBookingButtonState() {
        const btn = document.getElementById('btnConfirmBooking');
        if (!btn) return;

        if (!this.selectedProfessionalId) {
            btn.disabled = true;
            btn.className = 'px-4 py-2 bg-slate-300 dark:bg-white/10 text-slate-500 dark:text-slate-400 font-semibold text-sm rounded-xl cursor-not-allowed opacity-50 transition shadow-none';
            btn.innerHTML = '<i class="fas fa-user-clock mr-1.5"></i>Selecciona un Profesional';
            btn.setAttribute('aria-disabled', 'true');
            return;
        }

        if (!this.selectedBookingTime) {
            btn.disabled = true;
            btn.className = 'px-4 py-2 bg-slate-300 dark:bg-white/10 text-slate-500 dark:text-slate-400 font-semibold text-sm rounded-xl cursor-not-allowed opacity-50 transition shadow-none';
            btn.innerHTML = '<i class="fas fa-clock mr-1.5"></i>Selecciona un Horario';
            btn.setAttribute('aria-disabled', 'true');
            const summaryBox = document.getElementById('bookingSelectedTimeSummary');
            if (summaryBox) {
                summaryBox.classList.add('hidden');
                summaryBox.innerHTML = '';
            }
            return;
        }

        btn.disabled = false;
        btn.className = 'px-4 py-2 bg-brand-cyan text-white font-semibold text-sm rounded-xl hover:bg-brand-cyanHover transition shadow-sm cursor-pointer';
        btn.innerHTML = '<i class="fas fa-check mr-1.5"></i>Confirmar Cita';
        btn.removeAttribute('aria-disabled');
    }

    /**
     * Verifica si una fecha en formato YYYY-MM-DD corresponde a domingo (0).
     */
    isSunday(dateStr) {
        if (!dateStr) return false;
        const parts = dateStr.split('-');
        if (parts.length !== 3) return false;
        const d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
        return d.getDay() === 0;
    }

    /**
     * Obtiene la fecha hábil más cercana a partir de una fecha base (avanza si es domingo).
     */
    getNextWorkingDate(baseDate) {
        const d = new Date(baseDate || new Date());
        while (d.getDay() === 0) {
            d.setDate(d.getDate() + 1);
        }
        const y = d.getFullYear();
        const m = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        return `${y}-${m}-${day}`;
    }

    async loadAvailableSlots(profId, date, duration) {
        const container = document.getElementById('bookingTimeSlots');
        if (!container) return;

        if (!profId) {
            container.innerHTML = `
                <div class="col-span-3 sm:col-span-4 text-center py-4 text-xs text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-white/5 rounded-xl border border-slate-200 dark:border-white/10">
                    <i class="fas fa-hand-pointer mr-1.5 text-brand-cyan"></i> Selecciona un profesional para consultar horarios disponibles
                </div>
            `;
            return;
        }

        if (!date) {
            container.innerHTML = `
                <div class="col-span-3 sm:col-span-4 text-center py-4 text-xs text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-white/5 rounded-xl border border-slate-200 dark:border-white/10">
                    <i class="fas fa-calendar-alt mr-1.5 text-brand-cyan"></i> Selecciona una fecha para ver los horarios
                </div>
            `;
            return;
        }

        // Validación inmediata en cliente: La estética no atiende los domingos
        if (this.isSunday(date)) {
            container.innerHTML = `
                <div class="col-span-3 sm:col-span-4 p-3.5 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/30 rounded-xl text-center">
                    <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">
                        <i class="fas fa-calendar-times mr-1"></i> La estética permanece cerrada los domingos
                    </p>
                    <p class="text-[11px] text-amber-700 dark:text-amber-400 mt-1">
                        Nuestro horario de atención es de Lunes a Sábado de 08:00 a 18:00. Por favor selecciona otra fecha.
                    </p>
                </div>
            `;
            this.selectedBookingTime = null;
            this.updateBookingButtonState();
            return;
        }

        container.innerHTML = `
            <div class="col-span-3 sm:col-span-4 flex items-center justify-center gap-2 py-4 text-xs text-slate-500 dark:text-slate-400">
                <i class="fas fa-spinner fa-spin text-brand-cyan"></i> Consultando disponibilidad en tiempo real...
            </div>
        `;

        try {
            const branchId = this.selectedBranchId || 1;
            const endpoint = `/catalog/professionals/${profId}/schedules?date=${encodeURIComponent(date)}&duration=${duration || 30}&branch_id=${branchId}`;
            const response = await this.api.get(endpoint);
            const dataObj = response.data || response;

            // Verificar si el backend indica que el día no es laborable (ej: día festivo oficial de Colombia)
            if (dataObj && dataObj.is_working_day === false) {
                const closureReason = dataObj.closure_reason || response.message || 'La estética no presta atención en esta fecha.';
                container.innerHTML = `
                    <div class="col-span-3 sm:col-span-4 p-3.5 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/30 rounded-xl text-center">
                        <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">
                            <i class="fas fa-calendar-day mr-1"></i> ${escapeHtml(closureReason)}
                        </p>
                        <p class="text-[11px] text-amber-700 dark:text-amber-400 mt-1">
                            Atendemos de Lunes a Sábado de 08:00 a 18:00 (excepto días festivos). Por favor selecciona un día hábil.
                        </p>
                    </div>
                `;
                this.selectedBookingTime = null;
                this.updateBookingButtonState();
                return;
            }

            const slots = (dataObj && Array.isArray(dataObj.slots))
                ? dataObj.slots
                : ((Array.isArray(response.slots)) ? response.slots : []);

            if (slots.length === 0) {
                container.innerHTML = `
                    <div class="col-span-3 sm:col-span-4 p-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/30 rounded-xl text-center">
                        <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">
                            <i class="fas fa-clock mr-1"></i> Sin disponibilidad para esta fecha
                        </p>
                        <p class="text-[11px] text-amber-700 dark:text-amber-400 mt-1">
                            El profesional no tiene turnos libres en este día. Por favor elige otra fecha u otro especialista.
                        </p>
                    </div>
                `;
                this.selectedBookingTime = null;
                this.updateBookingButtonState();
                return;
            }

            container.innerHTML = slots.map(slot => `
                <button type="button" class="time-slot-btn px-3 py-2 border border-slate-200 dark:border-white/10 rounded-lg text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-brand-cyanLight hover:text-brand-cyan hover:border-brand-cyan transition"
                    data-time="${slot}" onclick="AppClient.catalogView.selectTimeSlot('${slot}')">
                    ${slot}
                </button>
            `).join('');

            // Si ya se había seleccionado una hora y sigue estando disponible, mantenerla seleccionada
            if (this.selectedBookingTime && slots.includes(this.selectedBookingTime)) {
                this.selectTimeSlot(this.selectedBookingTime);
            } else {
                this.selectedBookingTime = null;
                this.updateBookingButtonState();
            }
        } catch (error) {
            container.innerHTML = `
                <div class="col-span-3 sm:col-span-4 p-3 bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800/30 rounded-xl text-center">
                    <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">
                        <i class="fas fa-exclamation-triangle mr-1"></i> No se pudo cargar los horarios
                    </p>
                    <p class="text-[11px] text-rose-600 dark:text-rose-400 mt-1">${escapeHtml(error.message)}</p>
                </div>
            `;
            this.selectedBookingTime = null;
            this.updateBookingButtonState();
        }
    }

    selectTimeSlot(time) {
        this.selectedBookingTime = time;
        document.querySelectorAll('.time-slot-btn').forEach(btn => {
            const isActive = btn.getAttribute('data-time') === time;
            btn.classList.toggle('bg-brand-cyan', isActive);
            btn.classList.toggle('text-white', isActive);
            btn.classList.toggle('border-brand-cyan', isActive);
            btn.classList.toggle('bg-brand-cyanLight', !isActive);
        });

        // MEDIO-07: Resumen reactivo de duración y confirmación de franja horaria de inicio y fin
        const summaryBox = document.getElementById('bookingSelectedTimeSummary');
        if (summaryBox) {
            const duration = this.currentServiceDuration || 30;
            const endTime = calculateEndTime(time, duration);
            const time12 = formatTime12h(time);
            const endTime12 = formatTime12h(endTime);
            const durationText = formatDuration(duration);

            summaryBox.classList.remove('hidden');
            summaryBox.innerHTML = `
                <div class="flex items-start gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-brand-cyan text-white flex items-center justify-center text-xs flex-shrink-0 mt-0.5 shadow-sm">
                        <i class="far fa-clock"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-[10px] uppercase font-bold tracking-wider text-slate-500 dark:text-slate-400">
                            Horario y Duración Confirmados
                        </p>
                        <p class="font-bold text-slate-800 dark:text-white text-xs mt-0.5">
                            ${escapeHtml(time12)} a ${escapeHtml(endTime12)} <span class="font-normal text-slate-500 dark:text-slate-400">(${escapeHtml(time)} - ${escapeHtml(endTime)})</span>
                        </p>
                        <p class="text-[11px] text-brand-cyan font-semibold mt-0.5">
                            ⏱️ Duración estimada del servicio: ${escapeHtml(durationText)}
                        </p>
                    </div>
                </div>
            `;
        }

        this.updateBookingButtonState();
    }

    async confirmBooking(serviceId, name, price) {
        const dateInput = document.getElementById('bookingDate');
        const notesInput = document.getElementById('bookingNotes');

        if (!this.selectedProfessionalId) {
            this.alerts.warning('Por favor selecciona un profesional asignado para tu cita.');
            this.updateBookingButtonState();
            return;
        }

        if (!dateInput || !dateInput.value) {
            this.alerts.warning('Por favor selecciona una fecha.');
            return;
        }

        if (this.isSunday(dateInput.value)) {
            this.alerts.warning('La estética permanece cerrada los domingos. Por favor selecciona una fecha de Lunes a Sábado.');
            return;
        }

        if (!this.selectedBookingTime) {
            this.alerts.warning('Por favor selecciona un horario disponible.');
            return;
        }

        const scheduledDate = dateInput.value;
        const scheduledTime = this.selectedBookingTime;
        const notesVal = notesInput ? notesInput.value.trim() : null;

        this.modal.close();
        this.alerts.info('Asegurando tu cita...');

        try {
            const result = await this.api.post('/booking/appointments', {
                service_id: serviceId,
                professional_profile_id: this.selectedProfessionalId,
                branch_id: this.selectedBranchId || 1,
                scheduled_date: scheduledDate,
                scheduled_time: scheduledTime,
                notes: notesVal
            });

            const apptData = result.data || result;
            const apptId = apptData.appointment_id || 'OK';
            const sName = apptData.service_name || name;
            const pName = apptData.professional_name || 'Especialista Asignado';
            const bName = apptData.branch_name || 'Carolina Mora Estética y SPA';
            const dateStr = apptData.fecha_formateada || scheduledDate;
            const timeStr = apptData.scheduled_time || scheduledTime;
            const durationMins = apptData.duration_minutes || this.currentServiceDuration || 30;
            const durationFormatted = formatDuration(durationMins);
            const endTimeStr = apptData.estimated_end_time || calculateEndTime(timeStr, durationMins);
            const timeRangeFormatted = `${timeStr} a ${endTimeStr} (${formatTime12h(timeStr)} - ${formatTime12h(endTimeStr)})`;
            const waUrl = apptData.whatsapp_direct_url || null;
            const notificationQueued = apptData.notification_enqueued;

            this.alerts.success(`¡Cita #${escapeHtml(String(apptId))} confirmada exitosamente!`);

            // Limpieza de estado de reserva
            if (AppClient && AppClient.citasView) {
                AppClient.citasView.citasLoaded = false;
            }
            sessionStorage.removeItem('servicio_seleccionado_id');
            sessionStorage.removeItem('servicio_seleccionado_nombre');
            sessionStorage.removeItem('servicio_seleccionado_precio');

            // Feedback en Tiempo Real (MEDIO-03 y MEDIO-07): Modal de Confirmación y Resumen de Cita
            const successModalBody = `
                <div class="text-center space-y-4 py-2">
                    <div class="w-16 h-16 rounded-full bg-emerald-100 dark:bg-emerald-950/40 text-emerald-500 mx-auto flex items-center justify-center text-3xl shadow-inner">
                        ✓
                    </div>
                    <div>
                        <h4 class="text-base font-bold text-slate-900 dark:text-white">¡Tu turno ha sido asegurado!</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Código de reserva: <strong class="text-brand-cyan">#${escapeHtml(String(apptId))}</strong>
                        </p>
                    </div>

                    <div class="bg-slate-50 dark:bg-white/5 border border-slate-100 dark:border-white/5 rounded-2xl p-4 text-left space-y-2.5 text-xs">
                        <div class="flex items-center justify-between pb-2 border-b border-slate-200/50 dark:border-white/5">
                            <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px]">Tratamiento</span>
                            <span class="font-bold text-slate-800 dark:text-white">${escapeHtml(sName)}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px]">Especialista</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200">${escapeHtml(pName)}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px]">Fecha</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200">${escapeHtml(dateStr)}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px]">Horario Asignado</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200">${escapeHtml(timeRangeFormatted)}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px]">Duración Estimada</span>
                            <span class="font-semibold text-brand-cyan">${escapeHtml(durationFormatted)}</span>
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-slate-200/50 dark:border-white/5">
                            <span class="text-slate-400 font-semibold uppercase tracking-wider text-[10px]">Sede</span>
                            <span class="font-semibold text-slate-700 dark:text-slate-200">${escapeHtml(bName)}</span>
                        </div>
                    </div>

                    <p class="text-[11px] text-slate-500 dark:text-slate-400 leading-relaxed bg-brand-cyanLight/20 dark:bg-brand-cyan/10 p-3 rounded-xl border border-brand-cyanLight/40">
                        ${notificationQueued ? '📲 Hemos encolado la notificación de confirmación a tu WhatsApp registrado.' : '📲 Puedes abrir los detalles de tu confirmación en WhatsApp con nuestro equipo.'}
                    </p>
                </div>
            `;

            const modalButtons = [];

            if (waUrl) {
                modalButtons.push({
                    label: 'Abrir WhatsApp',
                    class: 'px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs rounded-xl transition shadow-sm flex items-center justify-center gap-1.5',
                    onClick: () => {
                        window.open(waUrl, '_blank', 'noopener,noreferrer');
                    },
                    close: false
                });
            }

            modalButtons.push({
                label: 'Ver en Mis Citas',
                class: 'px-4 py-2.5 bg-brand-cyan hover:bg-brand-cyanHover text-white font-semibold text-xs rounded-xl transition shadow-sm',
                onClick: () => {
                    if (AppClient && AppClient.router) {
                        AppClient.router.navigate('Citas');
                        if (AppClient.citasView) {
                            AppClient.citasView.load();
                        }
                    }
                }
            });

            modalButtons.push({
                label: 'Cerrar',
                class: 'px-4 py-2.5 border border-slate-200 dark:border-white/10 text-slate-500 text-xs font-semibold rounded-xl hover:bg-slate-100 dark:hover:bg-white/5 transition'
            });

            this.modal.open({
                title: 'Confirmación de Reserva',
                body: successModalBody,
                buttons: modalButtons
            });

        } catch (error) {
            this.alerts.error(escapeHtml(error.message));
        }
    }

    bindCatalogTabs() {
        const tabSrv = document.getElementById('catalogTabServicios');
        const tabProd = document.getElementById('catalogTabProductos');
        if (!tabSrv || !tabProd || tabSrv.dataset.bound) return;
        tabSrv.dataset.bound = '1';
        tabProd.dataset.bound = '1';
        tabSrv.addEventListener('click', () => this.switchCatalogTab('services'));
        tabProd.addEventListener('click', () => this.switchCatalogTab('products'));
    }

    switchCatalogTab(mode) {
        this.catalogMode = mode;
        const tabSrv = document.getElementById('catalogTabServicios');
        const tabProd = document.getElementById('catalogTabProductos');
        const srvGrid = document.getElementById('servicesGrid');
        const prodGrid = document.getElementById('productsGrid');
        const catFilters = document.getElementById('categoryFilters');
        const resultCount = document.getElementById('serviceResultCount');
        const profFilters = document.getElementById('professionalFilters')?.parentElement;

        const isProd = mode === 'products';
        tabSrv?.classList.toggle('active', !isProd);
        tabProd?.classList.toggle('active', isProd);
        tabSrv?.setAttribute('aria-selected', String(!isProd));
        tabProd?.setAttribute('aria-selected', String(isProd));
        srvGrid?.classList.toggle('hidden', isProd);
        resultCount?.classList.toggle('hidden', isProd);
        if (prodGrid) {
            prodGrid.classList.toggle('hidden', !isProd);
            prodGrid.classList.toggle('flex', isProd);
        }
        catFilters?.classList.toggle('hidden', isProd);
        profFilters?.classList.toggle('hidden', isProd);

        if (isProd && !this.productsLoaded) {
            this.loadProducts();
        }
    }

    async loadProducts() {
        const grid = document.getElementById('productsGrid');
        if (!grid) return;
        grid.innerHTML = '<div class="flex justify-center py-8"><div class="animate-spin rounded-full h-8 w-8 border-2 border-brand-cyan border-t-transparent"></div></div>';

        try {
            const result = await this.api.get('/catalog/products');
            const products = Array.isArray(result) ? result : (result.data || []);
            this.products = products;
            this.productsLoaded = true;
            this.renderProducts(products);
        } catch (err) {
            grid.innerHTML = `<p class="text-center text-red-400 py-8 text-sm">${escapeHtml(err.message)}</p>`;
        }
    }

    renderProducts(products) {
        const grid = document.getElementById('productsGrid');
        if (!grid) return;
        grid.innerHTML = '';

        if (!products || products.length === 0) {
            grid.innerHTML = '<p class="text-center text-slate-400 dark:text-slate-500 py-8 text-sm">No hay productos disponibles en este momento.</p>';
            return;
        }

        products.forEach((p) => {
            const card = document.createElement('article');
            card.className = 'service-card bg-white dark:bg-white/5 rounded-2xl shadow-sm border border-slate-200 dark:border-white/10 p-4 flex items-center justify-between gap-3 cursor-pointer';
            card.tabIndex = 0;

            let thumbHtml = '<div class="w-14 h-14 rounded-xl bg-slate-50 dark:bg-white/5 flex items-center justify-center text-2xl flex-shrink-0">🧴</div>';
            if (p.cover_media && window.InstagramCarousel) {
                const path = p.cover_media.media_type === 'VIDEO' ? (p.cover_media.thumbnail_path || '') : p.cover_media.url_or_path;
                if (path) {
                    const url = window.InstagramCarousel.resolveMediaUrl(path);
                    const badge = p.has_video ? '▶' : (p.media_count > 1 ? `📷${p.media_count}` : '');
                    thumbHtml = `<div class="relative w-14 h-14 rounded-xl overflow-hidden flex-shrink-0"><img src="${escapeHtml(url)}" alt="${escapeHtml(p.name)}" class="w-full h-full object-cover" loading="lazy">${badge ? `<span class="absolute bottom-0.5 right-0.5 bg-black/70 text-white text-[9px] font-bold px-1 rounded">${escapeHtml(badge)}</span>` : ''}</div>`;
                }
            }

            const stockBadge = p.current_stock > 0
                ? `<span class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 px-2 py-0.5 rounded-md">Disponible (${p.current_stock})</span>`
                : `<span class="text-[10px] font-semibold text-amber-600 bg-amber-50 px-2 py-0.5 rounded-md">Bajo pedido</span>`;

            card.innerHTML = `
                <div class="flex items-center gap-3 min-w-0 flex-1">
                    ${thumbHtml}
                    <div class="min-w-0 flex-1">
                        <h3 class="font-bold text-slate-900 dark:text-white text-sm truncate">${escapeHtml(p.name)}</h3>
                        <div class="flex items-center gap-2 mt-1 flex-wrap">
                            <span class="text-xs text-brand-gold font-bold">$${Number(p.unit_price || 0).toLocaleString('es-CO')}</span>
                            ${stockBadge}
                            ${p.marca_nombre ? `<span class="text-[11px] text-slate-400">${escapeHtml(p.marca_nombre)}</span>` : ''}
                        </div>
                    </div>
                </div>
                <span class="px-3 py-1.5 bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-200 font-semibold text-xs rounded-xl whitespace-nowrap">Ver galería</span>
            `;
            card.addEventListener('click', () => this.showProductDetail(p.product_id || p.id));
            grid.appendChild(card);
        });
    }

    async showProductDetail(productId) {
        this.modal.open({
            title: 'Detalle del Producto',
            body: '<div class="py-8 text-center text-xs text-slate-400">Cargando galería del producto...</div>',
            buttons: [],
            closeOnOverlay: true
        });

        try {
            const res = await this.api.get('/catalog/products/' + productId);
            const p = res.data || res;
            const mediaItems = Array.isArray(p.media) ? p.media : [];
            const carouselHtml = (mediaItems.length > 0 && window.InstagramCarousel)
                ? `<div id="productDetailCarousel">${window.InstagramCarousel.renderHtml(mediaItems)}</div>`
                : `<div class="rounded-2xl mb-4 h-36 bg-gradient-to-br from-slate-800 to-slate-900 flex flex-col items-center justify-center text-white"><span class="text-5xl mb-1">🧴</span><span class="text-xs opacity-80">${escapeHtml(p.categoria_nombre || 'Cuidado Estético')}</span></div>`;

            this.modal.setTitle(escapeHtml(p.name));
            this.modal.setBody(`
                ${carouselHtml}
                <div class="flex items-center justify-between mb-3 px-1">
                    <div>
                        <p class="text-[10px] text-slate-400 uppercase font-semibold">Precio</p>
                        <p class="text-xl font-extrabold text-brand-gold">$${Number(p.unit_price || 0).toLocaleString('es-CO')}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] text-slate-400 uppercase font-semibold">Disponibilidad</p>
                        <p class="text-sm font-bold ${p.current_stock > 0 ? 'text-emerald-500' : 'text-amber-500'}">${p.current_stock > 0 ? `${p.current_stock} unidades en sede` : 'Bajo pedido'}</p>
                    </div>
                </div>
                <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed mb-2">${escapeHtml(p.description || 'Producto profesional recomendado por Carolina Mora Estética.')}</p>
            `);

            if (mediaItems.length > 0 && window.InstagramCarousel) {
                window.InstagramCarousel.bind(document.getElementById('productDetailCarousel'), mediaItems);
            }

            const waText = encodeURIComponent(`Hola! Me interesa el producto "${p.name}" ($${Number(p.unit_price || 0).toLocaleString('es-CO')}). ¿Me das más información?`);
            this.modal.setButtons([
                { label: '← Cerrar', class: 'px-4 py-2 bg-slate-100 dark:bg-white/10 text-slate-700 dark:text-slate-300 text-sm rounded-xl', close: true },
                {
                    label: '💬 Consultar / Apartar',
                    class: 'px-4 py-2 bg-emerald-600 text-white font-semibold text-sm rounded-xl hover:bg-emerald-700',
                    onClick: () => window.open(`https://wa.me/573218915292?text=${waText}`, '_blank'),
                    close: false
                }
            ]);
        } catch (err) {
            this.modal.setBody(`<p class="text-sm text-red-500 py-4">${escapeHtml(err.message)}</p>`);
        }
    }
}

/* ============================================================
   7. CITAS VIEW
   ============================================================ */
class CitasView {
    constructor(api, store, alerts, modal) {
        this.api = api;
        this.store = store;
        this.alerts = alerts;
        this.modal = modal;
        this.citasLoaded = false;
        this.currentAppTab = 'proximas';
    }

    async load() {
        const container = document.getElementById('appointmentsContainer');
        if (this.citasLoaded) return;

        container.innerHTML = '';
        container.appendChild(createSpinner());

        try {
            const result = await this.api.get('/app/appointments');
            const appointments = Array.isArray(result) ? result : (result.data || []);
            this.store.setState({ appointments });

            if (appointments.length === 0) {
                container.innerHTML = '<p class="text-center text-slate-400 dark:text-slate-500 py-8 text-sm">No registra ninguna cita en el sistema.</p>';
                return;
            }

            this.render(appointments);
            this.citasLoaded = true;
            if (AppClient.notificationManager) {
                AppClient.notificationManager.checkUpcomingReminders(appointments);
            }
        } catch (error) {
            container.innerHTML = '<p class="text-center text-red-400 py-8 text-sm">' + escapeHtml(error.message) + '</p>';
        }
    }

    render(appointments) {
        const container = document.getElementById('appointmentsContainer');
        container.innerHTML = '';

        appointments.forEach(appt => {
            const status = (appt.status || appt.estado || '').toLowerCase();
            const isPast = ['completada', 'cancelada', 'completed', 'cancelled', 'done'].includes(status);
            const estado = isPast ? 'pasadas' : 'proximas';
            const displayName = appt.service_name || appt.servicio_nombre || appt.service || 'Servicio';
            const date = appt.date || appt.fecha || appt.fecha_formateada || '';
            const time = appt.time || appt.hora || '';
            const price = parseFloat(appt.price || appt.precio || 0).toFixed(2);
            const id = appt.id || appt.appointment_id || 0;

            const card = document.createElement('article');
            card.className = 'appointment-card bg-white dark:bg-white/5 rounded-2xl shadow-sm border border-slate-200 dark:border-white/10 p-5'
                + (isPast ? ' opacity-80' : '');
            card.setAttribute('data-estado', estado);

            // Header row
            const headerDiv = document.createElement('div');
            headerDiv.className = 'flex justify-between items-center mb-3';

            const h3 = document.createElement('h3');
            h3.className = 'font-bold text-slate-900 dark:text-white';
            h3.textContent = displayName;

            const badge = document.createElement('span');
            badge.className = 'px-3 py-1 rounded-full text-xs font-semibold ';

            if (status === 'confirmada' || status === 'confirmed') {
                badge.classList.add('bg-brand-cyanLight', 'text-brand-cyan');
                badge.textContent = 'Confirmada';
            } else if (status === 'completada' || status === 'completed') {
                badge.classList.add('bg-green-50', 'text-green-600');
                badge.textContent = 'Completada';
            } else if (status === 'cancelada' || status === 'cancelled') {
                badge.classList.add('bg-red-50', 'text-red-500');
                badge.textContent = 'Cancelada';
            } else {
                badge.classList.add('bg-yellow-50', 'text-yellow-600');
                badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
            }

            headerDiv.appendChild(h3);
            headerDiv.appendChild(badge);
            card.appendChild(headerDiv);

            // Details
            const detailsDiv = document.createElement('div');
            detailsDiv.className = 'text-xs text-slate-600 dark:text-slate-300 space-y-2 mb-4';

            // Especialista / Profesional asignado (MEDIO-01)
            const profName = appt.professional_name || appt.profesional || 'Especialista Asignado';
            const profBio = appt.professional_bio ? ` · ${appt.professional_bio}` : '';
            const profDiv = document.createElement('div');
            profDiv.className = 'flex items-center gap-2.5 p-2.5 rounded-xl bg-slate-50 dark:bg-white/5 border border-slate-100 dark:border-white/5';
            profDiv.innerHTML = `
                <div class="w-8 h-8 rounded-full bg-brand-cyanLight/40 dark:bg-brand-cyan/20 flex items-center justify-center text-brand-cyan font-bold text-sm flex-shrink-0">
                    <i class="fas fa-user-md"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[10px] uppercase tracking-wider text-slate-400 font-bold">Profesional Asignado</p>
                    <p class="font-bold text-slate-800 dark:text-white truncate text-xs">
                        ${escapeHtml(profName)}<span class="font-normal text-slate-400 text-[11px]">${escapeHtml(profBio)}</span>
                    </p>
                </div>
            `;
            detailsDiv.appendChild(profDiv);

            // Grid de información
            const gridInfo = document.createElement('div');
            gridInfo.className = 'grid grid-cols-2 gap-2 text-xs font-medium text-slate-500 dark:text-slate-400 pt-1';
            
            const durationMins = parseInt(appt.duration_minutes, 10) || 30;
            const durationFormatted = formatDuration(durationMins);
            const endTime = calculateEndTime(time, durationMins);
            const timeDisplay = (time && endTime) ? `${time} - ${endTime}` : time;

            gridInfo.innerHTML = `
                <div class="flex items-center gap-1.5">
                    <i class="far fa-calendar-alt text-brand-cyan text-xs"></i>
                    <span class="truncate">${escapeHtml(date)}</span>
                </div>
                <div class="flex items-center gap-1.5" title="Horario de atención y duración estimada">
                    <i class="far fa-clock text-brand-cyan text-xs"></i>
                    <span>${escapeHtml(timeDisplay)} <span class="text-[10px] text-slate-400 font-normal">(${escapeHtml(durationFormatted)})</span></span>
                </div>
                ${appt.branch_name ? `
                <div class="col-span-2 flex items-center gap-1.5 text-slate-400">
                    <i class="fas fa-map-marker-alt text-brand-gold text-xs"></i>
                    <span class="truncate">${escapeHtml(appt.branch_name)}</span>
                </div>
                ` : ''}
                <div class="col-span-2 flex items-center gap-1.5 text-slate-800 dark:text-slate-200 font-bold pt-1.5 border-t border-slate-100 dark:border-white/5">
                    <i class="fas fa-tag text-brand-gold text-xs"></i>
                    <span>Inversión: $${escapeHtml(price)}</span>
                </div>
            `;
            detailsDiv.appendChild(gridInfo);

            // Notas del cliente si existen (MEDIO-02 / F-04)
            if (appt.notes && appt.notes.trim() !== '') {
                const notesDiv = document.createElement('div');
                notesDiv.className = 'text-[11px] text-slate-500 dark:text-slate-400 italic bg-amber-50/50 dark:bg-amber-950/10 border border-amber-200/40 dark:border-amber-900/30 rounded-lg p-2 flex items-start gap-1.5 mt-1';
                notesDiv.innerHTML = `<i class="fas fa-sticky-note text-amber-500 mt-0.5 text-xs flex-shrink-0"></i> <span class="break-words">Notas: ${escapeHtml(appt.notes)}</span>`;
                detailsDiv.appendChild(notesDiv);
            }

            // Motivo de cancelación si la cita fue cancelada (F-04)
            if (appt.cancellation_reason && appt.cancellation_reason.trim() !== '') {
                const cancelReasonDiv = document.createElement('div');
                cancelReasonDiv.className = 'text-[11px] text-rose-700 dark:text-rose-300 bg-rose-50 dark:bg-rose-950/20 border border-rose-200/60 dark:border-rose-900/40 rounded-lg p-2.5 flex items-start gap-1.5 mt-1';
                cancelReasonDiv.innerHTML = `<i class="fas fa-info-circle text-rose-500 mt-0.5 text-xs flex-shrink-0"></i> <span class="break-words"><strong>Motivo de cancelación:</strong> ${escapeHtml(appt.cancellation_reason)}</span>`;
                detailsDiv.appendChild(cancelReasonDiv);
            }

            card.appendChild(detailsDiv);

            // Actions
            if (!isPast) {
                const actionsDiv = document.createElement('div');
                actionsDiv.className = 'flex justify-end gap-2 pt-3 border-t border-slate-200 dark:border-white/10 flex-wrap items-center';

                const detailBtn = document.createElement('button');
                detailBtn.className = 'px-3 py-2 border border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300 text-xs font-semibold rounded-xl hover:bg-slate-100 dark:hover:bg-white/10 transition flex items-center gap-1.5 mr-auto';
                detailBtn.innerHTML = '<i class="far fa-eye text-xs"></i> Detalle';
                detailBtn.addEventListener('click', () => this.openAppointmentDetailModal(appt));

                const cancelBtn = document.createElement('button');
                cancelBtn.className = 'px-4 py-2 border-2 border-red-400 text-red-500 text-sm font-semibold rounded-xl hover:bg-red-500 hover:text-white transition';
                cancelBtn.textContent = 'Cancelar';
                cancelBtn.addEventListener('click', () => this.cancelAppointment(id));

                const rescheduleBtn = document.createElement('button');
                rescheduleBtn.className = 'px-4 py-2 bg-brand-cyan text-white text-sm font-semibold rounded-xl hover:bg-brand-cyanHover transition flex items-center gap-1.5';
                rescheduleBtn.innerHTML = '<i class="fas fa-calendar-alt text-xs"></i> Reprogramar';
                // Pasar datos de la cita para precalcular la duración en el modal
                rescheduleBtn.addEventListener('click', () => this.rescheduleAppointment(id, appt));

                actionsDiv.appendChild(detailBtn);
                actionsDiv.appendChild(cancelBtn);
                actionsDiv.appendChild(rescheduleBtn);
                card.appendChild(actionsDiv);
            } else if (status === 'completada' || status === 'completed') {
                const actionsDiv = document.createElement('div');
                actionsDiv.className = 'flex justify-between items-center gap-2 pt-3 border-t border-slate-200 dark:border-white/10 flex-wrap';

                const detailBtn = document.createElement('button');
                detailBtn.className = 'px-3 py-1.5 border border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300 text-xs font-semibold rounded-xl hover:bg-slate-100 dark:hover:bg-white/10 transition flex items-center gap-1.5';
                detailBtn.innerHTML = '<i class="far fa-eye text-xs"></i> Detalle';
                detailBtn.addEventListener('click', () => this.openAppointmentDetailModal(appt));
                actionsDiv.appendChild(detailBtn);

                if (appt.rating_id && appt.rating_score) {
                    const ratedBadge = document.createElement('div');
                    ratedBadge.className = 'inline-flex items-center gap-1.5 px-3 py-1.5 bg-amber-50 dark:bg-amber-900/20 text-brand-gold border border-brand-gold/30 rounded-xl text-xs font-semibold';
                    const starsStr = '⭐'.repeat(Math.min(5, Math.max(1, parseInt(appt.rating_score, 10))));
                    ratedBadge.innerHTML = `<span>${starsStr}</span> <span class="text-[11px] text-slate-600 dark:text-slate-300">(${escapeHtml(String(appt.rating_score))}/5 Calificado)</span>`;
                    actionsDiv.appendChild(ratedBadge);

                    // F-13: Botón para compartir reseña en redes sociales
                    const shareBtn = document.createElement('button');
                    shareBtn.className = 'px-3 py-1.5 bg-brand-gold/15 hover:bg-brand-gold text-brand-gold hover:text-white text-xs font-semibold rounded-xl transition flex items-center gap-1.5 shadow-sm cursor-pointer';
                    shareBtn.innerHTML = `
                        <svg class="w-3.5 h-3.5 fill-none stroke-current" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                        <span>Compartir</span>
                    `;
                    shareBtn.title = 'Compartir tu reseña en redes sociales';
                    shareBtn.addEventListener('click', () => this.openShareReviewModal({
                        appointmentId: id,
                        serviceName: displayName,
                        score: parseInt(appt.rating_score, 10),
                        comments: appt.rating_comments || ''
                    }));
                    actionsDiv.appendChild(shareBtn);
                } else {
                    const rateBtn = document.createElement('button');
                    rateBtn.className = 'px-4 py-2 bg-brand-gold/15 hover:bg-brand-gold text-brand-gold hover:text-white text-xs font-semibold rounded-xl transition flex items-center gap-1.5 shadow-sm';
                    rateBtn.innerHTML = '⭐ Calificar Servicio';
                    rateBtn.addEventListener('click', () => this.openRatingModal(id, displayName));
                    actionsDiv.appendChild(rateBtn);
                }
                card.appendChild(actionsDiv);
            } else {
                // Otras citas pasadas (canceladas, no-show, etc. - F-04)
                const actionsDiv = document.createElement('div');
                actionsDiv.className = 'flex justify-start items-center gap-2 pt-3 border-t border-slate-200 dark:border-white/10';

                const detailBtn = document.createElement('button');
                detailBtn.className = 'px-3 py-1.5 border border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300 text-xs font-semibold rounded-xl hover:bg-slate-100 dark:hover:bg-white/10 transition flex items-center gap-1.5';
                detailBtn.innerHTML = '<i class="far fa-eye text-xs"></i> Ver Detalle';
                detailBtn.addEventListener('click', () => this.openAppointmentDetailModal(appt));
                actionsDiv.appendChild(detailBtn);

                card.appendChild(actionsDiv);
            }

            container.appendChild(card);
        });

        this.switchTab(this.currentAppTab);
    }

    switchTab(tab) {
        this.currentAppTab = tab;
        const tabProximas = document.getElementById('tabProximas');
        const tabPasadas = document.getElementById('tabPasadas');

        if (tabProximas) tabProximas.classList.toggle('active', tab === 'proximas');
        if (tabPasadas) tabPasadas.classList.toggle('active', tab === 'pasadas');

        const cards = document.querySelectorAll('#appointmentsContainer .appointment-card');
        cards.forEach(card => {
            card.style.display = card.getAttribute('data-estado') === tab ? 'block' : 'none';
        });
    }

    openRatingModal(appointmentId, serviceName) {
        let selectedScore = 5;
        const scoreLabels = {
            1: '⭐ 1/5 — Muy deficiente',
            2: '⭐⭐ 2/5 — Regular',
            3: '⭐⭐⭐ 3/5 — Bueno',
            4: '⭐⭐⭐⭐ 4/5 — Muy bueno',
            5: '⭐⭐⭐⭐⭐ 5/5 — ¡Excelente experiencia!'
        };

        const bodyHTML = `
            <div class="space-y-4">
                <div class="text-center pb-1">
                    <p class="text-xs uppercase tracking-wider text-slate-400 font-semibold mb-1">Tu opinión nos ayuda a mejorar</p>
                    <p class="text-sm text-slate-700 dark:text-slate-200">
                        ¿Cómo fue tu experiencia con <strong>${escapeHtml(serviceName)}</strong>?
                    </p>
                </div>
                <div class="flex flex-col items-center justify-center gap-1.5 py-2">
                    <div class="flex items-center justify-center gap-2" id="starRatingContainer">
                        ${[1, 2, 3, 4, 5].map(star => `
                            <button type="button" class="star-btn text-3xl transition-transform duration-150 transform hover:scale-125 focus:outline-none p-1 cursor-pointer" data-star="${star}" aria-label="${star} estrellas">
                                ⭐
                            </button>
                        `).join('')}
                    </div>
                    <span id="starRatingFeedback" class="text-xs font-semibold text-brand-gold mt-1">
                        ⭐⭐⭐⭐⭐ 5/5 — ¡Excelente experiencia!
                    </span>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Comentario (opcional)</label>
                    <textarea id="ratingComments" rows="3" placeholder="Cuéntanos detalles de tu tratamiento, atención o sugerencias..."
                        class="app-input w-full px-4 py-3 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 resize-none text-xs"></textarea>
                </div>
            </div>
        `;

        this.modal.open({
            title: 'Calificar Servicio #' + appointmentId,
            body: bodyHTML,
            buttons: [
                { label: 'Cancelar', class: 'px-4 py-2 border-2 border-slate-300 dark:border-white/20 text-slate-600 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-slate-100 dark:hover:bg-white/10 transition' },
                {
                    id: 'btnSubmitRating',
                    label: '⭐ Enviar Calificación',
                    class: 'px-4 py-2 bg-brand-gold text-white font-semibold text-sm rounded-xl hover:brightness-110 transition shadow-sm',
                    onClick: async () => {
                        const submitBtn = document.getElementById('btnSubmitRating');
                        const comments = document.getElementById('ratingComments') ? document.getElementById('ratingComments').value.trim() : null;
                        
                        if (submitBtn) {
                            submitBtn.disabled = true;
                            submitBtn.textContent = 'Enviando...';
                        }

                        this.modal.close();
                        try {
                            await this.api.post('/crm/ratings', {
                                appointment_id: appointmentId,
                                score: selectedScore,
                                comments: comments
                            });
                            this.alerts.success('¡Muchas gracias por calificar nuestro servicio!');
                            // Recargar citas para reflejar inmediatamente la reseña registrada
                            this.citasLoaded = false;
                            await this.loadAppointments();

                            // F-13: Desplegar modal celebratorio para compartir reseña en redes
                            setTimeout(() => {
                                this.openShareReviewModal({
                                    appointmentId: appointmentId,
                                    serviceName: serviceName,
                                    score: selectedScore,
                                    comments: comments || ''
                                });
                            }, 350);
                        } catch (err) {
                            this.alerts.error(err.message || 'Error al registrar calificación.');
                        }
                    },
                    close: false
                }
            ]
        });

        setTimeout(() => {
            const stars = document.querySelectorAll('.star-btn');
            const feedback = document.getElementById('starRatingFeedback');
            const updateStars = (val) => {
                selectedScore = val;
                stars.forEach((s, idx) => {
                    s.style.opacity = (idx < val) ? '1' : '0.25';
                    s.style.filter = (idx < val) ? 'none' : 'grayscale(100%)';
                });
                if (feedback) {
                    feedback.textContent = scoreLabels[val] || `${val}/5`;
                }
            };
            stars.forEach((s) => {
                s.addEventListener('click', () => {
                    const val = parseInt(s.getAttribute('data-star'), 10);
                    updateStars(val);
                });
                s.addEventListener('mouseenter', () => {
                    const val = parseInt(s.getAttribute('data-star'), 10);
                    stars.forEach((st, idx) => {
                        st.style.opacity = (idx < val) ? '1' : '0.25';
                        st.style.filter = (idx < val) ? 'none' : 'grayscale(100%)';
                    });
                });
                s.addEventListener('mouseleave', () => {
                    updateStars(selectedScore);
                });
            });
            updateStars(5);
        }, 100);
    }

    /**
     * F-13: Modal de difusión y copywriting persuasivo para compartir reseñas en redes sociales
     */
    openShareReviewModal({ appointmentId, serviceName, score = 5, comments = '' }) {
        const safeServiceName = serviceName || 'Tratamiento de Bienestar';
        const numScore = Math.min(5, Math.max(1, parseInt(score, 10) || 5));
        const starsStr = '⭐'.repeat(numScore);

        // Calcular URL limpia de la estética respetando basePath / host
        const currentPath = window.location.pathname;
        const segments = currentPath.split('/').filter(Boolean);
        const projectIdx = segments.indexOf('CarolinaMoraEstetica');
        const projectRoot = projectIdx !== -1 ? '/' + segments.slice(0, projectIdx + 1).join('/') : '';
        const shareUrl = window.location.origin + projectRoot + '/#servicios';

        // 3 Estilos de copy persuasivo diseñados para hacer quedar bien a la clienta y a la estética
        const copyTemplates = {
            glow: `Dedicarse tiempo a una misma nunca es un gasto, ¡es la mejor inversión! ✨ Hoy viví una experiencia maravillosa con mi tratamiento de ${safeServiceName} en Carolina Mora Estética. Salí completamente renovada, feliz con los resultados y con una atención insuperable ${starsStr}. Si sientes que ya te hace falta un espacio para consentirte y desconectar, te súper recomiendo agendar tu cita aquí: ${shareUrl}`,
            premium: `Cuando encuentras un lugar donde la excelencia, el detalle y el profesionalismo se notan desde el primer minuto, hay que recomendarlo 💎. Mi sesión de ${safeServiceName} en Carolina Mora Estética superó todas mis expectativas ${starsStr}. A todas las que siempre me preguntan dónde me atiendo, les dejo el link directo de su app para que reserven su espacio: ${shareUrl}`,
            express: `¡Totalmente enamorada de los resultados de mi ${safeServiceName} en Carolina Mora Estética! 🥰✨ Calidad 5 estrellas garantizada. Chicas, si quieren consentirse de verdad y salir radiantes, aquí pueden ver los servicios y agendar su turno: ${shareUrl}`
        };

        let currentStyle = 'glow';

        const bodyHTML = `
            <div class="space-y-4">
                <!-- Banner de celebración y gratitud -->
                <div class="p-3.5 bg-gradient-to-r from-amber-500/10 via-amber-500/5 to-cyan-500/10 border border-amber-300/40 dark:border-amber-700/30 rounded-2xl text-center space-y-1">
                    <div class="text-xl">${starsStr}</div>
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white">
                        ¡Tu opinión hace brillar a Carolina Mora!
                    </h4>
                    <p class="text-xs text-slate-600 dark:text-slate-300">
                        Gracias por calificar tu tratamiento de <strong class="text-brand-gold">${escapeHtml(safeServiceName)}</strong>
                    </p>
                </div>

                <!-- Selector interactivo de estilos de copy -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                        ✨ Elige cómo recomendar tu experiencia:
                    </label>
                    <div class="grid grid-cols-3 gap-1.5" id="shareReviewStyleChips">
                        <button type="button" data-style="glow" class="share-style-chip px-2.5 py-2 rounded-xl text-xs font-semibold border transition text-center flex flex-col items-center justify-center gap-0.5 bg-brand-gold/15 text-brand-gold border-brand-gold shadow-sm cursor-pointer">
                            <span class="text-xs">✨ Glow</span>
                            <span class="text-[10px] opacity-80 font-normal">Amor Propio</span>
                        </button>
                        <button type="button" data-style="premium" class="share-style-chip px-2.5 py-2 rounded-xl text-xs font-semibold border transition text-center flex flex-col items-center justify-center gap-0.5 border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 cursor-pointer">
                            <span class="text-xs">💎 VIP</span>
                            <span class="text-[10px] opacity-80 font-normal">Exclusividad</span>
                        </button>
                        <button type="button" data-style="express" class="share-style-chip px-2.5 py-2 rounded-xl text-xs font-semibold border transition text-center flex flex-col items-center justify-center gap-0.5 border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 cursor-pointer">
                            <span class="text-xs">💬 Express</span>
                            <span class="text-[10px] opacity-80 font-normal">Directo</span>
                        </button>
                    </div>
                </div>

                <!-- Caja de texto editable con preview del mensaje -->
                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Mensaje para tus redes:
                        </label>
                        <button type="button" id="btnCopyShareText" class="text-[11px] font-semibold text-brand-cyan hover:text-brand-cyanHover transition flex items-center gap-1 cursor-pointer">
                            <svg class="w-3.5 h-3.5 fill-none stroke-current" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                            <span>Copiar mensaje</span>
                        </button>
                    </div>
                    <textarea id="shareReviewCustomText" rows="4" class="app-input w-full p-3 rounded-xl border border-slate-200 dark:border-white/10 bg-white dark:bg-white/5 text-slate-800 dark:text-slate-100 text-xs resize-none font-sans leading-relaxed focus:outline-none focus:ring-2 focus:ring-brand-gold/30">${escapeHtml(copyTemplates.glow)}</textarea>
                    <p class="text-[10px] text-slate-400 dark:text-slate-500 mt-1">
                        💡 Puedes editar o personalizar el texto antes de compartirlo.
                    </p>
                </div>

                <!-- Botones de Difusión Multicanal -->
                <div>
                    <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 mb-2">
                        Compartir directamente en:
                    </label>
                    <div class="grid grid-cols-2 gap-2">
                        <!-- WhatsApp -->
                        <button type="button" id="btnShareWhatsApp" class="py-2.5 px-3 bg-emerald-500 hover:bg-emerald-600 text-white font-semibold rounded-xl text-xs flex items-center justify-center gap-2 transition shadow-sm cursor-pointer">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981z"/></svg>
                            <span>WhatsApp</span>
                        </button>

                        <!-- Compartir Nativo (Web Share API) -->
                        <button type="button" id="btnShareNative" class="py-2.5 px-3 bg-brand-cyan hover:bg-brand-cyanHover text-white font-semibold rounded-xl text-xs flex items-center justify-center gap-2 transition shadow-sm cursor-pointer">
                            <svg class="w-4 h-4 fill-none stroke-current" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                            <span>Más Opciones</span>
                        </button>

                        <!-- Facebook -->
                        <button type="button" id="btnShareFacebook" class="py-2.5 px-3 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl text-xs flex items-center justify-center gap-2 transition shadow-sm cursor-pointer">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
                            <span>Facebook</span>
                        </button>

                        <!-- X / Twitter -->
                        <button type="button" id="btnShareTwitter" class="py-2.5 px-3 bg-slate-900 hover:bg-black text-white font-semibold rounded-xl text-xs flex items-center justify-center gap-2 transition shadow-sm cursor-pointer">
                            <svg class="w-3.5 h-3.5 fill-current" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
                            <span>X (Twitter)</span>
                        </button>
                    </div>
                </div>
            </div>
        `;

        this.modal.open({
            title: '<i class="fas fa-heart text-rose-500 mr-2"></i>Recomendar Experiencia',
            body: bodyHTML,
            buttons: [
                {
                    label: 'Listo, cerrar',
                    class: 'px-5 py-2 border-2 border-slate-300 dark:border-white/20 text-slate-600 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-slate-100 dark:hover:bg-white/10 transition cursor-pointer'
                }
            ]
        });

        setTimeout(() => {
            const textarea = document.getElementById('shareReviewCustomText');
            const chips = document.querySelectorAll('.share-style-chip');
            const copyBtn = document.getElementById('btnCopyShareText');
            const waBtn = document.getElementById('btnShareWhatsApp');
            const nativeBtn = document.getElementById('btnShareNative');
            const fbBtn = document.getElementById('btnShareFacebook');
            const twBtn = document.getElementById('btnShareTwitter');

            // Cambio interactivo de estilos de copy
            chips.forEach(chip => {
                chip.addEventListener('click', () => {
                    const style = chip.getAttribute('data-style');
                    currentStyle = style;

                    chips.forEach(c => {
                        c.className = 'share-style-chip px-2.5 py-2 rounded-xl text-xs font-semibold border transition text-center flex flex-col items-center justify-center gap-0.5 border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-white/5 cursor-pointer';
                    });
                    chip.className = 'share-style-chip px-2.5 py-2 rounded-xl text-xs font-semibold border transition text-center flex flex-col items-center justify-center gap-0.5 bg-brand-gold/15 text-brand-gold border-brand-gold shadow-sm cursor-pointer';

                    if (textarea && copyTemplates[style]) {
                        textarea.value = copyTemplates[style];
                    }
                });
            });

            // Función para obtener texto actual
            const getShareText = () => textarea ? textarea.value.trim() : copyTemplates[currentStyle];

            // Copiar al portapapeles con feedback accesible
            if (copyBtn) {
                copyBtn.addEventListener('click', async () => {
                    const text = getShareText();
                    try {
                        if (navigator.clipboard && navigator.clipboard.writeText) {
                            await navigator.clipboard.writeText(text);
                        } else {
                            const ta = document.createElement('textarea');
                            ta.value = text;
                            document.body.appendChild(ta);
                            ta.select();
                            document.execCommand('copy');
                            document.body.removeChild(ta);
                        }
                        this.alerts.success('¡Mensaje copiado al portapapeles!');
                        const origHtml = copyBtn.innerHTML;
                        copyBtn.innerHTML = '<span class="text-emerald-500 font-bold">✓ ¡Copiado!</span>';
                        setTimeout(() => { copyBtn.innerHTML = origHtml; }, 2500);
                    } catch (e) {
                        this.alerts.error('No se pudo copiar el texto.');
                    }
                });
            }

            // WhatsApp
            if (waBtn) {
                waBtn.addEventListener('click', () => {
                    const text = getShareText();
                    const waUrl = 'https://api.whatsapp.com/send?text=' + encodeURIComponent(text);
                    window.open(waUrl, '_blank', 'noopener,noreferrer');
                });
            }

            // Web Share API
            if (nativeBtn) {
                nativeBtn.addEventListener('click', async () => {
                    const text = getShareText();
                    if (navigator.share) {
                        try {
                            await navigator.share({
                                title: 'Experiencia en Carolina Mora Estética',
                                text: text,
                                url: shareUrl
                            });
                            this.alerts.success('¡Gracias por compartir!');
                        } catch (err) {
                            if (err.name !== 'AbortError') {
                                console.warn('Web Share falló', err);
                            }
                        }
                    } else {
                        // Fallback si el navegador no soporta Web Share API
                        if (copyBtn) copyBtn.click();
                        this.alerts.info('Usa WhatsApp, Facebook o copia el mensaje para compartir en tu app favorita.');
                    }
                });
            }

            // Facebook
            if (fbBtn) {
                fbBtn.addEventListener('click', () => {
                    const text = getShareText();
                    const fbUrl = 'https://www.facebook.com/sharer/sharer.php?u=' + encodeURIComponent(shareUrl) + '&quote=' + encodeURIComponent(text);
                    window.open(fbUrl, '_blank', 'noopener,noreferrer,width=600,height=500');
                });
            }

            // Twitter / X
            if (twBtn) {
                twBtn.addEventListener('click', () => {
                    const text = getShareText();
                    const tweetText = text.length > 250 ? text.substring(0, 240) + '...' : text;
                    const twUrl = 'https://twitter.com/intent/tweet?text=' + encodeURIComponent(tweetText) + '&hashtags=CarolinaMoraEstetica,Belleza,Estetica';
                    window.open(twUrl, '_blank', 'noopener,noreferrer,width=600,height=500');
                });
            }
        }, 120);
    }

    cancelAppointment(id) {
        this.modal.open({
            title: '<i class="fas fa-exclamation-triangle text-rose-500 mr-2"></i>Cancelar Cita',
            body: `
                <div class="space-y-4">
                    <p class="text-sm text-slate-600 dark:text-slate-300">
                        ¿Estás segura de que deseas cancelar la cita <strong class="text-rose-600 dark:text-rose-400">#${escapeHtml(String(id))}</strong>? Esta acción no se puede revertir.
                    </p>
                    <div>
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">
                            Motivo de cancelación <span class="text-slate-400 font-normal lowercase">(opcional)</span>
                        </label>
                        <textarea id="cancelReasonInput" rows="3" placeholder="Ej: Imprevisto laboral, viaje de última hora, cambio de planes..."
                            class="app-input w-full px-3 py-2.5 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 text-xs resize-none"></textarea>
                    </div>
                    <p class="text-[11px] text-slate-400 italic">
                        <i class="fas fa-info-circle mr-1 text-brand-cyan"></i> Recuerda que las cancelaciones deben realizarse con al menos 24 horas de anticipación.
                    </p>
                </div>
            `,
            buttons: [
                {
                    label: 'No, mantener cita',
                    class: 'px-4 py-2 border-2 border-slate-300 dark:border-white/20 text-slate-600 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-slate-100 dark:hover:bg-white/10 transition'
                },
                {
                    label: '<i class="fas fa-times mr-1.5"></i>Sí, cancelar cita',
                    class: 'px-4 py-2 bg-rose-500 text-white text-sm font-semibold rounded-xl hover:bg-rose-600 transition shadow-sm',
                    onClick: () => {
                        const reasonEl = document.getElementById('cancelReasonInput');
                        const reason = reasonEl ? reasonEl.value.trim() : '';
                        this.doCancel(id, reason);
                    },
                    close: false
                }
            ]
        });
    }

    async doCancel(id, reason = '') {
        this.modal.close();
        this.alerts.info('Procesando cancelación...');

        try {
            await this.api.delete('/booking/appointments/' + id, reason ? { reason } : null);
            this.alerts.success('Cita cancelada exitosamente.');
            this.citasLoaded = false;
            await this.load();
        } catch (error) {
            this.alerts.error(escapeHtml(error.message));
        }
    }

    rescheduleAppointment(id, apptData) {
        // Calcular la duración de la cita desde los datos disponibles
        const duration = (apptData && apptData.duration_minutes) ? parseInt(apptData.duration_minutes, 10) : 30;
        const serviceName = (apptData && (apptData.service_name || apptData.servicio_nombre || apptData.service)) || 'el servicio';
        const professionalId = (apptData && (apptData.professional_profile_id || apptData.professional_id)) || null;
        const branchId = (apptData && (apptData.branch_id || apptData.branch)) || (window.AppClient && window.AppClient.catalogView ? window.AppClient.catalogView.selectedBranchId : 1) || 1;

        const today = new Date();
        const minDate = today.toISOString().split('T')[0]; // min: hoy
        const defaultReschedDate = AppClient.catalogView.getNextWorkingDate(today);
        const maxDate = new Date(today.getTime() + 60 * 24 * 60 * 60 * 1000).toISOString().split('T')[0]; // max: 60 días

        // Estado interno del modal de reprogramación
        let reschedSelectedTime = null;
        let reschedSelectedDate = defaultReschedDate;

        const bodyHTML = `
            <div class="space-y-4">
                <!-- Información de la cita -->
                <div class="flex items-center gap-3 p-3 bg-amber-50 dark:bg-amber-900/20 rounded-xl border border-amber-200 dark:border-amber-800/30">
                    <i class="fas fa-calendar-alt text-amber-500 text-xl flex-shrink-0"></i>
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-amber-800 dark:text-amber-300 truncate">Reprogramar: ${escapeHtml(serviceName)}</p>
                        <p class="text-[11px] text-amber-700 dark:text-amber-400 mt-0.5">Selecciona una nueva fecha y hora disponible</p>
                    </div>
                </div>

                <!-- Selector de Fecha -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Nueva Fecha (Lunes a Sábado)</label>
                    <input type="date" id="reschedDate" min="${minDate}" max="${maxDate}" value="${defaultReschedDate}"
                        class="app-input w-full px-4 py-3 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 font-medium">
                </div>

                <!-- Horarios Disponibles -->
                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Horarios Disponibles</label>
                        <span class="text-[11px] text-slate-400">Turnos de ${duration} min</span>
                    </div>
                    <div class="grid grid-cols-3 sm:grid-cols-4 gap-2 max-h-44 overflow-y-auto p-1" id="reschedTimeSlots">
                        <div class="col-span-3 sm:col-span-4 flex items-center justify-center gap-2 py-4 text-xs text-slate-500 dark:text-slate-400">
                            <i class="fas fa-spinner fa-spin text-brand-cyan"></i> Consultando disponibilidad...
                        </div>
                    </div>
                </div>

                <!-- Motivo de reprogramación (opcional) -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-2">Motivo (opcional)</label>
                    <textarea id="reschedReason" rows="2" placeholder="Ej: Cambio en mis horarios laborales..."
                        class="app-input w-full px-4 py-3 bg-white dark:bg-white/5 border border-slate-200 dark:border-white/10 rounded-xl text-slate-700 dark:text-slate-300 resize-none"></textarea>
                </div>
            </div>
        `;

        this.modal.open({
            title: `<i class="fas fa-calendar-alt mr-2 text-brand-cyan"></i>Reprogramar Cita #${id}`,
            body: bodyHTML,
            buttons: [
                {
                    label: 'Cancelar',
                    class: 'px-4 py-2 border-2 border-slate-300 dark:border-white/20 text-slate-600 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-slate-100 dark:hover:bg-white/10 transition'
                },
                {
                    label: '<i class="fas fa-check mr-1.5"></i>Confirmar Reprogramación',
                    class: 'px-4 py-2 bg-brand-cyan text-white font-semibold text-sm rounded-xl hover:bg-brand-cyanHover transition shadow-sm',
                    onClick: async () => {
                        const dateVal  = document.getElementById('reschedDate')?.value || '';
                        const reasonEl = document.getElementById('reschedReason');
                        const reason   = reasonEl ? reasonEl.value.trim() : '';

                        if (!dateVal) {
                            this.alerts.warning('Por favor selecciona una fecha.');
                            return;
                        }
                        if (AppClient.catalogView.isSunday(dateVal)) {
                            this.alerts.warning('La estética permanece cerrada los domingos. Por favor selecciona una fecha de Lunes a Sábado.');
                            return;
                        }
                        if (!reschedSelectedTime) {
                            this.alerts.warning('Por favor selecciona un horario disponible.');
                            return;
                        }

                        this.modal.close();
                        this.alerts.info('Reprogramando tu cita...');

                        try {
                            await this.api.patch('/booking/appointments/' + id + '/reschedule', {
                                scheduled_date: dateVal,
                                scheduled_time: reschedSelectedTime,
                                reason: reason || undefined
                            });

                            this.alerts.success(`¡Cita reprogramada para el ${escapeHtml(dateVal)} a las ${escapeHtml(reschedSelectedTime)}!`);
                            this.citasLoaded = false;
                            await this.load();
                        } catch (error) {
                            if (error.status === 409 || (error.message && error.message.toLowerCase().includes('conflicto'))) {
                                this.alerts.warning('El horario seleccionado ya fue tomado por otro cliente. Por favor elige otro turno.');
                                this.rescheduleAppointment(id, apptData);
                            } else {
                                this.alerts.error(escapeHtml(error.message));
                            }
                        }
                    },
                    close: false
                }
            ]
        });

        // Función auxiliar interna para cargar slots de reprogramación
        const loadReschedSlots = async (date) => {
            const container = document.getElementById('reschedTimeSlots');
            if (!container) return;

            if (!professionalId || !date) {
                container.innerHTML = `
                    <div class="col-span-3 sm:col-span-4 p-3 text-center text-xs text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-white/5 rounded-xl border border-slate-200 dark:border-white/10">
                        <i class="fas fa-info-circle mr-1 text-brand-cyan"></i> No se pudo identificar al profesional para consultar su disponibilidad.
                    </div>
                `;
                return;
            }

            // Validación en cliente: Domingos cerrado
            if (AppClient.catalogView.isSunday(date)) {
                container.innerHTML = `
                    <div class="col-span-3 sm:col-span-4 p-3.5 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/30 rounded-xl text-center">
                        <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">
                            <i class="fas fa-calendar-times mr-1"></i> La estética permanece cerrada los domingos
                        </p>
                        <p class="text-[11px] text-amber-700 dark:text-amber-400 mt-1">
                            Nuestro horario de atención es de Lunes a Sábado de 08:00 a 18:00. Por favor selecciona otra fecha.
                        </p>
                    </div>
                `;
                reschedSelectedTime = null;
                return;
            }

            container.innerHTML = `
                <div class="col-span-3 sm:col-span-4 flex items-center justify-center gap-2 py-4 text-xs text-slate-500 dark:text-slate-400">
                    <i class="fas fa-spinner fa-spin text-brand-cyan"></i> Consultando disponibilidad en tiempo real...
                </div>
            `;

            try {
                const endpoint = `/catalog/professionals/${professionalId}/schedules?date=${encodeURIComponent(date)}&duration=${duration}&branch_id=${branchId}`;
                const response = await this.api.get(endpoint);
                const dataObj = response.data || response;

                // Verificar si el backend indica día no laborable (ej: festivo oficial)
                if (dataObj && dataObj.is_working_day === false) {
                    const closureReason = dataObj.closure_reason || response.message || 'La estética no presta atención en esta fecha.';
                    container.innerHTML = `
                        <div class="col-span-3 sm:col-span-4 p-3.5 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/30 rounded-xl text-center">
                            <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">
                                <i class="fas fa-calendar-day mr-1"></i> ${escapeHtml(closureReason)}
                            </p>
                            <p class="text-[11px] text-amber-700 dark:text-amber-400 mt-1">
                                Atendemos de Lunes a Sábado de 08:00 a 18:00 (excepto días festivos). Por favor selecciona un día hábil.
                            </p>
                        </div>
                    `;
                    reschedSelectedTime = null;
                    return;
                }

                const slots = (dataObj && Array.isArray(dataObj.slots))
                    ? dataObj.slots
                    : ((Array.isArray(response.slots)) ? response.slots : []);

                if (slots.length === 0) {
                    container.innerHTML = `
                        <div class="col-span-3 sm:col-span-4 p-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/30 rounded-xl text-center">
                            <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">
                                <i class="fas fa-clock mr-1"></i> Sin disponibilidad para esta fecha
                            </p>
                            <p class="text-[11px] text-amber-700 dark:text-amber-400 mt-1">El profesional no tiene turnos libres. Elige otra fecha.</p>
                        </div>
                    `;
                    reschedSelectedTime = null;
                    return;
                }

                container.innerHTML = slots.map(slot => `
                    <button type="button"
                        class="resched-slot-btn px-3 py-2 border border-slate-200 dark:border-white/10 rounded-lg text-xs font-semibold text-slate-700 dark:text-slate-300 hover:bg-brand-cyanLight hover:text-brand-cyan hover:border-brand-cyan transition"
                        data-slot="${slot}"
                        onclick="CitasView._reschedSelectSlot('${slot}')">
                        ${slot}
                    </button>
                `).join('');

                // Mantener la hora previa seleccionada si sigue disponible
                if (reschedSelectedTime && slots.includes(reschedSelectedTime)) {
                    CitasView._reschedSelectSlot(reschedSelectedTime);
                } else {
                    reschedSelectedTime = null;
                }

            } catch (error) {
                container.innerHTML = `
                    <div class="col-span-3 sm:col-span-4 p-3 bg-rose-50 dark:bg-rose-900/20 border border-rose-200 dark:border-rose-800/30 rounded-xl text-center">
                        <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">
                            <i class="fas fa-exclamation-triangle mr-1"></i> Error al consultar horarios
                        </p>
                        <p class="text-[11px] text-rose-600 dark:text-rose-400 mt-1">${escapeHtml(error.message)}</p>
                    </div>
                `;
                reschedSelectedTime = null;
            }
        };

        // Función estática accesible desde el HTML inline generado dinámicamente
        CitasView._reschedSelectSlot = (slot) => {
            reschedSelectedTime = slot;
            document.querySelectorAll('.resched-slot-btn').forEach(btn => {
                const isActive = btn.getAttribute('data-slot') === slot;
                if (isActive) {
                    btn.classList.add('bg-brand-cyan', 'text-white', 'border-brand-cyan', 'shadow-sm');
                    btn.classList.remove('text-slate-700', 'dark:text-slate-300', 'border-slate-200', 'dark:border-white/10');
                } else {
                    btn.classList.remove('bg-brand-cyan', 'text-white', 'border-brand-cyan', 'shadow-sm');
                    btn.classList.add('text-slate-700', 'dark:text-slate-300', 'border-slate-200', 'dark:border-white/10');
                }
            });
        };

        // Cargar slots al abrir el modal sincronizado con defaultReschedDate
        setTimeout(() => {
            loadReschedSlots(defaultReschedDate);

            // Listener reactivo para cambio de fecha
            const dateInput = document.getElementById('reschedDate');
            if (dateInput) {
                dateInput.addEventListener('change', (e) => {
                    reschedSelectedTime = null;
                    loadReschedSlots(e.target.value);
                });
            }
        }, 80);
    }

    openAppointmentDetailModal(appt) {
        const id = appt.id || appt.appointment_id;
        const status = (appt.status || appt.estado || '').toLowerCase();
        const durationMins = parseInt(appt.duration_minutes, 10) || 30;
        const durationFormatted = formatDuration(durationMins);
        const time = appt.time || '';
        const endTime = calculateEndTime(time, durationMins);
        const time12 = formatTime12h(time);
        const endTime12 = formatTime12h(endTime);
        const profName = appt.professional_name || 'Especialista Asignado';
        const profBio = appt.professional_bio || '';
        const price = (appt.price || appt.precio || 0).toLocaleString('es-CO', { style: 'currency', currency: 'COP', minimumFractionDigits: 0 });

        const STATUS_CONFIG = {
            'pending':     { label: 'Pendiente',   cls: 'bg-amber-100 text-amber-700 border-amber-300' },
            'confirmed':   { label: 'Confirmada',  cls: 'bg-blue-100 text-blue-700 border-blue-300' },
            'in_progress': { label: 'En progreso', cls: 'bg-cyan-100 text-cyan-700 border-cyan-300' },
            'completed':   { label: 'Completada',  cls: 'bg-emerald-100 text-emerald-700 border-emerald-300' },
            'completada':  { label: 'Completada',  cls: 'bg-emerald-100 text-emerald-700 border-emerald-300' },
            'cancelled':   { label: 'Cancelada',   cls: 'bg-rose-100 text-rose-700 border-rose-300' },
            'noshow':      { label: 'No asistió',  cls: 'bg-slate-100 text-slate-500 border-slate-300' },
        };
        const statusCfg = STATUS_CONFIG[status] || { label: status, cls: 'bg-slate-100 text-slate-500 border-slate-300' };

        // Rating section
        let ratingSection = '';
        if ((status === 'completed' || status === 'completada') && appt.rating_score) {
            const stars = parseInt(appt.rating_score, 10);
            const starsStr = '⭐'.repeat(Math.min(5, Math.max(1, stars)));
            ratingSection = `
                <div class="p-3 bg-amber-50 dark:bg-amber-950/20 border border-amber-200/60 dark:border-amber-900/40 rounded-xl">
                    <div class="flex items-center justify-between mb-1">
                        <p class="text-[10px] uppercase tracking-wider font-bold text-slate-400">Tu Calificación</p>
                        <button type="button" class="text-[11px] font-semibold text-brand-gold hover:underline flex items-center gap-1 cursor-pointer" id="btnShareFromDetailBadge">
                            <svg class="w-3 h-3 fill-none stroke-current" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z"/></svg>
                            <span>Compartir</span>
                        </button>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="text-base">${starsStr}</span>
                        <span class="text-xs font-semibold text-amber-600">${escapeHtml(String(appt.rating_score))}/5</span>
                    </div>
                    ${appt.rating_comments ? `<p class="text-[11px] text-slate-500 dark:text-slate-400 italic mt-1 break-words">"${escapeHtml(appt.rating_comments)}"</p>` : ''}
                </div>`;
        }

        // Cancellation reason section
        let cancelSection = '';
        if (appt.cancellation_reason && appt.cancellation_reason.trim() !== '') {
            cancelSection = `
                <div class="p-3 bg-rose-50 dark:bg-rose-950/20 border border-rose-200/60 dark:border-rose-900/40 rounded-xl">
                    <p class="text-[10px] uppercase tracking-wider font-bold text-rose-400 mb-1"><i class="fas fa-info-circle mr-1"></i>Motivo de Cancelación</p>
                    <p class="text-xs text-rose-700 dark:text-rose-300 break-words">${escapeHtml(appt.cancellation_reason)}</p>
                </div>`;
        }

        // Client notes section
        let notesSection = '';
        if (appt.notes && appt.notes.trim() !== '') {
            notesSection = `
                <div class="p-3 bg-amber-50/50 dark:bg-amber-950/10 border border-amber-200/40 dark:border-amber-900/30 rounded-xl">
                    <p class="text-[10px] uppercase tracking-wider font-bold text-slate-400 mb-1"><i class="fas fa-sticky-note mr-1 text-amber-500"></i>Notas del Cliente</p>
                    <p class="text-xs text-slate-600 dark:text-slate-300 italic break-words">${escapeHtml(appt.notes)}</p>
                </div>`;
        }

        // Booking date section
        let createdSection = '';
        if (appt.created_at) {
            const createdDate = new Date(appt.created_at).toLocaleDateString('es-CO', { year: 'numeric', month: 'long', day: 'numeric' });
            createdSection = `
                <div>
                    <p class="text-[10px] uppercase tracking-wider font-bold text-slate-400">Fecha de Reserva</p>
                    <p class="font-semibold text-slate-700 dark:text-slate-200">${escapeHtml(createdDate)}</p>
                </div>`;
        }

        const bodyHTML = `
            <div class="space-y-3 pb-1">
                <div class="flex items-center justify-between">
                    <span class="text-xs text-slate-400 font-semibold">Cita <strong class="text-cyan-500">#${escapeHtml(String(id))}</strong></span>
                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border ${statusCfg.cls}">${escapeHtml(statusCfg.label)}</span>
                </div>
                <div class="bg-slate-50 dark:bg-white/5 border border-slate-100 dark:border-white/5 rounded-2xl p-4 space-y-3 text-xs">
                    <div class="flex items-start gap-2.5">
                        <div class="w-7 h-7 rounded-lg bg-cyan-100 dark:bg-cyan-900/30 flex items-center justify-center text-cyan-600 flex-shrink-0 mt-0.5"><i class="fas fa-spa text-xs"></i></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[10px] uppercase tracking-wider font-bold text-slate-400">Tratamiento</p>
                            <p class="font-bold text-slate-800 dark:text-white truncate">${escapeHtml(appt.service_name || 'Servicio')}</p>
                            ${appt.category ? `<p class="text-[11px] text-slate-400">${escapeHtml(appt.category)}</p>` : ''}
                            <p class="text-[11px] text-slate-400 mt-0.5"><i class="fas fa-clock mr-1"></i>${escapeHtml(durationFormatted)}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-2.5">
                        <div class="w-7 h-7 rounded-lg bg-cyan-100 dark:bg-cyan-900/30 flex items-center justify-center text-cyan-600 flex-shrink-0 mt-0.5"><i class="fas fa-user-md text-xs"></i></div>
                        <div class="flex-1 min-w-0">
                            <p class="text-[10px] uppercase tracking-wider font-bold text-slate-400">Especialista</p>
                            <p class="font-semibold text-slate-700 dark:text-slate-200 truncate">${escapeHtml(profName)}</p>
                            ${profBio ? `<p class="text-[11px] text-slate-400 truncate">${escapeHtml(profBio)}</p>` : ''}
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100 dark:border-white/5">
                        <div>
                            <p class="text-[10px] uppercase tracking-wider font-bold text-slate-400">Fecha</p>
                            <p class="font-semibold text-slate-700 dark:text-slate-200">${escapeHtml(appt.fecha_formateada || appt.date || '')}</p>
                        </div>
                        <div>
                            <p class="text-[10px] uppercase tracking-wider font-bold text-slate-400">Horario</p>
                            <p class="font-semibold text-slate-700 dark:text-slate-200">${escapeHtml(time12)} – ${escapeHtml(endTime12)}</p>
                            <p class="text-[11px] text-slate-400">${escapeHtml(time)} – ${escapeHtml(endTime)}</p>
                        </div>
                        ${appt.branch_name ? `
                        <div>
                            <p class="text-[10px] uppercase tracking-wider font-bold text-slate-400">Sede</p>
                            <p class="font-semibold text-slate-700 dark:text-slate-200 truncate">${escapeHtml(appt.branch_name)}</p>
                        </div>` : ''}
                        <div>
                            <p class="text-[10px] uppercase tracking-wider font-bold text-slate-400">Inversión</p>
                            <p class="font-bold text-slate-800 dark:text-white">${escapeHtml(price)}</p>
                        </div>
                        ${createdSection}
                    </div>
                </div>
                ${notesSection}
                ${cancelSection}
                ${ratingSection}
            </div>`;

        const buttons = [
            { label: 'Cerrar', class: 'px-4 py-2 border-2 border-slate-300 dark:border-white/20 text-slate-600 dark:text-slate-300 text-sm font-semibold rounded-xl hover:bg-slate-100 dark:hover:bg-white/10 transition' }
        ];

        if (status === 'pending' || status === 'confirmed') {
            buttons.push({
                label: '<i class="fas fa-times mr-1.5"></i>Cancelar Cita',
                class: 'px-4 py-2 border border-rose-300 dark:border-rose-700/50 text-rose-600 dark:text-rose-400 font-semibold text-sm rounded-xl hover:bg-rose-50 dark:hover:bg-rose-950/20 transition',
                onClick: () => { this.modal.close(); this.cancelAppointment(id); },
                close: false
            });
            buttons.push({
                label: '<i class="fas fa-calendar-alt mr-1.5"></i>Reprogramar',
                class: 'px-4 py-2 bg-cyan-500 text-white font-semibold text-sm rounded-xl hover:bg-cyan-600 transition',
                onClick: () => { this.modal.close(); this.rescheduleAppointment(id, appt); },
                close: false
            });
        }

        if ((status === 'completed' || status === 'completada') && !appt.rating_score) {
            buttons.push({
                label: '⭐ Calificar',
                class: 'px-4 py-2 bg-amber-500 text-white font-semibold text-sm rounded-xl hover:bg-amber-600 transition cursor-pointer',
                onClick: () => { this.modal.close(); this.openRatingModal(id, appt.service_name || 'el servicio'); },
                close: false
            });
        }

        if ((status === 'completed' || status === 'completada') && appt.rating_score) {
            buttons.push({
                label: '📢 Compartir Reseña',
                class: 'px-4 py-2 bg-brand-gold text-white font-semibold text-sm rounded-xl hover:brightness-110 transition shadow-sm cursor-pointer',
                onClick: () => {
                    this.modal.close();
                    this.openShareReviewModal({
                        appointmentId: id,
                        serviceName: appt.service_name || 'el servicio',
                        score: parseInt(appt.rating_score, 10),
                        comments: appt.rating_comments || ''
                    });
                },
                close: false
            });
        }

        this.modal.open({ title: 'Ficha de Cita', body: bodyHTML, buttons });

        setTimeout(() => {
            const shareFromBadge = document.getElementById('btnShareFromDetailBadge');
            if (shareFromBadge) {
                shareFromBadge.addEventListener('click', () => {
                    this.modal.close();
                    this.openShareReviewModal({
                        appointmentId: id,
                        serviceName: appt.service_name || 'el servicio',
                        score: parseInt(appt.rating_score, 10),
                        comments: appt.rating_comments || ''
                    });
                });
            }
        }, 100);
    }
}

/* ============================================================
   8. DARK MODE MANAGER (F-14)
   Gestiona el toggle claro/oscuro de la PWA cliente.
   Sin cambios en backend — preferencia 100% local en localStorage.
   ============================================================ */
class DarkModeManager {

    /** Lee el tema actual guardado en localStorage (default: 'light') */
    static getCurrentTheme() {
        return localStorage.getItem('theme') || 'light';
    }

    /**
     * Aplica el tema dado al <html>, lo persiste en localStorage
     * y sincroniza la UI del toggle en Mi Perfil.
     * @param {'light'|'dark'} theme
     */
    static applyTheme(theme) {
        const html = document.documentElement;
        if (theme === 'dark') {
            html.classList.add('dark');
        } else {
            html.classList.remove('dark');
        }
        localStorage.setItem('theme', theme);
        DarkModeManager._syncToggleUI(theme);
    }

    /** Alterna entre light y dark */
    static toggle() {
        const next = DarkModeManager.getCurrentTheme() === 'dark' ? 'light' : 'dark';
        DarkModeManager.applyTheme(next);
    }

    /**
     * Sincroniza el estado visual del toggle switch y sus etiquetas
     * con el tema provisto. Tolerante a DOM ausente (sección no visible).
     * @param {'light'|'dark'} theme
     */
    static _syncToggleUI(theme) {
        const btn   = document.getElementById('darkModeToggleBtn');
        const thumb = document.getElementById('darkModeThumb');
        const icon  = document.getElementById('darkModeIcon');
        const label = document.getElementById('darkModeLabel');

        if (!btn) return; // La tarjeta puede no estar en el DOM si aún no se navegó a Perfil

        const isDark = theme === 'dark';

        // Estado ARIA del switch
        btn.setAttribute('aria-checked', String(isDark));

        // Color de la píldora del toggle
        btn.classList.toggle('bg-brand-cyan',    isDark);
        btn.classList.toggle('border-brand-cyan', isDark);
        btn.classList.toggle('bg-slate-200',     !isDark);
        btn.classList.toggle('border-slate-200',  !isDark);

        // Posición y emoji del thumb
        if (thumb) {
            thumb.textContent = isDark ? '🌙' : '☀️';
            thumb.classList.toggle('translate-x-7', isDark);
            thumb.classList.toggle('translate-x-0', !isDark);
        }

        // Ícono y texto de estado
        if (icon)  icon.textContent  = isDark ? '🌙' : '☀️';
        if (label) label.textContent = isDark ? 'Oscuro' : 'Claro';
    }

    /**
     * Inicializa el toggle: sincroniza la UI con el estado actual de localStorage
     * y registra el listener de click (con guardia anti-duplicados).
     * Debe llamarse tras el render del DOM de Mi Perfil.
     */
    static init() {
        DarkModeManager._syncToggleUI(DarkModeManager.getCurrentTheme());

        const btn = document.getElementById('darkModeToggleBtn');
        if (btn && !btn._darkModeListenerAttached) {
            btn.addEventListener('click', () => DarkModeManager.toggle());
            btn._darkModeListenerAttached = true;
        }
    }
}

/* ============================================================
   9. PROFILE VIEW
   ============================================================ */
class ProfileView {
    constructor(api, store, alerts) {
        this.api = api;
        this.store = store;
        this.alerts = alerts;
        this.profileLoaded = false;
    }

    async load() {
        if (this.profileLoaded) return;

        try {
            const result = await this.api.get('/auth/me');
            const data = result.data || result;
            const user = data.user || data;

            const firstName = user.first_name || '';
            const lastName = user.last_name || '';
            const name = user.name || (firstName + ' ' + lastName).trim() || user.username || user.email || '';
            const email = user.email || '';
            const phone = user.phone || '';

            document.getElementById('profileFirstName').value = firstName;
            document.getElementById('profileLastName').value = lastName;
            document.getElementById('profileCorreo').value = email;
            document.getElementById('profileTelefono').value = phone;
            document.getElementById('profileName').textContent = name || 'Cliente';
            document.getElementById('headerUserName').textContent = firstName || name.split(' ')[0] || 'Cliente';

            // Cargar Ficha de Salud y Preferencias (MEDIO-04)
            const allergies = user.medical_notes_allergies || '';
            const preferences = user.preferences || user.consumption_preferences || '';
            const allergiesEl = document.getElementById('profileAllergies');
            const preferencesEl = document.getElementById('profilePreferences');
            if (allergiesEl) allergiesEl.value = allergies;
            if (preferencesEl) preferencesEl.value = preferences;

            localStorage.setItem('user_name', name);
            localStorage.setItem('user_email', email);
            localStorage.setItem('user_allergies', allergies);
            localStorage.setItem('user_preferences', preferences);

            this.store.setState({ profile: user, user: { name, email, allergies, preferences } });
            this.profileLoaded = true;
            if (AppClient.notificationManager) {
                AppClient.notificationManager.updateUI();
            }
            if (AppClient.loyaltyManager) {
                AppClient.loyaltyManager.render();
            }
            // F-14: Sincronizar el toggle de dark mode con el tema actual
            DarkModeManager.init();
        } catch (error) {
            // Fallback to localStorage if API fails
            const name = localStorage.getItem('user_name') || '';
            const email = localStorage.getItem('user_email') || '';
            const allergies = localStorage.getItem('user_allergies') || '';
            const preferences = localStorage.getItem('user_preferences') || '';

            document.getElementById('profileFirstName').value = name.split(' ')[0] || '';
            document.getElementById('profileLastName').value = name.split(' ').slice(1).join(' ') || '';
            document.getElementById('profileCorreo').value = email;
            document.getElementById('profileName').textContent = name || 'Cliente';
            document.getElementById('headerUserName').textContent = name.split(' ')[0] || 'Cliente';

            const allergiesEl = document.getElementById('profileAllergies');
            const preferencesEl = document.getElementById('profilePreferences');
            if (allergiesEl) allergiesEl.value = allergies;
            if (preferencesEl) preferencesEl.value = preferences;

            this.profileLoaded = true;
            if (AppClient.notificationManager) {
                AppClient.notificationManager.updateUI();
            }
            if (AppClient.loyaltyManager) {
                AppClient.loyaltyManager.render();
            }
            // F-14: Sincronizar el toggle de dark mode (fallback offline)
            DarkModeManager.init();
        }
    }

    async save() {
        const btnGuardar = document.getElementById('btnGuardarPerfil');

        const newFirstName = document.getElementById('profileFirstName').value.trim();
        const newLastName = document.getElementById('profileLastName').value.trim();
        const newPhone = document.getElementById('profileTelefono').value.trim();
        const newEmail = document.getElementById('profileCorreo').value.trim();
        const allergiesEl = document.getElementById('profileAllergies');
        const preferencesEl = document.getElementById('profilePreferences');
        const newAllergies = allergiesEl ? allergiesEl.value.trim() : '';
        const newPreferences = preferencesEl ? preferencesEl.value.trim() : '';

        // Validaciones robustas del lado del cliente
        if (newFirstName.length < 2 || newLastName.length < 2) {
            this.alerts.error('El nombre y el apellido deben tener al menos 2 caracteres.');
            return;
        }

        if (newPhone && !/^[0-9+\-\s()]{7,20}$/.test(newPhone)) {
            this.alerts.error('El número de teléfono ingresado no tiene un formato válido.');
            return;
        }

        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(newEmail)) {
            this.alerts.error('El correo electrónico ingresado no es válido.');
            return;
        }

        const newName = (newFirstName + ' ' + newLastName).trim();

        btnGuardar.disabled = true;
        btnGuardar.textContent = 'Actualizando...';

        try {
            await this.api.patch('/auth/me', {
                first_name: newFirstName,
                last_name: newLastName,
                email: newEmail,
                phone: newPhone,
                medical_notes_allergies: newAllergies,
                preferences: newPreferences
            });

            localStorage.setItem('user_name', newName);
            localStorage.setItem('user_email', newEmail);
            localStorage.setItem('user_allergies', newAllergies);
            localStorage.setItem('user_preferences', newPreferences);
            document.getElementById('profileName').textContent = newName;
            document.getElementById('headerUserName').textContent = newFirstName || newName;

            this.alerts.success('¡Perfil y ficha estética actualizados con éxito!');
        } catch (error) {
            // Fallback: save locally if API not available
            localStorage.setItem('user_name', newName);
            localStorage.setItem('user_email', newEmail);
            localStorage.setItem('user_allergies', newAllergies);
            localStorage.setItem('user_preferences', newPreferences);
            document.getElementById('profileName').textContent = newName;
            document.getElementById('headerUserName').textContent = newFirstName || newName;

            this.alerts.warning('Perfil guardado localmente. La sincronización con el servidor estará disponible próximamente.');
        } finally {
            btnGuardar.disabled = false;
            btnGuardar.textContent = 'Guardar Cambios';
        }
    }

    async changePassword() {
        const btnUpdate = document.getElementById('btnUpdatePassword');
        const currentPassEl = document.getElementById('currentPasswordInput');
        const newPassEl = document.getElementById('newPasswordInput');
        const confirmPassEl = document.getElementById('confirmPasswordInput');

        if (!currentPassEl || !newPassEl || !confirmPassEl || !btnUpdate) return;

        const currentPass = currentPassEl.value;
        const newPass = newPassEl.value;
        const confirmPass = confirmPassEl.value;

        if (!currentPass) {
            this.alerts.warning('Por favor ingresa tu contraseña actual.');
            currentPassEl.focus();
            return;
        }

        if (newPass.length < 6) {
            this.alerts.warning('La nueva contraseña debe tener al menos 6 caracteres.');
            newPassEl.focus();
            return;
        }

        if (newPass !== confirmPass) {
            this.alerts.warning('La nueva contraseña y su confirmación no coinciden.');
            confirmPassEl.focus();
            return;
        }

        if (newPass === currentPass) {
            this.alerts.warning('La nueva contraseña debe ser diferente a la contraseña actual.');
            newPassEl.focus();
            return;
        }

        btnUpdate.disabled = true;
        btnUpdate.innerHTML = '<i class="fas fa-spinner fa-spin mr-1.5"></i>Actualizando...';

        try {
            await this.api.patch('/auth/me', {
                current_password: currentPass,
                password: newPass,
                password_confirmation: confirmPass
            });

            this.alerts.success('¡Tu contraseña ha sido actualizada exitosamente!');
            currentPassEl.value = '';
            newPassEl.value = '';
            confirmPassEl.value = '';
        } catch (error) {
            this.alerts.error(escapeHtml(error.message));
        } finally {
            btnUpdate.disabled = false;
            btnUpdate.innerHTML = '<i class="fas fa-key text-xs mr-1.5"></i>Actualizar Contraseña';
        }
    }
}

/* ============================================================
   8.5. PAGOS VIEW (Historial de Pagos y Comprobantes - F-10)
   ============================================================ */
class PagosView {
    constructor(api, store, alerts) {
        this.api = api;
        this.store = store;
        this.alerts = alerts;
        this.currentPage = 1;
        this.perPage = 10;
        this.totalPages = 1;
        this.totalPayments = 0;
        this.pagosLoaded = false;

        this.container = document.getElementById('pagosContainer');
        this.pagination = document.getElementById('pagosPagination');
        this.prevBtn = document.getElementById('pagosPrevBtn');
        this.nextBtn = document.getElementById('pagosNextBtn');
        this.pageInfo = document.getElementById('pagosPageInfo');
        this.totalCountBadge = document.getElementById('pagosTotalCount');
        this.summaryBadge = document.getElementById('pagosSummaryBadge');

        this.initEvents();
    }

    initEvents() {
        if (this.prevBtn) {
            this.prevBtn.addEventListener('click', () => {
                if (this.currentPage > 1) {
                    this.load(this.currentPage - 1);
                }
            });
        }
        if (this.nextBtn) {
            this.nextBtn.addEventListener('click', () => {
                if (this.currentPage < this.totalPages) {
                    this.load(this.currentPage + 1);
                }
            });
        }
    }

    async load(page = 1) {
        if (!this.container) return;
        this.currentPage = page;

        // Render loading spinner
        this.container.innerHTML = `
            <div class="flex flex-col items-center justify-center py-12 text-slate-400">
                <div class="w-8 h-8 border-3 border-brand-cyan border-t-transparent rounded-full animate-spin mb-3"></div>
                <p class="text-xs font-medium">Cargando tus comprobantes de pago...</p>
            </div>
        `;

        try {
            const res = await this.api.get(`/app/payments?page=${page}&per_page=${this.perPage}`);
            if (res && (res.success || Array.isArray(res.data))) {
                const payments = Array.isArray(res.data) ? res.data : [];
                const meta = res.meta || { total: payments.length, page: page, per_page: this.perPage, total_pages: 1 };
                
                // Guardar en caché offline (Skill 8)
                try {
                    localStorage.setItem('cme_pagos_cache', JSON.stringify({
                        timestamp: Date.now(),
                        payments: payments,
                        meta: meta
                    }));
                } catch (e) {
                    // Ignorar error de cuota de storage
                }

                this.render(payments, meta);
                this.pagosLoaded = true;
            } else {
                throw new Error(res.message || 'No se pudo obtener el historial de pagos');
            }
        } catch (error) {
            // Intentar cargar desde caché offline (Skill 8)
            const cached = this.loadFromCache();
            if (cached && cached.payments && cached.payments.length > 0) {
                this.alerts.warning('Mostrando historial de pagos guardado localmente (modo sin conexión).');
                this.render(cached.payments, cached.meta);
                this.pagosLoaded = true;
                return;
            }

            this.renderError(error.message || 'Ocurrió un error al cargar los pagos.');
        }
    }

    loadFromCache() {
        try {
            const raw = localStorage.getItem('cme_pagos_cache');
            if (raw) return JSON.parse(raw);
        } catch (e) {
            return null;
        }
        return null;
    }

    render(payments, meta) {
        if (!this.container) return;

        this.totalPages = meta.total_pages || 1;
        this.totalPayments = meta.total || payments.length;

        // Actualizar badges de conteo
        if (this.totalCountBadge) {
            this.totalCountBadge.textContent = `${this.totalPayments} ${this.totalPayments === 1 ? 'pago' : 'pagos'}`;
        }
        if (this.summaryBadge) {
            this.summaryBadge.classList.toggle('hidden', this.totalPayments === 0);
        }

        // Estado vacío
        if (payments.length === 0) {
            this.container.innerHTML = `
                <div class="text-center py-12 px-4 bg-white dark:bg-white/5 rounded-2xl border border-slate-200 dark:border-white/10 shadow-sm">
                    <div class="w-16 h-16 rounded-full bg-slate-100 dark:bg-white/10 text-3xl flex items-center justify-center mx-auto mb-3">
                        💳
                    </div>
                    <h3 class="text-sm font-bold text-slate-800 dark:text-white mb-1">Sin pagos registrados</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-xs mx-auto">
                        Cuando realices o abones el pago de tus servicios en sucursal o en línea, verás tus facturas y comprobantes aquí.
                    </p>
                </div>
            `;
            if (this.pagination) this.pagination.classList.add('hidden');
            return;
        }

        // Renderizar lista de pagos
        this.container.innerHTML = '';
        payments.forEach(p => {
            const card = document.createElement('div');
            card.className = 'bg-white dark:bg-white/5 rounded-2xl p-4 shadow-sm border border-slate-200 dark:border-white/10 hover:border-brand-cyan/40 dark:hover:border-brand-cyan/40 transition duration-200';

            const methodConfig = this.getMethodConfig(p.payment_method);
            const statusConfig = this.getStatusConfig(p.payment_status);
            const formattedAmount = this.formatCurrency(p.amount);
            const formattedDate = this.formatDate(p.payment_date || p.scheduled_timestamp);

            card.innerHTML = `
                <div class="flex items-start justify-between gap-3 mb-2.5">
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 mb-0.5">
                            <span class="text-xs">${methodConfig.icon}</span>
                            <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400">
                                ${escapeHtml(methodConfig.label)}
                            </span>
                        </div>
                        <h3 class="font-bold text-sm text-slate-900 dark:text-white truncate">
                            ${escapeHtml(p.service_name || 'Servicio')}
                        </h3>
                    </div>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-bold ${statusConfig.class}">
                        ${statusConfig.icon} ${escapeHtml(statusConfig.label)}
                    </span>
                </div>

                <div class="grid grid-cols-2 gap-2 text-xs py-2 my-1 border-y border-slate-100 dark:border-white/5">
                    <div>
                        <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider">Monto Pagado</p>
                        <p class="text-base font-extrabold text-emerald-600 dark:text-emerald-400">
                            ${escapeHtml(formattedAmount)}
                        </p>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] text-slate-400 font-semibold uppercase tracking-wider">Fecha de Pago</p>
                        <p class="font-medium text-slate-700 dark:text-slate-300">
                            ${escapeHtml(formattedDate)}
                        </p>
                    </div>
                </div>

                <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 pt-1">
                    <div class="flex items-center gap-1.5 truncate">
                        <i class="fas fa-user-md text-brand-cyan text-xs"></i>
                        <span class="truncate">${escapeHtml(p.professional_name || 'Especialista asignado')}</span>
                    </div>
                    <div class="text-right flex-shrink-0 text-[10px] text-slate-400 font-mono">
                        Ref: #${escapeHtml(String(p.payment_id).padStart(5, '0'))}
                    </div>
                </div>

                ${p.transaction_reference ? `
                <div class="mt-2 pt-2 border-t border-dashed border-slate-100 dark:border-white/5 text-[10px] text-slate-400 font-mono truncate">
                    Comprobante Pasarela: <span class="text-slate-600 dark:text-slate-300">${escapeHtml(p.transaction_reference)}</span>
                </div>
                ` : ''}
            `;

            this.container.appendChild(card);
        });

        // Actualizar paginación
        if (this.pagination) {
            if (this.totalPages > 1) {
                this.pagination.classList.remove('hidden');
                if (this.pageInfo) {
                    this.pageInfo.textContent = `Página ${meta.page} de ${this.totalPages}`;
                }
                if (this.prevBtn) {
                    this.prevBtn.disabled = (meta.page <= 1);
                }
                if (this.nextBtn) {
                    this.nextBtn.disabled = (meta.page >= this.totalPages);
                }
            } else {
                this.pagination.classList.add('hidden');
            }
        }
    }

    renderError(message) {
        if (!this.container) return;
        this.container.innerHTML = `
            <div class="text-center py-10 px-4 bg-rose-50/50 dark:bg-rose-950/20 rounded-2xl border border-rose-200/50 dark:border-rose-800/30">
                <div class="text-2xl mb-2">⚠️</div>
                <h4 class="text-xs font-bold text-rose-700 dark:text-rose-400 mb-1">Error al consultar pagos</h4>
                <p class="text-xs text-rose-600/80 dark:text-rose-300 mb-3">${escapeHtml(message)}</p>
                <button id="pagosRetryBtn" class="px-4 py-1.5 rounded-xl bg-brand-cyan text-white text-xs font-semibold hover:bg-brand-cyanDark transition">
                    Reintentar
                </button>
            </div>
        `;
        // Ocultar badge de resumen en estado de error para evitar mostrar un "0 pagos" estático engañoso
        if (this.summaryBadge) {
            this.summaryBadge.classList.add('hidden');
        }
        if (this.totalCountBadge) {
            this.totalCountBadge.textContent = '0 pagos';
        }
        const retryBtn = document.getElementById('pagosRetryBtn');
        if (retryBtn) {
            retryBtn.addEventListener('click', () => this.load(this.currentPage));
        }
    }

    getMethodConfig(method) {
        const m = (method || '').toUpperCase();
        switch (m) {
            case 'CASH':
                return { icon: '💵', label: 'Efectivo en Caja' };
            case 'CARD':
                return { icon: '💳', label: 'Tarjeta Débito/Crédito' };
            case 'TRANSFER':
                return { icon: '🏦', label: 'Transferencia Bancaria' };
            case 'ONLINE':
                return { icon: '🌐', label: 'Pago En Línea' };
            default:
                return { icon: '💰', label: m || 'Pago' };
        }
    }

    getStatusConfig(status) {
        const s = (status || '').toUpperCase();
        switch (s) {
            case 'SUCCESS':
            case 'PAID':
            case 'COMPLETED':
                return {
                    icon: '✅',
                    label: 'Pagado',
                    class: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/30 dark:text-emerald-400 border border-emerald-200/50 dark:border-emerald-800/30'
                };
            case 'PENDING':
                return {
                    icon: '⏳',
                    label: 'Pendiente',
                    class: 'bg-amber-50 text-amber-600 dark:bg-amber-950/30 dark:text-amber-400 border border-amber-200/50 dark:border-amber-800/30'
                };
            case 'REFUNDED':
                return {
                    icon: '🔄',
                    label: 'Reembolsado',
                    class: 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300 border border-slate-200 dark:border-white/10'
                };
            case 'FAILED':
                return {
                    icon: '❌',
                    label: 'Fallido',
                    class: 'bg-rose-50 text-rose-600 dark:bg-rose-950/30 dark:text-rose-400 border border-rose-200/50 dark:border-rose-800/30'
                };
            default:
                return {
                    icon: 'ℹ️',
                    label: s || 'Registrado',
                    class: 'bg-slate-100 text-slate-600 dark:bg-white/10 dark:text-slate-300'
                };
        }
    }

    formatCurrency(val) {
        const num = parseFloat(val) || 0;
        return new Intl.NumberFormat('es-CO', {
            style: 'currency',
            currency: 'COP',
            maximumFractionDigits: 0
        }).format(num);
    }

    formatDate(dateStr) {
        if (!dateStr) return 'Fecha no disponible';
        try {
            const parts = dateStr.split(/[- :]/);
            if (parts.length >= 5) {
                const year = parts[0];
                const month = parts[1];
                const day = parts[2];
                const hours = parts[3];
                const minutes = parts[4];
                return `${day}/${month}/${year} ${hours}:${minutes}`;
            }
            return dateStr;
        } catch (e) {
            return dateStr;
        }
    }
}

/* ============================================================
   9. APP ROUTER (Section Navigation)
   ============================================================ */
class AppRouter {
    constructor(catalogView, citasView, pagosView, profileView, store) {
        this.catalogView = catalogView;
        this.citasView = citasView;
        this.pagosView = pagosView;
        this.profileView = profileView;
        this.store = store;
        this.sections = {
            Catalog: document.getElementById('sectionCatalog'),
            Citas: document.getElementById('sectionCitas'),
            Pagos: document.getElementById('sectionPagos'),
            Perfil: document.getElementById('sectionPerfil')
        };
        this.titles = { Catalog: 'Servicios', Citas: 'Mis Citas', Pagos: 'Mis Pagos', Perfil: 'Mi Perfil' };
    }

    navigate(section) {
        // Hide all sections
        Object.values(this.sections).forEach(s => {
            if (s) {
                s.classList.remove('visible');
                s.classList.add('hidden');
            }
        });

        // Show target
        if (this.sections[section]) {
            this.sections[section].classList.remove('hidden');
            this.sections[section].classList.add('visible');
        }

        // Update header
        const headerTitle = document.getElementById('headerTitle');
        if (headerTitle) headerTitle.textContent = this.titles[section] || 'Servicios';

        // Update nav
        const navItems = document.querySelectorAll('.nav-item');
        const sectionIndex = { Catalog: 0, Citas: 1, Pagos: 2, Perfil: 3 };
        navItems.forEach((item, i) => {
            item.classList.toggle('active', i === sectionIndex[section]);
        });

        // Lazy-load
        if (section === 'Catalog' && !this.catalogView.catalogLoaded) this.catalogView.load();
        if (section === 'Citas' && !this.citasView.citasLoaded) this.citasView.load();
        if (section === 'Pagos' && (!this.pagosView.pagosLoaded || this.pagosView.currentPage === 1)) this.pagosView.load(1);
        if (section === 'Perfil' && !this.profileView.profileLoaded) this.profileView.load();

        this.store.setState({ activeSection: section });
    }
}

/* ============================================================
   10. OFFLINE INDICATOR
   ============================================================ */
class OfflineIndicator {
    constructor() {
        this.bar = document.createElement('div');
        this.bar.className = 'app-offline-bar';
        this.bar.textContent = 'Sin conexión  Los datos pueden no estar actualizados';
        document.body.appendChild(this.bar);

        window.addEventListener('offline', () => this.show());
        window.addEventListener('online', () => this.hide());

        if (!navigator.onLine) this.show();
    }

    show() { this.bar.classList.add('app-offline-bar--visible'); }
    hide() { this.bar.classList.remove('app-offline-bar--visible'); }
}

/* ============================================================
   11. NOTIFICATION MANAGER (PWA Push & Local Reminders - F-07)
   ============================================================ */
class NotificationManager {
    constructor(api, alerts) {
        this.api = api;
        this.alerts = alerts;
        this.swRegistration = null;
        this.initialized = false;
    }

    async init() {
        if (!('serviceWorker' in navigator) || !('Notification' in window)) {
            console.log('[NotificationManager] Notificaciones no soportadas en este navegador o entorno.');
            this.updateUI();
            return;
        }

        try {
            // Registrar o conectar con el Service Worker en el ámbito del proyecto
            this.swRegistration = await navigator.serviceWorker.register(basePath + '/sw.js', { scope: basePath + '/' });
            console.log('[NotificationManager] Service Worker registrado exitosamente:', this.swRegistration.scope);
            this.initialized = true;

            this.updateUI();

            if (Notification.permission === 'granted') {
                this.syncSubscription();
            }
        } catch (e) {
            console.warn('[NotificationManager] Error al inicializar Service Worker:', e);
            this.updateUI();
        }
    }

    isSupported() {
        return ('Notification' in window) && ('serviceWorker' in navigator);
    }

    getPermission() {
        if (!this.isSupported()) return 'unsupported';
        return Notification.permission; // 'default', 'granted', 'denied'
    }

    async requestPermission() {
        if (!this.isSupported()) {
            this.alerts.warning('Tu navegador no soporta notificaciones web.');
            return false;
        }

        try {
            const permission = await Notification.requestPermission();
            this.updateUI();

            if (permission === 'granted') {
                this.alerts.success('¡Recordatorios de citas activados exitosamente!');
                localStorage.setItem('pwa_notifications_enabled', 'true');

                // Disparar confirmación visual inmediata
                await this.sendLocalNotification('🔔 Recordatorios Activados', {
                    body: '¡Listo! Te avisaremos con anticipación antes de tus citas en Carolina Mora Estética.',
                    tag: 'welcome-notification'
                });

                await this.syncSubscription();
                return true;
            } else if (permission === 'denied') {
                this.alerts.warning('Permiso de notificaciones bloqueado en los ajustes de tu navegador.');
                return false;
            }
        } catch (e) {
            console.error('[NotificationManager] Error solicitando permiso:', e);
            return false;
        }
        return false;
    }

    async sendLocalNotification(title, options = {}) {
        if (this.getPermission() !== 'granted') return false;

        const defaultOpts = {
            icon: basePath + '/public/favicon.ico',
            badge: basePath + '/public/favicon.ico',
            vibrate: [100, 50, 100],
            data: {
                url: basePath + '/app/mis-citas'
            }
        };

        const finalOpts = { ...defaultOpts, ...options };

        if (this.swRegistration && this.swRegistration.showNotification) {
            try {
                await this.swRegistration.showNotification(title, finalOpts);
                return true;
            } catch (e) {
                // Fallback a notificación directa si el SW está ocupado
            }
        }

        try {
            new Notification(title, finalOpts);
            return true;
        } catch (e) {
            return false;
        }
    }

    async sendTestNotification() {
        const sent = await this.sendLocalNotification('✨ Prueba de Recordatorio', {
            body: 'Tu dispositivo está listo para recibir avisos de tus citas en Carolina Mora Estética.',
            tag: 'test-reminder'
        });

        if (sent) {
            this.alerts.info('Notificación de prueba enviada a tu dispositivo.');
        } else {
            this.alerts.warning('No se pudo emitir la notificación. Verifica los permisos de tu navegador.');
        }
    }

    async syncSubscription() {
        if (!this.swRegistration || !('pushManager' in this.swRegistration)) return;

        try {
            const sub = await this.swRegistration.pushManager.getSubscription();
            if (sub) {
                await this.api.post('/notifications/push-subscriptions', sub.toJSON()).catch(() => {});
            }
        } catch (e) {
            // Silencioso: no bloquear flujo
        }
    }

    updateUI() {
        const badge = document.getElementById('notifStatusBadge');
        const container = document.getElementById('notifActionsContainer');
        if (!badge || !container) return;

        const state = this.getPermission();

        if (state === 'unsupported') {
            badge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500';
            badge.textContent = 'No soportado';
            container.innerHTML = '<p class="text-xs text-slate-400">Este navegador o modo de navegación privada no soporta notificaciones web.</p>';
            return;
        }

        if (state === 'granted') {
            badge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 dark:bg-emerald-950/30 dark:text-emerald-400 border border-emerald-300 dark:border-emerald-800/40';
            badge.innerHTML = '<i class="fas fa-check-circle mr-1"></i>Activadas';
            container.innerHTML = `
                <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 p-3 bg-emerald-50/50 dark:bg-emerald-950/10 rounded-xl border border-emerald-200/50 dark:border-emerald-900/30">
                    <div>
                        <p class="text-xs font-semibold text-emerald-800 dark:text-emerald-300">Recordatorios activos</p>
                        <p class="text-[11px] text-emerald-700/80 dark:text-emerald-400/80">Recibirás alertas en tu pantalla antes de cada cita.</p>
                    </div>
                    <button type="button" id="btnTestNotif"
                        class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg transition shadow-sm flex items-center gap-1.5 flex-shrink-0">
                        <i class="fas fa-paper-plane text-[10px]"></i> Probar Alerta
                    </button>
                </div>
            `;
            const testBtn = document.getElementById('btnTestNotif');
            if (testBtn) testBtn.addEventListener('click', () => this.sendTestNotification());
            return;
        }

        if (state === 'denied') {
            badge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700 dark:bg-rose-950/30 dark:text-rose-400 border border-rose-300 dark:border-rose-800/40';
            badge.innerHTML = '<i class="fas fa-ban mr-1"></i>Bloqueadas';
            container.innerHTML = `
                <div class="p-3 bg-rose-50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900/40 rounded-xl text-xs text-rose-700 dark:text-rose-300">
                    <p class="font-semibold mb-1"><i class="fas fa-exclamation-triangle mr-1"></i>Permiso bloqueado en el navegador</p>
                    <p class="text-[11px] text-rose-600 dark:text-rose-400">Para recibir avisos, debes habilitar las notificaciones en el icono de candado o ajustes de tu navegador.</p>
                </div>
            `;
            return;
        }

        // Estado 'default' (pendiente de solicitar)
        badge.className = 'inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950/30 dark:text-amber-400 border border-amber-300 dark:border-amber-800/40';
        badge.innerHTML = '<i class="fas fa-clock mr-1"></i>Pendiente';
        container.innerHTML = `
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 p-3 bg-amber-50/60 dark:bg-amber-950/20 rounded-xl border border-amber-200/60 dark:border-amber-900/40">
                <div>
                    <p class="text-xs font-semibold text-amber-800 dark:text-amber-300">¿Deseas no olvidar tus citas?</p>
                    <p class="text-[11px] text-amber-700/80 dark:text-amber-400/80">Activa los recordatorios automáticos en este dispositivo.</p>
                </div>
                <button type="button" id="btnEnableNotif"
                    class="w-full sm:w-auto px-4 py-2 bg-brand-cyan text-white text-xs font-semibold rounded-xl hover:bg-brand-cyanHover transition shadow-sm flex items-center justify-center gap-1.5 flex-shrink-0">
                    <i class="fas fa-bell text-xs"></i> Activar Ahora
                </button>
            </div>
        `;
        const enableBtn = document.getElementById('btnEnableNotif');
        if (enableBtn) enableBtn.addEventListener('click', () => this.requestPermission());
    }

    checkUpcomingReminders(appointments) {
        if (this.getPermission() !== 'granted' || !Array.isArray(appointments)) return;

        const now = new Date();
        const todayStr = now.toISOString().split('T')[0];

        const activeAppts = appointments.filter(a => {
            const st = (a.status || a.estado || '').toUpperCase();
            return st === 'CONFIRMED' || st === 'PENDING';
        });

        for (const appt of activeAppts) {
            const apptDate = appt.date;
            if (!apptDate) continue;

            const timeStr = appt.time ? (appt.time.length === 5 ? appt.time + ':00' : appt.time) : '10:00:00';
            const apptDateTime = new Date(apptDate + 'T' + timeStr);
            const diffMs = apptDateTime.getTime() - now.getTime();
            const diffHours = diffMs / (1000 * 60 * 60);

            // Avisar si la cita es en las próximas 36 horas y aún no ha ocurrido
            if (diffHours > 0 && diffHours <= 36) {
                const id = appt.id || appt.appointment_id;
                const storageKey = `notif_reminder_${id}_${todayStr}`;

                if (!localStorage.getItem(storageKey)) {
                    const service = appt.service_name || 'tu tratamiento';
                    const time12 = formatTime12h(timeStr);
                    const isToday = apptDate === todayStr;
                    const dateMsg = isToday ? 'HOY' : 'mañana';

                    this.sendLocalNotification(`Recordatorio de Cita (${dateMsg})`, {
                        body: `Tienes agendado "${service}" ${dateMsg} a las ${time12}. ¡Te esperamos en Carolina Mora Estética!`,
                        tag: `reminder-${id}`,
                        data: {
                            url: basePath + '/app/mis-citas',
                            appointmentId: id
                        }
                    });

                    localStorage.setItem(storageKey, 'true');
                    break; // Un recordatorio por sesión para no saturar
                }
            }
        }
    }
}

/* ============================================================
   12. LOYALTY MANAGER (Programa de Fidelidad y Puntos - F-11)
   ============================================================ */
class LoyaltyManager {
    constructor(api, alerts, modal) {
        this.api = api;
        this.alerts = alerts;
        this.modal = modal;
        this.loyaltyData = null;
        this.loaded = false;

        this.initEvents();
    }

    initEvents() {
        const btnVer = document.getElementById('btnVerBeneficiosLoyalty');
        if (btnVer) {
            btnVer.addEventListener('click', () => this.showBenefitsModal());
        }
    }

    async init() {
        // Cargar desde cache inmediatamente para render sin parpadeo (Skill 8)
        const cached = this.loadFromCache();
        if (cached) {
            this.loyaltyData = cached;
            this.render();
        }

        // Luego refrescar de la API
        await this.load();
    }

    async load() {
        try {
            const res = await this.api.get('/app/loyalty');
            if (res && res.success && res.data) {
                this.loyaltyData = res.data;
                this.saveToCache(res.data);
                this.render();
                this.loaded = true;

                // Si hay catálogo cargado, refrescar para reflejar descuentos
                if (AppClient.catalogView && AppClient.catalogView.catalogLoaded) {
                    const services = AppClient.getStore().getState().services;
                    if (Array.isArray(services) && services.length > 0) {
                        AppClient.catalogView.render(services);
                    }
                }
            }
        } catch (err) {
            if (!this.loyaltyData) {
                const cached = this.loadFromCache();
                if (cached) {
                    this.loyaltyData = cached;
                    this.render();
                    this.loaded = true;
                }
            }
        }
    }

    getDiscountPercentage() {
        return this.loyaltyData?.current_tier?.discount_percentage || 0;
    }

    getCurrentTier() {
        return this.loyaltyData?.current_tier || null;
    }

    render() {
        if (!this.loyaltyData) return;

        const data = this.loyaltyData;
        const currentTier = data.current_tier || {};
        const nextTier = data.next_tier;

        // 1. Tarjeta en Perfil
        const iconEl = document.getElementById('loyaltyTierIcon');
        const nameEl = document.getElementById('loyaltyTierName');
        const pointsEl = document.getElementById('loyaltyPointsValue');
        const visitsEl = document.getElementById('loyaltyVisitsCount');
        const discountEl = document.getElementById('loyaltyDiscountValue');
        const progressLabelEl = document.getElementById('loyaltyProgressLabel');
        const progressPctEl = document.getElementById('loyaltyProgressPct');
        const progressBarEl = document.getElementById('loyaltyProgressBar');
        const remainingMsgEl = document.getElementById('loyaltyRemainingMsg');
        const cardBgEl = document.getElementById('loyaltyCardBackground');

        if (iconEl) iconEl.textContent = currentTier.icon || '🥉';
        if (nameEl) nameEl.textContent = currentTier.name || 'Nivel Bronce';
        if (pointsEl) pointsEl.textContent = (data.points || 0).toLocaleString('es-CO') + ' pts';
        if (visitsEl) visitsEl.textContent = (data.completed_visits || 0) + ((data.completed_visits === 1) ? ' visita' : ' visitas');
        if (discountEl) discountEl.textContent = (currentTier.discount_percentage || 0) + '% dto.';

        if (nextTier) {
            if (progressLabelEl) progressLabelEl.textContent = `Próximo objetivo: ${nextTier.name}`;
            if (progressPctEl) progressPctEl.textContent = `${data.progress_percentage || 0}%`;
            if (progressBarEl) progressBarEl.style.width = `${Math.min(100, data.progress_percentage || 0)}%`;
            if (remainingMsgEl) {
                const rem = data.visits_remaining || 0;
                remainingMsgEl.textContent = `Te faltan ${rem} ${rem === 1 ? 'visita' : 'visitas'} para ascender a ${nextTier.name} y disfrutar del ${nextTier.discount_percentage}% de descuento.`;
            }
        } else {
            // Máximo nivel alcanzado (Diamante)
            if (progressLabelEl) progressLabelEl.textContent = '¡Has alcanzado el rango máximo!';
            if (progressPctEl) progressPctEl.textContent = '100%';
            if (progressBarEl) progressBarEl.style.width = '100%';
            if (remainingMsgEl) remainingMsgEl.textContent = 'Eres miembro Diamante. Disfrutas de un 15% de descuento permanente en todos tus tratamientos.';
        }

        // Actualizar gradiente del fondo de la tarjeta según nivel
        if (cardBgEl && currentTier.gradient) {
            cardBgEl.className = `relative overflow-hidden rounded-2xl bg-gradient-to-br ${currentTier.gradient} p-5 text-white shadow-xl border border-white/10 transition-all duration-300`;
        }

        // 2. Banner en Catálogo
        const catBanner = document.getElementById('catalogLoyaltyBanner');
        const catIcon = document.getElementById('catalogLoyaltyIcon');
        const catTierText = document.getElementById('catalogLoyaltyTierText');
        const catDescText = document.getElementById('catalogLoyaltyDescText');
        const catBadge = document.getElementById('catalogLoyaltyBadge');

        // Función para cargar niveles dinámicamente si no existen
        const getTiers = async () => {
            if (Array.isArray(window.appLoyaltyTiers)) return window.appLoyaltyTiers;
            try {
                const response = await fetch('/CarolinaMoraEstetica/api/v1/loyalty/tiers');
                const data = await response.json();
                if (data.success && Array.isArray(data.data)) {
                    window.appLoyaltyTiers = data.data;
                    return data.data;
                }
            } catch (e) { console.error(e); }
            return [];
        };

        if (catBanner) {
            catBanner.classList.remove('hidden');
            if (catIcon) catIcon.textContent = currentTier.icon || '🥉';
            if (currentTier.discount_percentage > 0) {
                if (catTierText) catTierText.textContent = `¡Eres Cliente ${currentTier.name}!`;
                if (catDescText) catDescText.textContent = `Tienes un ${currentTier.discount_percentage}% de descuento automático aplicado a todos tus servicios.`;
                if (catBadge) {
                    catBadge.textContent = `-${currentTier.discount_percentage}% VIP`;
                    catBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-emerald-400/20 text-emerald-800 dark:text-emerald-300 border border-emerald-400/30 whitespace-nowrap';
                }
            } else {
                getTiers().then(tiers => {
                    if (catTierText) catTierText.textContent = 'Club de Bienestar VIP';
                    if (tiers.length === 0) {
                        if (catDescText) catDescText.textContent = 'Consulta en tu perfil los beneficios de fidelidad disponibles.';
                        if (catBadge) catBadge.textContent = `${data.completed_visits || 0} visitas`;
                        return;
                    }

                    const nextTier = tiers.find(t => t.min_visits > (data.completed_visits || 0)) || tiers[tiers.length - 1];
                    if (catDescText) catDescText.textContent = `¡Sigue agendando! Completa ${nextTier.min_visits} visitas para ascender a ${nextTier.name} y obtener un ${nextTier.discount_percentage}% de descuento.`;
                    if (catBadge) {
                        catBadge.textContent = `${data.completed_visits || 0}/${nextTier.min_visits} Visitas`;
                        catBadge.className = 'px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-amber-400/20 text-amber-700 dark:text-amber-300 border border-amber-400/30 whitespace-nowrap';
                    }
                });
            }
        }
    }

    showBenefitsModal() {
        const tiers = [
            {
                id: 'BRONCE',
                name: 'Nivel Bronce',
                icon: '🥉',
                visits: '0 a 2 visitas',
                discount: '0%',
                benefits: [
                    'Acceso a reservas 24/7 en la PWA',
                    'Recordatorios automáticos de citas',
                    'Acumulación de 1 punto por cada $1,000 COP'
                ]
            },
            {
                id: 'PLATA',
                name: 'Nivel Plata',
                icon: '🥈',
                visits: '3 a 5 visitas',
                discount: '5% DTO',
                benefits: [
                    '5% de descuento en todos los servicios',
                    'Atención y reprogramación preferencial',
                    'Recomendaciones estéticas personalizadas'
                ]
            },
            {
                id: 'ORO',
                name: 'Nivel Oro',
                icon: '🥇',
                visits: '6 a 9 visitas',
                discount: '10% DTO',
                benefits: [
                    '10% de descuento automático en catálogo',
                    'Prioridad máxima en lista de espera ante cancelaciones',
                    'Acceso anticipado a promociones y nuevos lanzamientos'
                ]
            },
            {
                id: 'DIAMANTE',
                name: 'Nivel Diamante',
                icon: '💎',
                visits: '10 o más visitas',
                discount: '15% DTO',
                benefits: [
                    '15% de descuento permanente en cualquier tratamiento',
                    'Obsequio sorpresa en el mes de tu cumpleaños',
                    'Invitación a experiencias y eventos VIP exclusivos'
                ]
            }
        ];

        const userTierId = this.loyaltyData?.current_tier?.id || 'BRONCE';

        let tiersHtml = '<div class="space-y-3 max-h-[70vh] overflow-y-auto pr-1">';
        tiers.forEach(t => {
            const isCurrent = (t.id === userTierId);
            tiersHtml += `
                <div class="p-3.5 rounded-xl border ${isCurrent ? 'bg-brand-cyanLight/20 dark:bg-brand-cyan/10 border-brand-cyan ring-2 ring-brand-cyan/20' : 'bg-slate-50 dark:bg-white/5 border-slate-200 dark:border-white/10'} transition">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="text-2xl">${t.icon}</span>
                            <div>
                                <h4 class="font-bold text-xs text-slate-800 dark:text-white flex items-center gap-1.5">
                                    ${escapeHtml(t.name)}
                                    ${isCurrent ? '<span class="text-[9px] font-extrabold uppercase px-1.5 py-0.2 rounded bg-brand-cyan text-white">Tu Nivel Actual</span>' : ''}
                                </h4>
                                <span class="text-[10px] text-slate-400 font-medium">${escapeHtml(t.visits)}</span>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-black ${isCurrent ? 'bg-brand-cyan text-white' : 'bg-slate-200 dark:bg-white/10 text-slate-700 dark:text-slate-300'}">
                            ${t.discount}
                        </span>
                    </div>
                    <ul class="text-[11px] text-slate-600 dark:text-slate-300 space-y-1 pl-1">
                        ${t.benefits.map(b => `<li class="flex items-center gap-1.5"><span class="text-brand-cyan text-xs">✔</span> ${escapeHtml(b)}</li>`).join('')}
                    </ul>
                </div>
            `;
        });
        tiersHtml += '</div>';

        this.modal.open({
            title: 'Escala del Club de Bienestar VIP',
            body: tiersHtml,
            buttons: [
                {
                    label: 'Entendido',
                    class: 'w-full py-2.5 bg-brand-cyan text-white text-xs font-bold rounded-xl hover:bg-brand-cyanDark transition',
                    close: true
                }
            ]
        });
    }

    loadFromCache() {
        try {
            const raw = localStorage.getItem('cme_loyalty_cache');
            if (raw) return JSON.parse(raw);
        } catch (e) {
            return null;
        }
        return null;
    }

    saveToCache(data) {
        try {
            localStorage.setItem('cme_loyalty_cache', JSON.stringify(data));
        } catch (e) {}
    }
}

/* ============================================================
   13. APP INITIALIZER (Singleton)
   ============================================================ */
const AppClient = (() => {
    let api, store, alerts, modal, catalogView, citasView, pagosView, profileView, router, offline, notificationManager, loyaltyManager;

    return {
        init() {
            api = new ApiClient();
            store = new AppStore();
            alerts = new AlertManager();
            modal = new ModalManager();

            catalogView = new CatalogView(api, store, alerts, modal);
            citasView = new CitasView(api, store, alerts, modal);
            pagosView = new PagosView(api, store, alerts);
            profileView = new ProfileView(api, store, alerts);
            router = new AppRouter(catalogView, citasView, pagosView, profileView, store);
            offline = new OfflineIndicator();
            notificationManager = new NotificationManager(api, alerts);
            loyaltyManager = new LoyaltyManager(api, alerts, modal);

            AppClient.catalogView = catalogView;
            AppClient.citasView = citasView;
            AppClient.pagosView = pagosView;
            AppClient.profileView = profileView;
            AppClient.notificationManager = notificationManager;
            AppClient.loyaltyManager = loyaltyManager;

            // Inicializar Service Worker y notificaciones PWA (F-07)
            notificationManager.init();

            // Inicializar Programa de Fidelidad VIP (F-11)
            loyaltyManager.init();

            // Bind bottom nav buttons
            document.querySelectorAll('.nav-item').forEach(btn => {
                btn.addEventListener('click', () => {
                    const section = btn.getAttribute('data-section');
                    if (section) router.navigate(section);
                });
            });

            // Bind tab buttons
            const tabProximas = document.getElementById('tabProximas');
            const tabPasadas = document.getElementById('tabPasadas');
            if (tabProximas) tabProximas.addEventListener('click', () => citasView.switchTab('proximas'));
            if (tabPasadas) tabPasadas.addEventListener('click', () => citasView.switchTab('pasadas'));

            // Bind search input
            const searchInput = document.getElementById('searchService');
            if (searchInput) searchInput.addEventListener('input', () => catalogView.filterBySearch());

            // Bind profile form
            const profileForm = document.getElementById('profileForm');
            if (profileForm) profileForm.addEventListener('submit', (e) => {
                e.preventDefault();
                profileView.save();
            });

            // Bind password change form (F-08)
            const passwordForm = document.getElementById('passwordChangeForm');
            if (passwordForm) passwordForm.addEventListener('submit', (e) => {
                e.preventDefault();
                profileView.changePassword();
            });

            // Bind password visibility toggles
            document.querySelectorAll('.toggle-password').forEach(btn => {
                btn.addEventListener('click', () => {
                    const targetId = btn.getAttribute('data-target');
                    const targetInput = document.getElementById(targetId);
                    if (targetInput) {
                        const isPassword = targetInput.type === 'password';
                        targetInput.type = isPassword ? 'text' : 'password';
                        btn.textContent = isPassword ? '🙈' : '👁️';
                    }
                });
            });

            // Bind logout
            const logoutBtns = document.querySelectorAll('[data-action="logout"]');
            logoutBtns.forEach(btn => btn.addEventListener('click', async () => {
                try {
                    await api.post('/auth/logout', {});
                } catch (e) {
                    // Silencioso en caso de pérdida de conexión
                }
                localStorage.clear();
                window.location.href = basePath + '/login';
            }));

            // Initial load respetando data-active-section del layout
            const initialSection = document.body.getAttribute('data-active-section') || 'Catalog';
            router.navigate(initialSection);

            console.log('[AppClient] Panel cliente inicializado');
        },

        getApi() { return api; },
        getStore() { return store; },
        getAlerts() { return alerts; },
        getModal() { return modal; },
        getRouter() { return router; },
        catalogView: null,
        citasView: null,
        pagosView: null,
        profileView: null,
        loyaltyManager: null,
        darkModeManager: DarkModeManager   // F-14: Acceso global para debugging/extensibilidad
    };
})();

document.addEventListener('DOMContentLoaded', () => AppClient.init());

