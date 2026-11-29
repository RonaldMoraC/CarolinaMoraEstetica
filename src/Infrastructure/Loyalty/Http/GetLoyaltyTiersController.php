<?php
declare(strict_types=1);

namespace App\Infrastructure\Loyalty\Http;

use App\Infrastructure\Shared\Helpers\ResponseHelper;
use PDO;

/**
 * GetLoyaltyTiersController
 * 
 * Endpoint para obtener la configuración dinámica de niveles de lealtad.
 * GET /api/v1/loyalty/tiers
 */
final class GetLoyaltyTiersController
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function handle(): void
    {
        $stmt = $this->pdo->query("SELECT * FROM loyalty_tier WHERE is_active = 1 ORDER BY min_visits ASC");
        $tiers = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Decodificar los beneficios JSON
        $formattedTiers = array_map(function($tier) {
            $tier['benefits'] = json_decode((string)$tier['benefits'], true) ?? [];
            return $tier;
        }, $tiers);

        ResponseHelper::json(200, true, 'Niveles de lealtad recuperados', $formattedTiers);
    }
}
