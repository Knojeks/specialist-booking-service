<?php

namespace App\Http\Controllers;

use App\Actions\CancelAppointment;
use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Notifications\AppointmentCancelledNotification;
use App\Rules\AppointmentCancellationRule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MyAppointmentController extends Controller
{
    public function index(Request $request): View
    {
        $appointments = Appointment::query()
            ->where('user_id', $request->user()->id)
            ->whereNull('cancelled_at')
            ->whereHas('slot', function (Builder $query): void {
                $query->where('starts_at', '>', now());
            })
            ->with('slot.doctor')
            ->orderBy(
                AppointmentSlot::query()
                    ->select('starts_at')
                    ->whereColumn('id', 'appointments.appointment_slot_id'),
            )
            ->get();

        return view('appointments.index', [
            'appointments' => $appointments,
        ]);
    }

    public function show(
        Request $request,
        Appointment $appointment,
        AppointmentCancellationRule $rule,
    ): View {
        abort_unless(
            (int) $appointment->user_id === (int) $request->user()->id,
            403,
        );

        $appointment->load('slot.doctor');

        return view('appointments.show', [
            'appointment' => $appointment,
            'canCancel' => $rule->error(
                $appointment->cancelled_at,
                $appointment->slot->starts_at,
                now(),
            ) === null,
        ]);
    }

    public function cancel(Request $request, Appointment $appointment, CancelAppointment $action): RedirectResponse
    {
        abort_unless(
            (int) $appointment->user_id === (int) $request->user()->id,
            403,
        );

        abort_unless(
            (int) $appointment->user_id === (int) $request->user()->id,
            403,
        );

        $action->handle($appointment);

        $appointment->refresh()->load('slot.doctor');

        try {
            $request->user()->notify(
                new AppointmentCancelledNotification($appointment),
            );

            $mailStatus = ' Письмо об отмене отправлено.';
        } catch (\Throwable $exception) {
            report($exception);

            $mailStatus = ' Письмо об отмене отправить не удалось.';
        }

        return redirect()
            ->route('my-appointments.index')
            ->with('status', 'Запись на приём отменена.'.$mailStatus);
    }
}
