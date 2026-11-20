<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Catalog;

use App\Application\Catalog\BrowseCatalog\BrowseServiceCatalogUseCase;
use App\Domain\Catalog\Repositories\ServiceRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class BrowseServiceCatalogUseCaseTest extends TestCase
{
    public function testExecutePassesAllFiltersIncludingProfessionalId(): void
    {
        $repoMock = $this->createMock(ServiceRepositoryInterface::class);
        $repoMock->expects($this->once())
            ->method('getPaginated')
            ->with(2, 10, 'facial', 3, true, 8)
            ->willReturn([
                'data' => [
                    [
                        'service_id' => 1,
                        'name' => 'Limpieza Facial Profunda',
                        'professionals' => [
                            ['professional_profile_id' => 8, 'full_name' => 'Alba Castillo']
                        ]
                    ]
                ],
                'meta' => [
                    'total_records' => 1,
                    'current_page' => 2,
                    'total_pages' => 1,
                ]
            ]);

        $useCase = new BrowseServiceCatalogUseCase($repoMock);
        $result = $useCase->execute(
            page: 2,
            perPage: 10,
            search: 'facial',
            categoryId: 3,
            isActive: true,
            professionalId: 8
        );

        $this->assertCount(1, $result['data']);
        $this->assertSame('Limpieza Facial Profunda', $result['data'][0]['name']);
        $this->assertSame(8, $result['data'][0]['professionals'][0]['professional_profile_id']);
    }

    public function testGetCategoriesDelegatesToRepository(): void
    {
        $repoMock = $this->createMock(ServiceRepositoryInterface::class);
        $repoMock->expects($this->once())
            ->method('getCategories')
            ->willReturn([
                ['category_id' => 1, 'name' => 'Facial']
            ]);

        $useCase = new BrowseServiceCatalogUseCase($repoMock);
        $cats = $useCase->getCategories();

        $this->assertCount(1, $cats);
        $this->assertSame('Facial', $cats[0]['name']);
    }
}
