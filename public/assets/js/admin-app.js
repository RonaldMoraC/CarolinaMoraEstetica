/**
 * Módulo Principal del Panel Administrativo
 * Estética Carolina Mora - CarolinaMoraEstetica
 *
 * Arquitectura JS modular separada del backend PHP.
 * Comunica con la API REST mediante fetch + JWT.
 * Incluye: ApiClient, Store, AlertManager, ModalManager
 */

'use strict';

/* ============================================================
   1. CLIENTE API REST
   ============================================================ */
class ApiClient {
    constructor(baseUrl = null) {
        // Auto-detectar el subdirectorio base del proyecto.
        // Ejemplo: si SCRIPT_NAME es /CarolinaMoraEstetica/public/index.php,
        // el baseUrl debe ser /CarolinaMoraEstetica/api/v1
        if (baseUrl === null) {
            const scriptName = document.currentScript?.src || '';
            // Alternativa: detectar desde la URL actual de la página
            const currentPath = window.location.pathname;
            // Buscar el patrón /public/ o /admin/ para determinar el proyecto root
            const publicIndex = currentPath.indexOf('/public');
            const adminIndex = currentPath.indexOf('/admin');
            const cutIndex = Math.min(
                publicIndex !== -1 ? publicIndex : currentPath.length,
                adminIndex !== -1 ? adminIndex : currentPath.length
            );
            const projectRoot = cutIndex > 0 ? currentPath.substring(0, cutIndex) : '';
            this.baseUrl = projectRoot + '/api/v1';
        } else {
            this.baseUrl = baseUrl;
        }
    }

    /**
     * Obtiene el token JWT almacenado
     * @returns {string|null}
     */
    getToken() {
        return localStorage.getItem('auth_token');
    }

    /**
     * Construye headers base con autenticación
     * @param {object} extraHeaders
     * @returns {object}
     */
    buildHeaders(method, extraHeaders = {}) {
        const headers = {
            'Content-Type': 'application/json',
            ...extraHeaders
        };

        // Agregar override para métodos que no son GET/POST
        if (!['GET', 'POST'].includes(method.toUpperCase())) {
            headers['X-HTTP-Method-Override'] = method.toUpperCase();
        }

        const token = this.getToken();
        if (token) {
            headers['Authorization'] = `Bearer ${token}`;
            headers['X-Authorization'] = `Bearer ${token}`; // Fallback para Apache en XAMPP
        }

        return headers;
    }

