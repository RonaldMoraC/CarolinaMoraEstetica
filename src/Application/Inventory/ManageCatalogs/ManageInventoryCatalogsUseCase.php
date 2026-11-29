<?php
declare(strict_types=1);

namespace App\Application\Inventory\ManageCatalogs;

use App\Application\Shared\Audit\AuditService;
use App\Domain\Inventory\Repositories\InventoryCatalogRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Errors\Exceptions\ConflictException;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;

/**
 * ManageInventoryCatalogsUseCase
 *
 * Caso de Uso unificado para el CRUD de Categorías de Productos, Marcas y Proveedores.
 * Cumple:
 *  - Skill 1: Tipado estricto e inyección de dependencias por constructor.
 *  - Skill 9: Auditoría forense en system_audit_log.
 */
class ManageInventoryCatalogsUseCase
{
    private const VALID_TYPES = [
        InventoryCatalogRepositoryInterface::TYPE_CATEGORIES,
        InventoryCatalogRepositoryInterface::TYPE_BRANDS,
        InventoryCatalogRepositoryInterface::TYPE_SUPPLIERS,
    ];

    private const ENTITY_TABLE_MAP = [
        InventoryCatalogRepositoryInterface::TYPE_CATEGORIES => 'product_category',
        InventoryCatalogRepositoryInterface::TYPE_BRANDS     => 'product_brand',
        InventoryCatalogRepositoryInterface::TYPE_SUPPLIERS  => 'product_supplier',
    ];

    public function __construct(
        private readonly InventoryCatalogRepositoryInterface $catalogRepository,
        private readonly ?AuditService $auditService = null
    ) {}

    /**
     * Lista todos los registros de un tipo o de los tres catálogos si $type === 'all'.
     *
     * @return array<string, mixed>
     */
    public function list(string $type): array
    {
        if ($type === 'all') {
            return [
                'categories' => $this->catalogRepository->findAllWithProductCount(InventoryCatalogRepositoryInterface::TYPE_CATEGORIES),
                'brands'     => $this->catalogRepository->findAllWithProductCount(InventoryCatalogRepositoryInterface::TYPE_BRANDS),
                'suppliers'  => $this->catalogRepository->findAllWithProductCount(InventoryCatalogRepositoryInterface::TYPE_SUPPLIERS),
            ];
        }

        $this->assertValidType($type);
        return $this->catalogRepository->findAllWithProductCount($type);
    }

    /**
     * Crea un registro en el catálogo indicado.
     *
     * @param string               $type
     * @param array<string, mixed> $input
     * @param int|null             $actorId
     * @return array<string, mixed>
     */
    public function create(string $type, array $input, ?int $actorId = null): array
    {
        $this->assertValidType($type);
        $data = $this->validateAndNormalize($type, $input);

        $existing = $this->catalogRepository->findByName($type, $data['name']);
        if ($existing !== null) {
            throw new ConflictException("Ya existe un registro con el nombre '{$data['name']}'.");
        }

        $newId = $this->catalogRepository->create($type, $data);
        if ($newId <= 0) {
            throw new DomainException('No fue posible registrar el elemento en el catálogo.');
        }

        $created = $this->catalogRepository->findById($type, $newId) ?? array_merge(
            ['id' => $newId, 'products_count' => 0],
            $data
        );

        $this->auditService?->recordCreation(
            actorId: $actorId,
            action: 'INVENTORY_CATALOG_CREATED',
            entityType: self::ENTITY_TABLE_MAP[$type],
            entityId: $newId,
            newValues: $created
        );

        return $created;
    }

    /**
     * Actualiza un registro existente.
     *
     * @param string               $type
     * @param int                  $id
     * @param array<string, mixed> $input
     * @param int|null             $actorId
     * @return array<string, mixed>
     */
    public function update(string $type, int $id, array $input, ?int $actorId = null): array
    {
        $this->assertValidType($type);
        if ($id <= 0) {
            throw new DomainException('El identificador del registro debe ser válido.');
        }

        $existing = $this->catalogRepository->findById($type, $id);
        if ($existing === null) {
            throw new NotFoundException("El registro con ID {$id} no fue encontrado.");
        }

        $data = $this->validateAndNormalize($type, $input);

        $duplicate = $this->catalogRepository->findByName($type, $data['name']);
        if ($duplicate !== null && (int) $duplicate['id'] !== $id) {
            throw new ConflictException("Ya existe otro registro con el nombre '{$data['name']}'.");
        }

        $this->catalogRepository->update($type, $id, $data);

        $updated = $this->catalogRepository->findById($type, $id) ?? array_merge($existing, $data);

        $this->auditService?->recordMutation(
            actorId: $actorId,
            action: 'INVENTORY_CATALOG_UPDATED',
            entityType: self::ENTITY_TABLE_MAP[$type],
            entityId: $id,
            oldValues: $existing,
            newValues: $updated
        );

        return $updated;
    }

