<?php

namespace Tests\Unit;

use App\Services\AppointmentSlotService;
use Carbon\Carbon;
use PHPUnit\Framework\TestCase;

class AppointmentSlotServiceTest extends TestCase
{
    private AppointmentSlotService $slotService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->slotService = new AppointmentSlotService;
    }

    public function test_validates_official_studio_slots(): void
    {
        $this->assertTrue($this->slotService->isValidSlot('09:00'));
        $this->assertTrue($this->slotService->isValidSlot('20:30'));
        $this->assertFalse($this->slotService->isValidSlot('08:30'));
        $this->assertFalse($this->slotService->isValidSlot('21:00'));
        $this->assertFalse($this->slotService->isValidSlot('99:99'));
    }

    public function test_calculates_covered_slots_and_detects_closing_overflow(): void
    {
        $this->assertSame(['10:00'], $this->slotService->getCoveredSlots('10:00', 30));
        $this->assertSame(['10:00', '10:30'], $this->slotService->getCoveredSlots('10:00', 45));
        $this->assertSame(['10:00', '10:30'], $this->slotService->getCoveredSlots('10:00', 60));
        $this->assertSame(['10:00', '10:30', '11:00'], $this->slotService->getCoveredSlots('10:00', 90));
        $this->assertSame([], $this->slotService->getCoveredSlots('20:30', 60));
        $this->assertSame(['20:30'], $this->slotService->getCoveredSlots('20:30', 30));
    }

    public function test_detects_past_slots_relative_to_reference_time(): void
    {
        $now = Carbon::create(2026, 12, 8, 14, 15, 0, 'Asia/Jakarta');

        $this->assertTrue($this->slotService->isPastSlot('2026-12-07', '15:00', $now));
        $this->assertTrue($this->slotService->isPastSlot('2026-12-08', '14:00', $now));
        $this->assertFalse($this->slotService->isPastSlot('2026-12-08', '14:30', $now));
        $this->assertFalse($this->slotService->isPastSlot('2026-12-09', '09:00', $now));
    }

    public function test_default_booking_date_rolls_to_tomorrow_after_closing(): void
    {
        $morning = Carbon::create(2026, 12, 8, 10, 0, 0, 'Asia/Jakarta');
        $afterHours = Carbon::create(2026, 12, 8, 21, 0, 0, 'Asia/Jakarta');

        $this->assertSame('2026-12-08', $this->slotService->getDefaultBookingDate($morning));
        $this->assertSame('2026-12-09', $this->slotService->getDefaultBookingDate($afterHours));
    }
}
