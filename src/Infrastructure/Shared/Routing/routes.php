<?php
declare(strict_types=1);

use App\Infrastructure\Shared\Routing\Router;
use App\Infrastructure\IAM\Http\LoginController;
use App\Infrastructure\IAM\Http\RegisterController;
use App\Infrastructure\IAM\Http\MeController;
use App\Infrastructure\IAM\Http\UpdateProfileController;
use App\Infrastructure\IAM\Http\LogoutController;
use App\Infrastructure\IAM\Http\RefreshTokenController;
use App\Infrastructure\Booking\Http\GetClientAppointmentsController;
use App\Infrastructure\Booking\Http\AppointmentStatusController;
use App\Infrastructure\IAM\Http\UserController;
use App\Infrastructure\Loyalty\Http\GetLoyaltyTiersController;
use App\Infrastructure\IAM\Http\ProfessionalServiceController;
use App\Infrastructure\Shared\Security\AuthMiddleware;
use App\Infrastructure\Shared\Security\DeletePermissionMiddleware;
use App\Infrastructure\Shared\Security\ViewAuthMiddleware;
use App\Infrastructure\Booking\Http\GetAppointmentsController;
use App\Infrastructure\Booking\Http\CancelAppointmentController;
use App\Infrastructure\Booking\Http\RescheduleAppointmentController;
use App\Infrastructure\Booking\Http\CreateAppointmentController;
use App\Infrastructure\Booking\Http\OperationsController;
use App\Infrastructure\Booking\Http\RatingController;
use App\Infrastructure\Booking\Http\AddServiceDuringAppointmentController;
use App\Infrastructure\Booking\Http\AddProductDuringAppointmentController;
use App\Infrastructure\Booking\Http\CompleteServiceExtraController;
use App\Infrastructure\Dashboard\Http\AdminMetricsController;
use App\Infrastructure\Dashboard\Http\AdminAnalyticsController;
use App\Infrastructure\Dashboard\Http\GenerateReportController;
use App\Infrastructure\Catalog\Http\BrowseCatalogController;
use App\Infrastructure\Catalog\Http\AdminServicesController;
use App\Infrastructure\Catalog\Http\CreateServiceController;
use App\Infrastructure\Catalog\Http\UpdateServiceController;
use App\Infrastructure\Catalog\Http\GetCategoriesController;
use App\Infrastructure\Catalog\Http\AdminCategoriesController;
use App\Infrastructure\Catalog\Http\GetBranchesController;
use App\Infrastructure\Catalog\Http\GetProfessionalsByServiceController;
use App\Infrastructure\Staffing\Http\GetProfessionalsController;
use App\Infrastructure\Notification\Http\PushSubscriptionController;
use App\Infrastructure\Staffing\Http\GetSlotsController;
use App\Infrastructure\Staffing\Http\SaveScheduleController;
use App\Infrastructure\Staffing\Http\ScheduleExceptionController;
use App\Infrastructure\Inventory\Http\InventarioController;
use App\Infrastructure\Inventory\Http\AdminInventoryCatalogsController;
use App\Infrastructure\Billing\Http\GetClientPaymentsController;
use App\Infrastructure\Billing\Http\GenerateInvoiceController;
use App\Infrastructure\Billing\Http\GetInvoiceByAppointmentController;
use App\Infrastructure\Billing\Http\GetInvoicesController;
use App\Infrastructure\Booking\Http\AppointmentConsultationController;
use App\Infrastructure\Loyalty\Http\GetLoyaltyStatusController;
use App\Infrastructure\Loyalty\Http\AdminLoyaltyController;
use App\Infrastructure\Media\Http\AdminMediaController;
use App\Infrastructure\Catalog\Http\PublicProductsController;
use App\Infrastructure\Clinical\Http\CaptureClinicalHistoryController;
use App\Infrastructure\Clinical\Http\GetClinicalHistoryController;
use App\Infrastructure\Clinical\Http\PatientClinicalController;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;

/** @var Router $router */

// --- RUTAS DE NAVEGACIÃN (VISTAS) ---

