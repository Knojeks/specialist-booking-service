<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Doctor;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class PerformanceSeeder extends Seeder
{
    public function run(): void
    {
        if (
            ! app()->environment('performance')
            || DB::connection()->getDatabaseName() !== 'booking_perf'
        ) {
            throw new RuntimeException(
                'Сидер разрешён только в нагрузочной базе booking_perf.',
            );
        }

        if (AppointmentSlot::query()->exists()) {
            throw new RuntimeException(
                'В базе уже есть слоты. Повторное заполнение остановлено.',
            );
        }

        $firstDay = CarbonImmutable::tomorrow('Europe/Saratov')
            ->setTime(8, 0);

        $firstDoctorId = DB::transaction(function () use ($firstDay): int {
            $patient = User::create([
                'name' => 'Нагрузочный пациент',
                'email' => 'performance-patient@example.test',
                'password' => Str::random(32),
            ]);

            $firstDoctorId = 0;
            $timestamp = CarbonImmutable::now('UTC');

            for ($doctorNumber = 1; $doctorNumber <= 10; $doctorNumber++) {
                $doctor = Doctor::create([
                    'name' => 'Нагрузочный врач '.$doctorNumber,
                    'specialty' => 'Терапевт',
                ]);

                if ($doctorNumber === 1) {
                    $firstDoctorId = $doctor->id;
                }

                $slots = [];

                for ($day = 0; $day < 100; $day++) {
                    for ($slotNumber = 0; $slotNumber < 10; $slotNumber++) {
                        $startsAt = $firstDay
                            ->addDays($day)
                            ->addMinutes($slotNumber * 30)
                            ->utc();

                        $slots[] = [
                            'doctor_id' => $doctor->id,
                            'starts_at' => $startsAt,
                            'ends_at' => $startsAt->addMinutes(30),
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];
                    }
                }

                AppointmentSlot::insert($slots);

                $slotIds = AppointmentSlot::query()
                    ->where('doctor_id', $doctor->id)
                    ->orderBy('starts_at')
                    ->pluck('id');

                $appointments = [];

                foreach ($slotIds as $index => $slotId) {
                    if ($index % 4 === 0) {
                        $appointments[] = [
                            'user_id' => $patient->id,
                            'appointment_slot_id' => $slotId,
                            'cancelled_at' => null,
                            'created_at' => $timestamp,
                            'updated_at' => $timestamp,
                        ];
                    }
                }

                Appointment::insert($appointments);
            }

            return $firstDoctorId;
        });

        $this->command->info(
            'Создано: 10 врачей, 10 000 слотов, 2 500 активных записей.',
        );

        $this->command->info(
            '/doctors/'.$firstDoctorId.'/schedule?date='.$firstDay->toDateString(),
        );
    }
}
