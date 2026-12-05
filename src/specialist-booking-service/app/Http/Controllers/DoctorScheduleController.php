<?php

namespace App\Http\Controllers;

use App\Models\AppointmentSlot;
use App\Models\Doctor;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DoctorScheduleController extends Controller
{
    public function show(Request $request, Doctor $doctor): View
    {
        $data = $request->validate([
            'date' => ['sometimes', 'required', 'date_format:Y-m-d', 'size:10'],
        ]);

        $today = CarbonImmutable::now('Europe/Saratov')->toDateString();
        $selectedDate = $data['date'] ?? $today;

        $dayStart = CarbonImmutable::createFromFormat(
            '!Y-m-d',
            $selectedDate,
            'Europe/Saratov',
        );

        $slots = AppointmentSlot::query()
            ->where('doctor_id', $doctor->id)
            ->where('starts_at', '>=', $dayStart->utc())
            ->where('starts_at', '<', $dayStart->addDay()->utc())
            ->where('starts_at', '>', CarbonImmutable::now('UTC'))
            ->whereDoesntHave('appointments', function (Builder $query): void {
                $query->whereNull('cancelled_at');
            })
            ->orderBy('starts_at')
            ->get();

        return view('doctors.schedule', [
            'doctor' => $doctor,
            'slots' => $slots,
            'selectedDate' => $selectedDate,
            'today' => $today,
        ]);
    }
}
