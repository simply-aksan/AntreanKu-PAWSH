<?php

namespace App\Livewire;

use App\Concerns\NormalizesPhoneNumber;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use App\Services\AppointmentSlotService;
use App\Services\PublicCatalogCache;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class CashierWorkstation extends Component
{
    use NormalizesPhoneNumber;

    public string $selectedDate = '';

    public ?int $filterStaffId = null;

    // Walk-In Modal State
    public bool $showWalkInModal = false;

    public string $walkIn_customer_name = '';

    public string $walkIn_customer_phone = '';

    public string $walkIn_pet_name = '';

    public string $walkIn_pet_type = 'Kucing';

    public ?int $walkIn_service_id = null;

    public ?int $walkIn_staff_id = null;

    public string $walkIn_time_slot = '';

    public string $walkIn_notes = '';

    // Payment Modal State
    public bool $showPaymentModal = false;

    public ?int $payingAppointmentId = null;

    public string $payment_method = 'tunai';

    private function authorizeStaff(): void
    {
        $user = Auth::user();
        if (! $user || ! in_array($user->role, ['owner', 'staff'], true)) {
            abort(403, 'Akses terbatas untuk staf dan pemilik usaha.');
        }
    }

    public function mount(AppointmentSlotService $slotService, PublicCatalogCache $catalogCache)
    {
        if (! Auth::check()) {
            return $this->redirect(route('login'), navigate: true);
        }

        $this->authorizeStaff();

        $this->selectedDate = Carbon::today()->format('Y-m-d');

        $firstStaff = $catalogCache->activeStaff()->first();
        if ($firstStaff) {
            $this->walkIn_staff_id = $firstStaff->id;
        }

        $firstService = $catalogCache->activeServices()->first();
        if ($firstService) {
            $this->walkIn_service_id = $firstService->id;
        }

        $this->walkIn_time_slot = $slotService->getDefaultWalkInSlot(
            $this->walkIn_staff_id,
            $this->selectedDate,
            (int) ($firstService?->duration_minutes ?? 30)
        );
    }

    /**
     * Available walk-in time slots for the selected staff and date.
     *
     * @return array<int, array{time: string, is_available: bool, reason: ?string}>
     */
    public function getWalkInTimeSlotsProperty(): array
    {
        if (! $this->walkIn_staff_id || ! $this->selectedDate) {
            return [];
        }

        $duration = (int) (app(PublicCatalogCache::class)->activeServices()->firstWhere('id', $this->walkIn_service_id)?->duration_minutes ?? 30);

        return app(AppointmentSlotService::class)->getSlotAvailability(
            staffId: (int) $this->walkIn_staff_id,
            bookingDate: $this->selectedDate,
            durationMinutes: $duration,
            allowPastSlots: true
        );
    }

    /**
     * Call next queue / Start serving.
     */
    public function startServing(int $id): void
    {
        $this->authorizeStaff();

        $app = Appointment::find($id);
        if ($app && $app->status === 'pending') {
            $app->update(['status' => 'serving']);
            app(PublicCatalogCache::class)->forgetServingToday();
            $message = 'Nomor tiket #'.$app->ticket_number.' kini berstatus [SEDANG DILAYANI].';
            session()->flash('success', $message);
            $this->dispatch('toast', type: 'success', message: $message);
        }
    }

    /**
     * Mark customer as No-Show.
     */
    public function markNoShow(int $id): void
    {
        $this->authorizeStaff();

        $app = Appointment::find($id);
        if ($app && $app->status === 'pending') {
            $app->update(['status' => 'no_show']);
            app(PublicCatalogCache::class)->forgetServingToday();
            $message = 'Nomor tiket #'.$app->ticket_number.' ditandai [TIDAK HADIR / NO-SHOW].';
            session()->flash('error', $message);
            $this->dispatch('toast', type: 'error', message: $message);
        }
    }

    /**
     * Cancel an appointment.
     */
    public function cancelTicket(int $id): void
    {
        $this->authorizeStaff();

        $app = Appointment::find($id);
        if ($app && ! in_array($app->status, ['completed', 'cancelled'], true)) {
            $app->update(['status' => 'cancelled']);
            app(PublicCatalogCache::class)->forgetServingToday();
            $message = 'Nomor tiket #'.$app->ticket_number.' telah dibatalkan.';
            session()->flash('error', $message);
            $this->dispatch('toast', type: 'error', message: $message);
        }
    }

    /**
     * Open Payment Modal for an appointment.
     */
    public function openPaymentModal(int $id): void
    {
        $this->authorizeStaff();

        $this->payingAppointmentId = $id;
        $this->payment_method = 'tunai';
        $this->showPaymentModal = true;
    }

    /**
     * Complete transaction and mark appointment as completed.
     */
    public function confirmPayment(): void
    {
        $this->authorizeStaff();

        $this->validate([
            'payingAppointmentId' => ['required', 'integer', 'exists:appointments,id'],
            'payment_method' => ['required', 'string', Rule::in(['tunai', 'qris', 'transfer'])],
        ]);

        $app = Appointment::with('service')->find($this->payingAppointmentId);
        if (! $app || $app->status === 'cancelled') {
            return;
        }

        $invoiceNumber = 'INV-'.date('Ymd').'-'.strtoupper(Str::random(6));
        $billableAmount = $app->resolved_service_price;

        DB::transaction(function () use ($app, $invoiceNumber, $billableAmount): void {
            Transaction::updateOrCreate(
                ['appointment_id' => $app->id],
                [
                    'invoice_number' => $invoiceNumber,
                    'amount' => $billableAmount,
                    'payment_method' => $this->payment_method,
                    'status' => 'paid',
                    'paid_at' => Carbon::now(),
                    'cashier_name' => Auth::user()?->name ?? 'Kasir Operasional',
                ]
            );

            $app->update(['status' => 'completed']);
        });

        app(PublicCatalogCache::class)->forgetServingToday();

        $this->showPaymentModal = false;
        $this->payingAppointmentId = null;

        $message = 'Pembayaran tiket #'.$app->ticket_number.' lunas ('.strtoupper($this->payment_method).'). Status: [SELESAI].';
        session()->flash('success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    /**
     * Submit Walk-In customer from Cashier Desk with anti double-booking protection.
     */
    public function submitWalkIn(): void
    {
        $this->authorizeStaff();

        $this->walkIn_customer_phone = $this->normalizePhone($this->walkIn_customer_phone);
        $this->walkIn_customer_name = trim($this->walkIn_customer_name);
        $this->walkIn_pet_name = trim($this->walkIn_pet_name);

        $this->validate([
            'walkIn_customer_name' => ['required', 'string', 'min:3', 'max:100'],
            'walkIn_customer_phone' => ['required', 'string', 'min:8', 'max:20', 'regex:/^[0-9]{8,15}$/'],
            'walkIn_pet_name' => ['required', 'string', 'min:2', 'max:50'],
            'walkIn_pet_type' => ['required', 'string', Rule::in(['Kucing', 'Anjing Kecil', 'Kelinci', 'Lainnya'])],
            'walkIn_service_id' => ['required', Rule::exists('services', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'walkIn_staff_id' => ['required', Rule::exists('staff_profiles', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'walkIn_time_slot' => ['required', 'string', Rule::in(AppointmentSlotService::TIME_SLOTS)],
            'walkIn_notes' => ['nullable', 'string', 'max:500'],
        ], [
            'walkIn_customer_name.required' => 'Nama pelanggan walk-in wajib diisi.',
            'walkIn_customer_phone.required' => 'Nomor HP wajib diisi.',
            'walkIn_customer_phone.regex' => 'Format nomor WhatsApp hanya boleh angka valid.',
            'walkIn_pet_name.required' => 'Nama anabul wajib diisi.',
            'walkIn_service_id.required' => 'Pilih jenis layanan.',
            'walkIn_staff_id.required' => 'Pilih groomer.',
            'walkIn_time_slot.required' => 'Pilih slot jam.',
            'walkIn_time_slot.in' => 'Slot jam tidak valid. Pilih slot resmi operasional (09:00 - 20:30).',
        ]);

        $slotService = app(AppointmentSlotService::class);
        $service = Service::where('is_active', true)->find($this->walkIn_service_id);
        if (! $service) {
            $this->addError('walkIn_service_id', 'Layanan tidak aktif atau tidak ditemukan.');

            return;
        }

        if (empty($slotService->getCoveredSlots($this->walkIn_time_slot, (int) $service->duration_minutes))) {
            $this->addError('walkIn_time_slot', 'Durasi layanan melebihi jam tutup studio (21:00 WIB). Pilih slot lebih awal.');

            return;
        }

        $matchedCustomer = User::where('phone', $this->walkIn_customer_phone)
            ->where('role', 'customer')
            ->first();

        $ticketNumber = DB::transaction(function () use ($slotService, $service, $matchedCustomer): ?string {
            if ($slotService->hasConflict((int) $this->walkIn_staff_id, $this->selectedDate, $this->walkIn_time_slot, (int) $service->duration_minutes, lockForUpdate: true)) {
                return null;
            }

            $ticketNumber = $slotService->generateNextTicketNumber($this->selectedDate);
            $trackingCode = 'TRK-WLK'.strtoupper(Str::random(7));

            Appointment::create([
                'user_id' => $matchedCustomer?->id,
                'ticket_number' => $ticketNumber,
                'tracking_code' => $trackingCode,
                'customer_name' => $this->walkIn_customer_name,
                'customer_phone' => $this->walkIn_customer_phone,
                'pet_name' => $this->walkIn_pet_name,
                'pet_type' => $this->walkIn_pet_type,
                'staff_id' => $this->walkIn_staff_id,
                'service_id' => $service->id,
                'service_name' => $service->name,
                'service_price' => (int) $service->price,
                'booking_date' => $this->selectedDate,
                'time_slot' => $this->walkIn_time_slot,
                'type' => 'walk_in',
                'status' => 'pending',
                'notes' => $this->walkIn_notes ? '[Walk-In] '.trim($this->walkIn_notes) : '[Walk-In Pelanggan Langsung]',
            ]);

            return $ticketNumber;
        });

        if ($ticketNumber === null) {
            $this->addError('walkIn_time_slot', 'Slot jam ini sudah terisi untuk groomer tersebut. Pilih slot jam kosong lainnya.');

            return;
        }

        $this->reset([
            'walkIn_customer_name',
            'walkIn_customer_phone',
            'walkIn_pet_name',
            'walkIn_notes',
            'showWalkInModal',
        ]);

        $this->walkIn_time_slot = $slotService->getDefaultWalkInSlot(
            $this->walkIn_staff_id,
            $this->selectedDate,
            (int) $service->duration_minutes
        );

        $message = 'Pelanggan walk-in berhasil didaftarkan dengan tiket #'.$ticketNumber.'.';
        session()->flash('success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function render(PublicCatalogCache $catalogCache)
    {
        $this->authorizeStaff();

        $query = Appointment::with(['service', 'staff', 'transaction'])
            ->whereDate('booking_date', $this->selectedDate);

        if ($this->filterStaffId) {
            $query->where('staff_id', $this->filterStaffId);
        }

        $appointments = $query->orderBy('time_slot', 'asc')->get();

        $totalCount = $appointments->count();
        $servingCount = $appointments->where('status', 'serving')->count();
        $pendingCount = $appointments->where('status', 'pending')->count();
        $completedCount = $appointments->where('status', 'completed')->count();

        $totalRevenueToday = Transaction::whereDate('paid_at', $this->selectedDate)
            ->where('status', 'paid')
            ->sum('amount');

        $payingAppointment = null;
        if ($this->payingAppointmentId) {
            $payingAppointment = $appointments->firstWhere('id', $this->payingAppointmentId)
                ?? Appointment::with('service')->find($this->payingAppointmentId);
        }

        return view('livewire.cashier-workstation', [
            'appointments' => $appointments,
            'totalCount' => $totalCount,
            'servingCount' => $servingCount,
            'pendingCount' => $pendingCount,
            'completedCount' => $completedCount,
            'totalRevenueToday' => $totalRevenueToday,
            'staffList' => $catalogCache->activeStaff(),
            'servicesList' => $catalogCache->activeServices(),
            'payingAppointment' => $payingAppointment,
        ])->layout('layouts.app', ['title' => 'Meja Kasir & Operasional Antrean - PAWSH!']);
    }
}
