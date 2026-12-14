<?php

namespace App\Livewire;

use App\Concerns\NormalizesPhoneNumber;
use App\Models\Appointment;
use App\Models\Service;
use App\Services\AppointmentSlotService;
use App\Services\PublicCatalogCache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class BookingForm extends Component
{
    use NormalizesPhoneNumber;

    public ?int $service_id = null;

    public ?int $staff_id = null;

    public string $booking_date = '';

    public string $time_slot = '';

    public string $customer_name = '';

    public string $customer_phone = '';

    public string $pet_name = '';

    public string $pet_type = 'Kucing';

    public string $notes = '';

    public int $currentStep = 1;

    /**
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'staff_id' => ['required', Rule::exists('staff_profiles', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'booking_date' => ['required', 'date', 'after_or_equal:today'],
            'time_slot' => ['required', 'string', Rule::in(AppointmentSlotService::TIME_SLOTS)],
            'customer_name' => ['required', 'string', 'min:3', 'max:100'],
            'customer_phone' => ['required', 'string', 'min:9', 'max:20', 'regex:/^[0-9]{9,15}$/'],
            'pet_name' => ['required', 'string', 'min:2', 'max:50'],
            'pet_type' => ['required', 'string', 'in:Kucing,Anjing Kecil,Kelinci,Lainnya'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'service_id.required' => 'Silakan pilih jenis layanan grooming.',
            'service_id.exists' => 'Layanan yang dipilih tidak valid atau sedang nonaktif.',
            'staff_id.required' => 'Silakan pilih staf groomer yang bertugas.',
            'staff_id.exists' => 'Staf groomer yang dipilih tidak valid atau sedang tidak aktif.',
            'booking_date.required' => 'Silakan tentukan tanggal reservasi.',
            'booking_date.after_or_equal' => 'Tanggal tidak boleh di masa lalu.',
            'time_slot.required' => 'Silakan pilih salah satu slot jam yang tersedia.',
            'time_slot.in' => 'Slot jam tidak sesuai dengan jadwal operasional studio.',
            'customer_name.required' => 'Nama pemilik wajib diisi.',
            'customer_name.min' => 'Nama pemilik minimal 3 karakter.',
            'customer_phone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'customer_phone.regex' => 'Format nomor WhatsApp tidak valid (contoh: 081234567890).',
            'pet_name.required' => 'Nama anabul wajib diisi.',
            'pet_type.required' => 'Pilih jenis anabul Anda.',
        ];
    }

    public function mount(AppointmentSlotService $slotService, PublicCatalogCache $catalogCache)
    {
        if (! Auth::check()) {
            $queryParams = array_filter([
                'service' => request()->filled('service') ? (int) request()->query('service') : null,
                'staff' => request()->filled('staff') ? (int) request()->query('staff') : null,
            ]);

            $intended = ! empty($queryParams) ? route('booking', $queryParams) : route('booking');

            session()->put('url.intended', $intended);
            session()->flash('warning', 'Silakan masuk atau daftar terlebih dahulu untuk memesan tiket antrean.');

            return $this->redirect(route('login'), navigate: true);
        }

        $this->booking_date = $slotService->getDefaultBookingDate();

        if (Auth::user()->role === 'customer') {
            $this->customer_name = Auth::user()->name;
            $this->customer_phone = (string) Auth::user()->phone;
        }

        $activeServices = $catalogCache->activeServices();
        $activeStaff = $catalogCache->activeStaff();

        // Auto select service from query string if available
        if (request()->filled('service')) {
            $service = $activeServices->firstWhere('id', (int) request()->query('service'));
            if ($service) {
                $this->service_id = $service->id;
            }
        }

        // Auto select staff from query string (e.g. from AI Consultant recommendation)
        if (request()->filled('staff')) {
            $staff = $activeStaff->firstWhere('id', (int) request()->query('staff'));
            if ($staff) {
                $this->staff_id = $staff->id;
            }
        }

        // Default to first active staff if not selected
        if (! $this->staff_id) {
            $firstStaff = $activeStaff->first();
            if ($firstStaff) {
                $this->staff_id = $firstStaff->id;
            }
        }
    }

    public function selectService(int $id): void
    {
        $this->service_id = $id;
        $this->time_slot = '';
    }

    public function selectStaff(int $id): void
    {
        $this->staff_id = $id;
        $this->time_slot = '';
    }

    public function updatedBookingDate(): void
    {
        $this->time_slot = '';
    }

    public function selectSlot(string $slot): void
    {
        $slotService = app(AppointmentSlotService::class);
        if (! $slotService->isValidSlot($slot)) {
            return;
        }

        if ($this->booking_date && $slotService->isPastSlot($this->booking_date, $slot)) {
            $this->addError('time_slot', 'Slot jam tersebut sudah terlewat untuk hari ini.');

            return;
        }

        $this->resetErrorBag('time_slot');
        $this->time_slot = $slot;
    }

    public function nextStep(): void
    {
        if ($this->currentStep === 1) {
            $this->validate([
                'service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)->whereNull('deleted_at')],
                'staff_id' => ['required', Rule::exists('staff_profiles', 'id')->where('is_active', true)->whereNull('deleted_at')],
            ], $this->messages());
            $this->currentStep = 2;

            return;
        }

        if ($this->currentStep === 2) {
            $this->validate([
                'booking_date' => ['required', 'date', 'after_or_equal:today'],
                'time_slot' => ['required', 'string', Rule::in(AppointmentSlotService::TIME_SLOTS)],
            ], $this->messages());

            $slotService = app(AppointmentSlotService::class);
            if ($slotService->isPastSlot($this->booking_date, $this->time_slot)) {
                $this->addError('time_slot', 'Slot jam tersebut sudah terlewat untuk hari ini. Silakan pilih slot lainnya.');

                return;
            }

            $duration = (int) (app(PublicCatalogCache::class)->activeServices()->firstWhere('id', $this->service_id)?->duration_minutes ?? 30);
            if (empty($slotService->getCoveredSlots($this->time_slot, $duration))) {
                $this->addError('time_slot', 'Durasi layanan melebihi jam operasional studio (21:00 WIB). Pilih slot lebih awal.');

                return;
            }

            if ($slotService->hasConflict((int) $this->staff_id, $this->booking_date, $this->time_slot, $duration, lockForUpdate: false)) {
                $this->addError('time_slot', 'Maaf, slot jam ini bertabrakan dengan jadwal lain yang sudah dipesan.');

                return;
            }

            $this->currentStep = 3;

            return;
        }
    }

    public function prevStep(): void
    {
        if ($this->currentStep > 1) {
            $this->currentStep--;
        }
    }

    public function goToStep(int $step): void
    {
        if ($step < $this->currentStep && $step >= 1) {
            $this->currentStep = $step;

            return;
        }

        if ($step === 2 && $this->currentStep === 1) {
            $this->nextStep();

            return;
        }

        if ($step === 3 && $this->currentStep === 2) {
            $this->nextStep();

            return;
        }
    }

    /**
     * Compute available 30-minute time slots for the chosen staff, date, and service duration.
     *
     * @return array<int, array{time: string, is_available: bool, reason: ?string}>
     */
    public function getTimeSlotsProperty(): array
    {
        if (! $this->staff_id || ! $this->booking_date) {
            return [];
        }

        $duration = (int) (app(PublicCatalogCache::class)->activeServices()->firstWhere('id', $this->service_id)?->duration_minutes ?? 30);

        return app(AppointmentSlotService::class)->getSlotAvailability(
            staffId: (int) $this->staff_id,
            bookingDate: $this->booking_date,
            durationMinutes: $duration,
            allowPastSlots: false
        );
    }

    public function submitBooking()
    {
        abort_unless(Auth::check(), 401);

        $this->customer_phone = $this->normalizePhone($this->customer_phone);
        $this->customer_name = trim($this->customer_name);
        $this->pet_name = trim($this->pet_name);

        $this->validate();

        $slotService = app(AppointmentSlotService::class);
        if ($slotService->isPastSlot($this->booking_date, $this->time_slot)) {
            $this->addError('time_slot', 'Slot jam tersebut sudah terlewat untuk hari ini. Silakan pilih slot lainnya.');
            $this->currentStep = 2;

            return;
        }

        $service = Service::where('is_active', true)->find($this->service_id);
        if (! $service) {
            $this->addError('service_id', 'Layanan yang dipilih tidak valid atau sedang nonaktif.');
            $this->currentStep = 1;

            return;
        }

        if (empty($slotService->getCoveredSlots($this->time_slot, (int) $service->duration_minutes))) {
            $this->addError('time_slot', 'Durasi layanan melebihi jam tutup studio (21:00 WIB). Silakan pilih jam lebih awal.');
            $this->currentStep = 2;

            return;
        }

        $appointment = DB::transaction(function () use ($slotService, $service): ?Appointment {
            if ($slotService->hasConflict((int) $this->staff_id, $this->booking_date, $this->time_slot, (int) $service->duration_minutes, lockForUpdate: true)) {
                return null;
            }

            $ticketNumber = $slotService->generateNextTicketNumber($this->booking_date);
            $trackingCode = 'TRK-'.strtoupper(Str::random(10));

            return Appointment::create([
                'user_id' => Auth::id(),
                'ticket_number' => $ticketNumber,
                'tracking_code' => $trackingCode,
                'customer_name' => $this->customer_name,
                'customer_phone' => $this->customer_phone,
                'pet_name' => $this->pet_name,
                'pet_type' => $this->pet_type,
                'staff_id' => $this->staff_id,
                'service_id' => $service->id,
                'service_name' => $service->name,
                'service_price' => (int) $service->price,
                'booking_date' => $this->booking_date,
                'time_slot' => $this->time_slot,
                'type' => 'online',
                'status' => 'pending',
                'notes' => $this->notes ? trim($this->notes) : null,
            ]);
        });

        if (! $appointment) {
            $this->addError('time_slot', 'Maaf, slot jam ini baru saja dipesan oleh orang lain. Silakan pilih slot lainnya.');
            $this->currentStep = 2;

            return;
        }

        session()->flash('success', 'Reservasi berhasil! Nomor tiket digital Anda: '.$appointment->ticket_number);

        return $this->redirect(route('ticket-status', ['tracking_code' => $appointment->tracking_code]), navigate: true);
    }

    public function render(PublicCatalogCache $catalogCache)
    {
        $services = $catalogCache->activeServices();
        $staffList = $catalogCache->activeStaff();

        return view('livewire.booking-form', [
            'services' => $services,
            'staffList' => $staffList,
            'selectedService' => $services->firstWhere('id', $this->service_id),
            'selectedStaff' => $staffList->firstWhere('id', $this->staff_id),
        ])->layout('layouts.app', ['title' => 'Form Ambil Antrean & Reservasi - PAWSH!']);
    }
}
