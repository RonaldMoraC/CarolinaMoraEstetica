<?php
declare(strict_types=1);

namespace App\Application\Catalog\ManageCategories;

use App\Application\Shared\Audit\AuditService;
use App\Domain\Catalog\Repositories\CategoryRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;

/**
 * ManageCategoriesUseCase
 *
 * Caso de Uso para el CRUD integral de categorías de servicios.
 * Cumple:
 *  - Skill 1: Tipado estricto e inyección de dependencias por constructor.
 *  - Skill 9: Trazabilidad y auditoría forense (system_audit_log).
 */
class ManageCategoriesUseCase
{
    public function __construct(
        private readonly CategoryRepositoryInterface $categoryRepository,
        private readonly ?AuditService $auditService = null
    ) {}

    /**
     * Lista todas las categorías con el conteo de servicios asociados.
     *
     * @return list<array<string, mixed>>
     */
    public function listCategories(): array
    {
        return $this->categoryRepository->findAllWithServiceCount();
    }

    /**
     * Crea una nueva categoría validando reglas de negocio y unicidad.
     *
     * @param string      $name
     * @param string|null $description
     * @param string|null $iconUrl
     * @param int|null    $actorId
     * @return array<string, mixed>
     */
    public function createCategory(
        string $name,
        ?string $description = null,
        ?string $iconUrl = null,
        ?int $actorId = null
    ): array {
        $normalized = $this->validateAndNormalize($name, $description, $iconUrl);

        $existing = $this->categoryRepository->findByName($normalized['name']);
        if ($existing !== null) {
            throw new ConflictException("Ya existe una categoría registrada con el nombre '{$normalized['name']}'.");
        }

        $categoryId = $this->categoryRepository->create(
            $normalized['name'],
            $normalized['description'],
            $normalized['icon_url']
        );

        if ($categoryId <= 0) {
            throw new DomainException('No fue posible registrar la nueva categoría.');
        }

        $created = $this->categoryRepository->findById($categoryId) ?? [
            'category_id'    => $categoryId,
            'name'           => $normalized['name'],
            'description'    => $normalized['description'],
            'icon_url'       => $normalized['icon_url'],
            'services_count' => 0,
        ];

        $this->auditService?->recordCreation(
            actorId: $actorId,
            action: 'SERVICE_CATEGORY_CREATED',
            entityType: 'service_category',
            entityId: $categoryId,
            newValues: $created
        );

        return $created;
    }

    /**
     * Actualiza una categoría existente validando unicidad y existencia.
     *
     * @param int         $categoryId
     * @param string      $name
     * @param string|null $description
     * @param string|null $iconUrl
     * @param int|null    $actorId
     * @return array<string, mixed>
     */
    public function updateCategory(
        int $categoryId,
        string $name,
        ?string $description = null,
        ?string $iconUrl = null,
        ?int $actorId = null
    ): array {
        if ($categoryId <= 0) {
            throw new DomainException('El identificador de la categoría debe ser válido.');
        }

        $existing = $this->categoryRepository->findById($categoryId);
        if ($existing === null) {
            throw new NotFoundException("La categoría con ID {$categoryId} no fue encontrada.");
        }

        $normalized = $this->validateAndNormalize($name, $description, $iconUrl);

        $duplicate = $this->categoryRepository->findByName($normalized['name']);
        if ($duplicate !== null && (int) $duplicate['category_id'] !== $categoryId) {
            throw new ConflictException("Ya existe otra categoría con el nombre '{$normalized['name']}'.");
        }

        $this->categoryRepository->update(
            $categoryId,
            $normalized['name'],
            $normalized['description'],
            $normalized['icon_url']
        );

        $updated = $this->categoryRepository->findById($categoryId) ?? array_merge($existing, $normalized);

        $this->auditService?->recordMutation(
            actorId: $actorId,
            action: 'SERVICE_CATEGORY_UPDATED',
            entityType: 'service_category',
            entityId: $categoryId,
            oldValues: $existing,
            newValues: $updated
        );

        return $updated;
    }

    /**
     * Elimina una categoría de forma segura (con reasignación atómica si tiene servicios).
     *
     * @param int      $categoryId
     * @param int|null $reassignToCategoryId
     * @param int|null $actorId
     * @return array{deleted_category: array<string, mixed>, reassigned_services_count: int, target_category: array<string, mixed>|null}
     */
    public function deleteCategory(
        int $categoryId,
        ?int $reassignToCategoryId = null,
        ?int $actorId = null
    ): array {
        if ($categoryId <= 0) {
            throw new DomainException('El identificador de la categoría debe ser válido.');
        }

        $result = $this->categoryRepository->deleteSafely($categoryId, $reassignToCategoryId);

        $this->auditService?->record(
            actorId: $actorId,
            action: 'SERVICE_CATEGORY_DELETED',
            entityType: 'service_category',
            entityId: $categoryId,
            oldValues: $result['deleted_category'],
            newValues: [
                'reassigned_services_count' => $result['reassigned_services_count'],
                'reassigned_to_category'    => $result['target_category'],
            ]
        );

        return $result;
    }

    /**
     * Valida y normaliza los campos de entrada de una categoría.
     *
     * @return array{name: string, description: ?string, icon_url: ?string}
     */
    private function validateAndNormalize(string $name, ?string $description, ?string $iconUrl): array
    {
        $cleanName = trim(preg_replace('/\s+/', ' ', $name) ?? '');
        $nameLen = mb_strlen($cleanName, 'UTF-8');

        if ($cleanName === '' || $nameLen < 2) {
            throw new DomainException('El nombre de la categoría es obligatorio y debe tener al menos 2 caracteres.');
        }

        if ($nameLen > 100) {
            throw new DomainException('El nombre de la categoría no puede superar los 100 caracteres.');
        }

        $cleanDesc = $description !== null ? trim($description) : null;
        if ($cleanDesc === '') {
            $cleanDesc = null;
        } elseif ($cleanDesc !== null && mb_strlen($cleanDesc, 'UTF-8') > 255) {
            throw new DomainException('La descripción de la categoría no puede superar los 255 caracteres.');
        }

        $cleanIcon = $iconUrl !== null ? trim($iconUrl) : null;
        if ($cleanIcon === '') {
            $cleanIcon = null;
        } elseif ($cleanIcon !== null && mb_strlen($cleanIcon, 'UTF-8') > 255) {
            throw new DomainException('La URL o código del icono no puede superar los 255 caracteres.');
        }

        return [
            'name'        => $cleanName,
            'description' => $cleanDesc,
            'icon_url'    => $cleanIcon,
        ];
    }
}