// Ruta raíz: Sirve la landing page
$router->get('/', function() {
    include __DIR__ . '/../Views/landing.php';
});

// Ruta de Login: Sirve el formulario de acceso
$router->get('/login', function() {
    include __DIR__ . '/../Views/login.php';
});

// Ruta de Registro: Sirve el formulario de creación de cuenta
$router->get('/register', function() {
    include __DIR__ . '/../Views/register.php';
});

// --- RUTAS DE ADMINISTRACIÃN (VISTAS) ---
$router->group('/admin', function(Router $r) {
    $r->get('/{view}', function($params) {
        $view = $params['view'] ?? 'dashboard';
        $basePath = realpath(__DIR__ . "/../../../../public/views/admin");
        $filePath = $basePath . DIRECTORY_SEPARATOR . "admin-{$view}.php";

        if (!$basePath || !file_exists($filePath)) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 404,
                type: 'https://carolinamoraestetica.com/errors/view-not-found',
                title: 'Vista de Administración no encontrada',
                detail: "No se encuentra el archivo físico para la vista 'admin-{$view}'. Asegúrate de que exista en public/views/admin/",
                instance: $_SERVER['REQUEST_URI']
            );
        }

        // Limpiamos cualquier salida previa accidental para no romper strict_types en la vista
        if (ob_get_level() > 0) ob_clean();

        include $filePath;
    });
}, [ViewAuthMiddleware::class]);

// --- RUTAS DE CLIENTES (VISTAS PWA) ---
$router->group('/app', function(Router $r) {
    $r->get('/{view}', function($params) {
        $view = $params['view'] ?? 'dashboard';
        $basePath = realpath(__DIR__ . "/../../../../public/views/app");
        $filePath = $basePath . DIRECTORY_SEPARATOR . "app-{$view}.php";

        if (!$basePath || !file_exists($filePath)) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 404,
                type: 'https://carolinamoraestetica.com/errors/view-not-found',
                title: 'Vista de Cliente no encontrada',
                detail: "No se encuentra el archivo físico para la vista 'app-{$view}'. Asegúrate de que el archivo existe en public/views/app/",
                instance: $_SERVER['REQUEST_URI']
            );
        }
        include $filePath;
    });
}, [ViewAuthMiddleware::class]);

// Rutas Públicas
$router->post('/api/v1/auth/login', [LoginController::class, 'handle']);
$router->post('/api/v1/auth/register', [RegisterController::class, 'handle']);
$router->post('/api/v1/auth/refresh', [RefreshTokenController::class, 'handle']);

// --- RUTAS DE GESTIÃN DE USUARIOS (ADMIN IAM) ---
$router->group('/api/v1/iam', function(Router $r) {
    $r->get('/users', [UserController::class, 'handle']);
    $r->post('/users', [UserController::class, 'handle']);
    $r->put('/users/{id}', [UserController::class, 'handle']);
    $r->patch('/users/{id}', [UserController::class, 'handle']);
    $r->delete('/users/{id}', [UserController::class, 'handle'], [DeletePermissionMiddleware::class]);
}, [AuthMiddleware::class]);

// --- RUTAS DE GESTIÃN DE CAPACIDADES TÃ0CNICAS (Staff & Skills) ---
$router->group('/api/v1/iam/professionals', function(Router $r) {
    $r->get('/{id}/services', [ProfessionalServiceController::class, 'handle']);
    $r->post('/{id}/services', [ProfessionalServiceController::class, 'handle']);
}, [AuthMiddleware::class]);

// --- RUTAS DE STAFFING (Profesionales y Disponibilidad) ---
$router->group('/api/v1/staffing', function(Router $r) {
    $r->get('/professionals', [GetProfessionalsController::class, 'handle']);
    $r->get('/professionals/{id}/schedules', [GetSlotsController::class, 'handle']);
    $r->post('/schedules', [SaveScheduleController::class, 'handle']);
    $r->get('/exceptions', [ScheduleExceptionController::class, 'handle']);
    $r->post('/exceptions', [ScheduleExceptionController::class, 'handle']);
    $r->delete('/exceptions/{id}', [ScheduleExceptionController::class, 'handle']);
}, [AuthMiddleware::class]);

