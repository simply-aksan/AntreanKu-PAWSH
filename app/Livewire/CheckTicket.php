<?php

namespace App\Livewire;

use App\Concerns\NormalizesPhoneNumber;
use App\Models\Appointment;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class CheckTicket extends Component
{
    use NormalizesPhoneNumber;

    public string $query = '';

    public bool $hasSearched = false;

    public function search(): void
    {
        $throttleKey = 'check-ticket:'.hash('sha256', (string) request()->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 15)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('query', 'Terlalu banyak pencarian. Silakan coba lagi dalam '.$seconds.' detik.');

            return;
        }

        $this->validate([
            'query' => 'required|string|min:5|max:40',
        ], [
            'query.required' => 'Masukkan nomor WhatsApp lengkap atau kode lacak tiket.',
            'query.min' => 'Masukkan minimal 5 karakter (nomor WA lengkap atau kode lacak).',
        ]);

        RateLimiter::hit($throttleKey, 60);
        $this->hasSearched = true;
    }

    public function render()
    {
        $appointments = collect();

        if ($this->hasSearched && strlen(trim($this->query)) >= 5) {
            $rawQuery = trim($this->query);
            $upperQuery = strtoupper($rawQuery);
            $normalizedPhone = str_starts_with($upperQuery, 'TRK-') ? '' : $this->normalizePhone($rawQuery);

            // Exact match on phone or tracking_code prevents sequential ticket_number enumeration
            $appointments = Appointment::with(['service', 'staff'])
                ->where(function ($builder) use ($rawQuery, $upperQuery, $normalizedPhone): void {
                    $builder->where('tracking_code', $upperQuery)
                        ->orWhere('customer_phone', $rawQuery);

                    if ($normalizedPhone !== '' && $normalizedPhone !== $rawQuery) {
                        $builder->orWhere('customer_phone', $normalizedPhone);
                    }
                })
                ->latest()
                ->take(10)
                ->get();
        }

        return view('livewire.check-ticket', [
            'appointments' => $appointments,
        ])->layout('layouts.app', ['title' => 'Cek Tiket Reservasi - PAWSH!']);
    }
}
