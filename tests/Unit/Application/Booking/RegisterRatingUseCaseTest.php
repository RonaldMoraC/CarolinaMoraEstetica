<?php
declare(strict_types=1);

namespace Tests\Unit\Application\Booking;

use PHPUnit\Framework\TestCase;
use App\Application\Booking\Ratings\RegisterRatingUseCase;
use App\Domain\Booking\Entities\Appointment;
use App\Domain\Booking\Entities\ServiceRating;
use App\Domain\Booking\Repositories\AppointmentRepositoryInterface;
use App\Domain\Booking\Repositories\RatingRepositoryInterface;
use App\Domain\Shared\Exceptions\DomainException;

final class RegisterRatingUseCaseTest extends TestCase
{
    private RatingRepositoryInterface $ratingRepo;
    private AppointmentRepositoryInterface $appointmentRepo;
    private RegisterRatingUseCase $useCase;

    protected function setUp(): void
    {
        $this->ratingRepo = $this->createMock(RatingRepositoryInterface::class);
        $this->appointmentRepo = $this->createMock(AppointmentRepositoryInterface::class);
        $this->useCase = new RegisterRatingUseCase($this->ratingRepo, $this->appointmentRepo);
    }

    public function testShouldRegisterRatingSuccessfully(): void
    {
        $appointment = $this->createMock(Appointment::class);
        $appointment->method('getAppointmentStatus')->willReturn('COMPLETED');
        $appointment->method('getClientProfileId')->willReturn(10);
        $appointment->method('getProfessionalProfileId')->willReturn(5);

        $this->appointmentRepo->method('findById')->with(100)->willReturn($appointment);
        $this->ratingRepo->method('findByAppointmentAndClient')->with(100, 10)->willReturn(null);

        $this->ratingRepo->expects($this->once())
            ->method('save')
            ->with($this->callback(function (ServiceRating $rating) {
                return $rating->getAppointmentId() === 100
                    && $rating->getClientProfileId() === 10
                    && $rating->getProfessionalProfileId() === 5
                    && $rating->getScore() === 5
                    && $rating->getComments() === 'Excelente servicio de keratina';
            }));

        $this->useCase->execute(100, 10, 5, 'Excelente servicio de keratina');
    }

    public function testShouldRejectScoreOutOfRange(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La calificación debe estar entre 1 y 5 estrellas.');

        $this->useCase->execute(100, 10, 6, null);
    }

    public function testShouldRejectScoreUnderOne(): void
    {
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La calificación debe estar entre 1 y 5 estrellas.');

        $this->useCase->execute(100, 10, 0, null);
    }

    public function testShouldRejectNonExistingAppointment(): void
    {
        $this->appointmentRepo->method('findById')->with(999)->willReturn(null);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('La cita no existe.');

        $this->useCase->execute(999, 10, 5, null);
    }

    public function testShouldRejectRatingIfAppointmentNotCompleted(): void
    {
        $appointment = $this->createMock(Appointment::class);
        $appointment->method('getAppointmentStatus')->willReturn('CONFIRMED');

        $this->appointmentRepo->method('findById')->with(100)->willReturn($appointment);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Solo se pueden calificar citas que hayan sido completadas.');

        $this->useCase->execute(100, 10, 5, null);
    }

    public function testShouldRejectRatingIfClientIsNotOwner(): void
    {
        $appointment = $this->createMock(Appointment::class);
        $appointment->method('getAppointmentStatus')->willReturn('COMPLETED');
        $appointment->method('getClientProfileId')->willReturn(20); // Pertenece a usuario 20

        $this->appointmentRepo->method('findById')->with(100)->willReturn($appointment);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('No tienes permiso para calificar este servicio.');

        // Cliente 10 intenta calificar cita del cliente 20
        $this->useCase->execute(100, 10, 5, null);
    }

    public function testShouldRejectDuplicateRating(): void
    {
        $appointment = $this->createMock(Appointment::class);
        $appointment->method('getAppointmentStatus')->willReturn('COMPLETED');
        $appointment->method('getClientProfileId')->willReturn(10);

        $existingRating = new ServiceRating(1, 100, 10, 5, 5, 'Excelente');

        $this->appointmentRepo->method('findById')->with(100)->willReturn($appointment);
        $this->ratingRepo->method('findByAppointmentAndClient')->with(100, 10)->willReturn($existingRating);

        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Ya has calificado este servicio previamente.');

        $this->useCase->execute(100, 10, 5, null);
    }
}
