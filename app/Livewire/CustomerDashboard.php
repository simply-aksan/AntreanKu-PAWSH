<?php

namespace App\Livewire;

use App\Models\Appointment;
use App\Services\PublicCatalogCache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class CustomerDashboard extends Component
{
    public string $searchQuery = '';

    public bool $hasSearched = false;

    public function mount()
    {
        if (! Auth::check()) {
            return $this->redirect(route('login'), navigate: true);
        }
    }

    public function searchTicket(): void
    {
        abort_unless(Auth::check(), 401);

        $this->validate([
            'searchQuery' => 'required|string|min:2|max:60',
        ], [
            'searchQuery.required' => 'Masukkan nomor tiket, kode lacak, atau nama anabul.',
            'searchQuery.min' => 'Pencarian minimal 2 karakter.',
        ]);

        $this->hasSearched = true;
    }

    public function resetSearch(): void
    {
        $this->searchQuery = '';
        $this->hasSearched = false;
    }

    public function cancelTicket(int $id): void
    {
        $user = Auth::user();
        if (! $user) {
            abort(403, 'Anda tidak memiliki izin untuk membatalkan tiket ini.');
        }

        $app = Appointment::find($id);
        if (! $app || ! $user->can('cancel', $app)) {
            abort(403, 'Anda tidak memiliki izin untuk membatalkan tiket ini.');
        }

        if ($app->status === 'pending') {
            $app->update(['status' => 'cancelled']);
            app(PublicCatalogCache::class)->forgetServingToday();
            $message = 'Reservasi tiket #'.$app->ticket_number.' telah dibatalkan.';
            session()->flash('success', $message);
            $this->dispatch('toast', type: 'success', message: $message);
        }
    }

    public function render()
    {
        $user = Auth::user();
        $userPhone = trim((string) ($user?->phone ?? ''));

        $today = Carbon::today()->format('Y-m-d');

        $activeAppointments = collect();
        $pastAppointments = collect();
        $searchResults = collect();

        if ($user) {
            $scopeToOwner = function ($query) use ($user, $userPhone): void {
                $query->where('user_id', $user->id);

                if ($userPhone !== '') {
                    $query->orWhere(function ($legacy) use ($userPhone): void {
                        $legacy->whereNull('user_id')
                            ->where('customer_phone', $userPhone);
                    });
                }
            };

            $activeAppointments = Appointment::with(['service', 'staff'])
                ->where($scopeToOwner)
                ->where('booking_date', '>=', $today)
                ->whereNotIn('status', ['cancelled', 'no_show', 'completed'])
                ->orderBy('booking_date')
                ->orderBy('time_slot')
                ->get();

            $pastAppointments = Appointment::with(['service', 'staff', 'transaction'])
                ->where($scopeToOwner)
                ->where(function ($query) use ($today): void {
                    $query->where('booking_date', '<', $today)
                        ->orWhereIn('status', ['completed', 'cancelled', 'no_show']);
                })
                ->latest()
                ->take(10)
                ->get();

            if ($this->hasSearched && strlen(trim($this->searchQuery)) >= 2) {
                $q = trim($this->searchQuery);
                $escaped = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q);

                $searchResults = Appointment::with(['service', 'staff', 'transaction'])
                    ->where($scopeToOwner)
                    ->where(function ($filter) use ($escaped): void {
                        $filter->where('ticket_number', 'like', '%'.$escaped.'%')
                            ->orWhere('tracking_code', 'like', '%'.$escaped.'%')
                            ->orWhere('pet_name', 'like', '%'.$escaped.'%');
                    })
                    ->latest()
                    ->take(10)
                    ->get();
            }
        }

        return view('livewire.customer-dashboard', [
            'user' => $user,
            'activeAppointments' => $activeAppointments,
            'pastAppointments' => $pastAppointments,
            'searchResults' => $searchResults,
        ])->layout('layouts.app', ['title' => 'Dashboard Pelanggan - AntreanKu']);
    }
}
