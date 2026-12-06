# Plan de Implementación: Historia Clínica + Facturación en IN_PROGRESS

> **Archivo de control de progreso** — Marcar `[x]` al completar cada paso.  
> **Mobile First** obligatorio en todo el frontend.  
> **Fotos/Videos antes/después** soportados en `clinical_history.fotos_antes_despues` (JSON array de `media_id`).

---

## 📦 FASE 1: Base de Datos (Migraciones SQL)

### 1.1 Tabla `clinical_history` — Historia Clínica / Anamnesis
- [x] Crear migración `database/migrations/2026_12_06_01_create_clinical_history_table.sql`
- [x] Incluir campos:
  - `clinical_history_id` (PK)
  - `appointment_id` (FK UNIQUE — 1:1 con cita)
  - `client_profile_id` (FK)
  - `professional_profile_id` (FK — quién la diligencia)
  - `anamnesis` (TEXT — motivo consulta, antecedentes, alergias, medicamentos, hábitos)
  - `diagnostico` (TEXT)
  - `tratamiento_plan` (TEXT)
  - `observaciones_evolucion` (TEXT)
  - `fotos_antes_despues` (JSON — array de objetos: `{media_id, tipo: 'ANTES'|'DESPUES', descripcion, fecha}`)
  - `firmado_por_cliente` (BOOLEAN DEFAULT 0)
  - `firmado_por_especialista` (BOOLEAN DEFAULT 0)
  - `created_at`, `updated_at`
- [x] Índices: `uq_clinical_history_appointment`, `fk_ch_client`, `fk_ch_professional`, `idx_ch_timeline`
- [x] Ejecutar migración en BD local y verificar

### 1.2 Tabla `invoice_item` — Líneas de Factura (Servicios + Productos)
- [x] Crear migración `database/migrations/2026_12_06_02_create_invoice_item_table.sql`
- [x] Campos: `invoice_item_id`, `invoice_id`, `item_type` (ENUM SERVICE/PRODUCT), `reference_id`, `reference_code`, `description`, `quantity`, `unit_price`, `discount_amount`, `tax_rate`, `tax_amount`, `line_total`, `appointment_id`, `professional_profile_id`, `sort_order`, `created_at`
- [x] FK a `invoice`, `appointment`, `professional_profile`
- [x] Ejecutar y verificar

### 1.3 Tabla `appointment_product` — Productos Suministrados en Cita (IN_PROGRESS)
- [x] Crear migración `database/migrations/2026_12_06_03_create_appointment_product_table.sql`
- [x] Campos: `appointment_product_id`, `appointment_id`, `product_id`, `quantity`, `unit_price`, `discount_amount`, `tax_rate`, `tax_amount`, `line_total`, `supplied_by_professional_id`, `notes`, `created_at`
- [x] FK a `appointment`, `product`, `professional_profile`
- [x] Trigger o lógica en Use Case para descontar `product.stock`
- [x] Ejecutar y verificar

### 1.4 Tabla `appointment_service_extra` — Servicios Adicionales en Cita (IN_PROGRESS)
- [x] Crear migración `database/migrations/2026_12_06_04_create_appointment_service_extra_table.sql`
- [x] Campos: `appointment_service_extra_id`, `appointment_id`, `service_id`, `professional_profile_id`, `agreed_price`, `duration_minutes`, `status` (PENDING/IN_PROGRESS/COMPLETED/CANCELLED), `notes`, `created_at`, `started_at`, `completed_at`
- [x] FK a `appointment`, `service`, `professional_profile`
- [x] Ejecutar y verificar

### 1.5 Actualizar `database/estetica_carolinamora.sql` (dump maestro)
- [x] Incluir las 4 tablas nuevas en el dump completo
- [x] Verificar integridad referencial completa

---

## 🏗️ FASE 2: Capa de Dominio (Entidades + Interfaces)

### 2.1 Entidad `ClinicalHistory` — `src/Domain/Clinical/Entities/ClinicalHistory.php`
- [x] `declare(strict_types=1)` + namespace `App\Domain\Clinical\Entities`
- [x] Propiedades tipadas + getters/setters con validación
- [x] Value Object `DateTimeImmutable` con timezone `America/Bogota` (Skill 7)
- [x] Métodos de negocio:
  - `canBeEditedBy(int $userId, array $roles): bool` — RBAC (admins + specialist owner)
  - `addFotoAntesDespues(int $mediaId, string $tipo, string $descripcion): void` — push a JSON
  - `removeFotoAntesDespues(int $mediaId): void`
  - `toArray(): array` — para auditoría (Skill 9)
  - `static create(...): self` — factory
