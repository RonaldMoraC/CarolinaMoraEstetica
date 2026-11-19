<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Loyalty;

use App\Application\Loyalty\ManageTiers\UpdateLoyaltyTierUseCase;
use App\Domain\Loyalty\LoyaltyTier;
use App\Domain\Loyalty\Repositories\LoyaltyRepositoryInterface;
use App\Infrastructure\Loyalty\Http\AdminLoyaltyController;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class AdminLoyaltyControllerTest extends TestCase
{
    /** @var LoyaltyRepositoryInterface&MockObject */
    private LoyaltyRepositoryInterface $repoMock;
    /** @var UpdateLoyaltyTierUseCase&MockObject */
    private UpdateLoyaltyTierUseCase $useCaseMock;
    private AdminLoyaltyController $controller;

    protected function setUp(): void
    {
        $this->repoMock = $this->createMock(LoyaltyRepositoryInterface::class);
        $this->useCaseMock = $this->createMock(UpdateLoyaltyTierUseCase::class);
        $this->controller = new AdminLoyaltyController($this->repoMock, $this->useCaseMock);
    }

    public function testListTiersRejectsNonAdminRole(): void
    {
        ob_start();
        $this->controller->listTiers([
            'auth_user' => ['user_id' => 10, 'role' => 'CLIENT']
        ]);
        $output = (string)ob_get_clean();

        $this->assertStringContainsString('Acceso Denegado', $output);
        $this->assertStringContainsString('403', $output);
    }

    public function testListTiersSucceedsForSuperAdmin(): void
    {
        $this->repoMock->expects($this->once())
            ->method('getAllTiers')
            ->willReturn(LoyaltyTier::defaultTiers());

        ob_start();
        $this->controller->listTiers([
            'auth_user' => ['user_id' => 1, 'role' => 'SUPER_ADMIN']
        ]);
        $output = (string)ob_get_clean();

        $this->assertStringContainsString('Niveles de fidelidad recuperados con éxito', $output);
        $this->assertStringContainsString('BRONCE', $output);
        $this->assertStringContainsString('DIAMANTE', $output);
    }

    public function testUpdateTierRejectsNonAdminRole(): void
    {
        ob_start();
        $this->controller->updateTier([
            'id' => 2,
            'auth_user' => ['user_id' => 10, 'role' => 'CLIENT']
        ]);
        $output = (string)ob_get_clean();

        $this->assertStringContainsString('Acceso Denegado', $output);
        $this->assertStringContainsString('403', $output);
    }

    public function testUpdateTierRejectsInvalidTierId(): void
    {
        ob_start();
        $this->controller->updateTier([
            'id' => 0,
            'auth_user' => ['user_id' => 2, 'role' => 'MANAGER']
        ]);
        $output = (string)ob_get_clean();

        $this->assertStringContainsString('Parámetros inválidos', $output);
        $this->assertStringContainsString('400', $output);
    }

    public function testUpdateTierHandlesValidRequest(): void
    {
        $this->useCaseMock->expects($this->once())
            ->method('execute')
            ->willReturn([
                'tier_id' => 2,
                'name' => 'Nivel Plata Renovado',
                'discount_percentage' => 7,
                'min_visits' => 4
            ]);

        ob_start();
        $this->controller->updateTier([
            'id' => 2,
            'auth_user' => ['user_id' => 2, 'role' => 'MANAGER'],
            'body' => [
                'name' => 'Nivel Plata Renovado',
                'discount_percentage' => 7,
                'min_visits' => 4,
                'benefits' => ['Descuento 7%'],
                'is_active' => 1
            ]
        ]);
        $output = (string)ob_get_clean();

        $this->assertStringContainsString('Nivel de fidelidad actualizado correctamente', $output);
        $this->assertStringContainsString('Nivel Plata Renovado', $output);
    }
}
