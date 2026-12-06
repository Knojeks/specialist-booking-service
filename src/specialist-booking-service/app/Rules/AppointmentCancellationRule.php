<?php

namespace App\Rules;

use DateTimeInterface;

final class AppointmentCancellationRule
{
    public function error(
        ?DateTimeInterface $cancelledAt,
        DateTimeInterface $startsAt,
        DateTimeInterface $now,
    ): ?string {
        if ($cancelledAt !== null) {
            return 'Эта запись уже отменена.';
        }

        if ($startsAt <= $now) {
            return 'Нельзя отменить приём, который уже начался.';
        }

        return null;
    }
}
