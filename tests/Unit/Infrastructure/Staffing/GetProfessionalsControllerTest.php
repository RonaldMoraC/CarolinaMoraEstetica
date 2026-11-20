<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Staffing;

use App\Application\Staffing\ListProfessionals\GetAllProfessionalsUseCase;
use App\Infrastructure\Staffing\Http\GetProfessionalsController;
use PHPUnit\Framework\TestCase;

final class GetProfessionalsControllerTest extends TestCase
{
    public function testHandleReturns200WithProfessionalsList(): void
    {
        $useCaseMock = $this->createMock(GetAllProfessionalsUseCase::class);
        $useCaseMock->expects($this->once())
            ->method('execute')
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

        $controller = new GetProfessionalsController($useCaseMock);

        ob_start();
        $controller->handle();
        $output = (string)ob_get_clean();

        $this->assertStringContainsString('Profesionales obtenidos exitosamente', $output);
        $this->assertStringContainsString('Carolina Mora', $output);
    }
}
