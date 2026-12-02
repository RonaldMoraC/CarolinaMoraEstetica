<?php
declare(strict_types=1);

namespace App\Infrastructure\Inventory\Http;

use App\Infrastructure\Inventory\Persistence\Producto;
use App\Infrastructure\Inventory\Persistence\MovimientoInventario;
use App\Application\Inventory\ProductSaleService;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use PDO;
use Exception;

class InventarioController
{
    private PDO $db;
    private Producto $productoModel;
    private MovimientoInventario $movimientoModel;
    private ?ProductSaleService $saleService;

    public function __construct(PDO $db, ?ProductSaleService $saleService = null)
    {
        $this->db = $db;
        $this->productoModel = new Producto($this->db);
        $this->movimientoModel = new MovimientoInventario($this->db);
        $this->saleService = $saleService;
    }

    public function handle(): void
    {
        $action = $_GET['action'] ?? 'obtener_productos';
        $userRole = $_COOKIE['user_role'] ?? 'CLIENT';
        $isReadOnly = in_array($action, ['obtener_productos', 'obtener_datos_iniciales', 'obtener_movimientos'], true);
        $isWriteAction = in_array($action, ['guardar_producto', 'eliminar_producto', 'registrar_movimiento', 'guardar_proveedor'], true);

        // RBAC: Solo SUPER_ADMIN y MANAGER pueden escribir
        if ($isWriteAction && !in_array($userRole, ['SUPER_ADMIN', 'MANAGER'], true)) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 403,
                type: 'https://carolinamoraestetica.com/errors/forbidden',
                title: 'Acceso Denegado',
                detail: 'No tienes permisos para realizar esta acción.',
                instance: $_SERVER['REQUEST_URI']
            );
            return;
        }

        header('Content-Type: application/json; charset=utf-8');

        try {
            switch ($action) {
                case 'obtener_datos_iniciales':
                    $this->obtenerDatosIniciales();
                    break;
                case 'obtener_productos':
                    $this->obtenerProductos();
                    break;
                case 'guardar_producto':
                    $this->guardarProducto();
                    break;
                case 'eliminar_producto':
                    $this->eliminarProducto();
                    break;
                case 'registrar_movimiento':
                    $this->registrarMovimiento();
                    break;
                case 'obtener_movimientos':
                    $this->obtenerMovimientos();
                    break;
                case 'guardar_proveedor':
                    $this->guardarProveedor();
                    break;
                default:
                    echo json_encode(['status' => 'error', 'message' => 'Acción no válida']);
                    break;
            }
        } catch (Exception $e) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 500,
                type: 'https://carolinamoraestetica.com/errors/inventory-error',
                title: 'Error en el Módulo de Inventario',
                detail: $e->getMessage(),
                instance: $_SERVER['REQUEST_URI']
            );
        }
    }

    private function obtenerDatosIniciales(): void
    {
        $categorias = $this->db->query("SELECT id, name FROM product_category ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
        $marcas = $this->db->query("SELECT id, name FROM product_brand ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
        $proveedores = $this->db->query("SELECT id, name FROM product_supplier ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
        $productosSelector = $this->productoModel->obtenerActivosParaSelector();

        echo json_encode([
            'status' => 'success',
            'categories' => $categorias,
            'brands' => $marcas,
            'suppliers' => $proveedores,
            'products' => $productosSelector
        ]);
    }

    private function obtenerProductos(): void
    {
        $busqueda = $_GET['busqueda'] ?? null;
        $categoriaId = isset($_GET['categoria_id']) && $_GET['categoria_id'] !== '' ? (int)$_GET['categoria_id'] : null;
        $estadoStock = $_GET['estado_stock'] ?? null;
        $incluirInactivos = isset($_GET['incluir_inactivos']) && $_GET['incluir_inactivos'] === '1';
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $perPage = isset($_GET['per_page']) ? max(1, min(100, (int)$_GET['per_page'])) : 15;

        $resultado = $this->productoModel->obtenerPaginados($busqueda, $categoriaId, $estadoStock, $incluirInactivos, $page, $perPage);
        $metricas = $this->productoModel->obtenerMetricas();

        echo json_encode([
            'status' => 'success',
            'data' => $resultado['data'],
            'meta' => $resultado['meta'],
            'metrics' => $metricas
        ]);
    }

    private function guardarProducto(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $id = isset($input['product_id']) && $input['product_id'] !== '' ? (int)$input['product_id'] : null;
        $nombre = trim((string)($input['name'] ?? ''));
        $sku = trim((string)($input['sku'] ?? ''));

        if ($nombre === '' || mb_strlen($nombre, 'UTF-8') < 2) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/validation-error',
                title: 'Validación de Producto',
                detail: 'El nombre del producto es obligatorio y debe tener al menos 2 caracteres.',
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory'
            );
            return;
        }

        if (mb_strlen($sku, 'UTF-8') > 50) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/validation-error',
                title: 'Validación de Producto',
                detail: 'El SKU no puede superar los 50 caracteres.',
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory'
            );
            return;
        }

        $costPrice = filter_var($input['cost_price'] ?? 0, FILTER_VALIDATE_FLOAT);
        $unitPrice = filter_var($input['unit_price'] ?? 0, FILTER_VALIDATE_FLOAT);
        $minStock  = filter_var($input['minimum_stock'] ?? 5, FILTER_VALIDATE_INT);

        if ($costPrice === false || $costPrice < 0 || $costPrice > 50000) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/validation-error',
                title: 'Precio de Costo Inválido',
                detail: 'El precio de costo debe estar entre $0 y $50.000.',
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory'
            );
            return;
        }

        if ($unitPrice === false || $unitPrice < 0 || $unitPrice > 50000) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/validation-error',
                title: 'Precio de Venta Inválido',
                detail: 'El precio de venta debe estar entre $0 y $50.000.',
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory'
            );
            return;
        }

        if ($minStock === false || $minStock < 0 || $minStock > 9999) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/validation-error',
                title: 'Stock Mínimo Inválido',
                detail: 'El stock mínimo de alerta debe ser un entero entre 0 y 9.999.',
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory'
            );
            return;
        }

        $data = [
            'sku' => $sku,
            'name' => $nombre,
            'description' => trim((string)($input['description'] ?? '')),
            'category_id' => !empty($input['category_id']) ? (int)$input['category_id'] : null,
            'brand_id' => !empty($input['brand_id']) ? (int)$input['brand_id'] : null,
            'supplier_id' => !empty($input['supplier_id']) ? (int)$input['supplier_id'] : null,
            'cost_price' => round((float)$costPrice, 2),
            'unit_price' => round((float)$unitPrice, 2),
            'minimum_stock' => (int)$minStock
        ];

        if ($id) {
            $this->productoModel->actualizar($id, $data);
            echo json_encode(['status' => 'success', 'message' => 'Producto actualizado correctamente.']);
        } else {
            $initStock = filter_var($input['current_stock'] ?? 0, FILTER_VALIDATE_INT);
            if ($initStock === false || $initStock < 0 || $initStock > 99999) {
                GlobalExceptionHandler::emitRfc7807Response(
                    httpStatus: 422,
                    type: 'https://carolinamoraestetica.com/errors/validation-error',
                    title: 'Stock Inicial Inválido',
                    detail: 'El stock inicial debe ser un entero entre 0 y 99.999.',
                    instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory'
                );
                return;
            }
            $data['current_stock'] = (int)$initStock;
            $nuevoId = $this->productoModel->crear($data);

            if ($data['current_stock'] > 0) {
                $this->movimientoModel->registrar($nuevoId, $_SESSION['usuarioSesion']['id'] ?? null, 'ENTRADA_COMPRA', $data['current_stock'], 'Stock inicial al crear producto');
            }

            echo json_encode(['status' => 'success', 'message' => 'Producto creado correctamente.', 'id' => $nuevoId]);
        }
    }

    private function eliminarProducto(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_GET;
        $id = isset($input['id']) ? (int)$input['id'] : 0;

        if ($id <= 0) {
            echo json_encode(['status' => 'error', 'message' => 'ID de producto inválido.']);
            return;
        }

        $resultado = $this->productoModel->eliminarConReglaIntegridad($id);
        echo json_encode([
            'status' => 'success',
            'action' => $resultado['action'],
            'message' => $resultado['message']
        ]);
    }

    private function registrarMovimiento(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;

        $productoId = (int)($input['product_id'] ?? 0);
        $tipo = trim((string)($input['movement_type'] ?? ''));
        $cantidad = filter_var($input['quantity'] ?? 0, FILTER_VALIDATE_INT);
        $razon = trim((string)($input['reason'] ?? ''));

        if ($productoId <= 0 || $tipo === '' || $cantidad === false || $cantidad <= 0 || $cantidad > 9999) {
            GlobalExceptionHandler::emitRfc7807Response(
                httpStatus: 422,
                type: 'https://carolinamoraestetica.com/errors/validation-error',
                title: 'Cantidad Inválida',
                detail: 'Datos de movimiento inválidos: la cantidad debe ser un entero entre 1 y 9.999.',
                instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory'
            );
            return;
        }
        $cantidad = (int)$cantidad;

        $usuarioId = (int)($_SESSION['usuarioSesion']['id'] ?? $_POST['user_id'] ?? 1);

        // Si es una salida por venta y disponemos del ProductSaleService, utilizarlo para validación transaccional con FOR UPDATE y RFC 7807
        if ($tipo === 'SALIDA_VENTA' && $this->saleService !== null) {
            try {
                $this->saleService->sellProduct($productoId, $cantidad, $usuarioId);
                echo json_encode(['status' => 'success', 'message' => 'Venta registrada y stock actualizado correctamente.']);
                return;
            } catch (InsufficientStockException $e) {
                GlobalExceptionHandler::emitRfc7807Response(
                    httpStatus: 409,
                    type: 'https://carolinamoraestetica.com/errors/insufficient-stock',
                    title: 'Stock insuficiente',
                    detail: $e->getMessage(),
                    instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory'
                );
            }
        }

        $producto = $this->productoModel->obtenerPorId($productoId);
        if (!$producto) {
            echo json_encode(['status' => 'error', 'message' => 'Producto no encontrado.']);
            return;
        }

        $stockActual = (int)$producto['current_stock'];
        $nuevoStock = $stockActual;

        if (in_array($tipo, ['ENTRADA_COMPRA', 'AJUSTE'], true)) {
            $nuevoStock += $cantidad;
        } elseif (in_array($tipo, ['SALIDA_VENTA', 'CONSUMO_INTERNO', 'MERMA'], true)) {
            $nuevoStock -= $cantidad;
            if ($nuevoStock < 0) {
                GlobalExceptionHandler::emitRfc7807Response(
                    httpStatus: 409,
                    type: 'https://carolinamoraestetica.com/errors/insufficient-stock',
                    title: 'Stock insuficiente',
                    detail: 'Stock insuficiente para realizar esta salida. Stock actual: ' . $stockActual,
                    instance: $_SERVER['REQUEST_URI'] ?? '/api/v1/admin/inventory'
                );
                return;
            }
        }

        $this->db->beginTransaction();
        try {
            $this->productoModel->actualizarStock($productoId, $nuevoStock);
            $this->movimientoModel->registrar($productoId, $usuarioId > 0 ? $usuarioId : null, $tipo, $cantidad, $razon);
            $this->db->commit();

            echo json_encode(['status' => 'success', 'message' => 'Movimiento registrado correctamente. Stock actual: ' . $nuevoStock]);
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    private function obtenerMovimientos(): void
    {
        $movimientos = $this->movimientoModel->obtenerHistorial(100);
        echo json_encode(['status' => 'success', 'data' => $movimientos]);
    }

    private function guardarProveedor(): void
    {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $nombre = trim($input['supplier_name'] ?? '');

        if (empty($nombre)) {
            echo json_encode(['status' => 'error', 'message' => 'El nombre del proveedor es obligatorio.']);
            return;
        }

        $stmt = $this->db->prepare("INSERT INTO product_supplier (name, contact_name, phone, email, created_at) VALUES (?, ?, ?, ?, NOW())");
        $stmt->execute([
            $nombre,
            trim($input['contact_name'] ?? ''),
            trim($input['phone'] ?? ''),
            trim($input['email'] ?? '')
        ]);

        $nuevoId = (int)$this->db->lastInsertId();
        echo json_encode(['status' => 'success', 'message' => 'Proveedor creado correctamente.', 'id' => $nuevoId]);
    }
}
