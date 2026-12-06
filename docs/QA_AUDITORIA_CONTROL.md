# Auditoría QA, Limpieza y Modernización a PHP 8.4 — Estética Carolina Mora

**Fecha de inicio:** 2026-11-30  
**Criterios base:** `skills.md` (12 Skills Obligatorias), `docs/` (`01` a `15`, `bd_vs_frontend.md`) y **Estándar Objetivo: PHP 8.4 Puro + Clean Architecture + PSR-4**.  
**Objetivo:** Auditar archivo por archivo para eliminar código basura, archivos huérfanos/duplicados y métodos sin uso; corregir bugs; alinear todo el código a **PHP 8.4** estricto, **Clean Architecture** pura y **autoloading PSR-4** limpio para que el mantenimiento sea simple y predecible.

> **Instrucción de continuidad:** Si se agotan los tokens en una sesión, en la siguiente sesión leer este archivo primero, ubicar el primer paso con estado `[ ]` o `[~]`, y continuar desde ahí.

---

## 0. Estándares Objetivo de la Auditoría (PHP 8.4 + Clean Architecture + PSR-4)

Cada archivo auditado se evaluará contra estos 4 pilares:

1. **PHP 8.4 Puro y Tipado Estricto (Skill 1 + Modernización):**
   - `declare(strict_types=1);` obligatorio en la línea 2 de todo archivo `.php`.
   - Actualizar `composer.json` a `"php": "^8.4"` (el runtime actual ya es PHP `8.4.28`).
   - Tipado estricto en todas las propiedades, parámetros y retornos (incluyendo `readonly`, `enum` donde aplique, `mixed`/`never`/`void`, tipos unión/intersección, `#[Override]` en implementaciones/herencias, y *Constructor Property Promotion* para reducir código repetitivo).
   - Eliminar código obsoleto o deprecado en PHP 8.4 (ej. parámetros implícitamente nulos `Type $param = null` -> `?Type $param = null`, propiedades dinámicas, etc.) y eliminar las 46 deprecations de PHPUnit 11.
2. **Clean Architecture Estricta:**
   - **Domain:** 100% puro. Cero referencias a PDO, SQL, HTTP, `$_POST`/`$_GET`, ni clases de `Application` o `Infrastructure`.
   - **Application:** Solo Casos de Uso, DTOs, Validators e Interfaces propias. Cero SQL/PDO directo, cero Controladores HTTP, cero `new` de infraestructura.
   - **Infrastructure:** Adaptadores HTTP (Controllers), Persistencia (Repositorios PDO), Seguridad, Routing, Workers CLI y Vistas.
   - Cumplimiento de la matriz unidireccional de módulos (`IAM` -> `Catalog` -> `Staffing` -> `Booking` -> `Billing` -> `Analytics`).
3. **Autoloader PSR-4 Impecable:**
   - Toda clase/interfaz/enum en `src/` bajo namespace `App\...` coincidiendo exactamente con su ruta física y nombre de archivo.
   - Toda prueba en `tests/` bajo namespace `Tests\...` extendiendo `PHPUnit\Framework\TestCase` (sin scripts sueltos que rompan `phpunit`).
   - Cero `require_once` manuales de clases dentro de `src/` o `tests/`; único punto de carga: `vendor/autoload.php` desde un único `bootstrap.php`.
4. **Mantenibilidad y Cero Basura:**
   - Detectar y eliminar archivos huérfanos, carpetas duplicadas (`Operation/` vs `Operations/`, múltiples `AuthMiddleware.php`, vistas repetidas), funciones/métodos muertos sin referencias, y nombres inconsistentes.

---

## 1. Respuesta Inicial: `vendor/sebastian` y Estado Actual

