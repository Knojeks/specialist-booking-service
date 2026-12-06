<?php

namespace Tests\Feature;

use App\Models\AppointmentSlot;
use App\Models\Doctor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAppointmentSlotTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_future_slot(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $doctor = Doctor::create([
            'name' => 'Анна Смирнова',
            'specialty' => 'Терапевт',
        ]);

        $startsAt = CarbonImmutable::tomorrow('Europe/Saratov')
            ->setTime(10, 0);

        $formUrl = route('admin.appointment-slots.create', [
            'doctor' => $doctor->id,
        ]);

        $this->actingAs($admin)
            ->get($formUrl)
            ->assertOk()
            ->assertSee($doctor->name);

        $response = $this->post(
            route('admin.appointment-slots.store', [
                'doctor' => $doctor->id,
            ]),
            ['starts_at' => $startsAt->format('Y-m-d\TH:i')],
        );

        $response->assertRedirect($formUrl);
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseCount('appointment_slots', 1);

        $slot = AppointmentSlot::query()->sole();

        $this->assertSame($doctor->id, $slot->doctor_id);
        $this->assertTrue($slot->starts_at->equalTo($startsAt));
        $this->assertSame(
            1800,
            $slot->ends_at->getTimestamp() - $slot->starts_at->getTimestamp(),
        );
    }

    public function test_patient_cannot_create_slots(): void
    {
        $patient = User::factory()->create(['is_admin' => false]);

        $doctor = Doctor::create([
            'name' => 'Анна Смирнова',
            'specialty' => 'Терапевт',
        ]);

        $startsAt = CarbonImmutable::tomorrow('Europe/Saratov')
            ->setTime(10, 0);

        $this->actingAs($patient)
            ->get(route('admin.appointment-slots.create', [
                'doctor' => $doctor->id,
            ]))
            ->assertForbidden();

        $this->post(
            route('admin.appointment-slots.store', [
                'doctor' => $doctor->id,
            ]),
            ['starts_at' => $startsAt->format('Y-m-d\TH:i')],
        )->assertForbidden();

        $this->assertDatabaseCount('appointment_slots', 0);
    }

    public function test_admin_cannot_create_overlapping_slots(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $doctor = Doctor::create([
            'name' => 'Анна Смирнова',
            'specialty' => 'Терапевт',
        ]);

        $startsAt = CarbonImmutable::tomorrow('Europe/Saratov')
            ->setTime(10, 0);

        AppointmentSlot::create([
            'doctor_id' => $doctor->id,
            'starts_at' => $startsAt->utc(),
            'ends_at' => $startsAt->addMinutes(30)->utc(),
        ]);

        $formUrl = route('admin.appointment-slots.create', [
            'doctor' => $doctor->id,
        ]);

        $this->actingAs($admin);

        foreach ([0, 15, -15] as $offset) {
            $this->from($formUrl)
                ->post(
                    route('admin.appointment-slots.store', [
                        'doctor' => $doctor->id,
                    ]),
                    [
                        'starts_at' => $startsAt
                            ->addMinutes($offset)
                            ->format('Y-m-d\TH:i'),
                    ],
                )
                ->assertRedirect($formUrl)
                ->assertSessionHasErrors('starts_at');
        }

        $this->assertDatabaseCount('appointment_slots', 1);
    }

    public function test_admin_cannot_create_a_past_slot(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $doctor = Doctor::create([
            'name' => 'Анна Смирнова',
            'specialty' => 'Терапевт',
        ]);

        $startsAt = CarbonImmutable::yesterday('Europe/Saratov')
            ->setTime(10, 0);

        $formUrl = route('admin.appointment-slots.create', [
            'doctor' => $doctor->id,
        ]);

        $this->actingAs($admin)
            ->from($formUrl)
            ->post(
                route('admin.appointment-slots.store', [
                    'doctor' => $doctor->id,
                ]),
                ['starts_at' => $startsAt->format('Y-m-d\TH:i')],
            )
            ->assertRedirect($formUrl)
            ->assertSessionHasErrors('starts_at');

        $this->assertDatabaseCount('appointment_slots', 0);
    }

    public function test_admin_can_create_adjacent_slots(): void
    {
        $admin = User::factory()->create(['is_admin' => true]);

        $doctor = Doctor::create([
            'name' => 'Анна Смирнова',
            'specialty' => 'Терапевт',
        ]);

        $startsAt = CarbonImmutable::tomorrow('Europe/Saratov')
            ->setTime(10, 0);

        AppointmentSlot::create([
            'doctor_id' => $doctor->id,
            'starts_at' => $startsAt->utc(),
            'ends_at' => $startsAt->addMinutes(30)->utc(),
        ]);

        $formUrl = route('admin.appointment-slots.create', [
            'doctor' => $doctor->id,
        ]);

        $this->actingAs($admin);

        foreach ([-30, 30] as $offset) {
            $this->from($formUrl)
                ->post(
                    route('admin.appointment-slots.store', [
                        'doctor' => $doctor->id,
                    ]),
                    [
                        'starts_at' => $startsAt
                            ->addMinutes($offset)
                            ->format('Y-m-d\TH:i'),
                    ],
                )
                ->assertRedirect($formUrl)
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseCount('appointment_slots', 3);
    }
}
