<?php
declare(strict_types=1);

namespace App\Domain\Media\Repositories;

use App\Domain\Media\ValueObjects\MediaType;

interface MediaStorageInterface
{
    /**
     * Valida y persiste un archivo subido en el almacenamiento configurado.
     *
     * @return array{relative_path: string, mime_type: string, file_size_bytes: int}
     */
    public function storeUploadedFile(
        string $tmpFilePath,
        string $originalName,
        int $declaredSize,
        MediaType $expectedType
    ): array;

    /**
     * Persiste una miniatura/poster enviada como Data URL (ej. data:image/webp;base64,...).
     */
    public function storeThumbnailDataUrl(string $base64DataUrl): ?string;

    /**
     * Elimina físicamente un archivo local si existe.
     */
    public function deleteFileIfExists(string $relativePath): void;
}
