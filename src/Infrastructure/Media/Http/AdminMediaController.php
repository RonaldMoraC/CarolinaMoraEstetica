<?php
declare(strict_types=1);

namespace App\Infrastructure\Media\Http;

use App\Application\Media\AttachExternalMediaUseCase;
use App\Application\Media\ManageMediaGalleryUseCase;
use App\Application\Media\ManageServiceRecommendationsUseCase;
use App\Application\Media\UploadMediaUseCase;
use App\Domain\Media\ValueObjects\MediaOwnerType;
use App\Domain\Media\ValueObjects\MediaType;
use App\Domain\Media\ValueObjects\UsageMoment;
use App\Infrastructure\Shared\Errors\Exceptions\ForbiddenException;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use InvalidArgumentException;

/**
 * AdminMediaController — Gestión HTTP de galerías multimedia y recomendaciones.
 */
final class AdminMediaController
{
    private const array STAFF_ROLES = ['SUPER_ADMIN', 'ADMIN', 'MANAGER', 'RECEPTIONIST', 'ESPECIALIST'];

    public function __construct(
        private readonly UploadMediaUseCase $uploadUseCase,
        private readonly AttachExternalMediaUseCase $attachExternalUseCase,
        private readonly ManageMediaGalleryUseCase $galleryUseCase,
        private readonly ManageServiceRecommendationsUseCase $recommendationsUseCase
    ) {}

    public function list(array $params): void
    {
        $this->assertStaff($params);
        $ownerType = $this->parseOwnerType((string) ($params['ownerType'] ?? ''));
        $ownerId   = (int) ($params['ownerId'] ?? 0);

        $items = $this->galleryUseCase->listByOwner($ownerType, $ownerId);
        ResponseHelper::json(200, true, 'Galería multimedia cargada.', $items);
    }

    public function upload(array $params): void
    {
        $actorId   = $this->assertStaff($params);
        $ownerType = $this->parseOwnerType((string) ($params['ownerType'] ?? ''));
        $ownerId   = (int) ($params['ownerId'] ?? 0);

        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        if (str_contains($contentType, 'application/json')) {
            $body        = $this->readJsonBody();
            $mediaType   = $this->parseMediaType((string) ($body['media_type'] ?? 'IMAGE'));
            $externalUrl = (string) ($body['external_url'] ?? '');
            $thumbData   = isset($body['thumbnail_data_url']) ? (string) $body['thumbnail_data_url'] : null;
            $caption     = isset($body['caption']) ? (string) $body['caption'] : null;
            $isCover     = (bool) ($body['is_cover'] ?? false);

            $created = $this->attachExternalUseCase->execute(
                ownerType: $ownerType,
                ownerId: $ownerId,
                mediaType: $mediaType,
                externalUrl: $externalUrl,
                thumbnailDataUrl: $thumbData,
                caption: $caption,
                isCover: $isCover,
                actorId: $actorId
            );

            ResponseHelper::json(201, true, 'Recurso multimedia externo asociado exitosamente.', $created);
            return;
        }

        // Subida multipart/form-data (local) o formulario con external_url
        if (!empty($_POST['external_url'])) {
            $mediaType = $this->parseMediaType((string) ($_POST['media_type'] ?? 'IMAGE'));
            $created   = $this->attachExternalUseCase->execute(
                ownerType: $ownerType,
                ownerId: $ownerId,
                mediaType: $mediaType,
                externalUrl: (string) $_POST['external_url'],
                thumbnailDataUrl: isset($_POST['thumbnail_data_url']) ? (string) $_POST['thumbnail_data_url'] : null,
                caption: isset($_POST['caption']) ? (string) $_POST['caption'] : null,
                isCover: filter_var($_POST['is_cover'] ?? false, FILTER_VALIDATE_BOOLEAN),
                actorId: $actorId
            );
            ResponseHelper::json(201, true, 'Recurso multimedia externo asociado exitosamente.', $created);
            return;
        }

        if (!isset($_FILES['file']) || !is_array($_FILES['file'])) {
            throw new InvalidArgumentException('Debes adjuntar un archivo en el campo "file" o enviar una URL externa.');
        }

        $file = $_FILES['file'];
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Error al recibir el archivo subido (código ' . (int) ($file['error'] ?? -1) . ').');
        }

        $mediaType = $this->parseMediaType((string) ($_POST['media_type'] ?? 'IMAGE'));
        $duration  = isset($_POST['duration_seconds']) && $_POST['duration_seconds'] !== ''
            ? (int) $_POST['duration_seconds']
            : null;

        $created = $this->uploadUseCase->execute(
            ownerType: $ownerType,
            ownerId: $ownerId,
            mediaType: $mediaType,
            tmpFilePath: (string) $file['tmp_name'],
            originalName: (string) $file['name'],
            declaredSize: (int) $file['size'],
            thumbnailDataUrl: isset($_POST['thumbnail_data_url']) ? (string) $_POST['thumbnail_data_url'] : null,
            durationSeconds: $duration,
            caption: isset($_POST['caption']) ? (string) $_POST['caption'] : null,
            isCover: filter_var($_POST['is_cover'] ?? false, FILTER_VALIDATE_BOOLEAN),
            actorId: $actorId
        );

