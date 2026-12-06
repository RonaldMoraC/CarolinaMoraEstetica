# Plan Maestro: Carrusel Multimedia (Fotos y Videos tipo Instagram) + Catálogo Público de Productos

**Fecha de inicio:** 2026-12-02  
**Estándares:** PHP 8.4 Puro + Clean Architecture + PSR-4 + `skills.md` (Skills 1, 3, 4, 8, 9, 10, 12).  
**Objetivo:** Permitir asociar galerías tipo Instagram (fotos y videos) a **Servicios** y **Productos**, exponer productos al cliente en **PWA + Landing + Recomendados por Servicio**, y mantener integridad referencial InnoDB + seguridad Zero-Trust en Hostinger Premium.

> **Instrucción de continuidad:** Si se agotan los tokens, leer este archivo primero, ubicar el primer paso `[ ]` o `[~]` y continuar desde ahí.

---

## 0. Decisiones Confirmadas por el Usuario

1. **Modo Híbrido (Fotos y Videos):**
   - **Fotos:** Subida local a `public/storage/media/images/` (pre-comprimidas en navegador a WebP máx. 1080px, máx. **5 MB** antes de subir) **Y** opción de pegar URL externa.
   - **Videos:** Subida local de clips cortos a `public/storage/media/videos/` (MP4/WebM máx. **30 MB / 60 seg**, con extracción automática de *poster/miniatura* `.webp` en navegador) **Y** opción de pegar URL externa (Google Drive, YouTube Shorts, Vimeo, Cloudinary, Cloudflare R2).
2. **Límites por ítem:** Máximo **10 archivos** por servicio o producto.
3. **Productos para el Cliente (3 frentes unificados):**
   - **PWA (`app-dashboard.php` / `app-catalogo.php`):** Selector `Servicios | Productos` en Catálogo con endpoint público seguro `GET /api/v1/catalog/products` (sin `cost_price` ni `supplier_id`).
   - **Landing (`landing.php`):** Vitrina pública de servicios y productos con su carrusel.
   - **Recomendados en Servicios (`service_recommended_product`):** Al ver detalle de un servicio o agendar cita, mostrar productos recomendados (para antes/después del servicio) ordenados por relevancia y registro de los más comprados asociados a ese servicio.
4. **Experiencia tipo Instagram (`InstagramCarousel`):**
   - Tarjetas con foto portada (`is_cover = 1`) + badge (`📷 N` / `▶`).
   - `scroll-snap-type: x mandatory` (0 KB librerías externas), contador `1/N`, puntos (*dots*), flechas `< >` en desktop, videos con `playsinline` + `poster` + mute/play + auto-pausa por `IntersectionObserver`, y Lightbox fullscreen al tocar.
5. **Offline-First (`sw.js` — Skill 8):**
   - Cachear imágenes WebP con `Stale-While-Revalidate` y precargar en caché los recursos multimedia de los servicios/productos más frecuentes/vendidos sin saturar la cuota del navegador.

---

## 1. Tablero de Control Paso a Paso

- [x] **Paso 1 — Base de Datos y Migración SQL:**
  - Crear `database/migrations/create_media_and_recommendations.sql` y actualizar `database/estetica_carolinamora.sql`:
    - `media_asset` (`media_id`, `media_type ENUM('IMAGE','VIDEO')`, `source_type ENUM('LOCAL_UPLOAD','EXTERNAL_URL')`, `url_or_path`, `thumbnail_path`, `mime_type`, `file_size_bytes`, `duration_seconds`, `caption`, `created_at`).
    - `service_media` (`id`, `service_id INT UNSIGNED` FK -> `service(service_id) ON DELETE CASCADE`, `media_id` FK -> `media_asset(media_id) ON DELETE CASCADE`, `display_order`, `is_cover`).
    - `product_media` (`id`, `product_id INT` FK -> `product(id) ON DELETE CASCADE`, `media_id` FK -> `media_asset(media_id) ON DELETE CASCADE`, `display_order`, `is_cover`).
    - `service_recommended_product` (`id`, `service_id INT UNSIGNED` FK, `product_id INT` FK, `usage_moment ENUM('BEFORE','AFTER','BOTH')`, `times_purchased INT UNSIGNED DEFAULT 0`, `display_order`).
- [x] **Paso 2 — Capa `Domain/Media/` (PHP 8.4 Puro):**
  - `MediaType` (enum `IMAGE|VIDEO`), `MediaOwnerType` (enum `SERVICE|PRODUCT`), `MediaSource` (enum `LOCAL_UPLOAD|EXTERNAL_URL`), `MediaAsset` entity, `MediaRepositoryInterface`, `MediaStorageInterface`.
- [x] **Paso 3 — Storage Seguro (`public/storage/media/` + `LocalMediaStorage`):**
  - Crear `public/storage/media/{images,videos,thumbs}/` y `public/storage/media/.htaccess` (`php_flag engine off`, `Options -ExecCGI`).
  - Implementar `LocalMediaStorage` con validación `finfo_file()`, `getimagesize()`, nombres `UuidVO::generate()` (Skill 10) y borrado físico seguro.
- [x] **Paso 4 — Persistencia PDO (`PdoMediaRepository`) y Eager Loading (Skill 12):**
  - CRUD de adjuntos, `setCover()`, `reorder()`, `getRecommendedProductsByService()`, `incrementProductPurchaseForService()`.
  - Enriquecer `PdoServiceRepository` y crear método público en `Producto` / `PdoPublicProductRepository` con carga en 2 consultas (`WHERE IN`) para `cover_media` y `media_count` (0 N+1).
- [x] **Paso 5 — Capa `Application/Media/` + Controladores HTTP + `routes.php` + `bootstrap.php`:**
  - Casos de uso con `AuditLogger` (Skill 9): `UploadMediaUseCase`, `AttachExternalMediaUseCase`, `ReorderMediaUseCase`, `SetCoverMediaUseCase`, `DeleteMediaUseCase`, `GetPublicProductsUseCase`, `ManageServiceRecommendationsUseCase`.
  - Endpoints Admin (`AuthMiddleware` + `DeletePermissionMiddleware`) y Públicos (`/api/v1/catalog/products`, `/api/v1/catalog/products/{id}`).
- [x] **Paso 6 — Panel Admin (`admin-servicios.php` y `admin-inventario.php`):**
  - Componente `public/assets/js/admin-media.js` (Drag & Drop, compresión WebP en `<canvas>`, extracción de poster de video, input de URL externa, grilla previa con `★` portada, reordenar, caption y eliminar) + selector de productos recomendados en `admin-servicios.php`.
- [x] **Paso 7 — PWA Cliente (`app-client.js`, `app-dashboard.php`, `app-global.css`) + Landing (`landing.php`) + `sw.js`:**
  - Componente `InstagramCarousel` (scroll-snap, `1/N`, dots, `IntersectionObserver`, Lightbox fullscreen).
  - Tarjetas de servicio con portada + badge, modal `showServiceDetail()` con carrusel y bloque de productos recomendados.
  - Nueva pestaña **Productos** en Catálogo (`app-dashboard.php`) + vitrina en `landing.php`.
  - Actualización de `public/sw.js` para cachear WebP y recursos frecuentes (Skill 8).
- [x] **Paso 8 — Pruebas Automatizadas (PHPUnit) y QA Final:**
  - Tests unitarios de validación MIME/tamaño/límites, reordenamiento, portada única y `php -l` + `php vendor/bin/phpunit` en verde.
