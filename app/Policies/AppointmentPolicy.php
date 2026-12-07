<?php

declare(strict_types=1);

namespace App\Policies;

use App\Concerns\NormalizesPhoneNumber;
use App\Models\Appointment;
use App\Models\User;

class AppointmentPolicy
{
    use NormalizesPhoneNumber;

    /**
     * Determine whether the user can cancel the appointment.
     */
    public function cancel(User $user, Appointment $appointment): bool
    {
        if (in_array($user->role, ['owner', 'staff'], true)) {
            return true;
        }

        if ($appointment->user_id !== null) {
            return (int) $appointment->user_id === (int) $user->id;
        }

        $normalizedUserPhone = $this->normalizePhone((string) $user->phone);
        $normalizedAppointmentPhone = $this->normalizePhone((string) $appointment->customer_phone);

        // Legacy/walk-in fallback when user_id is not set: require exact non-empty phone match
        return $normalizedUserPhone !== ''
            && $normalizedUserPhone === $normalizedAppointmentPhone;
    }

    /**
     * Determine whether the user can view unmasked sensitive details (e.g. full phone number).
     */
    public function viewSensitiveDetails(User $user, Appointment $appointment): bool
    {
        return $this->cancel($user, $appointment);
    }
}