- [ ] Tests unitarios básicos

### 2.2 Entidad `InvoiceItem` — `src/Domain/Billing/Entities/InvoiceItem.php`
- [x] Enum `InvoiceItemType::SERVICE | PRODUCT` (constante VALID_ITEM_TYPES)
- [x] Factory methods: `createFromService(...)`, `createFromProduct(...)`, `createFromAppointmentExtra(...)`
- [x] `calculateLineTotal(): float` — `(unit_price * quantity) - discount + tax`
- [x] `toArray(): array`

### 2.3 Entidad `AppointmentProduct` — `src/Domain/Booking/Entities/AppointmentProduct.php`
- [x] Propiedades + factory `create(...)` (constructor con validación)
- [x] Validación stock en `create()` (opcional, mejor en Use Case)

### 2.4 Entidad `AppointmentServiceExtra` — `src/Domain/Booking/Entities/AppointmentServiceExtra.php`
- [x] Status enum interno (VALID_STATUSES)
- [x] Métodos: `start()`, `complete()`, `cancel()`

### 2.5 Interfaces de Repositorio (Contracts)
- [x] `src/Domain/Clinical/Repositories/ClinicalHistoryRepositoryInterface.php`
  - `findById(int $id): ?ClinicalHistory`
  - `findByAppointmentId(int $appointmentId): ?ClinicalHistory`
  - `save(ClinicalHistory $entity): int`
  - `update(ClinicalHistory $entity): bool`
  - `delete(int $clinicalHistoryId): bool`
- [x] `src/Domain/Billing/Repositories/InvoiceItemRepositoryInterface.php`
  - `save(InvoiceItem $item): int`
  - `saveBatch(array $items): array`
  - `findByInvoiceId(int $invoiceId): array`
  - `findByAppointmentId(int $appointmentId): array`
  - `findByReference(string $itemType, int $referenceId): array`
  - `deleteByInvoiceId(int $invoiceId): bool`
- [x] `src/Domain/Booking/Repositories/AppointmentProductRepositoryInterface.php`
  - `save(AppointmentProduct $entity): int`
  - `saveBatch(array $products): array`
  - `findByAppointmentId(int $appointmentId): array`
  - `findByAppointmentAndProfessional(int $appointmentId, int $professionalProfileId): array`
  - `findByProductId(int $productId): array`
  - `update(AppointmentProduct $entity): bool`
  - `deleteByAppointmentId(int $appointmentId): bool`
- [x] `src/Domain/Booking/Repositories/AppointmentServiceExtraRepositoryInterface.php`
  - `save(AppointmentServiceExtra $entity): int`
  - `saveBatch(array $services): array`
  - `findByAppointmentId(int $appointmentId): array`
  - `findByAppointmentAndStatus(int $appointmentId, string $status): array`
  - `findByProfessionalId(int $professionalProfileId): array`
  - `findByServiceId(int $serviceId): array`
  - `update(AppointmentServiceExtra $entity): bool`
  - `deleteByAppointmentId(int $appointmentId): bool`

---

## ⚙️ FASE 3: Capa de Aplicación (Use Cases + DTOs)

### 3.1 `CaptureClinicalHistoryUseCase` — `src/Application/Clinical/CaptureClinicalHistoryUseCase.php`
- [ ] DTO: `CaptureClinicalHistoryDTO` (appointmentId, actorId, actorRoles, anamnesis, diagnostico, tratamientoPlan, observacionesEvolucion, fotosAntesDespues[])
- [ ] Result: `ClinicalHistoryResult` (entity, isNew)
- [ ] Lógica:
  1. `appointmentRepo->findByIdForUpdate($appointmentId)` — SELECT FOR UPDATE (Skill 2)
  2. Validar estado `IN_PROGRESS`
  3. RBAC: `authorizeClinicalAccess()` — SUPER_ADMIN, BRANCH_ADMIN, SPECIALIST (own)
  4. Upsert: `clinicalHistoryRepo->findByAppointmentId()` → create o update
  5. Manejo `fotos_antes_despues`: merge con existentes (no sobrescribir)
  6. `auditLogger->log(CREATE|UPDATE, 'clinical_history', ...)` (Skill 9)
  7. Retornar Result
