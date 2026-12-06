<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Doctor;
use App\Models\User;
use App\Notifications\AppointmentBookedNotification;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AppointmentBookingTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_can_book_a_free_future_slot(): void
    {
        Notification::fake();

        $patient = User::factory()->create();

        $slot = $this->createFutureSlot();
        $doctor = $slot->doctor;
        $startsAt = $slot->starts_at;

        $response = $this->actingAs($patient)->post(
            route('appointments.store', ['slot' => $slot->id]),
        );

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseHas('appointments', [
            'user_id' => $patient->id,
            'appointment_slot_id' => $slot->id,
            'cancelled_at' => null,
        ]);

        $appointment = Appointment::query()->sole();

        Notification::assertSentTo(
            $patient,
            AppointmentBookedNotification::class,
            fn (AppointmentBookedNotification $notification): bool => $notification->appointment->is($appointment),
        );

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee($doctor->name)
            ->assertSee($startsAt->setTimezone('Europe/Saratov')->format('d.m.Y H:i'));
    }

    public function test_patient_cannot_book_an_occupied_slot(): void
    {
        Notification::fake();

        $firstPatient = User::factory()->create();
        $secondPatient = User::factory()->create();
        $slot = $this->createFutureSlot();

        $existingAppointment = Appointment::create([
            'user_id' => $firstPatient->id,
            'appointment_slot_id' => $slot->id,
        ]);

        $response = $this->actingAs($secondPatient)
            ->from(route('appointments.create', ['slot' => $slot->id]))
            ->post(route('appointments.store', ['slot' => $slot->id]));

        $response->assertRedirect(
            route('appointments.create', ['slot' => $slot->id]),
        );
        $response->assertSessionHasErrors('slot');

        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseHas('appointments', [
            'id' => $existingAppointment->id,
            'user_id' => $firstPatient->id,
            'appointment_slot_id' => $slot->id,
            'cancelled_at' => null,
        ]);

        Notification::assertNothingSent();
    }

    public function test_patient_cannot_book_a_past_slot(): void
    {
        Notification::fake();

        $patient = User::factory()->create();
        $slot = $this->createFutureSlot();

        $startsAt = CarbonImmutable::yesterday('Europe/Saratov')
            ->setTime(10, 0)
            ->utc();

        $slot->update([
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addMinutes(30),
        ]);

        $response = $this->actingAs($patient)
            ->from(route('appointments.create', ['slot' => $slot->id]))
            ->post(route('appointments.store', ['slot' => $slot->id]));

        $response->assertRedirect(
            route('appointments.create', ['slot' => $slot->id]),
        );
        $response->assertSessionHasErrors('slot');

        $this->assertDatabaseCount('appointments', 0);

        Notification::assertNothingSent();
    }

    public function test_guest_cannot_book_a_slot(): void
    {
        Notification::fake();

        $slot = $this->createFutureSlot();

        $response = $this->post(
            route('appointments.store', ['slot' => $slot->id]),
        );

        $response->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseCount('appointments', 0);

        Notification::assertNothingSent();
    }

    public function test_schedule_hides_occupied_slots(): void
    {
        $patient = User::factory()->create();
        $occupiedSlot = $this->createFutureSlot();

        $freeSlot = AppointmentSlot::create([
            'doctor_id' => $occupiedSlot->doctor_id,
            'starts_at' => $occupiedSlot->starts_at->addHour(),
            'ends_at' => $occupiedSlot->ends_at->addHour(),
        ]);

        Appointment::create([
            'user_id' => $patient->id,
            'appointment_slot_id' => $occupiedSlot->id,
        ]);

        $response = $this->get(route('doctors.schedule', [
            'doctor' => $occupiedSlot->doctor_id,
            'date' => $occupiedSlot->starts_at
                ->setTimezone('Europe/Saratov')
                ->toDateString(),
        ]));

        $response->assertOk();

        $response->assertDontSee(
            route('appointments.create', ['slot' => $occupiedSlot->id]),
            false,
        );

        $response->assertSee(
            route('appointments.create', ['slot' => $freeSlot->id]),
            false,
        );
    }

    private function createFutureSlot(): AppointmentSlot
    {
        $doctor = Doctor::create([
            'name' => 'Анна Смирнова',
            'specialty' => 'Терапевт',
        ]);

        $startsAt = CarbonImmutable::tomorrow('Europe/Saratov')
            ->setTime(10, 0)
            ->utc();

        return AppointmentSlot::create([
            'doctor_id' => $doctor->id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addMinutes(30),
        ]);
    }
}
