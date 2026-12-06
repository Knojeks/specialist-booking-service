<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Doctor;
use App\Models\User;
use App\Notifications\AppointmentCancelledNotification;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class MyAppointmentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_sees_only_own_future_active_appointments(): void
    {
        $patient = User::factory()->create();
        $otherPatient = User::factory()->create();

        $ownAppointment = $this->createAppointment($patient);
        $otherAppointment = $this->createAppointment($otherPatient);

        $pastAppointment = $this->createAppointment(
            $patient,
            CarbonImmutable::yesterday('UTC')->setTime(10, 0),
        );

        $cancelledAppointment = $this->createAppointment($patient);
        $cancelledAppointment->update(['cancelled_at' => now()]);

        $response = $this->actingAs($patient)
            ->get(route('my-appointments.index'));

        $response->assertOk();

        $response->assertSee(
            route('my-appointments.show', [
                'appointment' => $ownAppointment->id,
            ]),
            false,
        );

        foreach ([
            $otherAppointment,
            $pastAppointment,
            $cancelledAppointment,
        ] as $hiddenAppointment) {
            $response->assertDontSee(
                route('my-appointments.show', [
                    'appointment' => $hiddenAppointment->id,
                ]),
                false,
            );
        }
    }

    public function test_patient_can_cancel_own_appointment(): void
    {
        Notification::fake();

        $patient = User::factory()->create();
        $appointment = $this->createAppointment($patient);
        $slot = $appointment->slot;

        $response = $this->actingAs($patient)->post(
            route('my-appointments.cancel', [
                'appointment' => $appointment->id,
            ]),
        );

        $response->assertRedirect(route('my-appointments.index'));
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('appointments', 1);
        $this->assertNotNull($appointment->fresh()->cancelled_at);

        Notification::assertSentTo(
            $patient,
            AppointmentCancelledNotification::class,
            fn (AppointmentCancelledNotification $notification): bool => $notification->appointment->is($appointment),
        );

        $this->get(route('my-appointments.index'))
            ->assertOk()
            ->assertDontSee(
                route('my-appointments.show', [
                    'appointment' => $appointment->id,
                ]),
                false,
            );

        $this->get(route('doctors.schedule', [
            'doctor' => $slot->doctor_id,
            'date' => $slot->starts_at
                ->setTimezone('Europe/Saratov')
                ->toDateString(),
        ]))
            ->assertOk()
            ->assertSee(
                route('appointments.create', ['slot' => $slot->id]),
                false,
            );
    }

    public function test_patient_cannot_view_another_patients_appointment(): void
    {
        $owner = User::factory()->create();
        $otherPatient = User::factory()->create();
        $appointment = $this->createAppointment($owner);

        $this->actingAs($otherPatient)
            ->get(route('my-appointments.show', [
                'appointment' => $appointment->id,
            ]))
            ->assertForbidden();
    }

    public function test_patient_cannot_cancel_another_patients_appointment(): void
    {
        Notification::fake();

        $owner = User::factory()->create();
        $otherPatient = User::factory()->create();
        $appointment = $this->createAppointment($owner);

        $this->actingAs($otherPatient)
            ->post(route('my-appointments.cancel', [
                'appointment' => $appointment->id,
            ]))
            ->assertForbidden();

        $this->assertDatabaseCount('appointments', 1);
        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'user_id' => $owner->id,
            'cancelled_at' => null,
        ]);

        Notification::assertNothingSent();
    }

    public function test_patient_cannot_cancel_an_appointment_twice(): void
    {
        Notification::fake();

        $patient = User::factory()->create();
        $appointment = $this->createAppointment($patient);

        $cancelUrl = route('my-appointments.cancel', [
            'appointment' => $appointment->id,
        ]);

        $showUrl = route('my-appointments.show', [
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($patient)
            ->post($cancelUrl)
            ->assertRedirect(route('my-appointments.index'));

        $cancelledAt = $appointment->fresh()->cancelled_at;
        $this->assertNotNull($cancelledAt);

        $this->from($showUrl)
            ->post($cancelUrl)
            ->assertRedirect($showUrl)
            ->assertSessionHasErrors('appointment');

        $this->assertDatabaseCount('appointments', 1);
        $this->assertTrue(
            $appointment->fresh()->cancelled_at->equalTo($cancelledAt),
        );

        Notification::assertSentToTimes(
            $patient,
            AppointmentCancelledNotification::class,
            1,
        );
    }

    public function test_patient_cannot_cancel_when_appointment_has_started(): void
    {
        Notification::fake();

        $patient = User::factory()->create();
        $startsAt = CarbonImmutable::tomorrow('UTC')->setTime(10, 0);
        $appointment = $this->createAppointment($patient, $startsAt);

        $showUrl = route('my-appointments.show', [
            'appointment' => $appointment->id,
        ]);

        $cancelUrl = route('my-appointments.cancel', [
            'appointment' => $appointment->id,
        ]);

        $this->actingAs($patient);

        foreach ([0, 1] as $minutesAfterStart) {
            $this->travelTo($startsAt->addMinutes($minutesAfterStart));

            $this->from($showUrl)
                ->post($cancelUrl)
                ->assertRedirect($showUrl)
                ->assertSessionHasErrors('appointment');
        }

        $this->assertDatabaseHas('appointments', [
            'id' => $appointment->id,
            'cancelled_at' => null,
        ]);

        Notification::assertNothingSent();

        $this->travelBack();
    }

    public function test_guest_cannot_access_or_cancel_appointments(): void
    {
        Notification::fake();

        $patient = User::factory()->create();
        $appointment = $this->createAppointment($patient);

        $this->get(route('my-appointments.index'))
            ->assertRedirect(route('login'));

        $this->get(route('my-appointments.show', [
            'appointment' => $appointment->id,
        ]))
            ->assertRedirect(route('login'));

        $this->post(route('my-appointments.cancel', [
            'appointment' => $appointment->id,
        ]))
            ->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNull($appointment->fresh()->cancelled_at);

        Notification::assertNothingSent();
    }

    private function createAppointment(
        User $patient,
        ?CarbonImmutable $startsAt = null,
    ): Appointment {
        $doctor = Doctor::create([
            'name' => 'Анна Смирнова',
            'specialty' => 'Терапевт',
        ]);

        $startsAt ??= CarbonImmutable::tomorrow('Europe/Saratov')
            ->setTime(10, 0)
            ->utc();

        $slot = AppointmentSlot::create([
            'doctor_id' => $doctor->id,
            'starts_at' => $startsAt,
            'ends_at' => $startsAt->addMinutes(30),
        ]);

        return Appointment::create([
            'user_id' => $patient->id,
            'appointment_slot_id' => $slot->id,
        ]);
    }
}
