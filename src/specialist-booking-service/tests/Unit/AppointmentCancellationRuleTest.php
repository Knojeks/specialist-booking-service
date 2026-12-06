<?php

namespace Tests\Unit;

use App\Rules\AppointmentCancellationRule;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class AppointmentCancellationRuleTest extends TestCase
{
    public function test_active_appointment_can_be_cancelled_before_start(): void
    {
        $rule = new AppointmentCancellationRule;

        $startsAt = new DateTimeImmutable('2026-12-10T15:00:00+04:00');
        $now = new DateTimeImmutable('2026-12-10T14:59:59+04:00');

        $error = $rule->error(
            cancelledAt: null,
            startsAt: $startsAt,
            now: $now,
        );

        $this->assertNull($error);
    }

    public function test_appointment_cannot_be_cancelled_at_start(): void
    {
        $rule = new AppointmentCancellationRule;

        $startsAt = new DateTimeImmutable('2026-12-10T15:00:00+04:00');
        $now = new DateTimeImmutable('2026-12-10T15:00:00+04:00');

        $error = $rule->error(
            cancelledAt: null,
            startsAt: $startsAt,
            now: $now,
        );

        $this->assertSame(
            'Нельзя отменить приём, который уже начался.',
            $error,
        );
    }

    public function test_appointment_cannot_be_cancelled_after_start(): void
    {
        $rule = new AppointmentCancellationRule;

        $startsAt = new DateTimeImmutable('2026-12-10T15:00:00+04:00');
        $now = new DateTimeImmutable('2026-12-10T15:00:01+04:00');

        $error = $rule->error(
            cancelledAt: null,
            startsAt: $startsAt,
            now: $now,
        );

        $this->assertSame(
            'Нельзя отменить приём, который уже начался.',
            $error,
        );
    }

    public function test_cancelled_appointment_cannot_be_cancelled_again_before_start(): void
    {
        $rule = new AppointmentCancellationRule;

        $cancelledAt = new DateTimeImmutable('2026-12-10T13:00:00+04:00');
        $startsAt = new DateTimeImmutable('2026-12-10T15:00:00+04:00');
        $now = new DateTimeImmutable('2026-12-10T14:00:00+04:00');

        $error = $rule->error(
            cancelledAt: $cancelledAt,
            startsAt: $startsAt,
            now: $now,
        );

        $this->assertSame(
            'Эта запись уже отменена.',
            $error,
        );
    }

    public function test_cancelled_status_takes_priority_after_start(): void
    {
        $rule = new AppointmentCancellationRule;

        $cancelledAt = new DateTimeImmutable('2026-12-10T13:00:00+04:00');
        $startsAt = new DateTimeImmutable('2026-12-10T15:00:00+04:00');
        $now = new DateTimeImmutable('2026-12-10T16:00:00+04:00');

        $error = $rule->error(
            cancelledAt: $cancelledAt,
            startsAt: $startsAt,
            now: $now,
        );

        $this->assertSame(
            'Эта запись уже отменена.',
            $error,
        );
    }
}
