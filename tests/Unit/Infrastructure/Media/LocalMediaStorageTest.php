<?php
declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Media;

use App\Domain\Media\ValueObjects\MediaType;
use App\Domain\Shared\Exceptions\DomainException;
use App\Infrastructure\Media\Storage\LocalMediaStorage;
use PHPUnit\Framework\TestCase;

final class LocalMediaStorageTest extends TestCase
{
    private string $tempPublicDir;
    private LocalMediaStorage $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempPublicDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'cm_media_test_' . uniqid('', true);
        mkdir($this->tempPublicDir, 0777, true);
        $this->storage = new LocalMediaStorage($this->tempPublicDir);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tempPublicDir);
        parent::tearDown();
    }

    public function test_rejects_php_file_disguised_as_jpg(): void
    {
        $fakeImg = $this->tempPublicDir . DIRECTORY_SEPARATOR . 'shell.jpg';
        file_put_contents($fakeImg, '<?php echo "hacked"; ?>');

        $this->expectException(DomainException::class);
        $this->expectExceptionMessageMatches('/Formato de imagen no permitido/i');

        $this->storage->storeUploadedFile($fakeImg, 'shell.jpg', filesize($fakeImg), MediaType::IMAGE);
    }

    public function test_stores_valid_png_with_uuid_name_and_deletes_safely(): void
    {
        // 1x1 transparent PNG
        $pngBinary = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNkYAAAAAYAAjCB0C8AAAAASUVORK5CYII=');
        $tmpFile   = $this->tempPublicDir . DIRECTORY_SEPARATOR . 'original.png';
        file_put_contents($tmpFile, $pngBinary);

        $stored = $this->storage->storeUploadedFile($tmpFile, 'original.png', strlen($pngBinary), MediaType::IMAGE);

        $this->assertSame('image/png', $stored['mime_type']);
        $this->assertStringStartsWith('storage/media/images/', $stored['relative_path']);
        $this->assertStringEndsWith('.png', $stored['relative_path']);

        $fullSaved = $this->tempPublicDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $stored['relative_path']);
        $this->assertFileExists($fullSaved);

        // Path traversal must be ignored safely
        $this->storage->deleteFileIfExists('../../.env');

        // Real delete removes the file
        $this->storage->deleteFileIfExists($stored['relative_path']);
        $this->assertFileDoesNotExist($fullSaved);
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            is_dir($path) ? $this->removeDir($path) : @unlink($path);
        }
        @rmdir($dir);
    }
}