// Rutas Protegidas de Autenticación (perfil + logout)
$router->group('/api/v1/auth', function(Router $r) {
    $r->get('/me', [MeController::class, 'handle']);
    $r->put('/me/profile', [UpdateProfileController::class, 'handle']);
    $r->patch('/me/profile', [UpdateProfileController::class, 'handle']);
    $r->put('/me', [UpdateProfileController::class, 'handle']);
    $r->patch('/me', [UpdateProfileController::class, 'handle']);
    $r->post('/logout', [LogoutController::class, 'handle']);
}, [AuthMiddleware::class]);

// Rutas Protegidas para Clientes (/app/*)
$router->group('/api/v1/app', function(Router $r) {
    $r->get('/appointments', [GetClientAppointmentsController::class, 'handle']);
    // F-10: Historial de pagos del cliente autenticado
    $r->get('/payments', [GetClientPaymentsController::class, 'handle']);
    // F-11: Programa de Fidelidad / Puntos y Descuentos
    $r->get('/loyalty', [GetLoyaltyStatusController::class, 'handle']);
}, [AuthMiddleware::class]);

// Rutas Protegidas para Booking (citas accesibles por clientes, admin y recepción)
$router->group('/api/v1/booking', function(Router $r) {
    $r->get('/appointment-statuses', [AppointmentStatusController::class, 'handle']);
    $r->get('/appointments', [GetAppointmentsController::class, 'handle']);
    $r->post('/appointments', [CreateAppointmentController::class, 'handle']);
    // Cancelación de cita por cliente o staff (la lógica de ownership y 24h reside en CancelAppointmentUseCase)
    $r->delete('/appointments/{id}', [CancelAppointmentController::class, 'handle']);
    $r->patch('/appointments/{id}/cancel', [CancelAppointmentController::class, 'handle']);
    // Reprogramación autónoma de cita (cliente o staff)
    $r->patch('/appointments/{id}/reschedule', [RescheduleAppointmentController::class, 'handle']);
    $r->put('/appointments/{id}/reschedule', [RescheduleAppointmentController::class, 'handle']);
    // Rutas para operaciones de estado de citas (check-in, start, complete, cancel, noshow)
    $r->patch('/appointments/{id}/check-in', [OperationsController::class, 'checkIn']);
    $r->patch('/appointments/{id}/start', [OperationsController::class, 'start']);
    $r->patch('/appointments/{id}/complete', [OperationsController::class, 'complete']);
    $r->patch('/appointments/{id}/cancel', [OperationsController::class, 'cancel']);
    $r->patch('/appointments/{id}/noshow', [OperationsController::class, 'noShow']);
    // Rutas para agregar/modificar/eliminar servicios, productos y ficha completa durante la consulta
    $r->get('/appointments/{id}/consultation', [AppointmentConsultationController::class, 'getConsultation']);
    $r->post('/appointments/{id}/services', [AddServiceDuringAppointmentController::class, 'add']);
    $r->patch('/appointments/{id}/services/{appointmentServiceId}', [AppointmentConsultationController::class, 'modifyBookedService']);
    $r->post('/appointments/{id}/products', [AddProductDuringAppointmentController::class, 'add']);
    $r->delete('/appointments/{id}/products/{appointmentProductId}', [AppointmentConsultationController::class, 'removeProduct']);
    $r->delete('/appointments/{id}/services-extra/{serviceExtraId}', [AppointmentConsultationController::class, 'removeExtraService']);
    // Rutas para gestionar estado de servicios extra (PENDING → IN_PROGRESS → COMPLETED/CANCELLED)
    $r->patch('/appointments/{appointmentId}/services/{serviceExtraId}/state', [CompleteServiceExtraController::class, 'changeState']);
}, [AuthMiddleware::class]);

