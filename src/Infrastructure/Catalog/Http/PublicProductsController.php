<?php
declare(strict_types=1);

namespace App\Infrastructure\Catalog\Http;

use App\Domain\Media\Repositories\MediaRepositoryInterface;
use App\Domain\Media\ValueObjects\MediaOwnerType;
use App\Infrastructure\Inventory\Persistence\Producto;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use App\Infrastructure\Shared\Helpers\ResponseHelper;

/**
 * PublicProductsController — Catálogo público seguro de productos para PWA y Landing.
 *
 * Cumple Skill 10 (no expone cost_price ni supplier_id) y Skill 12 (Eager Loading sin N+1).
 */
final class PublicProductsController
{
    public function __construct(
        private readonly Producto $productoRepo,
        private readonly MediaRepositoryInterface $mediaRepo
    ) {}

    public function list(array $params): void
    {
        $search     = isset($_GET['search']) ? trim((string) $_GET['search']) : null;
        $categoryId = isset($_GET['category_id']) && $_GET['category_id'] !== '' ? (int) $_GET['category_id'] : null;

        $products = $this->productoRepo->obtenerCatalogoPublico($search === '' ? null : $search, $categoryId);

        if ($products !== []) {
            $productIds  = array_map(static fn(array $p): int => (int) $p['id'], $products);
            $mediaCovers = $this->mediaRepo->findCoversByOwnerIds(MediaOwnerType::PRODUCT, $productIds);

            foreach ($products as &$p) {
                $pid       = (int) $p['id'];
                $mediaInfo = $mediaCovers[$pid] ?? ['cover' => null, 'count' => 0, 'has_video' => false];
                $p['product_id']  = $pid;
                $p['unit_price']  = (float) $p['unit_price'];
                $p['current_stock'] = (int) $p['current_stock'];
                $p['cover_media'] = $mediaInfo['cover'];
                $p['media_count'] = $mediaInfo['count'];
                $p['has_video']   = $mediaInfo['has_video'];
            }
            unset($p);
        }

        ResponseHelper::json(200, true, 'Catálogo público de productos cargado.', $products);
    }

    public function show(array $params): void
    {
        $productId = (int) ($params['id'] ?? 0);
        if ($productId <= 0) {
            throw new NotFoundException('Producto no encontrado.');
        }

        $product = $this->productoRepo->obtenerDetallePublico($productId);
        if ($product === null) {
            throw new NotFoundException("El producto #{$productId} no existe o no está disponible.");
        }

        $product['product_id']    = (int) $product['id'];
        $product['unit_price']    = (float) $product['unit_price'];
        $product['current_stock'] = (int) $product['current_stock'];
        $product['media']         = $this->mediaRepo->findByOwner(MediaOwnerType::PRODUCT, $productId);

        ResponseHelper::json(200, true, 'Detalle de producto cargado.', $product);
    }
}
