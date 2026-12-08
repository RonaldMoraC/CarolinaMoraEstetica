<?php
declare(strict_types=1);

namespace App\Infrastructure\Clinical\Http;

use App\Application\Shared\Audit\AuditService;
use App\Infrastructure\Shared\Errors\GlobalExceptionHandler;
use App\Infrastructure\Shared\Helpers\ResponseHelper;
use App\Infrastructure\Shared\Security\AuthMiddleware;
use PDO;

/**
 * PatientClinicalController — Directorio Clínico de Pacientes y Antecedentes
 *
 * GET /api/v1/clinical/patients        → Listar pacientes con búsqueda y resumen clínico
 * GET /api/v1/clinical/patients/{id}   → Ficha completa: datos, alergias, intervenciones previas, historial de citas y fotos
 * PUT /api/v1/clinical/patients/{id}   → Actualizar alergias, intervenciones previas y contraindicaciones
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

        $q = trim((string) ($_GET['search'] ?? $_GET['q'] ?? ''));

        $sql = "SELECT
                    u.user_id AS client_profile_id,
                    u.first_name,
                    u.last_name,
                    u.auth_phone,
                    u.email,
                    cp.birth_date,
                    cp.medical_notes_allergies,
                    cp.previous_interventions,
                    cp.contraindications_notes,
                    COUNT(DISTINCT a.appointment_id) AS total_appointments,
                    MAX(a.scheduled_timestamp) AS last_appointment_at,
                    COUNT(DISTINCT ch.clinical_history_id) AS total_clinical_records
                FROM user u
                INNER JOIN user_role ur ON ur.user_id = u.user_id
                INNER JOIN role r ON r.role_id = ur.role_id AND r.role_code = 'CLIENT'
                LEFT JOIN client_profile cp ON cp.client_profile_id = u.user_id
                LEFT JOIN appointment a ON a.client_profile_id = u.user_id
                LEFT JOIN clinical_history ch ON ch.client_profile_id = u.user_id";

        $bindings = [];
        if ($q !== '') {
            $sql .= " WHERE (CONCAT(u.first_name, ' ', u.last_name) LIKE :q OR u.auth_phone LIKE :q2 OR u.email LIKE :q3)";
            $like = '%' . $q . '%';
            $bindings[':q'] = $like;
            $bindings[':q2'] = $like;
            $bindings[':q3'] = $like;
        }

        $sql .= " GROUP BY u.user_id, u.first_name, u.last_name, u.auth_phone, u.email,
                           cp.birth_date, cp.medical_notes_allergies, cp.previous_interventions, cp.contraindications_notes
                  ORDER BY last_appointment_at DESC, u.first_name ASC
                  LIMIT 100";

        $stmt = $this->pdo->prepare($sql);
        foreach ($bindings as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['client_profile_id'] = (int) $row['client_profile_id'];
            $row['full_name'] = trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''));
            $row['total_appointments'] = (int) $row['total_appointments'];
            $row['total_clinical_records'] = (int) $row['total_clinical_records'];
        }
        unset($row);

        ResponseHelper::json(200, true, 'Directorio de pacientes obtenido exitosamente.', $rows);
    }

    public function show(array $params = []): void
    {
        if (!$this->assertClinicalAccess($params)) {
            return;
        }

        $clientId = (int) ($params['id'] ?? 0);
        if ($clientId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                400,
                'https://carolinamoraestetica.com/errors/invalid-id',
                'ID inválido',
                'El ID del paciente debe ser un entero positivo.',
                '/api/v1/clinical/patients'
            );
            return;
        }

        $stmt = $this->pdo->prepare(
            "SELECT u.user_id AS client_profile_id, u.first_name, u.last_name, u.auth_phone, u.email,
                    cp.birth_date, cp.medical_notes_allergies, cp.previous_interventions,
                    cp.contraindications_notes, cp.consumption_preferences
             FROM user u
             LEFT JOIN client_profile cp ON cp.client_profile_id = u.user_id
             WHERE u.user_id = :id LIMIT 1"
        );
        $stmt->bindValue(':id', $clientId, PDO::PARAM_INT);
        $stmt->execute();
        $patient = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($patient === false) {
            GlobalExceptionHandler::emitRfc7807Response(
                404,
                'https://carolinamoraestetica.com/errors/not-found',
                'Paciente no encontrado',
                'No se encontró ningún paciente con el ID indicado.',
                '/api/v1/clinical/patients/' . $clientId
            );
            return;
        }

        $patient['client_profile_id'] = (int) $patient['client_profile_id'];
        $patient['full_name'] = trim(($patient['first_name'] ?? '') . ' ' . ($patient['last_name'] ?? ''));

        // Historial cronológico de citas + historia clínica + factura (Skill 12: 1 query con JOINs)
        $histSql = "SELECT
                        a.appointment_id,
                        a.scheduled_timestamp,
                        a.final_price,
                        ast.status_code,
                        ast.label AS status_label,
                        s.name AS primary_service_name,
                        TRIM(CONCAT_WS(' ', u_prof.first_name, u_prof.last_name)) AS professional_name,
                        ch.clinical_history_id,
                        ch.anamnesis,
                        ch.diagnostico,
                        ch.tratamiento_plan,
                        ch.observaciones_evolucion,
                        ch.fotos_antes_despues,
                        ch.updated_at AS clinical_updated_at,
                        inv.invoice_id,
                        inv.invoice_number,
                        inv.grand_total,
                        inv.billing_status
                    FROM appointment a
                    JOIN appointment_status ast ON ast.status_id = a.status_id
                    LEFT JOIN service s ON s.service_id = a.service_id
                    LEFT JOIN user u_prof ON u_prof.user_id = a.professional_profile_id
                    LEFT JOIN clinical_history ch ON ch.appointment_id = a.appointment_id
                    LEFT JOIN invoice inv ON inv.appointment_id = a.appointment_id
                    WHERE a.client_profile_id = :clientId
                    ORDER BY a.scheduled_timestamp DESC";

        $hStmt = $this->pdo->prepare($histSql);
        $hStmt->bindValue(':clientId', $clientId, PDO::PARAM_INT);
        $hStmt->execute();
        $timeline = $hStmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($timeline as &$item) {
            $item['appointment_id'] = (int) $item['appointment_id'];
            $item['final_price'] = (float) $item['final_price'];
            $item['clinical_history_id'] = $item['clinical_history_id'] !== null ? (int) $item['clinical_history_id'] : null;
            $item['invoice_id'] = $item['invoice_id'] !== null ? (int) $item['invoice_id'] : null;
            $item['grand_total'] = $item['grand_total'] !== null ? (float) $item['grand_total'] : null;
            $item['fotos_antes_despues'] = !empty($item['fotos_antes_despues'])
                ? (json_decode((string) $item['fotos_antes_despues'], true) ?: [])
                : [];
        }
        unset($item);

        ResponseHelper::json(200, true, 'Ficha clínica del paciente obtenida.', [
            'patient'  => $patient,
            'timeline' => $timeline,
        ]);
    }

    public function updateClinicalProfile(array $params = []): void
    {
        if (!$this->assertClinicalAccess($params)) {
            return;
        }

        $clientId = (int) ($params['id'] ?? 0);
        if ($clientId <= 0) {
            GlobalExceptionHandler::emitRfc7807Response(
                400,
                'https://carolinamoraestetica.com/errors/invalid-id',
                'ID inválido',
                'El ID del paciente debe ser un entero positivo.',
                '/api/v1/clinical/patients'
            );
            return;
        }

        $raw = file_get_contents('php://input');
        $body = json_decode($raw ?: '', true) ?? [];

        $allergies = isset($body['medical_notes_allergies']) ? trim((string) $body['medical_notes_allergies']) : null;
        $interventions = isset($body['previous_interventions']) ? trim((string) $body['previous_interventions']) : null;
        $contraindications = isset($body['contraindications_notes']) ? trim((string) $body['contraindications_notes']) : null;

        // Obtener estado previo para auditoría (Skill 9)
        $prevStmt = $this->pdo->prepare(
            "SELECT medical_notes_allergies, previous_interventions, contraindications_notes
             FROM client_profile WHERE client_profile_id = :id LIMIT 1"
        );
        $prevStmt->bindValue(':id', $clientId, PDO::PARAM_INT);
        $prevStmt->execute();
        $oldValues = $prevStmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $sql = "INSERT INTO client_profile (
                    client_profile_id, birth_date, medical_notes_allergies, previous_interventions, contraindications_notes
                ) VALUES (
                    :id, '1990-01-01', :allergies, :interventions, :contraindications
                ) ON DUPLICATE KEY UPDATE
                    medical_notes_allergies = VALUES(medical_notes_allergies),
                    previous_interventions = VALUES(previous_interventions),
                    contraindications_notes = VALUES(contraindications_notes),
                    updated_at = NOW()";

        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':id', $clientId, PDO::PARAM_INT);
        $stmt->bindValue(':allergies', $allergies === '' ? null : $allergies, $allergies === '' || $allergies === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':interventions', $interventions === '' ? null : $interventions, $interventions === '' || $interventions === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->bindValue(':contraindications', $contraindications === '' ? null : $contraindications, $contraindications === '' || $contraindications === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $stmt->execute();

        $actorId = (int) ($params['auth_user']['user_id'] ?? 0);
        $this->auditService->recordMutation(
            actorId: $actorId,
            action: 'UPDATE',
            entityType: 'client_profile',
            entityId: $clientId,
            oldValues: $oldValues,
            newValues: [
                'medical_notes_allergies' => $allergies,
                'previous_interventions' => $interventions,
                'contraindications_notes' => $contraindications,
            ]
        );

        ResponseHelper::json(200, true, 'Antecedentes clínicos del paciente actualizados.', [
            'client_profile_id' => $clientId,
            'medical_notes_allergies' => $allergies,
            'previous_interventions' => $interventions,
            'contraindications_notes' => $contraindications,
        ]);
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
                'No tienes permisos para acceder a las fichas clínicas de pacientes.',
                '/api/v1/clinical/patients'
            );
            return false;
        }

        return true;
    }
}