    /**
     * Elimina de forma segura un registro protegiendo las relaciones en product.
     *
     * @return array{deleted_item: array<string, mixed>, affected_products_count: int, mode: string, target_item: array<string, mixed>|null}
     */
    public function delete(
        string $type,
        int $id,
        ?int $reassignToId = null,
        bool $unassign = false,
        ?int $actorId = null
    ): array {
        $this->assertValidType($type);
        if ($id <= 0) {
            throw new DomainException('El identificador del registro debe ser válido.');
        }

        $result = $this->catalogRepository->deleteSafely($type, $id, $reassignToId, $unassign);

        $this->auditService?->record(
            actorId: $actorId,
            action: 'INVENTORY_CATALOG_DELETED',
            entityType: self::ENTITY_TABLE_MAP[$type],
            entityId: $id,
            oldValues: $result['deleted_item'],
            newValues: [
                'mode'                    => $result['mode'],
                'affected_products_count' => $result['affected_products_count'],
                'target_item'             => $result['target_item'],
            ]
        );

        return $result;
    }

    private function assertValidType(string $type): void
    {
        if (!in_array($type, self::VALID_TYPES, true)) {
            throw new DomainException("Tipo de catálogo no válido: '{$type}'.");
        }
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, ?string>
     */
    private function validateAndNormalize(string $type, array $input): array
    {
        $rawName = (string) ($input['name'] ?? '');
        $name = trim(preg_replace('/\s+/', ' ', $rawName) ?? '');
        $nameLen = mb_strlen($name, 'UTF-8');
        $maxNameLen = $type === InventoryCatalogRepositoryInterface::TYPE_SUPPLIERS ? 150 : 100;

        if ($name === '' || $nameLen < 2) {
            throw new DomainException('El nombre es obligatorio y debe tener al menos 2 caracteres.');
        }
        if ($nameLen > $maxNameLen) {
            throw new DomainException("El nombre no puede superar los {$maxNameLen} caracteres.");
        }

        if ($type === InventoryCatalogRepositoryInterface::TYPE_CATEGORIES) {
            $desc = $this->normalizeOptional($input['description'] ?? null, 1000, 'La descripción');
            return [
                'name'        => $name,
                'description' => $desc,
            ];
        }

        if ($type === InventoryCatalogRepositoryInterface::TYPE_BRANDS) {
            return ['name' => $name];
        }

        // Proveedores
        $taxId       = $this->normalizeOptional($input['tax_id'] ?? null, 30, 'El NIT / identificación fiscal');
        $contactName = $this->normalizeOptional($input['contact_name'] ?? null, 100, 'El nombre de contacto');
        $phone       = $this->normalizeOptional($input['phone'] ?? null, 20, 'El teléfono');
        $email       = $this->normalizeOptional($input['email'] ?? null, 100, 'El correo electrónico');
        $address     = $this->normalizeOptional($input['address'] ?? null, 255, 'La dirección');
        $notes       = $this->normalizeOptional($input['notes'] ?? null, 500, 'Las observaciones');

        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException('El correo electrónico del proveedor no tiene un formato válido.');
        }

        return [
            'name'         => $name,
            'tax_id'       => $taxId,
            'contact_name' => $contactName,
            'phone'        => $phone,
            'email'        => $email,
            'address'      => $address,
            'notes'        => $notes,
        ];
    }

    private function normalizeOptional(mixed $value, int $maxLength, string $fieldLabel): ?string
    {
        if ($value === null) {
            return null;
        }
        $trimmed = trim((string) $value);
        if ($trimmed === '') {
            return null;
        }
        if (mb_strlen($trimmed, 'UTF-8') > $maxLength) {
            throw new DomainException("{$fieldLabel} no puede superar los {$maxLength} caracteres.");
        }
        return $trimmed;
    }
}
