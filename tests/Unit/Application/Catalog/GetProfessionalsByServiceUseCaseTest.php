<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Catalog;

use App\Application\Catalog\GetProfessionalsByService\GetProfessionalsByServiceUseCase;
use App\Domain\Staffing\Repositories\StaffingRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class GetProfessionalsByServiceUseCaseTest extends TestCase
{
    public function testExecuteReturnsProfessionalsForGivenServiceId(): void
    {
        $repoMock = $this->createMock(StaffingRepositoryInterface::class);
        $repoMock->expects($this->once())
            ->method('findProfessionalsByService')
            ->with(5)
            ->willReturn([
                [
                    'professional_profile_id' => 1,
                    'first_name' => 'Carolina',
                    'last_name' => 'Mora',
                    'display_name' => 'Carolina Mora',
                    'email' => 'carolina@estetica.com',
                    'public_biography' => 'Estilista Principal',
                    'portfolio_photo_url' => null,
                    'operational_status' => 'ACTIVE'
                ]
            ]);

        $useCase = new GetProfessionalsByServiceUseCase($repoMock);
        $result = $useCase->execute(5);

        $this->assertCount(1, $result);
        $this->assertSame(1, $result[0]['professional_profile_id']);
        $this->assertSame('Carolina Mora', $result[0]['display_name']);
    }
}