    /**
     * Request genérico con manejo de errores estandarizado
     * @param {string} method
     * @param {string} endpoint
     * @param {object|null} body
     * @returns {Promise<object>}
     */
    async request(method, endpoint, body = null) {
        let normalizedEndpoint = endpoint;
        if (this.baseUrl.endsWith('/api/v1') && normalizedEndpoint.startsWith('/api/v1/')) {
            normalizedEndpoint = normalizedEndpoint.substring('/api/v1'.length);
        }
        const url = normalizedEndpoint.startsWith('http')
            ? normalizedEndpoint
            : `${this.baseUrl}${normalizedEndpoint}`;

        // Técnica de Method Spoofing (Skill 10: Robustez Perimetral)
        // Si el método es PUT, PATCH o DELETE, lo enviamos como POST para evitar que 
        // Apache/XAMPP bloquee la petición o elimine las cabeceras de autorización.
        // El Router.php detectará la intención real mediante X-HTTP-Method-Override.
        const fetchMethod = ['GET', 'POST'].includes(method.toUpperCase()) ? method.toUpperCase() : 'POST';

        const config = {
            method: fetchMethod,
            headers: this.buildHeaders(method)
        };

        if (body !== null && ['POST', 'PUT', 'PATCH'].includes(method.toUpperCase())) {
            config.body = JSON.stringify(body);
        }

        try {
            const response = await fetch(url, config);

            // Manejo de errores HTTP
            if (response.status === 401) {
                // Token expirado o inválido
                localStorage.removeItem('auth_token');
                localStorage.removeItem('user_role');
                
                // Detectar subcarpeta del proyecto para redirección correcta
                const projectRoot = this.baseUrl.replace('/api/v1', '');
                window.location.href = projectRoot + '/login';
                
                throw new Error('Sesión expirada. Redirigiendo al login...');
            }

            if (response.status === 403) {
                throw new Error('No tienes permisos para realizar esta acción.');
            }

            const data = await response.json();

            if (!response.ok) {
                const errorMsg = data.detail || data.title || `Error ${response.status}`;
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

    // Métodos semánticos
    async get(endpoint) {
        return this.request('GET', endpoint);
    }

    async post(endpoint, body) {
        return this.request('POST', endpoint, body);
    }

    async put(endpoint, body) {
        return this.request('PUT', endpoint, body);
    }

    async patch(endpoint, body) {
        return this.request('PATCH', endpoint, body);
    }

    async delete(endpoint) {
        return this.request('DELETE', endpoint);
    }
}

/* ============================================================
   2. STORE DE ESTADO GLOBAL (Reactivo con Proxy)
   ============================================================ */
class AdminStore {
    constructor() {
        this.listeners = new Set();

        this.state = new Proxy({
            user: null,
            role: null,
            isOnline: navigator.onLine,
            currentModule: null,
            loading: false,
            error: null,
            // Datos cacheados por módulo
            services: [],
            professionals: [],
            branches: [],
            appointments: [],
            promotions: [],
            reviews: [],
            users: []
        }, {
            set: (target, key, value) => {
                target[key] = value;
                this.notifyListeners();
                return true;
            }
        });

        // Listeners de conectividad
        window.addEventListener('online', () => {
            this.state.isOnline = true;
        });
        window.addEventListener('offline', () => {
            this.state.isOnline = false;
        });

        // Inicializar desde localStorage
        this.initFromStorage();
    }

    initFromStorage() {
        try {
            const storedUser = localStorage.getItem('user_data');
            if (storedUser) {
                this.state.user = JSON.parse(storedUser);
            }
            this.state.role = localStorage.getItem('user_role');
        } catch (e) {
            console.warn('Error al restaurar estado desde storage:', e);
        }
    }

    /**
     * Suscribirse a cambios de estado
     * @param {Function} listener
     * @returns {Function} unsubscribe
     */
    subscribe(listener) {
        this.listeners.add(listener);
        return () => this.listeners.delete(listener);
    }

    notifyListeners() {
        this.listeners.forEach(listener => {
            try {
                listener(this.state);
            } catch (e) {
                console.error('Error en listener del store:', e);
            }
        });
    }

    getState() {
        return this.state;
    }

    /**
     * Actualizar un subconjunto del estado
     * @param {object} partialState
     */
    setState(partialState) {
        Object.assign(this.state, partialState);
    }

    /**
     * Verificar si el usuario tiene rol de administrador (role = 1)
     * @returns {boolean}
     */
    isAdmin() {
        const role = this.state.role;
        return role === 'SUPER_ADMIN' || role === 'MANAGER' || role === '1';
    }

    /**
     * Verificar permisos específicos
     * @param {string} requiredRole
     * @returns {boolean}
     */
    hasRole(requiredRole) {
        return this.state.role === requiredRole;
    }
}

/* ============================================================
   3. GESTOR DE ALERTAS
   ============================================================ */
class AlertManager {
    /**
     * Muestra una alerta temporal
     * @param {string} message
     * @param {'success'|'warning'|'danger'|'info'} type
     * @param {number} duration - milisegundos visibles
     */
    show(message, type = 'info', duration = 3000) {
        // Buscar contenedor de alertas existente
        let alertEl = document.querySelector('.alert');

        // Si no existe, crear uno
        if (!alertEl) {
            alertEl = document.createElement('div');
            alertEl.className = 'alert';
            // Insertar al inicio del main content
            const main = document.querySelector('.admin-main') || document.querySelector('main');
            if (main) {
                main.insertBefore(alertEl, main.firstChild);
            } else {
                document.body.insertBefore(alertEl, document.body.firstChild);
            }
        }

        // Configurar la alerta
        alertEl.className = `alert alert--${type} alert--visible`;
        alertEl.textContent = message;

        // Auto-ocultar
        setTimeout(() => {
            alertEl.classList.remove('alert--visible');
            setTimeout(() => {
                alertEl.textContent = '';
            }, 300);
        }, duration);
    }

    success(message, duration = 3000) {
        this.show(message, 'success', duration);
    }

    warning(message, duration = 4000) {
        this.show(message, 'warning', duration);
    }

    error(message, duration = 5000) {
        this.show(message, 'danger', duration);
    }

    info(message, duration = 3000) {
        this.show(message, 'info', duration);
    }
}

/* ============================================================
   4. GESTOR DE MODALES
   ============================================================ */
class ModalManager {
    constructor() {
        this.modalEl = null;
        this.onCloseCallback = null;
    }

    /**
     * Abre un modal con contenido dinámico
     * Compatible con la interfaz esperada por admin-recepcion.php
     * @param {object} options
     * @param {string} options.title
     * @param {string} options.content - HTML del cuerpo (alias de body)
     * @param {string} options.body - HTML del cuerpo (legacy)
     * @param {string} options.size - 'sm', 'md', 'lg' (tamaño del modal)
     * @param {boolean} options.fullscreenMobile - Si true, modal fullscreen en móvil
     * @param {Function} options.onClose - Callback al cerrar
     * @param {boolean} options.closeOnOverlay
     */
    open({ title, content, body, size = 'md', fullscreenMobile = false, onClose, closeOnOverlay = true }) {
        const htmlContent = content || body || '';
        this.closeOnOverlay = closeOnOverlay;

        // Crear o reutilizar el modal
        if (!this.modalEl) {
            this.modalEl = document.createElement('div');
            this.modalEl.className = 'modal-overlay';
            this.modalEl.innerHTML = `
                <div class="modal__backdrop"></div>
                <div class="modal modal__content" role="dialog" aria-modal="true" aria-labelledby="modal-title">
                    <div class="modal__header">
                        <h3 class="modal__title" id="modal-title"></h3>
                        <button type="button" class="modal__close" aria-label="Cerrar">&times;</button>
                    </div>
                    <div class="modal__body"></div>
                    <div class="modal__footer"></div>
                </div>
            `;

            // Evento cerrar
            this.modalEl.querySelector('.modal__close').addEventListener('click', () => this.close());

            // Click en backdrop o overlay
            this.modalEl.querySelector('.modal__backdrop').addEventListener('click', () => {
                if (this.closeOnOverlay) {
                    this.close();
                }
            });
            this.modalEl.addEventListener('click', (e) => {
                if (e.target === this.modalEl && this.closeOnOverlay) {
                    this.close();
                }
            });

            // Tecla Escape
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && this.isOpen()) {
                    this.close();
                }
            });

            document.body.appendChild(this.modalEl);
        }

        // Configurar clases de tamaño
        const modalContent = this.modalEl.querySelector('.modal__content');
        modalContent.classList.remove('modal--sm', 'modal--md', 'modal--lg', 'modal--xl', 'modal--fullscreen-mobile');
        modalContent.classList.add(`modal--${size}`);
        if (fullscreenMobile) {
            modalContent.classList.add('modal--fullscreen-mobile');
        }

        // Llenar contenido
        this.modalEl.querySelector('.modal__title').textContent = title;
        this.modalEl.querySelector('.modal__body').innerHTML = htmlContent;
        const footerEl = this.modalEl.querySelector('.modal__footer');
        if (footerEl) {
            footerEl.innerHTML = '';
            footerEl.style.display = 'none';
        }

        // Guardar callback de cierre
        this.onCloseCallback = onClose;

        // Mostrar
        this.modalEl.classList.add('modal-overlay--visible');
        document.body.style.overflow = 'hidden';

        // Enfocar el primer elemento enfocable para accesibilidad
        setTimeout(() => {
            const focusable = this.modalEl.querySelector('button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])');
            if (focusable) focusable.focus();
        }, 100);

        return this.modalEl.id || 'admin-modal';
    }