        ResponseHelper::json(201, true, 'Archivo multimedia subido exitosamente.', $created);
    }

    public function reorder(array $params): void
    {
        $actorId   = $this->assertStaff($params);
        $ownerType = $this->parseOwnerType((string) ($params['ownerType'] ?? ''));
        $ownerId   = (int) ($params['ownerId'] ?? 0);
        $body      = $this->readJsonBody();

        $orderedIds = $body['ordered_ids'] ?? null;
        if (!is_array($orderedIds) || $orderedIds === []) {
            throw new InvalidArgumentException('Se requiere el arreglo "ordered_ids" con los IDs ordenados.');
        }

        $this->galleryUseCase->reorder($ownerType, $ownerId, array_map('intval', $orderedIds), $actorId);
        ResponseHelper::json(200, true, 'Orden del carrusel actualizado.');
    }

    public function setCover(array $params): void
    {
        $actorId   = $this->assertStaff($params);
        $mediaId   = (int) ($params['mediaId'] ?? 0);
        $body      = $this->readJsonBody();
        $ownerType = $this->parseOwnerType((string) ($body['owner_type'] ?? ''));
        $ownerId   = (int) ($body['owner_id'] ?? 0);

        $this->galleryUseCase->setCover($ownerType, $ownerId, $mediaId, $actorId);
        ResponseHelper::json(200, true, 'Portada actualizada exitosamente.');
    }

    public function delete(array $params): void
    {
        $actorId = $this->assertStaff($params);
        $mediaId = (int) ($params['mediaId'] ?? 0);

        $this->galleryUseCase->delete($mediaId, $actorId);
        ResponseHelper::json(200, true, 'Recurso multimedia eliminado.');
    }

    public function listRecommendations(array $params): void
    {
        $this->assertStaff($params);
        $serviceId = (int) ($params['id'] ?? 0);
        $items = $this->recommendationsUseCase->listByService($serviceId);
        ResponseHelper::json(200, true, 'Productos recomendados cargados.', $items);
    }

    public function upsertRecommendation(array $params): void
    {
        $actorId   = $this->assertStaff($params);
        $serviceId = (int) ($params['id'] ?? 0);
        $body      = $this->readJsonBody();

        $productId = (int) ($body['product_id'] ?? 0);
        if ($productId <= 0) {
            throw new InvalidArgumentException('Debes seleccionar un producto válido.');
        }

        $momentRaw = strtoupper(trim((string) ($body['usage_moment'] ?? 'AFTER')));
        $moment = UsageMoment::tryFrom($momentRaw);
        if ($moment === null) {
            throw new InvalidArgumentException('usage_moment debe ser BEFORE, AFTER o BOTH.');
        }

        $order = (int) ($body['display_order'] ?? 0);
        $this->recommendationsUseCase->upsert($serviceId, $productId, $moment, $order, $actorId);

        ResponseHelper::json(200, true, 'Producto recomendado guardado.', [
            'service_id'   => $serviceId,
            'product_id'   => $productId,
            'usage_moment' => $moment->value,
        ]);
    }

    public function removeRecommendation(array $params): void
    {
        $actorId   = $this->assertStaff($params);
        $serviceId = (int) ($params['id'] ?? 0);
        $productId = (int) ($params['productId'] ?? 0);

        $this->recommendationsUseCase->remove($serviceId, $productId, $actorId);
        ResponseHelper::json(200, true, 'Recomendación eliminada.');
    }

    private function assertStaff(array $params): int
    {
        $user = $params['auth_user'] ?? null;
        $role = strtoupper(trim((string) ($user['role'] ?? $user['role_code'] ?? '')));
        if (!in_array($role, self::STAFF_ROLES, true)) {
            throw new ForbiddenException('Solo el personal autorizado puede gestionar recursos multimedia.');
        }
        return (int) ($user['user_id'] ?? 0);
    }

    private function parseOwnerType(string $raw): MediaOwnerType
    {
        $type = MediaOwnerType::tryFrom(strtoupper(trim($raw)));
        if ($type === null) {
            throw new InvalidArgumentException('Tipo de entidad inválido. Usa "service" o "product".');
        }
        return $type;
    }

    private function parseMediaType(string $raw): MediaType
    {
        $type = MediaType::tryFrom(strtoupper(trim($raw)));
        if ($type === null) {
            throw new InvalidArgumentException('media_type inválido. Usa "IMAGE" o "VIDEO".');
        }
        return $type;
    }

    /**
     * @return array<string, mixed>
     */
    private function readJsonBody(): array
    {
        $raw  = (string) file_get_contents('php://input');
        $body = json_decode($raw, true);
        if (!is_array($body)) {
            throw new InvalidArgumentException('El cuerpo de la petición debe ser JSON válido.');
        }
        return $body;
    }
}
