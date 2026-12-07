<?php

namespace Tests\Unit;

use App\Rules\SlotAvailabilityRule;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;

class SlotAvailabilityRuleTest extends TestCase
{
    public function test_free_slot_is_available_before_start(): void
    {
        $now = new DateTimeImmutable('2026-12-10T10:00:00+04:00');
        $startsAt = $now->modify('+1 second');

        $error = (new SlotAvailabilityRule)->error(
            $startsAt,
            false,
            $now,
        );

        $this->assertNull($error);
    }

    public function test_occupied_future_slot_is_unavailable(): void
    {
        $now = new DateTimeImmutable('2026-12-10T10:00:00+04:00');
        $startsAt = $now->modify('+1 second');

        $error = (new SlotAvailabilityRule)->error(
            $startsAt,
            true,
            $now,
        );

        $this->assertSame(
            'Это время уже занято. Выберите другой слот.',
            $error,
        );
    }

    public function test_slot_is_unavailable_at_start(): void
    {
        $now = new DateTimeImmutable('2026-12-10T10:00:00+04:00');

        $error = (new SlotAvailabilityRule)->error(
            $now,
            false,
            $now,
        );

        $this->assertSame(
            'Время этого приёма уже наступило.',
            $error,
        );
    }

    public function test_slot_is_unavailable_after_start(): void
    {
        $now = new DateTimeImmutable('2026-12-10T10:00:00+04:00');
        $startsAt = $now->modify('-1 second');

        $error = (new SlotAvailabilityRule)->error(
            $startsAt,
            false,
            $now,
        );

        $this->assertSame(
            'Время этого приёма уже наступило.',
            $error,
        );
    }

    public function test_started_slot_error_takes_priority_over_occupied(): void
    {
        $now = new DateTimeImmutable('2026-12-10T10:00:00+04:00');
        $startsAt = $now->modify('-1 second');

        $error = (new SlotAvailabilityRule)->error(
            $startsAt,
            true,
            $now,
        );

        $this->assertSame(
            'Время этого приёма уже наступило.',
            $error,
        );
    }
}
