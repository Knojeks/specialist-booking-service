<?php

namespace App\Actions;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Rules\AppointmentCancellationRule;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CancelAppointment
{
    public function __construct(
        private AppointmentCancellationRule $rule,
    ) {}

    public function handle(Appointment $appointment): void
    {
        DB::transaction(function () use ($appointment): void {
            $slot = AppointmentSlot::query()
                ->lockForUpdate()
                ->findOrFail($appointment->appointment_slot_id);

            $lockedAppointment = Appointment::query()
                ->lockForUpdate()
                ->findOrFail($appointment->id);

            $error = $this->rule->error(
                $lockedAppointment->cancelled_at,
                $slot->starts_at,
                now(),
            );

            if ($error !== null) {
                throw ValidationException::withMessages([
                    'appointment' => $error,
                ]);
            }

            $lockedAppointment->cancelled_at = now()->toImmutable();
            $lockedAppointment->save();
        });
    }
}
