<?php
declare(strict_types=1);

namespace Tests\Unit\Application\IAM;

use PHPUnit\Framework\TestCase;
use App\Application\IAM\UpdateProfile\UpdateUserProfileUseCase;
use App\Application\IAM\UpdateProfile\UpdateProfileDTO;
use App\Domain\IAM\Repositories\UserRepositoryInterface;
use App\Infrastructure\Shared\Audit\AuditLogRepositoryInterface;
use App\Infrastructure\Shared\Errors\Exceptions\NotFoundException;
use App\Domain\Shared\Exceptions\DomainException;
use PDO;
use PDOStatement;

final class UpdateUserProfileUseCaseTest extends TestCase
{
    private UserRepositoryInterface $userRepo;
    private AuditLogRepositoryInterface $auditRepo;
    private PDO $pdo;
    private UpdateUserProfileUseCase $useCase;

    protected function setUp(): void
    {
        $this->userRepo = $this->createMock(UserRepositoryInterface::class);
        $this->auditRepo = $this->createMock(AuditLogRepositoryInterface::class);
        $this->pdo = $this->createMock(PDO::class);
        $this->useCase = new UpdateUserProfileUseCase($this->userRepo, $this->auditRepo, $this->pdo);
    }

    public function testShouldThrowNotFoundWhenUserDoesNotExist(): void
    {
        $stmt = $this->createMock(PDOStatement::class);
        $stmt->method('fetch')->willReturn(false);

        $this->pdo->method('prepare')->willReturn($stmt);

        $this->expectException(NotFoundException::class);
        $this->expectExceptionMessage('Perfil de usuario no encontrado.');

        $dto = new UpdateProfileDTO(firstName: 'Laura');
        $this->useCase->execute(999, $dto);
    }

    public function testShouldThrowDomainExceptionWhenEmailIsDuplicatedByAnotherUser(): void
    {
        $stmtOld = $this->createMock(PDOStatement::class);
        $stmtOld->method('fetch')->willReturn([
            'email' => 'antiguo@test.com',
            'auth_phone' => '3001234567',
            'first_name' => 'Ana',
            'last_name' => 'Gomez',
            'medical_notes_allergies' => null,
            'consumption_preferences' => null
        ]);

        $stmtCheck = $this->createMock(PDOStatement::class);
        $stmtCheck->method('fetch')->willReturn(['user_id' => 99]); // Ya ocupado por usuario 99

        $this->pdo->expects($this->exactly(2))
            ->method('prepare')
            ->willReturnOnConsecutiveCalls($stmtOld, $stmtCheck);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage("El correo electrónico 'nuevo@test.com' ya está registrado por otro usuario.");

        $dto = new UpdateProfileDTO(email: 'nuevo@test.com');
        $this->useCase->execute(10, $dto);
    }

    public function testShouldUpdateMedicalNotesAndPreferencesSuccessfully(): void
    {
        $oldRow = [
            'email' => 'ana@test.com',
            'auth_phone' => '3001234567',
            'first_name' => 'Ana',
            'last_name' => 'Gomez',
            'medical_notes_allergies' => 'Sin alergias previas',
            'consumption_preferences' => 'Sin preferencias'
        ];

        $stmtOld = $this->createMock(PDOStatement::class);
        $stmtOld->method('fetch')->willReturn($oldRow);

        $stmtUser = $this->createMock(PDOStatement::class);
        $stmtUser->method('execute')->willReturn(true);

        $stmtClient = $this->createMock(PDOStatement::class);
        $stmtClient->method('execute')->willReturn(true);

        $this->pdo->expects($this->exactly(3))
            ->method('prepare')
            ->willReturnOnConsecutiveCalls($stmtOld, $stmtUser, $stmtClient);

        $this->pdo->expects($this->once())->method('beginTransaction');
        $this->pdo->expects($this->once())->method('commit');

        $this->auditRepo->expects($this->once())->method('insert');

        $dto = new UpdateProfileDTO(
            medicalNotesAllergies: 'Alergia severa al ácido glicólico y tintes con amoníaco',
            preferences: 'Música ambiental suave y aromaterapia de lavanda'
        );

        $this->useCase->execute(10, $dto);
        $this->assertTrue(true);
    }

    public function testShouldUpdatePasswordSuccessfullyWhenCurrentPasswordMatches(): void
    {
        $currentHash = password_hash('MiClaveActual123', PASSWORD_BCRYPT);
        $oldRow = [
            'email' => 'ana@test.com',
            'auth_phone' => '3001234567',
            'first_name' => 'Ana',
            'last_name' => 'Gomez',
            'password_hash' => $currentHash,
            'medical_notes_allergies' => null,
            'consumption_preferences' => null
        ];

        $stmtOld = $this->createMock(PDOStatement::class);
        $stmtOld->method('fetch')->willReturn($oldRow);

        $stmtUser = $this->createMock(PDOStatement::class);
        $stmtUser->method('execute')->willReturn(true);

        $this->pdo->expects($this->exactly(2))
            ->method('prepare')
            ->willReturnOnConsecutiveCalls($stmtOld, $stmtUser);

        $this->pdo->expects($this->once())->method('beginTransaction');
        $this->pdo->expects($this->once())->method('commit');
        $this->auditRepo->expects($this->once())->method('insert');

        $dto = new UpdateProfileDTO(
            password: 'NuevaPasswordSegura2026',
            currentPassword: 'MiClaveActual123'
        );

        $this->useCase->execute(10, $dto);
        $this->assertTrue(true);
    }

    public function testShouldThrowDomainExceptionWhenCurrentPasswordIsIncorrect(): void
    {
        $currentHash = password_hash('ClaveReal123', PASSWORD_BCRYPT);
        $oldRow = [
            'email' => 'ana@test.com',
            'auth_phone' => '3001234567',
            'first_name' => 'Ana',
            'last_name' => 'Gomez',
            'password_hash' => $currentHash,
            'medical_notes_allergies' => null,
            'consumption_preferences' => null
        ];

        $stmtOld = $this->createMock(PDOStatement::class);
        $stmtOld->method('fetch')->willReturn($oldRow);

        $this->pdo->expects($this->once())
            ->method('prepare')
            ->willReturn($stmtOld);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La contraseña actual ingresada es incorrecta.');

        $dto = new UpdateProfileDTO(
            password: 'NuevaPassword2026',
            currentPassword: 'ClaveEquivocada999'
        );

        $this->useCase->execute(10, $dto);
    }

    public function testShouldThrowDomainExceptionWhenNewPasswordIsTooShort(): void
    {
        $currentHash = password_hash('ClaveReal123', PASSWORD_BCRYPT);
        $oldRow = [
            'email' => 'ana@test.com',
            'auth_phone' => '3001234567',
            'first_name' => 'Ana',
            'last_name' => 'Gomez',
            'password_hash' => $currentHash,
            'medical_notes_allergies' => null,
            'consumption_preferences' => null
        ];

        $stmtOld = $this->createMock(PDOStatement::class);
        $stmtOld->method('fetch')->willReturn($oldRow);

        $this->pdo->expects($this->once())
            ->method('prepare')
            ->willReturn($stmtOld);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La nueva contraseña debe tener al menos 6 caracteres.');

        $dto = new UpdateProfileDTO(
            password: '123', // Demasiado corta (<6)
            currentPassword: 'ClaveReal123'
        );

        $this->useCase->execute(10, $dto);
    }
}