    close() {
        if (this.modalEl) {
            this.modalEl.classList.remove('modal-overlay--visible');
            this.modalEl.classList.remove('modal-overlay--visible');
            document.body.style.overflow = '';
            if (this.onCloseCallback) {
                this.onCloseCallback();
                this.onCloseCallback = null;
            }
        }
    }

    isOpen() {
        return this.modalEl && this.modalEl.classList.contains('modal-overlay--visible');
    }
}

/* ============================================================
   5. TABLA DINÁMICA
   ============================================================ */
class DynamicTable {
    /**
     * @param {string} selector - Selector del tbody
     */
    constructor(selector) {
        this.tbody = document.querySelector(selector);
        if (!this.tbody) {
            console.warn(`DynamicTable: No se encontró tbody con selector "${selector}"`);
        }
    }

    /**
     * Renderiza filas desde datos
     * @param {Array<object>} data
     * @param {Function} renderRow - (item, index) => string HTML
     */
    render(data, renderRow) {
        if (!this.tbody) return;

        if (!data || data.length === 0) {
            this.tbody.innerHTML = `
                <tr>
                    <td colspan="100%" class="text-center text-muted p-5">
                        No hay registros disponibles.
                    </td>
                </tr>
            `;
            return;
        }

        this.tbody.innerHTML = data.map((item, index) => renderRow(item, index)).join('');
    }

