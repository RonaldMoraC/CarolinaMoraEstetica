<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Staffing;

use App\Application\Staffing\ListProfessionals\GetAllProfessionalsUseCase;
use App\Domain\Staffing\Repositories\StaffingRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class GetAllProfessionalsUseCaseTest extends TestCase
{
    public function testExecuteReturnsActiveProfessionalsList(): void
    {
        $repoMock = $this->createMock(StaffingRepositoryInterface::class);
        $repoMock->expects($this->once())
            ->method('findAllProfessionals')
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
                ],
                [
                    'professional_profile_id' => 8,
                    'first_name' => 'Alba',
                    'last_name' => 'Castillo',
                    'display_name' => 'Alba Castillo',
                    'email' => 'alba@estetica.com',
                    'public_biography' => 'Especialista en Uñas',
                    'portfolio_photo_url' => null,
                    'operational_status' => 'ACTIVE'
                ]
            ]);

        $useCase = new GetAllProfessionalsUseCase($repoMock);
        $result = $useCase->execute();

        $this->assertCount(2, $result);
        $this->assertSame('Carolina Mora', $result[0]['display_name']);
        $this->assertSame('Alba Castillo', $result[1]['display_name']);
    }
}