- [ ] Excepciones: `NotFoundException`, `AuthorizationException`, `DomainException`

### 3.2 `GetClinicalHistoryUseCase` — `src/Application/Clinical/GetClinicalHistoryUseCase.php`
- [ ] DTO: `GetClinicalHistoryDTO` (appointmentId, actorId, actorRoles)
- [ ] Misma validación RBAC que Capture
- [ ] Retornar entity o null

### 3.3 `AddServiceProductDuringAppointmentUseCase` — `src/Application/Booking/Operation/AddServiceProductDuringAppointmentUseCase.php`
- [ ] DTO: `AddServiceProductDTO` (appointmentId, actorId, actorRoles, itemType: 'SERVICE'|'PRODUCT', referenceId, quantity, agreedPrice, notes)
- [ ] Result: `AddServiceProductResult` (entity, itemType)
- [ ] Lógica:
  1. `appointmentRepo->findByIdForUpdate($appointmentId)` — FOR UPDATE
  2. Validar `IN_PROGRESS`
  3. RBAC: SPECIALIST (own) + ADMINS
  4. Si SERVICE:
     - `serviceRepo->findById($referenceId)` → validar activo
     - Crear `AppointmentServiceExtra` con `agreedPrice` (override) o precio base
     - `serviceExtraRepo->save()`
  5. Si PRODUCT:
     - `productRepo->findById($referenceId)` → validar activo + stock >= quantity
     - Crear `AppointmentProduct`
     - `productRepo->save()` + `product->decreaseStock()` + `productRepo->update()`
  6. Auditoría (Skill 9)
- [ ] Transacción atómica (REPEATABLE READ)

### 3.4 `CompleteServiceExtraUseCase` — `src/Application/Booking/Operation/CompleteServiceExtraUseCase.php`
- [ ] Para marcar `AppointmentServiceExtra` como COMPLETED al terminar servicio extra
- [ ] DTO: `CompleteServiceExtraDTO` (serviceExtraId, actorId, actorRoles)
- [ ] Validar ownership + estado PENDING/IN_PROGRESS
- [ ] `entity->complete()`, `repo->update()`, auditoría

### 3.5 `GenerateInvoiceFromAppointmentUseCase` — `src/Application/Billing/GenerateInvoiceFromAppointmentUseCase.php`
- [ ] DTO: `GenerateInvoiceDTO` (appointmentId, actorId, actorRoles, paymentMethod, gatewayRef, notes)
- [ ] Result: `GenerateInvoiceResult` (invoice, alreadyExists: bool)
- [ ] Lógica (Skill 2 + Skill 6):
  1. Transacción REPEATABLE READ
  2. `appointmentRepo->findByIdForUpdate($appointmentId)`
  3. Validar estado final (`isFinalState()` → COMPLETED)
  4. **Idempotencia**: `invoiceRepo->findByAppointmentId($appointmentId)` → si existe, retornar existing + `alreadyExists=true`
  5. Construir items:
     - Servicios originales (`appointment_service` N:M)
     - Servicios extra COMPLETED (`appointment_service_extra`)
     - Productos suministrados (`appointment_product`)
  6. Crear `Invoice` + `InvoiceItem[]` (sort_order)
  7. `invoiceRepo->save()` + `saveItem()` en loop
  8. Si `gatewayRef`: `invoiceRepo->processIdempotentPayment(...)` (Skill 6)
  9. Auditoría completa (Skill 9)
- [ ] Concurrencia: `SELECT ... FOR UPDATE NOWAIT` en appointment + invoice check

### 3.6 `GetInvoiceByAppointmentUseCase` — `src/Application/Billing/GetInvoiceByAppointmentUseCase.php`
- [ ] Consulta simple + RBAC (admins, receptionist, specialist own)

---

## 🌐 FASE 4: Infraestructura (Controladores HTTP + Repositorios PDO)

### 4.1 Controladores Clínicos
- [ ] `src/Infrastructure/Clinical/Http/CaptureClinicalHistoryController.php`
  - POST `/api/v1/clinical/history`
  - Valida JSON, castea (Skill 10), llama Use Case, responde RFC 7807 (Skill 4)