    /**
     * Agrega una fila al inicio
     * @param {string} html
     */
    prependRow(html) {
        if (!this.tbody) return;
        this.tbody.insertAdjacentHTML('afterbegin', html);
    }

    /**
     * Elimina una fila por ID del elemento
     * @param {string} rowId
     */
    removeRow(rowId) {
        const row = document.getElementById(rowId);
        if (row) {
            row.style.opacity = '0';
            row.style.transform = 'translateX(-20px)';
            row.style.transition = 'all 0.3s ease';
            setTimeout(() => row.remove(), 300);
        }
    }
}

/* ============================================================
   6. INICIALIZADOR GLOBAL
   ============================================================ */
const AdminApp = (() => {
    // Instancias singleton
    let api = null;
    let store = null;
    let alerts = null;
    let modal = null;

    return {
        init() {
            api = new ApiClient();
            store = new AdminStore();
            alerts = new AlertManager();
            modal = new ModalManager();

            // Exponer en window para scripts inline
            window.adminApi = api;
            window.adminStore = store;
            window.adminAlerts = alerts;
            window.adminModal = modal;

            // Verificar autenticación
            this.checkAuth();
            this.initNavigation();

            console.log('[AdminApp] Panel administrativo inicializado');
        },

        /**
         * Inicializa la navegación responsiva móvil (Drawer y BottomNav)
         */
        initNavigation() {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('adminBackdrop');
            const toggleBtn = document.getElementById('btnToggleMobileMenu');
            const closeBtn = document.getElementById('btnCloseMobileMenu');
            const bottomMenuBtn = document.getElementById('btnBottomNavMenu');

            const openMenu = (e) => {
                if (e && e.type === 'click') e.preventDefault();
                if (!sidebar) return;
                sidebar.classList.add('admin-sidebar--open');
                if (backdrop) backdrop.classList.add('admin-backdrop--active');
                document.body.classList.add('menu-open');
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'true');
            };

            const closeMenu = (e) => {
                if (e && e.type === 'click') e.preventDefault();
                if (!sidebar) return;
                sidebar.classList.remove('admin-sidebar--open');
                if (backdrop) backdrop.classList.remove('admin-backdrop--active');
                document.body.classList.remove('menu-open');
                if (toggleBtn) toggleBtn.setAttribute('aria-expanded', 'false');
            };

            if (toggleBtn) toggleBtn.addEventListener('click', openMenu);
            if (bottomMenuBtn) bottomMenuBtn.addEventListener('click', openMenu);
            if (closeBtn) closeBtn.addEventListener('click', closeMenu);
            if (backdrop) backdrop.addEventListener('click', closeMenu);

            // Tecla Escape para cerrar
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') closeMenu();
            });

            // Cerrar menú al hacer clic en un link en pantallas móviles
            if (sidebar) {
                sidebar.querySelectorAll('.admin-sidebar__link').forEach(link => {
                    link.addEventListener('click', () => {
                        if (window.innerWidth <= 768) closeMenu();
                    });
                });
            }

            // Gesto táctil swipe hacia la izquierda para cerrar drawer
            let touchStartX = 0;
            if (sidebar) {
                sidebar.addEventListener('touchstart', (e) => {
                    touchStartX = e.changedTouches[0].screenX;
                }, { passive: true });

                sidebar.addEventListener('touchend', (e) => {
                    const touchEndX = e.changedTouches[0].screenX;
                    if (touchStartX - touchEndX > 50) {
                        closeMenu();
                    }
                }, { passive: true });
            }
        },

        checkAuth() {
            const token = localStorage.getItem('auth_token');
            const role = localStorage.getItem('user_role');

            // Roles de staff válidos para acceso al admin
            const staffRoles = ['SUPER_ADMIN', 'MANAGER', 'ESPECIALIST', 'RECEPTIONIST'];

            if (!token || !staffRoles.includes(role)) {
                console.warn('[AdminApp] Sin autenticación válida, redirigiendo al login...');
                const currentPath = window.location.pathname;
                const publicIdx = currentPath.indexOf('/public');
                const adminIdx = currentPath.indexOf('/admin');
                let cutIdx = currentPath.length;
                if (publicIdx !== -1 && publicIdx < cutIdx) cutIdx = publicIdx;
                if (adminIdx !== -1 && adminIdx < cutIdx) cutIdx = adminIdx;
                const projectRoot = cutIdx > 0 ? currentPath.substring(0, cutIdx) : '';
                window.location.href = projectRoot + '/login';
            }
        },

        getApi() { return api; },
        getStore() { return store; },
        getAlerts() { return alerts; },
        getModal() { return modal; },

        printReceipt(button) {
            const modalBody = button.closest('.modal__body');
            const receipt = modalBody?.querySelector('#printableReceipt');
            const formatKey = modalBody?.querySelector('[data-receipt-paper]')?.value || 'pos80';
            const formats = {
                pos58: { size: '58mm auto', margin: '3mm', type: 'pos' },
                pos80: { size: '80mm auto', margin: '3mm', type: 'pos' },
                a5: { size: 'A5 portrait', margin: '10mm', type: 'sheet' }
            };
            const format = formats[formatKey] || formats.pos80;

            if (!receipt) {
                alerts?.error('No se encontró el contenido del recibo para imprimir.');
                return;
            }

            const printWindow = window.open('', '_blank', 'width=480,height=720');
            if (!printWindow) {
                alerts?.error('El navegador bloqueó la ventana de impresión. Permite ventanas emergentes e inténtalo de nuevo.');
                return;
            }

            printWindow.document.open();
            printWindow.document.write(`<!doctype html>
                <html lang="es">
                    <head>
                        <meta charset="UTF-8">
                        <meta name="viewport" content="width=device-width, initial-scale=1">
                        <title>Recibo</title>
                        <style>
                            @page { size: ${format.size}; margin: ${format.margin}; }
                            * { box-sizing: border-box; }
                            html, body { width: 100%; margin: 0; padding: 0; }
                            body { font-family: Arial, sans-serif; color: #111; }
                            #printableReceipt {
                                width: 100% !important;
                                max-width: 100% !important;
                                margin: 0 !important;
                                padding: 0 !important;
                                border: 0 !important;
                                border-radius: 0 !important;
                                background: #fff !important;
                                color: #111 !important;
                                box-shadow: none !important;
                            }
                            #printableReceipt table { width: 100% !important; table-layout: fixed; border-collapse: collapse; }
                            #printableReceipt th, #printableReceipt td { overflow-wrap: anywhere; }
                            #printableReceipt hr { border: 0; border-top: 1px dashed #666 !important; }
                            body[data-paper="pos"] #printableReceipt { font-size: 10px !important; line-height: 1.35 !important; }
                            body[data-paper="pos"] #printableReceipt > div:first-child strong { font-size: 12px !important; }
                            body[data-paper="pos"] #printableReceipt table { font-size: 9px !important; }
                            body[data-paper="sheet"] #printableReceipt { font-size: 12px !important; }
                            @media print {
                                body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
                                #printableReceipt, #printableReceipt tr { break-inside: avoid; }
                            }
                        </style>
                    </head>
                    <body data-paper="${format.type}">
                        ${receipt.outerHTML}
                    </body>
                </html>`);
            printWindow.document.close();
            printWindow.focus();
            printWindow.print();
        }
    };
})();

window.getBogotaDateStr = function(date = new Date()) {
    const parts = new Intl.DateTimeFormat('en-CA', {
        timeZone: 'America/Bogota',
        year: 'numeric',
        month: '2-digit',
        day: '2-digit'
    }).formatToParts(date);
    const map = {};
    parts.forEach(p => { map[p.type] = p.value; });
    return `${map.year}-${map.month}-${map.day}`;
};

window.formatCOP = function(amount) {
    const num = Number(amount || 0);
    return new Intl.NumberFormat('es-CO', {
        style: 'currency',
        currency: 'COP',
        maximumFractionDigits: 0
    }).format(isNaN(num) ? 0 : num);
};

window.escapeHtml = function(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/[&<>"']/g, m => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[m]));
};

// Auto-inicializar al cargar el DOM
document.addEventListener('DOMContentLoaded', () => {
    AdminApp.init();
    window.dispatchEvent(new CustomEvent('admin-app-ready'));
});

