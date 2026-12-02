/**
 * admin-media.js — Gestor Admin de Carrusel Multimedia (Fotos/Videos) y Recomendaciones
 * Estética Carolina Mora
 *
 * Características:
 *  - Modo Híbrido: Subida local (Drag & Drop) + URL Externa (Drive, YouTube, Vimeo, Cloudinary).
 *  - Optimización en navegador: compresión WebP (máx 1080px) y extracción automática de poster para videos.
 *  - Límites: máx 10 ítems por elemento, 5 MB foto, 30 MB / 60s video.
 */
(function (window) {
    'use strict';

    const MAX_ITEMS = 10;
    const MAX_IMAGE_BYTES = 5 * 1024 * 1024;
    const MAX_VIDEO_BYTES = 30 * 1024 * 1024;
    const MAX_VIDEO_DURATION = 60;

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = String(str);
        return div.innerHTML;
    }

    function getApiBase() {
        if (window.AdminApp && window.AdminApp.api && window.AdminApp.api.baseUrl) {
            return window.AdminApp.api.baseUrl.replace(/\/$/, '');
        }
        const path = window.location.pathname || '';
        const idx = path.indexOf('/admin');
        const root = idx > 0 ? path.substring(0, idx) : '';
        return root + '/api/v1';
    }

    function getStorageUrl(pathOrUrl) {
        if (!pathOrUrl) return '';
        if (/^https?:\/\//i.test(pathOrUrl)) return pathOrUrl;
        const apiBase = getApiBase();
        const root = apiBase.replace(/\/api\/v1$/, '');
        return root + '/' + String(pathOrUrl).replace(/^\/+/, '');
    }

    function getAuthHeaders() {
        const token = localStorage.getItem('auth_token') || '';
        const headers = {};
        if (token) {
            headers['Authorization'] = 'Bearer ' + token;
            headers['X-Authorization'] = 'Bearer ' + token;
        }
        return headers;
    }

    function notify(type, msg) {
        if (window.AdminApp && window.AdminApp.alerts && typeof window.AdminApp.alerts[type] === 'function') {
            window.AdminApp.alerts[type](msg);
        } else {
            alert(msg);
        }
    }

    async function compressImageToWebp(file) {
        if (file.size > MAX_IMAGE_BYTES) {
            throw new Error(`La foto "${file.name}" supera los 5 MB permitidos.`);
        }
        return new Promise((resolve, reject) => {
            const img = new Image();
            const objectUrl = URL.createObjectURL(file);
            img.onload = () => {
                URL.revokeObjectURL(objectUrl);
                const maxDim = 1080;
                let { width, height } = img;
                if (width > maxDim || height > maxDim) {
                    if (width >= height) {
                        height = Math.round((height * maxDim) / width);
                        width = maxDim;
                    } else {
                        width = Math.round((width * maxDim) / height);
                        height = maxDim;
                    }
                }
                const canvas = document.createElement('canvas');
                canvas.width = width;
                canvas.height = height;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, width, height);
                canvas.toBlob(
                    (blob) => {
                        if (!blob) {
                            resolve(file);
                            return;
                        }
                        const webpName = file.name.replace(/\.[^.]+$/, '') + '.webp';
                        resolve(new File([blob], webpName, { type: 'image/webp' }));
                    },
                    'image/webp',
                    0.82
                );
            };
            img.onerror = () => {
                URL.revokeObjectURL(objectUrl);
                reject(new Error(`No se pudo procesar la imagen "${file.name}".`));
            };
            img.src = objectUrl;
        });
    }

    async function inspectAndExtractVideoPoster(file) {
        if (file.size > MAX_VIDEO_BYTES) {
            throw new Error(`El video "${file.name}" supera los 30 MB permitidos.`);
        }
        return new Promise((resolve, reject) => {
            const video = document.createElement('video');
            const objectUrl = URL.createObjectURL(file);
            video.preload = 'metadata';
            video.muted = true;
            video.playsInline = true;

            video.onloadedmetadata = () => {
                const duration = Math.round(video.duration || 0);
                if (duration > MAX_VIDEO_DURATION) {
                    URL.revokeObjectURL(objectUrl);
                    reject(new Error(`El video "${file.name}" dura ${duration}s (máximo ${MAX_VIDEO_DURATION}s).`));
                    return;
                }
                video.currentTime = Math.min(0.5, (video.duration || 1) / 2);
            };

            video.onseeked = () => {
                let thumbDataUrl = null;
                try {
                    const canvas = document.createElement('canvas');
                    canvas.width = Math.min(720, video.videoWidth || 720);
                    canvas.height = Math.round(canvas.width * ((video.videoHeight || 720) / (video.videoWidth || 720)));
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                    thumbDataUrl = canvas.toDataURL('image/webp', 0.78);
                } catch (_) {
                    thumbDataUrl = null;
                }
                const duration = Math.round(video.duration || 0);
                URL.revokeObjectURL(objectUrl);
                resolve({ duration, thumbDataUrl });
            };

            video.onerror = () => {
                URL.revokeObjectURL(objectUrl);
                reject(new Error(`No se pudo leer el video "${file.name}". Usa formato MP4 o WebM.`));
            };

            video.src = objectUrl;
        });
    }

    class AdminMediaManager {
        constructor({ containerId, ownerType }) {
            this.containerId = containerId;
            this.ownerType = ownerType;
            this.ownerId = null;
            this.items = [];
            this.isUploading = false;
        }

        getContainer() {
            return document.getElementById(this.containerId);
        }

        clear() {
            this.ownerId = null;
            this.items = [];
            const el = this.getContainer();
            if (!el) return;
            el.innerHTML = `
                <div style="margin-top: 16px; padding: 14px; border: 1px dashed var(--border-color, #cbd5e1); border-radius: 10px; background: var(--bg-soft, #f8fafc); text-align: center; font-size: 0.85rem; color: #64748b;">
                    📷 <strong>Galería Multimedia (Fotos y Videos):</strong> Guarda primero este ${this.ownerType === 'service' ? 'servicio' : 'producto'} para habilitar la carga de su carrusel tipo Instagram.
                </div>
            `;
        }

        async setOwner(ownerType, ownerId) {
            this.ownerType = ownerType;
            this.ownerId = Number(ownerId) || null;
            if (!this.ownerId) {
                this.clear();
                return;
            }
            this.renderShell();
            await this.loadItems();
        }

        renderShell() {
            const el = this.getContainer();
            if (!el) return;
            el.innerHTML = `
                <div class="adm-media-box" style="margin-top: 16px; padding: 14px; border: 1px solid var(--border-color, #e2e8f0); border-radius: 12px; background: var(--card-bg, #ffffff);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px; flex-wrap:wrap; gap:8px;">
                        <h4 style="margin:0; font-size:0.95rem; font-weight:700;">📸 Carrusel Multimedia (<span class="adm-media-count">0</span>/${MAX_ITEMS})</h4>
                        <span style="font-size:0.75rem; color:#64748b;">Fotos máx 5MB · Videos máx 30MB / 60s</span>
                    </div>

                    <div class="adm-dropzone" style="border:2px dashed #94a3b8; border-radius:10px; padding:14px; text-align:center; cursor:pointer; background:rgba(148,163,184,0.06); margin-bottom:10px;">
                        <p style="margin:0 0 6px; font-size:0.85rem;">Arrastra fotos o videos aquí, o haz clic para seleccionar</p>
                        <input type="file" class="adm-file-input" multiple accept="image/webp,image/jpeg,image/png,video/mp4,video/webm" style="display:none;">
                        <button type="button" class="btn btn--outline adm-btn-pick" style="padding:5px 12px; font-size:0.8rem;">+ Seleccionar Fotos / Videos</button>
                    </div>

                    <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:12px;">
                        <select class="form-control adm-ext-type" style="width:110px; font-size:0.8rem; padding:6px;">
                            <option value="IMAGE">Foto URL</option>
                            <option value="VIDEO">Video URL</option>
                        </select>
                        <input type="url" class="form-control adm-ext-url" placeholder="https://... (Drive, YouTube, Vimeo, Cloudinary)" style="flex:1; min-width:180px; font-size:0.8rem; padding:6px 10px;">
                        <input type="text" class="form-control adm-ext-caption" placeholder="Pie de foto (opcional)" maxlength="255" style="width:160px; font-size:0.8rem; padding:6px 10px;">
                        <button type="button" class="btn btn--primary adm-btn-ext" style="padding:6px 12px; font-size:0.8rem;">+ Agregar URL</button>
                    </div>

                    <div class="adm-media-status" style="display:none; font-size:0.8rem; color:#0284c7; margin-bottom:8px;">Subiendo y optimizando...</div>
                    <div class="adm-media-grid" style="display:grid; grid-template-columns:repeat(auto-fill, minmax(120px, 1fr)); gap:10px;"></div>
                </div>
            `;

            const dropzone = el.querySelector('.adm-dropzone');
            const fileInput = el.querySelector('.adm-file-input');
            const btnPick = el.querySelector('.adm-btn-pick');
            const btnExt = el.querySelector('.adm-btn-ext');

            btnPick.addEventListener('click', () => fileInput.click());
            dropzone.addEventListener('click', (e) => {
                if (e.target === dropzone || e.target.tagName === 'P') fileInput.click();
            });
            dropzone.addEventListener('dragover', (e) => {
                e.preventDefault();
                dropzone.style.borderColor = '#06b6d4';
            });
            dropzone.addEventListener('dragleave', () => {
                dropzone.style.borderColor = '#94a3b8';
            });
            dropzone.addEventListener('drop', (e) => {
                e.preventDefault();
                dropzone.style.borderColor = '#94a3b8';
                if (e.dataTransfer?.files?.length) {
                    this.handleFiles(Array.from(e.dataTransfer.files));
                }
            });
            fileInput.addEventListener('change', () => {
                if (fileInput.files?.length) {
                    this.handleFiles(Array.from(fileInput.files));
                    fileInput.value = '';
                }
            });
            btnExt.addEventListener('click', () => this.handleExternalUrl());
        }

        async loadItems() {
            if (!this.ownerId) return;
            try {
                const res = await fetch(`${getApiBase()}/admin/media/${this.ownerType}/${this.ownerId}`, {
                    headers: getAuthHeaders()
                });
                const json = await res.json();
                this.items = Array.isArray(json.data) ? json.data : [];
                this.renderGrid();
            } catch (e) {
                console.error('[AdminMediaManager] Error cargando galería:', e);
            }
        }

        setStatus(msg) {
            const el = this.getContainer()?.querySelector('.adm-media-status');
            if (!el) return;
            el.style.display = msg ? 'block' : 'none';
            el.textContent = msg || '';
        }

        async handleFiles(files) {
            if (this.isUploading) return;
            if (this.items.length >= MAX_ITEMS) {
                notify('warning', `Este elemento ya alcanzó el máximo de ${MAX_ITEMS} archivos.`);
                return;
            }

            this.isUploading = true;
            try {
                for (const rawFile of files) {
                    if (this.items.length >= MAX_ITEMS) {
                        notify('warning', `Límite de ${MAX_ITEMS} archivos alcanzado.`);
                        break;
                    }

                    const isVideo = rawFile.type.startsWith('video/');
                    const mediaType = isVideo ? 'VIDEO' : 'IMAGE';
                    const formData = new FormData();
                    formData.append('media_type', mediaType);

                    if (isVideo) {
                        this.setStatus(`Validando video "${rawFile.name}" y generando portada...`);
                        const { duration, thumbDataUrl } = await inspectAndExtractVideoPoster(rawFile);
                        formData.append('file', rawFile);
                        formData.append('duration_seconds', String(duration));
                        if (thumbDataUrl) formData.append('thumbnail_data_url', thumbDataUrl);
                    } else {
                        this.setStatus(`Optimizando imagen "${rawFile.name}" a WebP...`);
                        const webpFile = await compressImageToWebp(rawFile);
                        formData.append('file', webpFile);
                    }

                    this.setStatus(`Subiendo "${rawFile.name}"...`);
                    const res = await fetch(`${getApiBase()}/admin/media/${this.ownerType}/${this.ownerId}`, {
                        method: 'POST',
                        headers: getAuthHeaders(),
                        body: formData
                    });
                    const json = await res.json();
                    if (!res.ok || !json.success) {
                        throw new Error(json.detail || json.message || 'Error al subir archivo.');
                    }
                    await this.loadItems();
                }
                notify('success', 'Multimedia actualizada.');
            } catch (err) {
                notify('error', err.message || 'Error al subir archivos.');
            } finally {
                this.isUploading = false;
                this.setStatus('');
            }
        }

        async handleExternalUrl() {
            const el = this.getContainer();
            if (!el || !this.ownerId) return;
            const urlInput = el.querySelector('.adm-ext-url');
            const typeSel = el.querySelector('.adm-ext-type');
            const capInput = el.querySelector('.adm-ext-caption');

            const externalUrl = (urlInput.value || '').trim();
            if (!externalUrl) {
                notify('warning', 'Pega una URL válida primero.');
                return;
            }

            try {
                const res = await fetch(`${getApiBase()}/admin/media/${this.ownerType}/${this.ownerId}`, {
                    method: 'POST',
                    headers: { ...getAuthHeaders(), 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        media_type: typeSel.value,
                        external_url: externalUrl,
                        caption: (capInput.value || '').trim() || null
                    })
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    throw new Error(json.detail || json.message || 'No se pudo asociar la URL.');
                }
                urlInput.value = '';
                capInput.value = '';
                await this.loadItems();
                notify('success', 'URL multimedia agregada.');
            } catch (err) {
                notify('error', err.message);
            }
        }

        renderGrid() {
            const el = this.getContainer();
            if (!el) return;
            const countEl = el.querySelector('.adm-media-count');
            const grid = el.querySelector('.adm-media-grid');
            if (countEl) countEl.textContent = String(this.items.length);
            if (!grid) return;

            if (this.items.length === 0) {
                grid.innerHTML = '<p style="grid-column:1/-1; font-size:0.8rem; color:#94a3b8; margin:4px 0;">Aún no hay fotos ni videos asociados.</p>';
                return;
            }

            grid.innerHTML = this.items.map((item, idx) => {
                const isVideo = item.media_type === 'VIDEO';
                const previewUrl = isVideo
                    ? getStorageUrl(item.thumbnail_path || '')
                    : getStorageUrl(item.url_or_path);

                const thumbHtml = previewUrl
                    ? `<img src="${escapeHtml(previewUrl)}" alt="Media" style="width:100%; height:95px; object-fit:cover; display:block;">`
                    : `<div style="width:100%; height:95px; display:flex; align-items:center; justify-content:center; background:#0f172a; color:#fff; font-size:1.5rem;">🎬</div>`;

                return `
                    <div style="border:${item.is_cover ? '2px solid #eab308' : '1px solid #cbd5e1'}; border-radius:8px; overflow:hidden; background:#fff; position:relative;">
                        ${thumbHtml}
                        ${isVideo ? '<span style="position:absolute; top:4px; left:4px; background:rgba(0,0,0,0.7); color:#fff; font-size:0.65rem; padding:2px 5px; border-radius:4px;">▶ VIDEO</span>' : ''}
                        ${item.is_cover ? '<span style="position:absolute; top:4px; right:4px; background:#eab308; color:#000; font-weight:700; font-size:0.65rem; padding:2px 5px; border-radius:4px;">★ Portada</span>' : ''}
                        <div style="display:flex; justify-content:space-between; padding:4px; gap:2px; background:#f8fafc;">
                            <button type="button" title="Mover izquierda" data-act="left" data-idx="${idx}" ${idx === 0 ? 'disabled' : ''} style="border:none; background:transparent; cursor:pointer; font-size:0.75rem;">◀</button>
                            <button type="button" title="Marcar portada" data-act="cover" data-id="${item.media_id}" style="border:none; background:transparent; cursor:pointer; font-size:0.8rem; color:#ca8a04;">★</button>
                            <button type="button" title="Mover derecha" data-act="right" data-idx="${idx}" ${idx === this.items.length - 1 ? 'disabled' : ''} style="border:none; background:transparent; cursor:pointer; font-size:0.75rem;">▶</button>
                            <button type="button" title="Eliminar" data-act="del" data-id="${item.media_id}" style="border:none; background:transparent; cursor:pointer; font-size:0.75rem; color:#dc2626;">🗑️</button>
                        </div>
                    </div>
                `;
            }).join('');

            grid.querySelectorAll('button[data-act]').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const act = btn.getAttribute('data-act');
                    if (act === 'cover') this.setCover(Number(btn.getAttribute('data-id')));
                    if (act === 'del') this.deleteItem(Number(btn.getAttribute('data-id')));
                    if (act === 'left') this.moveItem(Number(btn.getAttribute('data-idx')), -1);
                    if (act === 'right') this.moveItem(Number(btn.getAttribute('data-idx')), 1);
                });
            });
        }

        async setCover(mediaId) {
            try {
                const res = await fetch(`${getApiBase()}/admin/media/${mediaId}/cover`, {
                    method: 'PATCH',
                    headers: { ...getAuthHeaders(), 'Content-Type': 'application/json' },
                    body: JSON.stringify({ owner_type: this.ownerType, owner_id: this.ownerId })
                });
                if (!res.ok) throw new Error('No se pudo actualizar portada.');
                await this.loadItems();
            } catch (err) {
                notify('error', err.message);
            }
        }

        async moveItem(index, delta) {
            const target = index + delta;
            if (target < 0 || target >= this.items.length) return;
            const copy = [...this.items];
            const [moved] = copy.splice(index, 1);
            copy.splice(target, 0, moved);
            const orderedIds = copy.map((i) => i.media_id);
            try {
                const res = await fetch(`${getApiBase()}/admin/media/${this.ownerType}/${this.ownerId}/reorder`, {
                    method: 'PATCH',
                    headers: { ...getAuthHeaders(), 'Content-Type': 'application/json' },
                    body: JSON.stringify({ ordered_ids: orderedIds })
                });
                if (!res.ok) throw new Error('No se pudo reordenar.');
                await this.loadItems();
            } catch (err) {
                notify('error', err.message);
            }
        }

        async deleteItem(mediaId) {
            if (!confirm('¿Eliminar este recurso multimedia de la galería?')) return;
            try {
                const res = await fetch(`${getApiBase()}/admin/media/${mediaId}`, {
                    method: 'DELETE',
                    headers: getAuthHeaders()
                });
                const json = await res.json();
                if (!res.ok || !json.success) {
                    throw new Error(json.detail || 'No se pudo eliminar.');
                }
                await this.loadItems();
                notify('success', 'Recurso eliminado.');
            } catch (err) {
                notify('error', err.message);
            }
        }
    }

    class AdminRecommendationsManager {
        constructor({ containerId }) {
            this.containerId = containerId;
            this.serviceId = null;
            this.productsCatalog = [];
            this.recommendations = [];
        }

        clear() {
            this.serviceId = null;
            const el = document.getElementById(this.containerId);
            if (el) el.innerHTML = '';
        }

        async setService(serviceId) {
            this.serviceId = Number(serviceId) || null;
            if (!this.serviceId) {
                this.clear();
                return;
            }
            await this.ensureCatalogLoaded();
            this.renderShell();
            await this.loadRecommendations();
        }

        async ensureCatalogLoaded() {
            if (this.productsCatalog.length > 0) return;
            try {
                const res = await fetch(`${getApiBase()}/catalog/products`, { headers: getAuthHeaders() });
                const json = await res.json();
                this.productsCatalog = Array.isArray(json.data) ? json.data : [];
            } catch (_) {
                this.productsCatalog = [];
            }
        }

        renderShell() {
            const el = document.getElementById(this.containerId);
            if (!el) return;
            const options = this.productsCatalog
                .map((p) => `<option value="${p.id}">${escapeHtml(p.name)} ($${Number(p.unit_price).toLocaleString('es-CO')})</option>`)
                .join('');

            el.innerHTML = `
                <div style="margin-top: 14px; padding: 14px; border: 1px solid var(--border-color, #e2e8f0); border-radius: 12px; background: var(--card-bg, #ffffff);">
                    <h4 style="margin:0 0 10px; font-size:0.95rem; font-weight:700;">🧴 Productos Recomendados para este Servicio</h4>
                    <div style="display:flex; gap:6px; flex-wrap:wrap; margin-bottom:10px;">
                        <select class="form-control rec-product-sel" style="flex:1; min-width:160px; font-size:0.8rem; padding:6px;">
                            <option value="">Seleccionar producto...</option>
                            ${options}
                        </select>
                        <select class="form-control rec-moment-sel" style="width:130px; font-size:0.8rem; padding:6px;">
                            <option value="AFTER">Después</option>
                            <option value="BEFORE">Antes</option>
                            <option value="BOTH">Antes y Después</option>
                        </select>
                        <button type="button" class="btn btn--primary rec-btn-add" style="padding:6px 12px; font-size:0.8rem;">+ Recomendar</button>
                    </div>
                    <div class="rec-list" style="display:flex; flex-direction:column; gap:6px;"></div>
                </div>
            `;
            el.querySelector('.rec-btn-add').addEventListener('click', () => this.addRecommendation());
        }

        async loadRecommendations() {
            if (!this.serviceId) return;
            const res = await fetch(`${getApiBase()}/admin/catalog/services/${this.serviceId}/recommendations`, {
                headers: getAuthHeaders()
            });
            const json = await res.json();
            this.recommendations = Array.isArray(json.data) ? json.data : [];
            const list = document.getElementById(this.containerId)?.querySelector('.rec-list');
            if (!list) return;

            if (this.recommendations.length === 0) {
                list.innerHTML = '<span style="font-size:0.8rem; color:#94a3b8;">Sin productos recomendados aún.</span>';
                return;
            }
            const labels = { BEFORE: 'Antes', AFTER: 'Después', BOTH: 'Antes/Después' };
            list.innerHTML = this.recommendations.map((r) => `
                <div style="display:flex; justify-content:space-between; align-items:center; padding:6px 10px; background:#f8fafc; border-radius:8px; font-size:0.82rem;">
                    <span><strong>${escapeHtml(r.name)}</strong> · <span style="color:#0284c7;">${labels[r.usage_moment] || r.usage_moment}</span> · <span style="color:#64748b;">${r.times_purchased} compras</span></span>
                    <button type="button" data-del-prod="${r.product_id}" style="border:none; background:transparent; color:#dc2626; cursor:pointer;">✕</button>
                </div>
            `).join('');
            list.querySelectorAll('button[data-del-prod]').forEach((b) => {
                b.addEventListener('click', () => this.removeRecommendation(Number(b.getAttribute('data-del-prod'))));
            });
        }

        async addRecommendation() {
            const el = document.getElementById(this.containerId);
            const productId = Number(el?.querySelector('.rec-product-sel')?.value || 0);
            const moment = el?.querySelector('.rec-moment-sel')?.value || 'AFTER';
            if (!productId) return;
            const res = await fetch(`${getApiBase()}/admin/catalog/services/${this.serviceId}/recommendations`, {
                method: 'POST',
                headers: { ...getAuthHeaders(), 'Content-Type': 'application/json' },
                body: JSON.stringify({ product_id: productId, usage_moment: moment })
            });
            if (res.ok) {
                await this.loadRecommendations();
                notify('success', 'Producto recomendado guardado.');
            }
        }

        async removeRecommendation(productId) {
            const res = await fetch(`${getApiBase()}/admin/catalog/services/${this.serviceId}/recommendations/${productId}`, {
                method: 'DELETE',
                headers: getAuthHeaders()
            });
            if (res.ok) {
                await this.loadRecommendations();
            }
        }
    }

    window.AdminMediaManager = AdminMediaManager;
    window.AdminRecommendationsManager = AdminRecommendationsManager;
})(window);