- [ ] `src/Infrastructure/Clinical/Http/GetClinicalHistoryController.php`
  - GET `/api/v1/clinical/history/{appointmentId}`
- [ ] `src/Infrastructure/Clinical/Persistence/PdoClinicalHistoryRepository.php`
  - Implementa `ClinicalHistoryRepositoryInterface`
  - `findByIdForUpdate()` con `FOR UPDATE NOWAIT`
  - JSON handling para `fotos_antes_despues`

### 4.2 Controladores Booking (IN_PROGRESS)
- [ ] `src/Infrastructure/Booking/Http/AddServiceDuringAppointmentController.php`
  - POST `/api/v1/booking/appointments/{id}/services`
- [ ] `src/Infrastructure/Booking/Http/AddProductDuringAppointmentController.php`
  - POST `/api/v1/booking/appointments/{id}/products`
- [ ] `src/Infrastructure/Booking/Http/CompleteServiceExtraController.php`
  - PATCH `/api/v1/booking/appointments/{id}/services/{serviceExtraId}/complete`
- [ ] `src/Infrastructure/Booking/Persistence/PdoAppointmentProductRepository.php`
- [ ] `src/Infrastructure/Booking/Persistence/PdoAppointmentServiceExtraRepository.php`

### 4.3 Controladores Billing
- [ ] `src/Infrastructure/Billing/Http/GenerateInvoiceController.php`
  - POST `/api/v1/billing/invoices/from-appointment/{appointmentId}`
- [ ] `src/Infrastructure/Billing/Http/GetInvoiceByAppointmentController.php`
  - GET `/api/v1/billing/invoices/by-appointment/{appointmentId}`
- [ ] `src/Infrastructure/Billing/Persistence/PdoInvoiceItemRepository.php`
  - Bulk insert optimizado para items

### 4.4 Registro de Rutas
- [ ] Actualizar `public/api/v1/routes.php` (o router usado) con 6 nuevos endpoints
- [ ] Middleware de autenticación + RBAC en cada uno

---

## 📱 FASE 5: Frontend — Mobile First (admin-recepcion.php + admin-calendario.php)

> **Regla de oro:** Todo se diseña para 375px primero, luego escala a tablet (768px) y desktop (1024px+).  
> Touch targets mínimos 44x44px. Gestos swipe donde aplique. Sin hover-only.

### 5.1 Estilos Base Mobile First (CSS en `admin-recepcion.php`)
- [ ] Variables CSS para spacing mobile: `--space-xs: 4px`, `--space-sm: 8px`, `--space-md: 16px`, `--space-lg: 24px`
- [ ] Tabla responsive: en móvil → cards apiladas (`.table-responsive-card`)
- [ ] Botones `.btn-flujo` mínimo 44px height, full-width en móvil
- [ ] Modales: `position: fixed; inset: 0; overflow-y: auto;` + `.modal-content` centrado con `max-width: 95vw`
- [ ] Inputs/textarea: `font-size: 16px` (evita zoom en iOS)
- [ ] Media queries: `@media (min-width: 768px) { .table-responsive-card { display: table-row; } }`

### 5.2 Botón "📋 Historia Clínica" en fila IN_PROGRESS
- [ ] En `renderCitas()`: condicional `status_code === 'IN_PROGRESS'` + RBAC check (roles en `window.currentUserRoles`)
- [ ] Estilo: `.btn-flujo--clinical { background: #6f42c1; color: white; }`
- [ ] Event delegation en `#tablaRecepcion` para `data-action="clinical-history"`

