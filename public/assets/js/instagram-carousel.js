/**
 * instagram-carousel.js — Carrusel multimedia estilo Instagram (Fotos + Videos)
 * Cero dependencias externas: CSS scroll-snap + IntersectionObserver + Lightbox.
 */
(function (window) {
    'use strict';

    function getBaseRoot() {
        const path = window.location.pathname || '';
        for (const marker of ['/app/', '/admin/', '/login', '/register']) {
            const idx = path.indexOf(marker);
            if (idx > 0) return path.substring(0, idx);
        }
        if (path.startsWith('/CarolinaMoraEstetica')) return '/CarolinaMoraEstetica';
        return '';
    }

    function resolveMediaUrl(pathOrUrl) {
        if (!pathOrUrl) return '';
        if (/^https?:\/\//i.test(pathOrUrl)) return pathOrUrl;
        return getBaseRoot() + '/' + String(pathOrUrl).replace(/^\/+/, '');
    }

    function escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = String(str);
        return div.innerHTML;
    }

    /**
     * Detecta si una URL externa es embebible (YouTube, Vimeo, Google Drive).
     */
    function parseExternalVideo(url) {
        if (!url) return null;
        // YouTube / Shorts
        const yt = url.match(/(?:youtube\.com\/(?:watch\?v=|shorts\/|embed\/)|youtu\.be\/)([A-Za-z0-9_-]{6,})/);
        if (yt) return { kind: 'iframe', src: `https://www.youtube.com/embed/${yt[1]}?rel=0&playsinline=1` };

        // Vimeo
        const vm = url.match(/vimeo\.com\/(?:video\/)?(\d+)/);
        if (vm) return { kind: 'iframe', src: `https://player.vimeo.com/video/${vm[1]}` };

        // Google Drive
        const gd = url.match(/drive\.google\.com\/file\/d\/([A-Za-z0-9_-]+)/);
        if (gd) return { kind: 'iframe', src: `https://drive.google.com/file/d/${gd[1]}/preview` };

        return { kind: 'native', src: url };
    }

    function parseExternalImage(url) {
        const gd = url.match(/drive\.google\.com\/file\/d\/([A-Za-z0-9_-]+)/);
        if (gd) return `https://drive.google.com/thumbnail?id=${gd[1]}&sz=w1000`;
        return url;
    }

    function resolveMediaImageUrl(item) {
        if (!item || !item.url_or_path) return '';
        return item.source_type === 'EXTERNAL_URL'
            ? parseExternalImage(item.url_or_path)
            : resolveMediaUrl(item.url_or_path);
    }

    function injectStylesOnce() {
        if (document.getElementById('ig-carousel-styles')) return;
        const style = document.createElement('style');
        style.id = 'ig-carousel-styles';
        style.textContent = `
            .ig-carousel { position: relative; border-radius: 16px; overflow: hidden; background: #0f172a; user-select: none; }
            .ig-track { display: flex; overflow-x: auto; scroll-snap-type: x mandatory; scroll-behavior: smooth; scrollbar-width: none; -ms-overflow-style: none; }
            .ig-track::-webkit-scrollbar { display: none; }
            .ig-slide { flex: 0 0 100%; width: 100%; scroll-snap-align: start; position: relative; aspect-ratio: 4 / 3; max-height: 360px; display: flex; align-items: center; justify-content: center; background: #0f172a; }
            .ig-slide img { width: 100%; height: 100%; object-fit: cover; cursor: zoom-in; display: block; }
            .ig-slide video, .ig-slide iframe { width: 100%; height: 100%; object-fit: cover; border: 0; display: block; }
            .ig-counter { position: absolute; top: 10px; right: 10px; background: rgba(15,23,42,0.72); color: #fff; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; backdrop-filter: blur(4px); z-index: 4; }
            .ig-caption { position: absolute; left: 0; right: 0; bottom: 0; padding: 18px 12px 10px; background: linear-gradient(transparent, rgba(0,0,0,0.72)); color: #f8fafc; font-size: 12px; z-index: 3; pointer-events: none; }
            .ig-nav { position: absolute; top: 50%; transform: translateY(-50%); width: 44px; height: 44px; border-radius: 999px; border: none; background: rgba(15,23,42,0.72); color: #fff; font-size: 20px; cursor: pointer; z-index: 5; display: flex; align-items: center; justify-content: center; }
            .ig-nav:hover { background: rgba(15,23,42,0.88); }
            .ig-nav--prev { left: 8px; }
            .ig-nav--next { right: 8px; }
            .ig-dots { display: flex; justify-content: center; align-items: center; gap: 2px; min-height: 40px; padding: 4px 0 0; }
            .ig-dot { display: flex; width: 28px; height: 32px; align-items: center; justify-content: center; border-radius: 999px; background: transparent; opacity: 1; transition: all .2s; cursor: pointer; border: none; padding: 0; }
            .ig-dot::before { content: ''; width: 6px; height: 6px; border-radius: 999px; background: #94a3b8; opacity: .6; transition: all .2s; }
            .ig-dot.active::before { width: 16px; background: #06b6d4; opacity: 1; }
            .ig-lightbox { position: fixed; inset: 0; z-index: 99999; background: rgba(2,6,23,0.95); display: flex; flex-direction: column; align-items: center; justify-content: center; padding: max(16px, env(safe-area-inset-top)) 16px max(16px, env(safe-area-inset-bottom)); }
            .ig-lightbox img { max-width: 96vw; max-height: 82vh; object-fit: contain; border-radius: 10px; }
            .ig-lightbox-close { position: absolute; top: max(16px, env(safe-area-inset-top)); right: 16px; width: 44px; height: 44px; border-radius: 999px; border: none; background: rgba(255,255,255,0.15); color: #fff; font-size: 20px; cursor: pointer; }
            .ig-lb-prev, .ig-lb-next { min-height: 44px; padding: 8px 16px; border-radius: 10px; background: rgba(255,255,255,0.15); color: #fff; border: none; cursor: pointer; }
            .ig-carousel--no-lightbox .ig-slide img { cursor: default; }
        `;
        document.head.appendChild(style);
    }

    function openLightbox(items, startIndex, altText) {
        let idx = startIndex;
        const previousFocus = document.activeElement;
        const overlay = document.createElement('div');
        overlay.className = 'ig-lightbox';
        overlay.setAttribute('role', 'dialog');
        overlay.setAttribute('aria-modal', 'true');
        overlay.setAttribute('aria-label', 'Galería de imágenes');
        overlay.tabIndex = -1;

        const close = () => {
            overlay.remove();
            if (previousFocus instanceof HTMLElement && previousFocus.isConnected) {
                previousFocus.focus();
            }
        };

        const renderSlide = () => {
            const item = items[idx];
            const url = item.media_type === 'IMAGE'
                ? resolveMediaImageUrl(item)
                : resolveMediaUrl(item.thumbnail_path || item.url_or_path);

            overlay.innerHTML = `
                <button type="button" class="ig-lightbox-close" aria-label="Cerrar">✕</button>
                <div aria-live="polite" style="color:#cbd5e1; font-size:12px; margin-bottom:8px;">${idx + 1} / ${items.length}</div>
                <img src="${escapeHtml(url)}" alt="${escapeHtml(item.caption || altText || 'Vista ampliada')}">
                ${item.caption ? `<p style="color:#e2e8f0; font-size:13px; margin-top:10px; text-align:center;">${escapeHtml(item.caption)}</p>` : ''}
                ${items.length > 1 ? `
                    <div style="display:flex; gap:16px; margin-top:12px;">
                        <button type="button" class="ig-lb-prev">‹ Anterior</button>
                        <button type="button" class="ig-lb-next">Siguiente ›</button>
                    </div>
                ` : ''}
            `;
            overlay.querySelector('.ig-lightbox-close').onclick = close;
            const p = overlay.querySelector('.ig-lb-prev');
            const n = overlay.querySelector('.ig-lb-next');
            if (p) p.onclick = () => { idx = (idx - 1 + items.length) % items.length; renderSlide(); };
            if (n) n.onclick = () => { idx = (idx + 1) % items.length; renderSlide(); };
        };

        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) close();
        });
        overlay.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.stopPropagation();
                close();
            } else if (event.key === 'ArrowLeft') {
                idx = (idx - 1 + items.length) % items.length;
                renderSlide();
            } else if (event.key === 'ArrowRight') {
                idx = (idx + 1) % items.length;
                renderSlide();
            }
        });
        renderSlide();
        document.body.appendChild(overlay);
        overlay.focus();
    }

    function renderHtml(items, altText = 'Galería') {
        injectStylesOnce();
        if (!Array.isArray(items) || items.length === 0) return '';

        const slidesHtml = items.map((item, idx) => {
            const isVideo = item.media_type === 'VIDEO';
            const captionHtml = item.caption ? `<div class="ig-caption">${escapeHtml(item.caption)}</div>` : '';

            if (isVideo) {
                const poster = item.thumbnail_path ? resolveMediaUrl(item.thumbnail_path) : '';
                if (item.source_type === 'EXTERNAL_URL') {
                    const ext = parseExternalVideo(item.url_or_path);
                    if (ext && ext.kind === 'iframe') {
                        return `<div class="ig-slide" data-slide-idx="${idx}"><iframe src="${escapeHtml(ext.src)}" allow="autoplay; encrypted-media" allowfullscreen loading="lazy"></iframe>${captionHtml}</div>`;
                    }
                }
                const videoSrc = resolveMediaUrl(item.url_or_path);
                return `
                    <div class="ig-slide" data-slide-idx="${idx}">
                        <video src="${escapeHtml(videoSrc)}" ${poster ? `poster="${escapeHtml(poster)}"` : ''} controls playsinline preload="metadata"></video>
                        ${captionHtml}
                    </div>
                `;
            }

            const imgSrc = resolveMediaImageUrl(item);

            return `
                <div class="ig-slide" data-slide-idx="${idx}">
                    <img src="${escapeHtml(imgSrc)}" alt="${escapeHtml(item.caption || altText)}" loading="lazy" data-zoom-idx="${idx}">
                    ${captionHtml}
                </div>
            `;
        }).join('');

        const dotsHtml = items.length > 1
            ? `<div class="ig-dots">${items.map((_, i) => `<button type="button" class="ig-dot ${i === 0 ? 'active' : ''}" data-dot-idx="${i}" aria-label="Ir a imagen ${i + 1}"></button>`).join('')}</div>`
            : '';

        return `
            <div class="ig-carousel-wrap mb-4">
                <div class="ig-carousel">
                    ${items.length > 1 ? `<span class="ig-counter">1 / ${items.length}</span>` : ''}
                    ${items.length > 1 ? '<button type="button" class="ig-nav ig-nav--prev" aria-label="Anterior">‹</button><button type="button" class="ig-nav ig-nav--next" aria-label="Siguiente">›</button>' : ''}
                    <div class="ig-track">${slidesHtml}</div>
                </div>
                ${dotsHtml}
            </div>
        `;
    }

    function bind(container, items, altText = 'Galería', options = {}) {
        if (!container || !Array.isArray(items) || items.length === 0) return;
        const track = container.querySelector('.ig-track');
        if (!track) return;
        const enableLightbox = options.enableLightbox !== false;
        container.classList.toggle('ig-carousel--no-lightbox', !enableLightbox);

        const counter = container.querySelector('.ig-counter');
        const dots = Array.from(container.querySelectorAll('.ig-dot'));
        const prevBtn = container.querySelector('.ig-nav--prev');
        const nextBtn = container.querySelector('.ig-nav--next');
        let currentIdx = 0;

        const goTo = (index) => {
            const clamped = Math.max(0, Math.min(items.length - 1, index));
            track.scrollTo({ left: clamped * track.clientWidth, behavior: 'smooth' });
        };

        if (prevBtn) prevBtn.addEventListener('click', () => goTo(currentIdx - 1));
        if (nextBtn) nextBtn.addEventListener('click', () => goTo(currentIdx + 1));
        dots.forEach((d) => d.addEventListener('click', () => goTo(Number(d.getAttribute('data-dot-idx')))));

        track.addEventListener('scroll', () => {
            if (!track.clientWidth) return;
            const idx = Math.round(track.scrollLeft / track.clientWidth);
            if (idx !== currentIdx) {
                currentIdx = idx;
                if (counter) counter.textContent = `${idx + 1} / ${items.length}`;
                dots.forEach((d, i) => d.classList.toggle('active', i === idx));
            }
        }, { passive: true });

        // Auto-pausar videos al salir de vista (IntersectionObserver)
        if ('IntersectionObserver' in window) {
            const videos = track.querySelectorAll('video');
            if (videos.length > 0) {
                const observer = new IntersectionObserver((entries) => {
                    entries.forEach((entry) => {
                        if (!entry.isIntersecting && !entry.target.paused) {
                            entry.target.pause();
                        }
                    });
                }, { root: track, threshold: 0.5 });
                videos.forEach((v) => observer.observe(v));
            }
        }

        if (enableLightbox) {
            track.querySelectorAll('img[data-zoom-idx]').forEach((img) => {
                img.addEventListener('click', () => {
                    openLightbox(items, Number(img.getAttribute('data-zoom-idx')), altText);
                });
            });
        }
    }

    window.InstagramCarousel = { renderHtml, bind, resolveMediaUrl, resolveMediaImageUrl };
})(window);
