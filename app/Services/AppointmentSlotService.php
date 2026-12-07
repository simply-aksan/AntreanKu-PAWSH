<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use Carbon\Carbon;

class AppointmentSlotService
{
    /**
     * Official 30-minute studio operating slots (09:00 - 20:30 WIB).
     *
     * @var array<int, string>
     */
    public const TIME_SLOTS = [
        '09:00', '09:30', '10:00', '10:30', '11:00', '11:30',
        '12:00', '12:30', '13:00', '13:30', '14:00', '14:30',
        '15:00', '15:30', '16:00', '16:30', '17:00', '17:30',
        '18:00', '18:30', '19:00', '19:30', '20:00', '20:30',
    ];

    /**
     * Verify whether a time string matches an official studio slot.
     */
    public function isValidSlot(string $slot): bool
    {
        return in_array($slot, self::TIME_SLOTS, true);
    }

    /**
     * Determine how many 30-minute blocks are required for a service duration.
     */
    public function slotsRequiredForDuration(int $durationMinutes): int
    {
        return max(1, (int) ceil($durationMinutes / 30));
    }

    /**
     * Return all consecutive 30-minute slots covered by a booking starting at $startSlot.
     * Returns an empty array if the start slot is invalid or overflows past closing time.
     *
     * @return array<int, string>
     */
    public function getCoveredSlots(string $startSlot, int $durationMinutes = 30): array
    {
        $startIndex = array_search($startSlot, self::TIME_SLOTS, true);
        if ($startIndex === false) {
            return [];
        }

        $required = $this->slotsRequiredForDuration($durationMinutes);
        if (($startIndex + $required) > count(self::TIME_SLOTS)) {
            return [];
        }

        return array_slice(self::TIME_SLOTS, $startIndex, $required);
    }

    /**
     * Determine whether a date + slot has already elapsed relative to the current studio clock.
     */
    public function isPastSlot(string $bookingDate, string $slot, ?Carbon $now = null): bool
    {
        $reference = $now ?? Carbon::now();

        try {
            $date = Carbon::parse($bookingDate, $reference->getTimezone())->startOfDay();
        } catch (\Throwable) {
            return true;
        }

        $today = $reference->copy()->startOfDay();

        if ($date->lt($today)) {
            return true;
        }

        if ($date->gt($today)) {
            return false;
        }

        return $slot <= $reference->format('H:i');
    }

    /**
     * Return all 30-minute slots occupied by active appointments for a staff member on a date.
     *
     * @return array<int, string>
     */
    public function getOccupiedSlots(int $staffId, string $bookingDate, bool $lockForUpdate = false): array
    {
        $query = Appointment::with('service')
            ->whereDate('booking_date', $bookingDate)
            ->where('staff_id', $staffId)
            ->whereNotIn('status', ['cancelled', 'no_show']);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        $appointments = $query->get();
        $occupied = [];

        foreach ($appointments as $appointment) {
            $duration = (int) ($appointment->service?->duration_minutes ?? 30);
            $covered = $this->getCoveredSlots((string) $appointment->time_slot, $duration);

            if (! empty($covered)) {
                array_push($occupied, ...$covered);
            } else {
                $occupied[] = (string) $appointment->time_slot;
            }
        }

        return array_values(array_unique($occupied));
    }

    /**
     * Compute availability for all official slots for a staff member, date, and service duration.
     *
     * @return array<int, array{time: string, is_available: bool, reason: ?string}>
     */
    public function getSlotAvailability(
        int $staffId,
        string $bookingDate,
        int $durationMinutes = 30,
        bool $allowPastSlots = false,
        ?Carbon $now = null
    ): array {
        $occupied = $this->getOccupiedSlots($staffId, $bookingDate);
        $slots = [];

        foreach (self::TIME_SLOTS as $slot) {
            if (! $allowPastSlots && $this->isPastSlot($bookingDate, $slot, $now)) {
                $slots[] = [
                    'time' => $slot,
                    'is_available' => false,
                    'reason' => 'past',
                ];

                continue;
            }

            $covered = $this->getCoveredSlots($slot, $durationMinutes);
            if (empty($covered)) {
                $slots[] = [
                    'time' => $slot,
                    'is_available' => false,
                    'reason' => 'overflow',
                ];

                continue;
            }

            if (count(array_intersect($covered, $occupied)) > 0) {
                $slots[] = [
                    'time' => $slot,
                    'is_available' => false,
                    'reason' => 'booked',
                ];

                continue;
            }

            $slots[] = [
                'time' => $slot,
                'is_available' => true,
                'reason' => null,
            ];
        }

        return $slots;
    }

    /**
     * Atomically verify whether booking a start slot with given duration conflicts with existing rows.
     * Must be invoked inside a DB::transaction when $lockForUpdate is true.
     */
    public function hasConflict(
        int $staffId,
        string $bookingDate,
        string $timeSlot,
        int $durationMinutes = 30,
        bool $lockForUpdate = true
    ): bool {
        $covered = $this->getCoveredSlots($timeSlot, $durationMinutes);
        if (empty($covered)) {
            return true;
        }

        $occupied = $this->getOccupiedSlots($staffId, $bookingDate, $lockForUpdate);

        return count(array_intersect($covered, $occupied)) > 0;
    }

    /**
     * Suggest the next available official slot for walk-in desk defaults.
     */
    public function getDefaultWalkInSlot(?int $staffId, string $bookingDate, int $durationMinutes = 30): string
    {
        $nowTime = Carbon::now()->format('H:i');

        if ($staffId !== null) {
            $availability = $this->getSlotAvailability($staffId, $bookingDate, $durationMinutes, allowPastSlots: true);

            foreach ($availability as $item) {
                if ($item['is_available'] && $item['time'] >= $nowTime) {
                    return $item['time'];
                }
            }

            foreach ($availability as $item) {
                if ($item['is_available']) {
                    return $item['time'];
                }
            }
        }

        foreach (self::TIME_SLOTS as $slot) {
            if ($slot >= $nowTime) {
                return $slot;
            }
        }

        return self::TIME_SLOTS[0];
    }

    /**
     * Suggest the default booking date (tomorrow if all slots today have already elapsed).
     */
    public function getDefaultBookingDate(?Carbon $now = null): string
    {
        $reference = $now ?? Carbon::now();
        $lastSlot = self::TIME_SLOTS[count(self::TIME_SLOTS) - 1];

        if ($reference->format('H:i') >= $lastSlot) {
            return $reference->copy()->addDay()->format('Y-m-d');
        }

        return $reference->format('Y-m-d');
    }

    /**
     * Generate the next sequential daily ticket number safely inside a transaction.
     */
    public function generateNextTicketNumber(string $bookingDate): string
    {
        $existingNumbers = Appointment::whereDate('booking_date', $bookingDate)
            ->lockForUpdate()
            ->pluck('ticket_number');

        $maxNumber = 0;
        foreach ($existingNumbers as $ticketNumber) {
            if (preg_match('/(\d+)$/', (string) $ticketNumber, $matches)) {
                $maxNumber = max($maxNumber, (int) $matches[1]);
            }
        }

        return 'PAW-'.str_pad((string) ($maxNumber + 1), 2, '0', STR_PAD_LEFT);
    }
}
