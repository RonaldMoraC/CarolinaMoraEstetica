<?php
declare(strict_types=1);

namespace Tests\Unit\Application\Media;

use App\Application\Media\UploadMediaUseCase;
use App\Domain\Media\Entities\MediaAsset;
use App\Domain\Media\Repositories\MediaRepositoryInterface;
use App\Domain\Media\Repositories\MediaStorageInterface;
use App\Domain\Media\ValueObjects\MediaOwnerType;
use App\Domain\Media\ValueObjects\MediaType;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Shared\Audit\AuditLogRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class UploadMediaUseCaseTest extends TestCase
{
    public function test_rejects_upload_when_owner_reached_max_items(): void
    {
        $repo    = $this->createMock(MediaRepositoryInterface::class);
        $storage = $this->createMock(MediaStorageInterface::class);
        $audit   = $this->createMock(AuditLogRepositoryInterface::class);

        $repo->method('countByOwner')->willReturn(MediaAsset::MAX_ITEMS_PER_OWNER);

        $useCase = new UploadMediaUseCase($repo, $storage, $audit);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/Máximo 10 archivos/i');

        $useCase->execute(
            ownerType: MediaOwnerType::SERVICE,
            ownerId: 1,
            mediaType: MediaType::IMAGE,
            tmpFilePath: '/tmp/fake.webp',
            originalName: 'foto.webp',
            declaredSize: 1024
        );
    }

    public function test_uploads_media_attaches_and_logs_audit(): void
    {
        $repo    = $this->createMock(MediaRepositoryInterface::class);
        $storage = $this->createMock(MediaStorageInterface::class);
        $audit   = $this->createMock(AuditLogRepositoryInterface::class);

        $repo->method('countByOwner')->willReturn(0);
        $storage->expects($this->once())
            ->method('storeUploadedFile')
            ->willReturn([
                'relative_path'   => 'storage/media/images/abc.webp',
                'mime_type'       => 'image/webp',
                'file_size_bytes' => 12000,
            ]);

        $repo->expects($this->once())
            ->method('attachToOwner')
            ->willReturn(77);

        $audit->expects($this->once())
            ->method('insert');

        $useCase = new UploadMediaUseCase($repo, $storage, $audit);
        $result  = $useCase->execute(
            ownerType: MediaOwnerType::PRODUCT,
            ownerId: 5,
            mediaType: MediaType::IMAGE,
            tmpFilePath: '/tmp/ok.webp',
            originalName: 'crema.webp',
            declaredSize: 12000,
            actorId: 1
        );

        $this->assertSame(77, $result['media_id']);
        $this->assertSame('storage/media/images/abc.webp', $result['url_or_path']);
        $this->assertTrue($result['is_cover']);
    }
}