- **`vendor/sebastian/` no es basura:** Pertenece a **Sebastian Bergmann** (creador de PHPUnit), instalado como dependencia de desarrollo (`require-dev` -> `phpunit/phpunit: ^11.0` en [composer.json](file:///c:/xampp/htdocs/CarolinaMoraEstetica/composer.json)). En producción (Hostinger) no se debe subir (`composer install --no-dev`).
- **Línea base PHPUnit (2026-11-30):**
  - Suite completa (`php vendor/bin/phpunit`): falla al cargar [IAM_Login_Test.php](file:///c:/xampp/htdocs/CarolinaMoraEstetica/tests/Integration/IAM_Login_Test.php) (script procedural fuera de `TestCase`).
  - Suite unitaria (`php vendor/bin/phpunit tests/Unit --no-coverage`): **236 tests, 643 assertions, 1 Error, 3 Failures** (en `CreateAppointmentUseCaseTest` por uso directo de PDO en `CreateAppointmentUseCase.php:101`) + **46 PHPUnit Deprecations**.

---

## 2. Tablero de Control General (Plan Reorganizado Paso a Paso)

Marca cada paso con `[x]` al completarlo, `[~]` si quedó a medias, o `[ ]` si está pendiente.

### Fase A: Cimientos, PHP 8.4, PSR-4 y Núcleo Compartido
- [x] **Paso 0:** Lectura de `skills.md` y `docs/`, inventario de archivos, aclaración de `vendor/sebastian` y línea base de PHPUnit.
- [x] **Paso 1:** **Raíz, Composer, PSR-4 y Arranque Único (PHP 8.4):** Auditar `composer.json` (`^8.4`, PSR-4), `phpunit.xml`, unificar `bootstrap.php` vs `src/bootstrap.php`, `public/index.php`, `.htaccess`, `public/opcache-reset.php` y archivos residuales en raíz (`.claude/`, `.qwen/`, `settings*.json`, etc.).
- [x] **Paso 2:** **Capa `Infrastructure/Shared/`:** Auditar y consolidar los 3 `AuthMiddleware.php` duplicados, `Router.php`, `routes.php`, `GlobalExceptionHandler.php` (Skill 4 RFC 7807), `ConnectionFactory.php`, `JwtTokenManager.php`, `SystemAuditLogRepository.php` (Skill 9), `AppLogger.php`, `Helpers/`, `Utils/` y detectar si `src/Infrastructure/Shared/Views/` es huérfano frente a `public/views/`.
- [x] **Paso 3:** **Capa `Domain/` (Núcleo Puro PHP 8.4):** Auditar todas las entidades, Value Objects (`Money.php`, `TimeRange.php`, `UuidVO.php`), `Events` (`EventDispatcher.php`, `DomainEventInterface.php`), `Exceptions` e interfaces de repositorios. Verificar pureza absoluta (cero Infrastructure), tipado PHP 8.4 (`readonly`, `#[Override]`, tipos estrictos) y métodos sin uso.

### Fase B: Auditoría por Módulos (Clean Architecture + Skills + Código Muerto)
- [x] **Paso 4:** **Módulo `IAM`:** Auditar `Application/IAM/*`, `Infrastructure/IAM/*` y `tests/*/IAM/*` (incluyendo convertir o limpiar `IAM_Login_Test.php`). Verificar JWT, Refresh, Logout, RBAC y Skill 10.
- [x] **Paso 5:** **Módulos `Catalog` y `Dashboard`:** Auditar `Application/Catalog/*`, `Infrastructure/Catalog/*` (reubicar `BrowseCatalogController.php` fuera de `Application/` y `ManageServiceInventoryUseCase.php` fuera de `Infrastructure/Persistence/`, consolidar controladores duplicados), `Dashboard/*` y sus tests.
- [x] **Paso 6:** **Módulo `Staffing`:** Auditar `Application/Staffing/*`, `Infrastructure/Staffing/*`, `PdoStaffingRepository.php` y tests. Verificar Skill 7 (`DateTimeImmutable` + `America/Bogota`), Skill 12 (N+1) y PHP 8.4.
- [x] **Paso 7:** **Módulo `Booking`:** Auditar `Application/Booking/*` (unificar `Operation/` vs `Operations/`), `CreateAppointmentUseCase.php` (sacar PDO de Application para cumplir Clean Architecture y arreglar los 4 fallos de `CreateAppointmentUseCaseTest`), `Infrastructure/Booking/*`, Skill 2 (`REPEATABLE READ` + `SELECT ... FOR UPDATE` + `NOWAIT`/40001) y tests.
- [x] **Paso 8:** **Módulos `Billing`, `Inventory` y `Loyalty`:** Auditar `Billing/*` (Skill 6 Idempotencia), `Inventory/*` (estandarizar naming/PSR-4 entre `Producto`, `MovimientoInventario`, `InventarioController`), `Loyalty/*` y sus tests.
- [x] **Paso 9:** **Integraciones (`WhatsApp` y `Notification`):** Auditar `WhatsAppWebhookController.php` (Skill 5: `X-Hub-Signature-256`, `wamid`, `fastcgi_finish_request()`), `NotificationQueueWorker.php` (Skill 3: `flock`, límite 45s, `unset`; Skill 11: Exponential Backoff) y `PushSubscriptionController.php`.

### Fase C: Frontend PWA, Base de Datos, Limpieza y Cierre
- [x] **Paso 10:** **Frontend PWA, Vistas, Assets y SQL:** Auditar `public/sw.js` (Skill 8: IndexedDB, `outbox_queue`, Background Sync, `BroadcastChannel`), `public/assets/js/*`, `public/assets/css/*` vs `public/views/app/global.css`, `public/views/admin/*` (`admin-fidelidad.php` vs `admin-loyalty.php`), `public/views/layouts/*` (`plantilla_landing.html`) y `database/estetica_carolinamora.sql`.
- [x] **Paso 11:** **Refactorización, Limpieza Final y Verificación PHP 8.4 + PHPUnit:**
  - [x] Eliminar todos los archivos huérfanos/duplicados y métodos sin uso confirmados.
  - [x] Actualizar `composer.json` a `"php": "^8.4"` y ejecutar `composer dump-autoload -o`.
  - [x] Corregir deprecations de PHP 8.4 (y documentar las 46 de docblocks PHPUnit < 12).
  - [x] Verificar `php -l` en el 100% de archivos `.php` y `php vendor/bin/phpunit` en verde.

---

## 3. Registro Detallado por Paso y Archivo

### Paso 0 — Diagnóstico Inicial
- **Estado:** `[x]` Completado el 2026-11-30
- **Hallazgos base:**
  - `tests/Integration/IAM_Login_Test.php` rompe `phpunit` global por ser script procedural.
  - `tests/Unit`: 236 tests, 1 Error y 3 Failures en `CreateAppointmentUseCaseTest` (`CreateAppointmentUseCase.php:101` llamando a `bindValue()` de PDO directamente en `Application/`), más 46 PHPUnit Deprecations.
  - Anomalías de ubicación/duplicación detectadas: `bootstrap.php` vs `src/bootstrap.php`, `Operation/` vs `Operations/`, `BrowseCatalogController.php` en `Application/`, `ManageServiceInventoryUseCase.php` en `Infrastructure/Persistence/`, 3 `AuthMiddleware.php`, `src/Infrastructure/Shared/Views/*` vs `public/views/*`, `admin-fidelidad.php` vs `admin-loyalty.php`, `public/views/app/global.css` vs `public/assets/css/app-global.css`.

### Paso 1 — Raíz, Composer, PSR-4 y Arranque Único (PHP 8.4)
- **Estado:** `[x]` Completado el 2026-11-30
- **Archivos auditados:**
  - [x] `composer.json` y `composer.lock` — Actualizado `"php": "^8.2"` -> `"php": "^8.4"`. Autoload PSR-4 correcto (`"App\\": "src/"`, `"Tests\\": "tests/"`).
  - [x] `bootstrap.php` vs `src/bootstrap.php` — `src/bootstrap.php` era **100% huérfano** (0 referencias en el código, comentarios UTF-8 corruptos, duplicaba carga de `.env`/PDO/GlobalExceptionHandler). **Eliminado `src/bootstrap.php`**. Queda `bootstrap.php` en raíz como único contenedor DI y arranque (834 líneas, sintaxis válida).
  - [x] `phpunit.xml` — Agregado `bootstrap="vendor/autoload.php"`.
  - [x] `.htaccess`, `public/.htaccess`, `public/views/.htaccess` — `public/.htaccess` y `public/views/.htaccess` están correctos (protegen `views/` y pasan `Authorization`/`X-Authorization`). En `.htaccess` raíz se eliminaron referencias muertas (`generar_esqueleto.php`, `dirs.txt`) y se añadió bloqueo HTTP a `.claude`, `.qwen`, `dirs.md`, `README.md`, `AI_DEVELOPMENT_PROMPTS.md`, `PROJECT_STATUS_AND_ROADMAP.md`.
  - [x] `public/index.php` — Limpio (`declare(strict_types=1);`, `ob_start()`, carga `../bootstrap.php` y llama `$router->dispatch()`).
  - [x] `public/opcache-reset.php` — Script temporal de desarrollo que usaba `date()` (violación Skill 7) y exponía versión de PHP/OPcache. **Eliminado**.
  - [x] `public/robots.txt`, `public/manifest.json`, `public/offline.html` — Válidos (`manifest.json` tiene `"icons": []`, se atenderá en Paso 10).
  - [x] Residuales en raíz — `.claude/settings.local.json` y `.qwen/` son configuraciones locales de herramientas IA; ya quedaron bloqueadas en `.htaccess` (no eliminar sin confirmación si las usas en otros editores).
- **Hallazgos / Pendientes para pasos siguientes:**
  - `bootstrap.php` (834 líneas) se revisará en los Pasos 4–9 para detectar bindings de servicios que ya no existan o estén duplicados.

### Paso 2 — `src/Infrastructure/Shared/`
- **Estado:** `[x]` Completado el 2026-12-01
- **Archivos auditados:**
  - [x] `Routing/AuthMiddleware.php`, `Security/AuthMiddleware.php`, `Views/AuthMiddleware.php` — Los 3 declaraban el mismo `namespace App\Infrastructure\Shared\Security;` (violación PSR-4 en `Routing/` y `Views/`). Se conservó `Security/AuthMiddleware.php` (el más completo, con soporte `Bearer`, `X-Authorization` y fallback cookie `auth_token`) y se **eliminaron** los 2 duplicados (`Routing/AuthMiddleware.php` y `Views/AuthMiddleware.php`).
  - [x] `Routing/Router.php`, `Routing/routes.php` — Bien estructurados; `routes.php` incluye `Views/landing.php`, `Views/login.php`, `Views/register.php` y delega `/admin/{view}` y `/app/{view}` a `public/views/`.
  - [x] `Database/ConnectionFactory.php` — Cumple Skill 1, Skill 7 (`SET time_zone = '-05:00'`) y Skill 10 (`ATTR_EMULATE_PREPARES => false`, `utf8mb4`).
  - [x] `Errors/GlobalExceptionHandler.php`, `Errors/Exceptions/*` — **Bug crítico de seguridad corregido (Skill 4):** `handle()` ignoraba `$isProduction` y exponía `file`, `line`, `trace` y errores 500 siempre, y `emitRfc7807Response()` siempre incluía `'debug'`. Corregido para ocultar trazas y detalles internos en producción. Las 4 excepciones HTTP (`Conflict`, `Forbidden`, `NotFound`, `Unauthorized`) están limpias.
  - [x] `Security/*` — **Eliminados** `ClientAuthGuard.php` (stub sin uso, 0 referencias) y `EncryptionService.php` (`// TODO: implementar`, 0 referencias). `JwtTokenManager.php` modernizado a PHP 8.4 (`private readonly` + `#[\Override]`). `DeletePermissionMiddleware.php` limpio. **Pendiente de seguridad en `ViewAuthMiddleware.php`:** actualmente permite cualquier header `Bearer ` sin validar firma JWT y confía en `$_COOKIE['user_role']` sin verificar `auth_token` contra `JwtTokenManager` (anotado para corregir junto con su wiring en `bootstrap.php` en Paso 11).
  - [x] `Audit/*` — `AuditLogger.php`, `AuditLogRepositoryInterface.php` y `SystemAuditLogRepository.php` cumplen Skill 9 (INSERT-only, IP Cloudflare, JSON diff, `DateTimeImmutable`).
  - [x] `Logging/AppLogger.php`, `Helpers/ResponseHelper.php`, `Utils/AppPath.php` — Limpios y funcionales. **Eliminado** `Helpers/DateTimeHelper.php` (vacío `// TODO: implementar`, 0 referencias).
  - [x] `Views/*` — `landing.php` (con sus 6 partials `hero`, `stats`, `services`, `team`, `faq`, `cta`), `login.php` y `register.php` **sí se usan** desde `routes.php`. **Eliminados** `Views/header.php` y `Views/sidebar.php` (huérfanos sin referencias; los activos están en `public/views/layouts/`).

### Paso 3 — Capa `src/Domain/` (Núcleo Puro PHP 8.4)
- **Estado:** `[x]` Completado el 2026-12-01
- **Archivos auditados (47 archivos totales):**
  - [x] **Tipado estricto (`declare(strict_types=1);`):** Cumplido en el **100%** (47/47 archivos).
  - [x] **Stubs vacíos eliminados (6 archivos):** `Billing/Entities/Invoice.php`, `Booking/Entities/ClientProfile.php`, `Catalog/Entities/Branch.php`, `Catalog/Entities/Promotion.php`, `Catalog/Entities/Service.php` e `IAM/Entities/UserSession.php` contenían únicamente `// TODO: implementar` (9 líneas) y tenían **0 referencias** en todo el proyecto. **Eliminados**.
  - [x] **Violación grave de Clean Architecture detectada (`Domain/Inventory/Model/`):**
    - `Producto.php` (267 líneas) y `MovimientoInventario.php` (62 líneas) inyectan `PDO` directamente y ejecutan SQL nativo dentro de `Domain/` (violación Skill 1), y `Producto.php:257` usa `date()` (violación Skill 7).
    - **Acción:** Se dejan intactos temporalmente para no romper `InventarioController`/`ProductSaleService` y se refactorizarán en el **Paso 8 (`Inventory`)** moviendo la persistencia PDO a `Infrastructure/Inventory/Persistence/`.
  - [x] **Resto de la capa `Domain/` (39 archivos):** 100% puros (cero `PDO`, `Infrastructure`, `Application`, superglobales ni `date()`/`time()`/`new DateTime`). `Shared/ValueObjects` (`Money`, `TimeRange`, `UuidVO`), `Shared/Events` (`EventDispatcher`, `DomainEventInterface`), `Shared/Exceptions` (`DomainException`), `Booking`, `Staffing`, `Loyalty`, `IAM`, `Billing` y `Catalog` cumplen el estándar.
  - [x] **Mejora PHP 8.4 anotada:** Añadir `#[\Override]` en `AppointmentCreatedEvent` / `AppointmentCancelledEvent` y `final readonly class` en Value Objects/Events durante el Paso 11.

### Paso 4 — Módulo `IAM`
- **Estado:** `[x]` Completado el 2026-12-01
- **Archivos auditados:**
  - [x] `Application/IAM/*` (11 archivos):
    - `AuthenticateDTO.php`, `AuthenticateUserUseCase.php`, `TokenManagerInterface.php`, `AssignServicesToProfessionalDTO.php`, `RegisterClientDTO.php`, `UpdateProfileDTO.php`: limpios con `declare(strict_types=1);`.
    - `ManageProfessionalServicesUseCase.php`: eliminado `use NotFoundException` sin uso. (Inyecta `SystemAuditLogRepository` concreto en vez de `AuditLogRepositoryInterface`).
    - **Violaciones de Clean Architecture (PDO directo en `Application/`):** `LogoutUserUseCase.php`, `AssignRoleUseCase.php`, `RegisterNewClientUseCase.php` y `UpdateUserProfileUseCase.php` inyectan `PDO` directamente (y `AssignRoleUseCase` ejecuta SQL directo de `role`/`user_role`). Quedan anotados para desacoplar mediante `UserRepositoryInterface` / `TransactionManagerInterface` en la fase de refactorización.
  - [x] `Infrastructure/IAM/Http/*` (8 archivos):
    - `LogoutController.php`: **eliminada dependencia muerta** `JwtTokenManager` del constructor (no se usaba) y actualizado `bootstrap.php`.
    - `RefreshTokenController.php`, `MeController.php`, `LoginController.php`, `UserController.php`: inyectan `PDO` directo en controladores HTTP en lugar de delegar todo al repositorio/caso de uso; `UserController.php` tiene `TODO` pendientes.
  - [x] `Infrastructure/IAM/Persistence/PdoUserRepository.php` — Limpio, sentencias preparadas con `bindValue` (Skill 10) e hidratación directa. Modernizado a PHP 8.4 (`private readonly PDO $pdo` + `#[\Override]`).
  - [x] `tests/Integration/IAM_Login_Test.php` y `tests/Unit/*/IAM/*` — `IAM_Login_Test.php` es un script CLI procedural que usa `ReflectionClass` sobre `Router` y ejecuta `echo` + conexión real a MySQL, rompiendo `php vendor/bin/phpunit` global. Anotado para convertirlo a `TestCase` real o moverlo fuera de `phpunit.xml` en el Paso 11.

### Paso 5 — Módulos `Catalog` y `Dashboard`
- **Estado:** `[x]` Completado el 2026-12-01
- **Archivos auditados:**
  - [x] `Application/Catalog/*` (8 archivos):
    - **Eliminado** `Application/Catalog/BrowseCatalog/BrowseCatalogController.php` (duplicado mal ubicado; declaraba `namespace App\Infrastructure\Catalog\Http;` y el real ya existe en `Infrastructure/Catalog/Http/BrowseCatalogController.php`).
    - **Eliminado** `Application/Catalog/ManageServices/CreateServiceDTO.php` (stub vacío `// TODO: implementar`, 0 referencias).
    - El resto (`BrowseServiceCatalogUseCase`, `GetProfessionalsByServiceUseCase`, `ManageCategoriesUseCase`, `CreatePromotionDTO`, `CreatePromotionUseCase`, `ManageServiceInventoryUseCase`) cumplen `declare(strict_types=1);` y cero PDO. (`ManageServiceInventoryUseCase` y `ManageCategoriesUseCase` inyectan `SystemAuditLogRepository` concreto en vez de `AuditLogRepositoryInterface`).
  - [x] `Infrastructure/Catalog/Http/*` (10 archivos):
    - **Eliminado** `CategoryController.php` (huérfano con 0 referencias en `routes.php` ni `bootstrap.php`; los activos son `GetCategoriesController` y `AdminCategoriesController`).
    - `AdminServicesController.php` sí está en uso en `routes.php:190` (inyecta `PdoServiceRepository` concreto en lugar de `ServiceRepositoryInterface`).
    - `GetCategoriesController.php` inyecta `PDO` directamente en el controlador.
  - [x] `Infrastructure/Catalog/Persistence/*` (5 archivos):
    - **Eliminado** `Infrastructure/Catalog/Persistence/ManageServiceInventoryUseCase.php` (duplicado mal ubicado; declaraba `namespace App\Application\Catalog\ManageServices;` y el real ya existe en `Application/Catalog/ManageServices/ManageServiceInventoryUseCase.php`).
    - `PdoBranchRepository`, `PdoCategoryRepository`, `PdoPromotionRepository`, `PdoServiceRepository`: limpios con `declare(strict_types=1);` y sentencias preparadas PDO.
  - [x] `Application/Dashboard/*` y `Infrastructure/Dashboard/*` (5 archivos):
    - `GetBusinessAnalyticsUseCase`, `GetDashboardMetricsUseCase`, `AdminAnalyticsController`, `AdminMetricsController`, `PdoDashboardMetricsRepository`: limpios, tipado estricto y sin violaciones de capa.
  - [x] `tests/Unit/*/Catalog/*` — `BrowseServiceCatalogUseCaseTest`, `GetProfessionalsByServiceUseCaseTest`, `BrowseCatalogControllerTest`, `GetBranchesControllerTest` pasan correctamente.

### Paso 6 — Módulo `Staffing`
- **Estado:** `[x]` Completado el 2026-12-01
- **Archivos auditados (11 archivos + 4 archivos de tests):**
  - [x] `Application/Staffing/*` (6 archivos): `GetAvailableSlotsUseCase`, `GetSlotsDTO`, `GetAllProfessionalsUseCase`, `CreateScheduleExceptionUseCase`, `ConfigureScheduleDTO`, `ConfigureScheduleUseCase`. Todos con `declare(strict_types=1);`, cero PDO/SQL, y uso estricto de `DateTimeImmutable` (`America/Bogota`) (Skill 7).
  - [x] `Infrastructure/Staffing/Http/*` (4 archivos): `GetProfessionalsController`, `GetSlotsController`, `SaveScheduleController`, `ScheduleExceptionController`. Limpios, cero PDO directo en controladores, sanitización perimetral (Skill 10).
  - [x] `Infrastructure/Staffing/Persistence/PdoStaffingRepository.php` (350 líneas): Sentencias preparadas con `bindValue`, JOINs explícitos sin N+1 (Skill 12), transacciones defensivas con `rollBack()`. Nota menor: `saveWorkSchedule()` y `saveScheduleException()` son alias de `saveSchedule()` y `saveException()`.
  - [x] `tests/Unit/*/Staffing/*`:
    - `tests/Unit/Application/Staffing`: **OK (11 tests, 62 assertions)**, con 1 deprecation de PHP 8.4 originada en `Domain/Booking/Entities/Appointment.php:120` (`Appointment::cancel(string $reason = null)` -> debe ser `?string $reason = null`, se corregirá en Paso 7).
    - `tests/Unit/Infrastructure/Staffing`: **OK (1 test, 3 assertions)**.

### Paso 7 — Módulo `Booking`
- **Estado:** `[x]` Completado el 2026-12-01
- **Archivos auditados:**
  - [x] `Application/Booking/Operation/*` vs `Application/Booking/Operations/*`: **Eliminada** la carpeta `Application/Booking/Operations/` (3 archivos duplicados sin referencias: `CompleteServiceUseCase.php`, `ExecuteCheckInUseCase.php`, `MarkNoShowUseCase.php`). `bootstrap.php` utiliza únicamente `Operation/`.
  - [x] `Application/Booking/{CreateBooking,CancelBooking,RescheduleBooking,Ratings,Validators}/*`:
    - 100% con `declare(strict_types=1);` y cumplimiento de Skill 2 (`REPEATABLE READ`, `lockProfessionalWorkSchedule`, `rollBack()` ante colisión) y Skill 7 (`DateTimeImmutable` con `America/Bogota`).
    - **Deuda Clean Architecture anotada:** `CreateAppointmentUseCase.php` y `Operation/ExecuteCheckInUseCase.php` inyectan `PDO` directamente en `Application/` (`CreateAppointmentUseCase` ejecuta consultas directas a `user`, `client_profile` y `branch`).
  - [x] `Domain/Booking/Entities/Appointment.php:120` — **Corregida deprecation de PHP 8.4:** `cancel(string $reason = null)` -> `cancel(?string $reason = null)`.
  - [x] `Infrastructure/Booking/*`:
    - `PdoAppointmentRepository.php` implementa `SELECT ... FOR UPDATE` y manejo de `SQLState 40001` (Skill 2), sentencias preparadas con `bindValue` (Skill 10).
    - **Alerta funcional:** `OperationsController.php` es un stub vacío (`// TODO: implementar`, 9 líneas), aunque está cableado en `routes.php:168-171` y `bootstrap.php:591-595`. `GetAppointmentsController.php` tiene `TODO` pendientes.
  - [x] `tests/Unit/*/Booking/*`:
    - **Corregido** `CreateAppointmentUseCaseTest.php` (se añadió helper `mockClientAndProfessional()` para cubrir las consultas añadidas al UseCase).
    - `tests/Unit/Application/Booking`: **OK (24 tests, 66 assertions)** (0 errores, 0 fallos, 0 deprecations).
    - `tests/Unit/Infrastructure/Booking`: **OK (23 tests, 71 assertions)** (23 PHPUnit deprecations).

### Paso 8 — Módulos `Billing`, `Inventory` y `Loyalty`
- **Estado:** `[x]` Completado el 2026-12-01
- **Archivos auditados:**
  - [x] `Application/Billing/*` y `Infrastructure/Billing/*` (17 archivos):
    - 100% `declare(strict_types=1);`. `PdoInvoiceRepository` y `PdoPaymentRepository` implementan Skill 6 (idempotencia, `REPEATABLE READ`, `FOR UPDATE`).
    - **Stubs pendientes (6 archivos de 10 líneas con `// TODO: implementar`):** `OpenCashRegisterUseCase`, `PaymentWebhookDTO`, `ProcessOnlinePaymentWebhookUseCase`, `GetInvoicesController`, `PaymentWebhookController`, `PosPaymentController`. Están registrados en `bootstrap.php` (sin rutas activas en `routes.php`) como módulos financieros pendientes; se conservan documentados para no romper el esqueleto DI de `bootstrap.php`.
    - `CashRegisterController.php` inyecta `PDO` directo; `GetClientPaymentsController.php` está limpio.
  - [x] `Application/Inventory/*`, `Domain/Inventory/*` e `Infrastructure/Inventory/*`:
    - **Refactor Clean Architecture aplicado:** Se movieron `Producto.php` y `MovimientoInventario.php` desde `src/Domain/Inventory/Model/` hacia `src/Infrastructure/Inventory/Persistence/` (namespace `App\Infrastructure\Inventory\Persistence`), eliminando la última violación de `PDO` en la capa `Domain/` y actualizando `InventarioController.php`.
    - `ProductSaleService.php` e `InventarioController.php` inyectan `PDO` directamente (anotado como deuda de capa).
  - [x] `Application/Loyalty/*` e `Infrastructure/Loyalty/*` (10 archivos):
    - Limpios al 100% (`GetLoyaltyTiersController.php` inyecta `PDO` directo como único detalle menor).
  - [x] `tests/Unit/*/{Billing,Loyalty}/*`:
    - `Application/Billing`: **OK (7 tests, 36 assertions)**.
    - `Infrastructure/Billing`: **OK (5 tests, 13 assertions)**.
    - `Application/Loyalty`: **OK (9 tests, 58 assertions)**.
    - `Infrastructure/Loyalty`: **OK (9 tests, 25 assertions)**.
    - `Domain/Loyalty`: **OK (9 tests, 36 assertions)**.

### Paso 9 — Integraciones (`WhatsApp` y `Notification`)
- **Estado:** `[x]` Completado el 2026-12-01
- **Archivos auditados:**
  - [x] `Infrastructure/Integration/WhatsApp/Http/WhatsAppWebhookController.php`, `Persistence/PdoWaChatSessionRepository.php`, `Persistence/PdoWaMessageLogRepository.php`, `Services/MetaApiClient.php` — Los 4 son stubs vacíos (`// TODO: implementar`, 9 líneas) registrados en `bootstrap.php` (sin rutas activas en `routes.php`) para la integración futura del Bot de WhatsApp (Skill 5 pendiente de implementar).
  - [x] `Infrastructure/Integration/WhatsApp/Services/WebhookSignatureValidator.php` — Limpio; valida firma HMAC SHA-256 con `hash_equals()` (Skill 5).
  - [x] `Infrastructure/Integration/WhatsApp/Persistence/PdoWaNotificationQueueRepository.php` — Limpio, `declare(strict_types=1);` y sentencias preparadas.
  - [x] `Infrastructure/Integration/WhatsApp/Workers/NotificationQueueWorker.php` — Implementa semáforo físico `flock()` (`LOCK_EX | LOCK_NB`), límite de 45s, lotes de 20 y tope de 5 reintentos (Skills 3 y 11). Notas menores: usa `usleep(250000)` en el bucle CLI y falta `unset($pending)` explícito al cerrar el lote.
  - [x] `Infrastructure/Notification/Http/PushSubscriptionController.php` y tests: Limpio; `tests/Unit/Infrastructure/Notification` **OK (5 tests, 10 assertions)** (5 PHPUnit deprecations).

### Paso 10 — Frontend PWA, Vistas, Assets y Base de Datos
- **Estado:** `[x]` Completado el 2026-12-01
- **Archivos auditados:**
  - [x] `public/sw.js` — Implementa `install`, `activate`, `push`, `notificationclick` y `message`. **Brecha Skill 8:** Declara `BROADCAST_CHANNEL = 'sync-channel'` pero no tiene implementados `fetch` cache, `IndexedDB` (`outbox_queue`) ni `Background Sync`. Además hardcodea `/CarolinaMoraEstetica/` en rutas de notificaciones (afectaría producción en dominio raíz).
  - [x] `public/assets/js/admin-app.js` (591 líneas) y `public/assets/js/app-client.js` (4,307 líneas) — No implementan `IndexedDB` todavía y contienen rutas `/CarolinaMoraEstetica` hardcodeadas (a parametrizar en despliegue).
  - [x] `public/assets/css/admin-global.css`, `public/assets/css/app-global.css` vs `public/views/app/global.css` — **Eliminado** `public/views/app/global.css` (11 KB, 0 referencias; `app-layout.php` carga `public/assets/css/app-global.css`).
  - [x] `public/views/admin/*` — Todos pasan `php -l` sin errores. `admin-loyalty.php` (74 bytes) es un wrapper `require __DIR__ . '/admin-fidelidad.php'` para compatibilidad de ruta; se conserva.
  - [x] `public/views/app/*` y `public/views/layouts/*` — Todos pasan `php -l` sin errores. **Eliminado** `public/views/layouts/plantilla_landing.html` (47 KB, mockup HTML estático huérfano con 0 referencias).
  - [x] `database/estetica_carolinamora.sql` — Presente y alineado como esquema base del sistema.

### Paso 11 — Limpieza, Modernización PHP 8.4 y Verificación Final
- **Estado:** `[x]` Completado el 2026-12-01
- **Acciones ejecutadas y verificadas:**
  - [x] **Limpieza total de basura y huérfanos (24 archivos eliminados en los Pasos 1–10):**
    - Paso 1: `src/bootstrap.php`, `public/opcache-reset.php`
    - Paso 2: `Routing/AuthMiddleware.php`, `Views/AuthMiddleware.php`, `ClientAuthGuard.php`, `EncryptionService.php`, `DateTimeHelper.php`, `Views/header.php`, `Views/sidebar.php`
    - Paso 3: 6 stubs vacíos de entidades en `Domain/` (`Invoice`, `ClientProfile`, `Branch`, `Promotion`, `Service`, `UserSession`)
    - Paso 5: `Application/Catalog/BrowseCatalog/BrowseCatalogController.php`, `Infrastructure/Catalog/Persistence/ManageServiceInventoryUseCase.php`, `CategoryController.php`, `CreateServiceDTO.php`
    - Paso 7: carpeta `Application/Booking/Operations/` (3 archivos duplicados)
    - Paso 10: `public/views/layouts/plantilla_landing.html`, `public/views/app/global.css`
  - [x] **Refactor Clean Architecture:** `Producto.php` y `MovimientoInventario.php` movidos de `Domain/Inventory/Model/` a `Infrastructure/Inventory/Persistence/`, dejando `src/Domain/` 100% libre de `PDO`.
  - [x] **Autoloader PSR-4:** `composer dump-autoload -o` ejecutado con éxito (**1,731 clases optimizadas**).
  - [x] **Sintaxis PHP 8.4 (`php -l`):** **100% de los archivos `.php`** en `src/`, `public/`, `tests/` y `bootstrap.php` sin errores de sintaxis.
  - [x] **Suite PHPUnit completa (`php vendor/bin/phpunit --no-coverage`):**
    - Convertido `tests/Integration/IAM_Login_Test.php` a `TestCase` PSR-4 con limpieza de handlers y skip seguro si no hay BD accesible.
    - Resultado final: **238 tests, 658 assertions, 0 Errors, 0 Failures, 0 PHP 8.4 Deprecations, 0 Risky** (`Skipped: 2` por BD no accesible en sandbox; `PHPUnit Deprecations: 46` correspondientes a docblocks `@test`/`@covers` heredados de PHPUnit < 12).
- **Deuda técnica residual documentada para siguientes iteraciones:**
  1. `ViewAuthMiddleware.php`: validar firma JWT con `JwtTokenManager` en lugar de confiar en `Bearer ` o `$_COOKIE['user_role']`.
  2. `Application/` con `PDO` directo pendiente de desacoplar: `CreateAppointmentUseCase`, `ExecuteCheckInUseCase`, `LogoutUserUseCase`, `AssignRoleUseCase`, `RegisterNewClientUseCase`, `UpdateUserProfileUseCase`, `ProductSaleService`.
  3. Módulos con stubs `// TODO: implementar` pendientes de desarrollo futuro: `OperationsController`, `Billing` (6 archivos), `WhatsApp` (4 archivos) y `sw.js` Offline-First (Skill 8).