### 5.3 Modal Historia Clínica (Mobile Optimizado)
- [ ] Estructura HTML inyectada al DOM o template en PHP:
  ```html
  <div class="modal modal--fullscreen-mobile" id="modalClinicalHistory" role="dialog" aria-modal="true">
    <div class="modal__backdrop" data-dismiss="modal"></div>
    <div class="modal__content clinical-history-modal">
      <header class="modal__header">
        <h3>Historia Clínica — <span id="clinicalClientName"></span></h3>
        <button class="modal__close" data-dismiss="modal" aria-label="Cerrar">✕</button>
      </header>
      <form id="formClinicalHistory" class="modal__body" novalidate>
        <input type="hidden" id="clinicalAppointmentId" name="appointment_id">
        
        <div class="form-group">
          <label for="clinicalAnamnesis">Anamnesis *</label>
          <textarea id="clinicalAnamnesis" name="anamnesis" rows="4" required
            placeholder="Motivo de consulta, antecedentes, alergias, medicamentos, hábitos..."></textarea>
        </div>
        
        <div class="form-group">
          <label for="clinicalDiagnostico">Diagnóstico</label>
          <textarea id="clinicalDiagnostico" name="diagnostico" rows="3"
            placeholder="Diagnóstico del especialista..."></textarea>
        </div>
        
        <div class="form-group">
          <label for="clinicalTratamiento">Plan de Tratamiento</label>
          <textarea id="clinicalTratamiento" name="tratamiento_plan" rows="3"
            placeholder="Tratamiento indicado, seguimiento..."></textarea>
        </div>
        
        <div class="form-group">
          <label for="clinicalObservaciones">Observaciones / Evolución</label>
          <textarea id="clinicalObservaciones" name="observaciones_evolucion" rows="3"
            placeholder="Notas de evolución durante la atención..."></textarea>
        </div>
        
        <!-- FOTOS/VIDEOS ANTES/DESPUÉS -->
        <fieldset class="form-group">
          <legend>📸 Fotos y Videos Antes/Después</legend>
          <div id="clinicalMediaGallery" class="media-gallery" role="list"></div>
          <div class="media-upload-row">
            <input type="file" id="clinicalMediaInput" name="clinical_media[]" accept="image/*,video/*" capture="environment" multiple hidden>
            <button type="button" class="btn btn--secondary btn--sm" id="btnAddClinicalMedia">
              <svg class="icon" width="18" height="18" viewBox="0 0 24 24"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
              Agregar Foto/Video
            </button>
          </div>
          <small class="form-hint">Cámara (capture=environment) o galería. Máx 10 archivos, 10MB c/u.</small>
        </fieldset>
        
        <div class="modal__footer">
          <button type="button" class="btn btn--outline" data-dismiss="modal">Cancelar</button>
          <button type="submit" class="btn btn--primary" id="btnSaveClinicalHistory">
            <span class="btn__text">Guardar Historia</span>
            <span class="btn__spinner hidden"></span>
          </button>
        </div>
      </form>
    </div>
  </div>
  ```
- [ ] JS: `abrirHistoriaClinica(citaId)` → GET `/clinical/history/{id}` → poblar formulario + render gallery
- [ ] Gallery: thumbnails con badge "ANTES"/"DESPUÉS", click → lightbox (PhotoSwipe o nativo)
- [ ] Upload: `FormData` + `fetch` a `/api/v1/media/upload` (endpoint existente o nuevo) → retorna `media_id[]` → agregar a `fotos_antes_despues` array local
- [ ] Submit: POST `/clinical/history` con JSON completo
- [ ] Validación HTML5 + JS (required en anamnesis)

### 5.4 Botones "➕ Servicio" / "📦 Producto" en IN_PROGRESS
- [ ] En `renderCitas()` para `IN_PROGRESS` + RBAC:
  ```js
  <button class="btn-flujo btn-flujo--add-service" data-action="add-service" data-id="...">➕ Servicio</button>
  <button class="btn-flujo btn-flujo--add-product" data-action="add-product" data-id="...">📦 Producto</button>
  ```
- [ ] Estilos: `--add-service: #17a2b8`, `--add-product: #28a745`

### 5.5 Modal Buscador Servicios (Autocomplete Mobile)
- [ ] Endpoint: `GET /api/v1/catalog/services?q={query}&active=1` → retorna `[{id, code, name, base_price, duration}]`
- [ ] Modal con `<input type="search" id="serviceSearch" placeholder="Buscar servicio...">`
- [ ] Debounce 300ms → fetch → render lista `<ul class="search-results">`
- [ ] Item click → modal confirmar precio (editable) + notas → POST `/booking/appointments/{id}/services`
- [ ] Cerrar modal + refrescar fila

### 5.6 Modal Buscador Productos (con Stock)
- [ ] Endpoint: `GET /api/v1/catalog/products?q={query}&active=1&stock_gt=0`
- [ ] Igual UX que servicios, muestra stock disponible
- [ ] Input `quantity` (type="number", min=1, max=stock)
- [ ] POST `/booking/appointments/{id}/products`

