<?php

namespace App\Livewire;

use App\Models\Appointment;
use App\Services\PublicCatalogCache;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class TicketStatus extends Component
{
    #[Locked]
    public string $tracking_code = '';

    public bool $showCancelModal = false;

    public function mount(string $tracking_code): void
    {
        $this->tracking_code = trim($tracking_code);
    }

    #[Computed]
    public function appointment(): ?Appointment
    {
        return Appointment::with(['service', 'staff', 'transaction'])
            ->where('tracking_code', $this->tracking_code)
            ->first();
    }

    /**
     * Count how many active appointments are ahead of this pending ticket for the same staff today.
     */
    #[Computed]
    public function queuesAheadCount(): int
    {
        $app = $this->appointment;
        if (! $app || $app->status !== 'pending') {
            return 0;
        }

        return Appointment::whereDate('booking_date', $app->booking_date)
            ->where('staff_id', $app->staff_id)
            ->whereIn('status', ['pending', 'serving'])
            ->where('time_slot', '<', $app->time_slot)
            ->count();
    }

    /**
     * Determine whether the current authenticated user is authorized to cancel this pending ticket.
     */
    #[Computed]
    public function canCancel(): bool
    {
        $app = $this->appointment;
        $user = Auth::user();

        if (! $app || ! $user || $app->status !== 'pending') {
            return false;
        }

        return $user->can('cancel', $app);
    }

    /**
     * Return full phone number for authorized viewers (owner/staff/ticket owner), otherwise masked.
     */
    #[Computed]
    public function displayPhone(): string
    {
        $app = $this->appointment;
        if (! $app) {
            return '';
        }

        $user = Auth::user();
        if ($user && $user->can('viewSensitiveDetails', $app)) {
            return (string) $app->customer_phone;
        }

        return $app->masked_phone;
    }

    public function openCancelModal(): void
    {
        if (! $this->canCancel) {
            abort(403, 'Anda tidak memiliki izin untuk membatalkan tiket ini.');
        }

        $this->showCancelModal = true;
    }

    public function redirectToLogin()
    {
        session()->put('url.intended', route('ticket-status', ['tracking_code' => $this->tracking_code]));
        session()->flash('warning', 'Silakan masuk sebagai pemilik tiket untuk mengelola atau membatalkan reservasi.');

        return $this->redirect(route('login'), navigate: true);
    }

    public function cancelAppointment(): void
    {
        $app = $this->appointment;
        if (! $app) {
            abort(404, 'Tiket reservasi tidak ditemukan.');
        }

        $user = Auth::user();
        if (! $user || ! $user->can('cancel', $app)) {
            abort(403, 'Anda tidak memiliki izin untuk membatalkan tiket ini.');
        }

        if ($app->status === 'pending') {
            $app->update([
                'status' => 'cancelled',
            ]);
            app(PublicCatalogCache::class)->forgetServingToday();
            unset($this->appointment, $this->queuesAheadCount, $this->canCancel);
            $this->showCancelModal = false;

            $message = 'Reservasi tiket #'.$app->ticket_number.' telah berhasil dibatalkan. Slot jam kini terbuka kembali.';
            session()->flash('success', $message);
            $this->dispatch('toast', type: 'success', message: $message);
        }
    }

    public function render()
    {
        $appointment = $this->appointment;

        if (! $appointment) {
            abort(404, 'Tiket reservasi tidak ditemukan.');
        }

        return view('livewire.ticket-status', [
            'appointment' => $appointment,
            'queuesAhead' => $this->queuesAheadCount,
        ])->layout('layouts.app', ['title' => 'Tiket #'.$appointment->ticket_number.' - PAWSH!']);
    }
}
