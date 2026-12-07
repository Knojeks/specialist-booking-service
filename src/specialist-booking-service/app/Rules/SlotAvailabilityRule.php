<?php

namespace App\Rules;

use DateTimeInterface;

final class SlotAvailabilityRule
{
    public function error(
        DateTimeInterface $startsAt,
        bool $hasActiveAppointment,
        DateTimeInterface $now,
    ): ?string {
        if ($startsAt <= $now) {
            return 'Время этого приёма уже наступило.';
        }

        if ($hasActiveAppointment) {
            return 'Это время уже занято. Выберите другой слот.';
        }

        return null;
    }
}