### 5.7 Facturación al Completar (Flujo COMPLETED)
- [ ] En `transicionarCita()` case `'complete'`:
  ```js
  if (res.success) {
    const facturar = confirm('¿Generar factura ahora?');
    if (facturar) {
      const payRes = await api.post(`/billing/invoices/from-appointment/${citaId}`, {
        payment_method: 'CASH', // TODO: selector modal
        gateway_ref: null
      });
      if (payRes.success) {
        alerts.success(`Factura #${payRes.data.invoice_number} generada`);
        // Opcional: window.open(`/api/v1/billing/invoices/${payRes.data.invoice_id}/pdf`, '_blank')
      }
    }
    await cargarCitasPorFecha();
  }
  ```
- [ ] Modal selector método de pago (EFECTIVO, TARJETA, TRANSFERENCIA, MIXTO) antes de confirmar

### 5.8 Indicadores Visuales IN_PROGRESS
- [ ] Badge "En Atención" con pulso animado: `@keyframes pulse { 0%,100%{opacity:1} 50%{opacity:0.6} }`
- [ ] Contador `enAtencion` en header con icono 🔔
- [ ] Fila IN_PROGRESS con border-left accent color

### 5.9 Accesibilidad (a11y) Mobile
- [ ] `role="dialog"`, `aria-modal="true"`, `aria-labelledby` en modales
- [ ] Focus trap en modales (Tab cicla dentro)
- [ ] `autocomplete="off"` en inputs de búsqueda
- [ ] Contraste WCAG AA en todos los botones/estados
- [ ] Texto alternativo en iconos SVG

---

## 🔐 FASE 6: RBAC + Middleware + Auditoría

### 6.1 Constantes de Roles
- [ ] `src/Infrastructure/Shared/Http/AuthMiddleware.php`:
  ```php
  const CLINICAL_ROLES = ['SUPER_ADMIN', 'BRANCH_ADMIN', 'SPECIALIST'];
  const IN_PROGRESS_MODIFY_ROLES = ['SUPER_ADMIN', 'BRANCH_ADMIN', 'SPECIALIST'];
  const BILLING_ROLES = ['SUPER_ADMIN', 'BRANCH_ADMIN', 'RECEPTIONIST'];
  ```
- [ ] Helper `AuthorizationService::canAccessClinicalHistory($user, $appointment)`
- [ ] Helper `AuthorizationService::canModifyInProgress($user, $appointment)`

### 6.2 Auditoría Automática (Skill 9)
- [ ] Trait `AuditableUseCase` con `logAudit(...)` centralizado
- [ ] Todos los Use Cases nuevos usan el trait
- [ ] `client_metadata`: IP, User-Agent, endpoint, timestamp

### 6.3 Sanitización Entradas (Skill 10)
- [ ] `Sanitizer::string()`, `Sanitizer::html()`, `Sanitizer::json()`
- [ ] Aplicar en Controladores antes de pasar a DTOs

---

## 🧪 FASE 7: Tests + Verificación

### 7.1 Tests Unitarios (PHPUnit)
- [ ] `tests/Application/Clinical/CaptureClinicalHistoryUseCaseTest.php`
  - Happy path create + update
  - RBAC: specialist own vs other, admin, receptionist (denied)
  - Estado no IN_PROGRESS → DomainException
  - Fotos merge correctamente
- [ ] `tests/Application/Booking/AddServiceProductDuringAppointmentUseCaseTest.php`
  - Servicio + Producto
  - Stock validation
  - Precio override
- [ ] `tests/Application/Billing/GenerateInvoiceFromAppointmentUseCaseTest.php`
  - Idempotencia: segunda llamada retorna same invoice
  - Items: originales + extras + productos
  - Concurrencia simulada

### 7.2 Tests de Integración (API)
- [ ] `tests/Integration/ClinicalHistoryApiTest.php`
- [ ] `tests/Integration/InProgressModificationsApiTest.php`
- [ ] `tests/Integration/GenerateInvoiceApiTest.php`

### 7.3 Verificación Manual Mobile (Checklist)
- [ ] iPhone Safari (375px): modales full-screen, scroll suave, teclado no tapa inputs
- [ ] Android Chrome: `capture="environment"` abre cámara trasera
- [ ] iPad (768px): tabla responsive → cards → tabla
- [ ] Desktop: hover states, atajos teclado (Enter = submit)
- [ ] Offline-first: SW cachea assets, formularios guardan en IndexedDB si offline (Skill 8)

---

## 📋 FASE 8: Documentación + Deploy

### 8.1 Actualizar Documentos
- [ ] `docs/01_Analisis_Dominio.md`: agregar bounded context Clinical + Billing extensions
- [ ] `docs/02_Modulos_Del_Sistema.md`: nuevos use cases, entidades, tablas
- [ ] `docs/03_Contrato_API_Restful.md`: 6 nuevos endpoints con request/response examples

### 8.2 Migraciones Producción
- [ ] Script `database/migrations/run_all_migrations.php` (ordenado)
- [ ] Backup BD antes de ejecutar
- [ ] Rollback plan documentado

### 8.3 Changelog
- [ ] `CHANGELOG.md` entrada versión 2.x.0 con breaking changes noted

---

## 🏷️ ETIQUETAS DE ESTADO — Referencia Rápida

| Etiqueta | Significado |
|----------|-------------|
| `[ ]` | Pendiente — no iniciado |
| `[~]` | En progreso — iniciado, no terminado |
| `[x]` | Completado — verificado y funcionando |
| `[!]` | Bloqueado — requiere decisión/dependencia |
| `[?]` | Dudas — necesita investigación |

> **Uso:** Cambia `[ ]` → `[~]` al empezar → `[x]` al terminar y commitear.  
> Si se va la luz/internet: abre este archivo, busca el primer `[~]` o `[ ]`, continúa ahí.

---

## 📌 NOTAS TÉCNICAS CLAVE (No Olvidar)

1. **Timezone**: `new DateTimeImmutable('now', new DateTimeZone('America/Bogota'))` en TODAS las entidades (Skill 7)
2. **Concurrencia**: `SELECT ... FOR UPDATE NOWAIT` + `SET TRANSACTION ISOLATION LEVEL REPEATABLE READ` (Skill 2)
3. **Idempotencia Factura**: `UNIQUE KEY uq_invoice_appointment (appointment_id)` en tabla `invoice` + `INSERT ... ON DUPLICATE KEY UPDATE` o check previo (Skill 6)
4. **Fotos/Video**: Subida a `/api/v1/media/upload` → retorna `media_id` → guarda en `clinical_history.fotos_antes_despues` como JSON:
   ```json
   [
     {"media_id": 123, "tipo": "ANTES", "descripcion": "Antes de micropigmentación", "fecha": "2026-12-06T10:30:00-05:00"},
     {"media_id": 124, "tipo": "DESPUES", "descripcion": "Resultado inmediato", "fecha": "2026-12-06T12:15:00-05:00"}
   ]
   ```
5. **Mobile First**: CSS mobile → tablet → desktop. Touch targets 44px. `font-size: 16px` en inputs.
6. **Auditoría**: Cada mutación → `system_audit_log` con `pre_mutation_state` y `post_mutation_state` JSON válido (Skill 9)
7. **Sanitización**: Nunca confiar en `$_POST`/`json_decode` directo → casteo `(int)`, `(float)`, `filter_var`, `htmlspecialchars` (Skill 10)

---

## 🚀 PRÓXIMO PASO INMEDIATO

> **Iniciar FASE 3: Capa de Aplicación (Use Cases + DTOs)** — Crear 6 Use Cases con DTOs.

Archivos a crear:
- `src/Application/Clinical/CaptureClinicalHistoryUseCase.php` + DTO + Result
- `src/Application/Clinical/GetClinicalHistoryUseCase.php` + DTO
- `src/Application/Booking/Operation/AddServiceProductDuringAppointmentUseCase.php` + DTO + Result
- `src/Application/Booking/Operation/CompleteServiceExtraUseCase.php` + DTO
- `src/Application/Billing/GenerateInvoiceFromAppointmentUseCase.php` + DTO + Result
- `src/Application/Billing/GetInvoiceByAppointmentUseCase.php` + DTO

---

**Última actualización:** 2026-12-06  
**Responsable:** Ronald Mora + Claude Code  
**Versión plan:** 1.0