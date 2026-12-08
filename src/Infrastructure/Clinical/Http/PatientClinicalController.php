<?php
declare(strict_types=1);

namespace App\Infrastructure\Clinical\Http;

use App\Application\Shared\Audit\AuditService;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Security\AuthMiddleware;
use DateTimeImmutable;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/**
 * Patient directory, patient profiles and clinical timeline.
 */
final class PatientClinicalController
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly AuditService $auditService
    ) {}

    public function list(array $params = []): void
    {
        if (!$this->assertClinicalAccess($params)) {
            return;
        }

        $query = trim((string) ($_GET['search'] ?? $_GET['q'] ?? ''));
        $includeArchived = filter_var($_GET['include_archived'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $onlyWithAllergies = filter_var($_GET['with_allergies'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $withoutUpcomingAppointment = filter_var($_GET['without_upcoming_appointment'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $limit = min(200, max(1, (int) ($_GET['limit'] ?? 50)));
        $offset = max(0, (int) ($_GET['offset'] ?? 0));
        $where = [];
        $bindings = [];

        if (!$includeArchived) {
            $where[] = 'cp.archived_at IS NULL';
        }
        if ($onlyWithAllergies) {
            $where[] = "NULLIF(TRIM(cp.medical_notes_allergies), '') IS NOT NULL";
        }
        if ($query !== '') {
            $where[] = '(CONCAT(u.first_name, \' \', u.last_name) LIKE :name
                OR u.auth_phone LIKE :phone
                OR u.email LIKE :email
                OR cp.document_id LIKE :document)';
            $like = '%' . $query . '%';
            $bindings = [
                ':name' => $like,
                ':phone' => $like,
                ':email' => $like,
                ':document' => $like,
            ];
        }

        $whereSql = $where === [] ? '' : 'WHERE ' . implode(' AND ', $where);
        $havingSql = $withoutUpcomingAppointment ? 'HAVING next_appointment_at IS NULL' : '';
        $sql = "SELECT
                    u.user_id AS client_profile_id,
                    u.first_name,
                    u.last_name,
                    u.auth_phone,
                    u.email,
                    cp.birth_date,
                    cp.document_id,
                    cp.archived_at,
                    cp.medical_notes_allergies,
                    COUNT(DISTINCT a.appointment_id) AS total_appointments,
                    MAX(CASE
                        WHEN a.scheduled_timestamp < NOW()
                         AND ast.status_code IN ('COMPLETED', 'IN_PROGRESS', 'CHECKED_IN')
                        THEN a.scheduled_timestamp
                    END) AS last_appointment_at,
                    MIN(CASE
                        WHEN a.scheduled_timestamp >= NOW()
                         AND ast.status_code IN ('PENDING', 'CONFIRMED', 'CHECKED_IN', 'IN_PROGRESS')
                        THEN a.scheduled_timestamp
                    END) AS next_appointment_at,
                    COUNT(DISTINCT ch.clinical_history_id) AS total_clinical_records
                FROM user u
                INNER JOIN user_role ur ON ur.user_id = u.user_id
                INNER JOIN role r ON r.role_id = ur.role_id AND r.role_code = 'CLIENT'
                LEFT JOIN client_profile cp ON cp.client_profile_id = u.user_id
                LEFT JOIN appointment a ON a.client_profile_id = u.user_id
                LEFT JOIN appointment_status ast ON ast.status_id = a.status_id
                LEFT JOIN clinical_history ch ON ch.client_profile_id = u.user_id
                {$whereSql}
                GROUP BY u.user_id, u.first_name, u.last_name, u.auth_phone, u.email,
                         cp.birth_date, cp.document_id, cp.archived_at, cp.medical_notes_allergies
                {$havingSql}
                ORDER BY (cp.archived_at IS NULL) DESC, last_appointment_at DESC, u.first_name ASC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($bindings as $key => $value) {
            $stmt->bindValue($key, $value, PDO::PARAM_STR);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['client_profile_id'] = (int) $row['client_profile_id'];
            $row['full_name'] = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
            $row['total_appointments'] = (int) $row['total_appointments'];
            $row['total_clinical_records'] = (int) $row['total_clinical_records'];
        }
        unset($row);

        ResponseHelper::json(
            200,
            true,
            'Directorio de pacientes obtenido exitosamente.',
            $rows,
            [
                'limit' => $limit,
                'offset' => $offset,
                'has_more' => count($rows) === $limit,
            ]
        );
    }

    public function show(array $params = []): void
    {
        if (!$this->assertClinicalAccess($params)) {
            return;
        }

        $clientId = $this->patientId($params);
        if ($clientId === null) {
            return;
        }

        $patient = $this->findPatient($clientId);
        if ($patient === null) {
            $this->notFound($clientId);
            return;
        }
        $patient['client_profile_id'] = (int) $patient['client_profile_id'];
        $patient['full_name'] = trim(($patient['first_name'] ?? '') . ' ' . ($patient['last_name'] ?? ''));

        $histSql = "SELECT
                        a.appointment_id,
                        a.scheduled_timestamp,
                        a.final_price,
                        ast.status_code,
                        ast.label AS status_label,
                        COALESCE(
                            (SELECT GROUP_CONCAT(s2.name ORDER BY aps.service_order SEPARATOR ' · ')
                             FROM appointment_service aps
                             INNER JOIN service s2 ON s2.service_id = aps.service_id
                             WHERE aps.appointment_id = a.appointment_id),
                            s.name,
                            'Consulta'
                        ) AS service_name,
                        (SELECT GROUP_CONCAT(s3.name SEPARATOR ' · ')
                         FROM appointment_service_extra ase
                         INNER JOIN service s3 ON s3.service_id = ase.service_id
                         WHERE ase.appointment_id = a.appointment_id
                           AND ase.status <> 'CANCELLED') AS extra_service_names,
                        TRIM(CONCAT_WS(' ', u_prof.first_name, u_prof.last_name)) AS professional_name,
                        ch.clinical_history_id,
                        ch.anamnesis,
                        ch.diagnostico,
                        ch.tratamiento_plan,
                        ch.observaciones_evolucion,
                        ch.fotos_antes_despues,
                        ch.firmado_por_cliente,
                        ch.firmado_por_especialista,
                        ch.updated_at AS clinical_updated_at,
                        inv.invoice_id,
                        inv.invoice_number,
                        inv.grand_total,
                        inv.billing_status,
                        rating.score AS service_rating,
                        rating.comments AS service_rating_comments
                    FROM appointment a
                    JOIN appointment_status ast ON ast.status_id = a.status_id
                    LEFT JOIN service s ON s.service_id = a.service_id
                    LEFT JOIN user u_prof ON u_prof.user_id = a.professional_profile_id
                    LEFT JOIN clinical_history ch ON ch.appointment_id = a.appointment_id
                    LEFT JOIN invoice inv ON inv.appointment_id = a.appointment_id
                    LEFT JOIN service_rating rating
                        ON rating.appointment_id = a.appointment_id
                       AND rating.client_profile_id = a.client_profile_id
                       AND rating.is_visible = 1
                    WHERE a.client_profile_id = :clientId
                    ORDER BY a.scheduled_timestamp DESC";

        $stmt = $this->pdo->prepare($histSql);
        $stmt->bindValue(':clientId', $clientId, PDO::PARAM_INT);
        $stmt->execute();
        $timeline = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($timeline as &$item) {
            $item['appointment_id'] = (int) $item['appointment_id'];
            $item['final_price'] = (float) $item['final_price'];
            $item['clinical_history_id'] = $item['clinical_history_id'] !== null
                ? (int) $item['clinical_history_id']
                : null;
            $item['invoice_id'] = $item['invoice_id'] !== null ? (int) $item['invoice_id'] : null;
            $item['grand_total'] = $item['grand_total'] !== null ? (float) $item['grand_total'] : null;
            if (!empty($item['extra_service_names'])) {
                $item['service_name'] .= ' · ' . $item['extra_service_names'];
            }
            $item['fotos_antes_despues'] = !empty($item['fotos_antes_despues'])
                ? (json_decode((string) $item['fotos_antes_despues'], true) ?: [])
                : [];
        }
        unset($item);

        $mediaIds = [];
        foreach ($timeline as $item) {
            foreach ($item['fotos_antes_despues'] as $photo) {
                if (!is_array($photo)) {
                    continue;
                }
                $mediaId = (int) ($photo['media_id'] ?? 0);
                if ($mediaId > 0) {
                    $mediaIds[$mediaId] = $mediaId;
                }
            }
        }
        if ($mediaIds !== []) {
            $placeholders = implode(', ', array_fill(0, count($mediaIds), '?'));
            $mediaStmt = $this->pdo->prepare(
                "SELECT media_id, media_type, source_type, url_or_path
                 FROM media_asset
                 WHERE media_type = 'IMAGE' AND media_id IN ({$placeholders})"
            );
            $mediaStmt->execute(array_values($mediaIds));
            $mediaById = [];
            foreach ($mediaStmt->fetchAll(PDO::FETCH_ASSOC) as $media) {
                $path = (string) $media['url_or_path'];
                if ($media['source_type'] === 'LOCAL_UPLOAD') {
                    $media['display_url'] = \App\Infrastructure\Shared\Utils\AppPath::url('/' . ltrim($path, '/'));
                } elseif (filter_var($path, FILTER_VALIDATE_URL) && str_starts_with(strtolower($path), 'https://')) {
                    $media['display_url'] = $path;
                } else {
                    continue;
                }
                $mediaById[(int) $media['media_id']] = $media;
            }
            foreach ($timeline as &$item) {
                foreach ($item['fotos_antes_despues'] as &$photo) {
                    if (!is_array($photo)) {
                        continue;
                    }
                    $media = $mediaById[(int) ($photo['media_id'] ?? 0)] ?? null;
                    if ($media !== null) {
                        $photo['display_url'] = $media['display_url'];
                    }
                }
                unset($photo);
            }
            unset($item);
        }

        ResponseHelper::json(200, true, 'Ficha clínica del paciente obtenida.', [
            'patient' => $patient,
            'timeline' => $timeline,
        ]);
    }

    public function create(array $params = []): void
    {
        if (!$this->assertClinicalAccess($params)) {
            return;
        }
        $body = $this->requestBody();
        if ($body === null) {
            return;
        }

        $firstName = trim((string) ($body['first_name'] ?? ''));
        $lastName = trim((string) ($body['last_name'] ?? ''));
        $email = trim((string) ($body['email'] ?? ''));
        $phone = trim((string) ($body['auth_phone'] ?? $body['phone'] ?? $body['phone_number'] ?? ''));
        if ($firstName === '' || $lastName === '' || $email === '' || $phone === '') {
            ResponseHelper::json(422, false, 'Nombre, apellido, correo y teléfono son obligatorios.');
            return;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
            ResponseHelper::json(422, false, 'El correo electrónico no es válido.');
            return;
        }
        if (mb_strlen($firstName) > 100 || mb_strlen($lastName) > 100 || mb_strlen($phone) > 20) {
            ResponseHelper::json(422, false, 'Uno o más datos superan la longitud permitida.');
            return;
        }
        $birthDate = $this->validatedBirthDate($body['birth_date'] ?? null);
        if ($birthDate === false) {
            ResponseHelper::json(422, false, 'La fecha de nacimiento debe tener formato AAAA-MM-DD.');
            return;
        }
        $profile = $this->profileFields($body, true);
        if ($profile === null) {
            return;
        }

        $roleStmt = $this->pdo->prepare("SELECT role_id FROM role WHERE role_code = 'CLIENT' LIMIT 1");
        $roleStmt->execute();
        $roleId = $roleStmt->fetchColumn();
        if ($roleId === false) {
            throw new RuntimeException('No existe el rol CLIENT necesario para registrar pacientes.');
        }

        $temporarySecret = bin2hex(random_bytes(32));
        $passwordHash = password_hash($temporarySecret, PASSWORD_DEFAULT);

        try {
            $this->pdo->beginTransaction();
            $stmt = $this->pdo->prepare(
                "INSERT INTO user (email, password_hash, auth_phone, first_name, last_name, account_status)
                 VALUES (?, ?, ?, ?, ?, 'PENDING_VERIFICATION')"
            );
            $stmt->execute([$email, $passwordHash, $phone, $firstName, $lastName]);
            $clientId = (int) $this->pdo->lastInsertId();

            $stmt = $this->pdo->prepare(
                'INSERT INTO user_role (user_id, role_id) VALUES (?, ?)'
            );
            $stmt->execute([$clientId, (int) $roleId]);

            $columns = ['client_profile_id', 'birth_date', ...array_keys($profile)];
            $values = [$clientId, $birthDate, ...array_values($profile)];
            $placeholders = implode(', ', array_fill(0, count($columns), '?'));
            $stmt = $this->pdo->prepare(
                'INSERT INTO client_profile (' . implode(', ', $columns) . ") VALUES ({$placeholders})"
            );
            $stmt->execute($values);
            $this->pdo->commit();
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($this->isDuplicateKey($e)) {
                ResponseHelper::json(409, false, 'El correo, teléfono o documento ya está registrado.');
                return;
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        $actorId = (int) ($params['auth_user']['user_id'] ?? 0);
        $this->auditService->recordCreation($actorId, 'CREATE', 'client_profile', $clientId, [
            'email' => $email,
            'auth_phone' => $phone,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'document_id' => $profile['document_id'],
        ]);

        ResponseHelper::json(201, true, 'Paciente registrado. El acceso a la PWA queda pendiente de verificación.', [
            'client_profile_id' => $clientId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'auth_phone' => $phone,
            'account_status' => 'PENDING_VERIFICATION',
        ]);
    }

    public function update(array $params = []): void
    {
        if (!$this->assertClinicalAccess($params)) {
            return;
        }
        $clientId = $this->patientId($params);
        if ($clientId === null) {
            return;
        }
        $body = $this->requestBody();
        if ($body === null) {
            return;
        }

        $old = $this->findPatient($clientId);
        if ($old === null) {
            $this->notFound($clientId);
            return;
        }

        $userUpdates = [];
        foreach (['first_name', 'last_name'] as $field) {
            if (array_key_exists($field, $body)) {
                $value = trim((string) $body[$field]);
                if (($field === 'first_name' && $value === '') || mb_strlen($value) > 100) {
                    ResponseHelper::json(422, false, 'El nombre es obligatorio y nombre/apellido deben tener hasta 100 caracteres.');
                    return;
                }
                $userUpdates[$field] = $value;
            }
        }
        if (array_key_exists('email', $body)) {
            $email = trim((string) $body['email']);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 191) {
                ResponseHelper::json(422, false, 'El correo electrónico no es válido.');
                return;
            }
            $userUpdates['email'] = $email;
        }
        foreach (['auth_phone', 'phone', 'phone_number'] as $phoneField) {
            if (array_key_exists($phoneField, $body)) {
                $phone = trim((string) $body[$phoneField]);
                if ($phone === '' || mb_strlen($phone) > 20) {
                    ResponseHelper::json(422, false, 'El teléfono es obligatorio y debe tener hasta 20 caracteres.');
                    return;
                }
                $userUpdates['auth_phone'] = $phone;
                break;
            }
        }

        $profileUpdates = $this->profileFields($body, false);
        if ($profileUpdates === null) {
            return;
        }
        if (array_key_exists('birth_date', $body)) {
            $birthDate = $this->validatedBirthDate($body['birth_date']);
            if ($birthDate === false) {
                ResponseHelper::json(422, false, 'La fecha de nacimiento debe tener formato AAAA-MM-DD.');
                return;
            }
            $profileUpdates['birth_date'] = $birthDate;
        }
        if ($userUpdates === [] && $profileUpdates === []) {
            ResponseHelper::json(422, false, 'No se recibieron campos para actualizar.');
            return;
        }

        try {
            $this->pdo->beginTransaction();
            if ($userUpdates !== []) {
                $sets = array_map(static fn(string $field): string => "`{$field}` = ?", array_keys($userUpdates));
                $stmt = $this->pdo->prepare(
                    'UPDATE user SET ' . implode(', ', $sets) . ', updated_at = NOW() WHERE user_id = ?'
                );
                $stmt->execute([...array_values($userUpdates), $clientId]);
            }
            if ($profileUpdates !== []) {
                $columns = ['client_profile_id', ...array_keys($profileUpdates)];
                $values = [$clientId, ...array_values($profileUpdates)];
                $updates = [];
                foreach (array_keys($profileUpdates) as $field) {
                    $updates[] = "`{$field}` = VALUES(`{$field}`)";
                }
                $stmt = $this->pdo->prepare(
                    'INSERT INTO client_profile (' . implode(', ', $columns) . ') VALUES (' .
                    implode(', ', array_fill(0, count($columns), '?')) . ')
                     ON DUPLICATE KEY UPDATE ' . implode(', ', $updates) . ', updated_at = NOW()'
                );
                $stmt->execute($values);
            }
            $this->pdo->commit();
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            if ($this->isDuplicateKey($e)) {
                ResponseHelper::json(409, false, 'El correo, teléfono o documento ya está registrado.');
                return;
            }
            throw $e;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }

        $newValues = [...$userUpdates, ...$profileUpdates];
        $this->auditService->recordMutation(
            (int) ($params['auth_user']['user_id'] ?? 0),
            'UPDATE',
            'client_profile',
            $clientId,
            $old,
            $newValues
        );

        ResponseHelper::json(200, true, 'Ficha del paciente actualizada.', [
            'client_profile_id' => $clientId,
        ]);
    }

    public function archive(array $params = []): void
    {
        $this->setArchived($params, true);
    }

    public function restore(array $params = []): void
    {
        $this->setArchived($params, false);
    }

    private function setArchived(array $params, bool $archive): void
    {
        if (!$this->assertClinicalAccess($params)) {
            return;
        }
        $clientId = $this->patientId($params);
        if ($clientId === null) {
            return;
        }
        $patient = $this->findPatient($clientId);
        if ($patient === null) {
            $this->notFound($clientId);
            return;
        }

        $newArchivedAt = $archive ? date('Y-m-d H:i:s') : null;
        $stmt = $this->pdo->prepare(
            'UPDATE client_profile SET archived_at = :archived_at, updated_at = NOW()
             WHERE client_profile_id = :id'
        );
        $stmt->bindValue(':archived_at', $newArchivedAt, $newArchivedAt === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':id', $clientId, PDO::PARAM_INT);
        $stmt->execute();
        $profileStmt = $this->pdo->prepare(
            'INSERT INTO client_profile (client_profile_id, birth_date, archived_at)
             VALUES (?, NULL, ?)
             ON DUPLICATE KEY UPDATE archived_at = VALUES(archived_at), updated_at = NOW()'
        );
        $profileStmt->execute([$clientId, $newArchivedAt]);

        $this->auditService->recordMutation(
            (int) ($params['auth_user']['user_id'] ?? 0),
            $archive ? 'ARCHIVE' : 'RESTORE',
            'client_profile',
            $clientId,
            ['archived_at' => $patient['archived_at']],
            ['archived_at' => $newArchivedAt]
        );
        ResponseHelper::json(200, true, $archive
            ? 'Paciente archivado. Su historial clínico y financiero se conserva.'
            : 'Paciente reactivado.');
    }

    private function profileFields(array $body, bool $includeEmpty): ?array
    {
        $fields = [
            'document_id',
            'medical_notes_allergies',
            'previous_interventions',
            'contraindications_notes',
            'consumption_preferences',
        ];
        $result = [];
        foreach ($fields as $field) {
            if (!$includeEmpty && !array_key_exists($field, $body)) {
                continue;
            }
            $value = trim((string) ($body[$field] ?? ''));
            $result[$field] = $value === '' ? null : $value;
        }
        if (isset($result['document_id']) && mb_strlen((string) $result['document_id']) > 50) {
            ResponseHelper::json(422, false, 'El documento no puede superar 50 caracteres.');
            return null;
        }
        return $result;
    }

    private function validatedBirthDate(mixed $value): string|null|false
    {
        $date = trim((string) ($value ?? ''));
        if ($date === '') {
            return null;
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $parsed !== false && $parsed->format('Y-m-d') === $date ? $date : false;
    }

    private function requestBody(): ?array
    {
        $raw = file_get_contents('php://input');
        $body = json_decode($raw ?: '', true);
        if (!is_array($body)) {
            ResponseHelper::json(400, false, 'El cuerpo JSON de la petición no es válido.');
            return null;
        }
        return $body;
    }

    private function findPatient(int $clientId): array|null
    {
        $stmt = $this->pdo->prepare(
            "SELECT u.user_id AS client_profile_id, u.first_name, u.last_name, u.auth_phone, u.email,
                    u.account_status, cp.birth_date, cp.document_id, cp.archived_at,
                    cp.medical_notes_allergies, cp.previous_interventions,
                    cp.contraindications_notes, cp.consumption_preferences,
                    (SELECT MAX(a.scheduled_timestamp)
                     FROM appointment a
                     INNER JOIN appointment_status ast ON ast.status_id = a.status_id
                     WHERE a.client_profile_id = u.user_id
                       AND a.scheduled_timestamp < NOW()
                       AND ast.status_code IN ('COMPLETED', 'IN_PROGRESS', 'CHECKED_IN')) AS last_appointment_at,
                    (SELECT MIN(a.scheduled_timestamp)
                     FROM appointment a
                     INNER JOIN appointment_status ast ON ast.status_id = a.status_id
                     WHERE a.client_profile_id = u.user_id
                       AND a.scheduled_timestamp >= NOW()
                       AND ast.status_code IN ('PENDING', 'CONFIRMED', 'CHECKED_IN', 'IN_PROGRESS')) AS next_appointment_at
             FROM user u
             INNER JOIN user_role ur ON ur.user_id = u.user_id
             INNER JOIN role r ON r.role_id = ur.role_id AND r.role_code = 'CLIENT'
             LEFT JOIN client_profile cp ON cp.client_profile_id = u.user_id
             WHERE u.user_id = :id
             LIMIT 1"
        );
        $stmt->bindValue(':id', $clientId, PDO::PARAM_INT);
        $stmt->execute();
        $patient = $stmt->fetch(PDO::FETCH_ASSOC);
        return $patient === false ? null : $patient;
    }

    private function patientId(array $params): ?int
    {
        $clientId = (int) ($params['id'] ?? 0);
        if ($clientId > 0) {
            return $clientId;
        }
        GlobalExceptionHandler::emitRfc7807Response(
            400,
            'https://carolinamoraestetica.com/errors/invalid-id',
            'ID inválido',
            'El ID del paciente debe ser un entero positivo.',
            '/api/v1/clinical/patients'
        );
        return null;
    }

    private function notFound(int $clientId): void
    {
        GlobalExceptionHandler::emitRfc7807Response(
            404,
            'https://carolinamoraestetica.com/errors/not-found',
            'Paciente no encontrado',
            'No se encontró ningún paciente con el ID indicado.',
            '/api/v1/clinical/patients/' . $clientId
        );
    }

    private function isDuplicateKey(PDOException $exception): bool
    {
        return (int) ($exception->errorInfo[1] ?? 0) === 1062;
    }

    private function assertClinicalAccess(array $params): bool
    {
        $authUser = $params['auth_user'] ?? null;
        if ($authUser === null || !isset($authUser['user_id'])) {
            GlobalExceptionHandler::emitRfc7807Response(
                401,
                'https://carolinamoraestetica.com/errors/unauthorized',
                'No autorizado',
                'Se requiere autenticación.',
                '/api/v1/clinical/patients'
            );
            return false;
        }

        $roles = (array) ($authUser['roles'] ?? []);
        if (array_intersect($roles, AuthMiddleware::CLINICAL_ROLES) === [] && !in_array('RECEPTIONIST', $roles, true)) {
            GlobalExceptionHandler::emitRfc7807Response(
                403,
                'https://carolinamoraestetica.com/errors/forbidden',
                'Acceso denegado',
                'No tienes permisos para gestionar fichas clínicas de pacientes.',
                '/api/v1/clinical/patients'
            );
            return false;
        }
        return true;
    }
}
