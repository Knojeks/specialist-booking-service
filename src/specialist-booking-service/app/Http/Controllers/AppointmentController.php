<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Notifications\AppointmentBookedNotification;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function create(AppointmentSlot $slot): View|RedirectResponse
    {
        $message = null;

        if (! $slot->starts_at->isFuture()) {
            $message = 'Время этого приёма уже наступило.';
        } elseif ($slot->appointments()->whereNull('cancelled_at')->exists()) {
            $message = 'Это время уже занято. Выберите другой слот.';
        }

        if ($message !== null) {
            return redirect()
                ->route('doctors.schedule', [
                    'doctor' => $slot->doctor_id,
                    'date' => $slot->starts_at
                        ->setTimezone('Europe/Saratov')
                        ->toDateString(),
                ])
                ->with('status', $message);
        }

        return view('appointments.create', [
            'slot' => $slot->load('doctor'),
        ]);
    }

    public function store(
        Request $request,
        AppointmentSlot $slot,
    ): RedirectResponse {
        try {
            $appointment = DB::transaction(function () use ($request, $slot): Appointment {
                $lockedSlot = AppointmentSlot::query()
                    ->lockForUpdate()
                    ->findOrFail($slot->id);

                if (! $lockedSlot->starts_at->isFuture()) {
                    throw ValidationException::withMessages([
                        'slot' => 'Время этого приёма уже наступило.',
                    ]);
                }

                if ($lockedSlot->appointments()->whereNull('cancelled_at')->exists()) {
                    throw ValidationException::withMessages([
                        'slot' => 'Это время уже занято. Выберите другой слот.',
                    ]);
                }

                return Appointment::create([
                    'user_id' => $request->user()->id,
                    'appointment_slot_id' => $lockedSlot->id,
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            throw ValidationException::withMessages([
                'slot' => 'Это время уже занято. Выберите другой слот.',
            ]);
        }

        $appointment->load('slot.doctor');

        try {
            $request->user()->notify(
                new AppointmentBookedNotification($appointment),
            );

            $mailStatus = ' Письмо с подтверждением отправлено.';
        } catch (\Throwable $exception) {
            report($exception);

            $mailStatus = ' Запись сохранена, но письмо отправить не удалось.';
        }

        return redirect()
            ->route('dashboard')
            ->with('status', sprintf(
                'Вы записаны к врачу %s на %s.',
                $appointment->slot->doctor->name,
                $appointment->slot->starts_at
                    ->setTimezone('Europe/Saratov')
                    ->format('d.m.Y H:i'),
            ).$mailStatus);
    }
}