// Rutas Protegidas para Historial Clínico y Directorio de Pacientes
$router->group('/api/v1/clinical', function(Router $r) {
    $r->post('/history', [CaptureClinicalHistoryController::class, 'create']);
    $r->put('/history/{id}', [CaptureClinicalHistoryController::class, 'update']);
    $r->get('/history/{id}', [GetClinicalHistoryController::class, 'getById']);
    $r->get('/history/appointment/{id}', [GetClinicalHistoryController::class, 'getByAppointmentId']);
    $r->get('/patients', [PatientClinicalController::class, 'list']);
    $r->post('/patients', [PatientClinicalController::class, 'create']);
    $r->get('/patients/{id}', [PatientClinicalController::class, 'show']);
    $r->put('/patients/{id}', [PatientClinicalController::class, 'update']);
    $r->delete('/patients/{id}', [PatientClinicalController::class, 'archive']);
    $r->patch('/patients/{id}/restore', [PatientClinicalController::class, 'restore']);
}, [AuthMiddleware::class]);

// Rutas Protegidas para Facturación, Caja POS e IVA Configurable
$router->group('/api/v1/billing', function(Router $r) {
    $r->get('/invoices', [GetInvoicesController::class, 'index']);
    $r->post('/invoices/from-appointment', [GenerateInvoiceController::class, 'generate']);
    $r->post('/invoices/direct', [GetInvoicesController::class, 'createDirect']);
    $r->post('/invoices/{id}/pay', [GetInvoicesController::class, 'pay']);
    $r->get('/invoices/{id}/receipt', [GetInvoicesController::class, 'getReceipt']);
    $r->get('/invoices/by-appointment/{appointmentId}', [GetInvoiceByAppointmentController::class, 'getByAppointmentId']);
    $r->get('/tax-settings', [GetInvoicesController::class, 'getTaxSettings']);
    $r->put('/tax-settings', [GetInvoicesController::class, 'updateTaxSettings']);
}, [AuthMiddleware::class]);

// Rutas Protegidas para Administración (/admin/*)
$router->group('/api/v1/admin', function(Router $r) {
    $r->get('/metrics', [AdminMetricsController::class, 'handle']);
    $r->get('/analytics', [AdminAnalyticsController::class, 'handle']);
    $r->get('/users', [UserController::class, 'handle']);
    $r->post('/users', [UserController::class, 'handle']);
    $r->post('/reports/generate', [GenerateReportController::class, 'handle']);
}, [AuthMiddleware::class]);

// Rutas Protegidas para Notificaciones Web PWA (F-07)
$router->group('/api/v1/notifications', function(Router $r) {
    $r->post('/push-subscriptions', [PushSubscriptionController::class, 'subscribe']);
    $r->delete('/push-subscriptions', [PushSubscriptionController::class, 'unsubscribe']);
}, [AuthMiddleware::class]);

// Rutas del Catálogo â¬ Listado público (PWA + Admin), mutaciones protegidas
$router->get('/api/v1/catalog/services', [BrowseCatalogController::class, 'handle']);
$router->get('/api/v1/admin/services', [AdminServicesController::class, 'getAll']);
$router->get('/api/v1/catalog/professionals', [GetProfessionalsController::class, 'handle']);
$router->get('/api/v1/catalog/services/{id}', [BrowseCatalogController::class, 'show']);
$router->get('/api/v1/catalog/services/{id}/professionals', [GetProfessionalsByServiceController::class, 'handle']);
$router->get('/api/v1/catalog/professionals/{id}/schedules', [GetSlotsController::class, 'handle']);

$router->group('/api/v1/catalog/services', function(Router $r) {
    $r->post('', [CreateServiceController::class, 'handle']);
    $r->put('/{id}', [UpdateServiceController::class, 'handle']);
    $r->patch('/{id}', [UpdateServiceController::class, 'handle']);
}, [AuthMiddleware::class]);

$router->get('/api/v1/catalog/categories', [GetCategoriesController::class, 'handle']);
$router->get('/api/v1/catalog/branches', [GetBranchesController::class, 'handle']);

// --- RUTAS DE GESTIÓN INTEGRAL DE CATEGORÍAS DE SERVICIOS ---
$router->group('/api/v1/admin/catalog/categories', function(Router $r) {
    $r->get('', [AdminCategoriesController::class, 'list']);
    $r->post('', [AdminCategoriesController::class, 'create']);
    $r->put('/{id}', [AdminCategoriesController::class, 'update']);
    $r->delete('/{id}', [AdminCategoriesController::class, 'delete']);
}, [AuthMiddleware::class]);

// --- RUTAS DE LEALTAD ---
$router->get('/api/v1/loyalty/tiers', [GetLoyaltyTiersController::class, 'handle']);

// --- RUTAS CRM / RATINGS ---
$router->get('/api/v1/crm/ratings', [RatingController::class, 'getRatings']);
$router->group('/api/v1/crm/ratings', function(Router $r) {
    $r->post('', [RatingController::class, 'registerRating']);
    $r->patch('/{id}/hide', [RatingController::class, 'hideRating']);
}, [AuthMiddleware::class]);

// --- RUTAS DE INVENTARIO ---
$router->group('/api/v1/admin/inventory', function(Router $r) {
    $r->get('', [InventarioController::class, 'handle']);
    $r->post('', [InventarioController::class, 'handle']);
    $r->delete('', [InventarioController::class, 'handle'], [DeletePermissionMiddleware::class]);
}, [AuthMiddleware::class]);

// --- RUTAS DE CATÁLOGOS DE INVENTARIO (Categorías, Marcas, Proveedores) ---
$router->group('/api/v1/admin/inventory/catalogs', function(Router $r) {
    $r->get('', [AdminInventoryCatalogsController::class, 'list']);
    $r->post('/{type}', [AdminInventoryCatalogsController::class, 'create']);
    $r->put('/{type}/{id}', [AdminInventoryCatalogsController::class, 'update']);
    $r->delete('/{type}/{id}', [AdminInventoryCatalogsController::class, 'delete'], [DeletePermissionMiddleware::class]);
}, [AuthMiddleware::class]);

// --- RUTAS DE FIDELIDAD ADMINISTRATIVA (F-11 v2.0) ---
$router->group('/api/v1/admin/loyalty', function(Router $r) {
    $r->get('/tiers', [AdminLoyaltyController::class, 'listTiers']);
    $r->post('/tiers', [AdminLoyaltyController::class, 'createTier']);
    $r->put('/tiers/{id}', [AdminLoyaltyController::class, 'updateTier']);
}, [AuthMiddleware::class]);

// --- RUTAS PÚBLICAS DE PRODUCTOS (PWA + LANDING) ---
$router->get('/api/v1/catalog/products', [PublicProductsController::class, 'list']);
$router->get('/api/v1/catalog/products/{id}', [PublicProductsController::class, 'show']);

// --- RUTAS ADMIN DE MULTIMEDIA Y RECOMENDACIONES ---
$router->group('/api/v1/admin/media', function(Router $r) {
    $r->get('/{ownerType}/{ownerId}', [AdminMediaController::class, 'list']);
    $r->post('/{ownerType}/{ownerId}', [AdminMediaController::class, 'upload']);
    $r->patch('/{ownerType}/{ownerId}/reorder', [AdminMediaController::class, 'reorder']);
    $r->patch('/{mediaId}/cover', [AdminMediaController::class, 'setCover']);
    $r->delete('/{mediaId}', [AdminMediaController::class, 'delete'], [DeletePermissionMiddleware::class]);
}, [AuthMiddleware::class]);

$router->group('/api/v1/admin/catalog/services/{id}/recommendations', function(Router $r) {
    $r->get('', [AdminMediaController::class, 'listRecommendations']);
    $r->post('', [AdminMediaController::class, 'upsertRecommendation']);
    $r->delete('/{productId}', [AdminMediaController::class, 'removeRecommendation'], [DeletePermissionMiddleware::class]);
}, [AuthMiddleware::class]);
