<?php

namespace App\Livewire;

use App\Concerns\NormalizesPhoneNumber;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\Transaction;
use App\Models\User;
use App\Services\PublicCatalogCache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithPagination;

class OwnerPortal extends Component
{
    use NormalizesPhoneNumber, WithPagination;

    /**
     * Allowed Lucide icon keys for service cards.
     *
     * @var array<int, string>
     */
    private const ALLOWED_ICONS = ['bath', 'scissors', 'sparkles', 'dog', 'heart', 'paw-print'];

    // New Service form state
    public bool $showNewServiceModal = false;

    public string $new_name = '';

    public string $new_description = '';

    public int $new_price = 50000;

    public int $new_duration = 30;

    public string $new_icon = 'sparkles';

    public string $new_badge_color = '#FFBA08';

    // Edit Service form state
    public bool $showEditServiceModal = false;

    public ?int $edit_service_id = null;

    public string $edit_name = '';

    public string $edit_description = '';

    public int $edit_price = 50000;

    public int $edit_duration = 30;

    public string $edit_icon = 'sparkles';

    public string $edit_badge_color = '#FFBA08';

    // New Staff form state
    public bool $showNewStaffModal = false;

    public string $new_staff_name = '';

    public string $new_staff_email = '';

    public string $new_staff_phone = '';

    public string $new_staff_password = '';

    public string $new_staff_nickname = '';

    public string $new_staff_title = '';

    public string $new_staff_bio = '';

    public string $new_staff_badge_color = '#FFBA08';

    // Edit Staff form state
    public bool $showEditStaffModal = false;

    public ?int $edit_staff_id = null;

    public string $edit_staff_name = '';

    public string $edit_staff_email = '';

    public string $edit_staff_nickname = '';

    public string $edit_staff_title = '';

    public string $edit_staff_bio = '';

    public string $edit_staff_phone = '';

    public string $edit_staff_badge_color = '#FFBA08';

    private function authorizeOwner(): void
    {
        $user = Auth::user();
        if (! $user || $user->role !== 'owner') {
            abort(403, 'Akses terbatas khusus Pemilik Usaha (Owner).');
        }
    }

    public function mount()
    {
        if (! Auth::check()) {
            return $this->redirect(route('login'), navigate: true);
        }

        $this->authorizeOwner();
    }

    /* ---------------- SERVICES CRUD ---------------- */

    public function createService(): void
    {
        $this->authorizeOwner();

        $this->validate([
            'new_name' => ['required', 'string', 'min:3', 'max:100'],
            'new_description' => ['nullable', 'string', 'max:500'],
            'new_price' => ['required', 'integer', 'min:1000', 'max:50000000'],
            'new_duration' => ['required', 'integer', 'min:15', 'max:180'],
            'new_icon' => ['required', 'string', Rule::in(self::ALLOWED_ICONS)],
            'new_badge_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'new_name.required' => 'Nama layanan wajib diisi.',
            'new_price.required' => 'Tarif layanan wajib diisi.',
            'new_badge_color.regex' => 'Format warna badge harus berupa kode hex yang valid.',
        ]);

        Service::create([
            'name' => trim($this->new_name),
            'slug' => Str::slug($this->new_name).'-'.strtolower(Str::random(4)),
            'description' => trim($this->new_description) ?: 'Layanan perawatan higienis dan profesional.',
            'price' => $this->new_price,
            'duration_minutes' => $this->new_duration,
            'icon' => $this->new_icon,
            'badge_color' => $this->new_badge_color,
            'is_active' => true,
        ]);

        app(PublicCatalogCache::class)->forgetCatalog();

        $this->reset([
            'new_name',
            'new_description',
            'new_price',
            'new_duration',
            'new_icon',
            'new_badge_color',
            'showNewServiceModal',
        ]);

        $message = 'Layanan baru berhasil ditambahkan.';
        session()->flash('success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function openEditService(int $id): void
    {
        $this->authorizeOwner();

        $service = Service::findOrFail($id);
        $this->edit_service_id = $service->id;
        $this->edit_name = $service->name;
        $this->edit_description = (string) $service->description;
        $this->edit_price = (int) $service->price;
        $this->edit_duration = (int) $service->duration_minutes;
        $this->edit_icon = in_array($service->icon, self::ALLOWED_ICONS, true) ? $service->icon : 'sparkles';
        $this->edit_badge_color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $service->badge_color) ? $service->badge_color : '#FFBA08';

        $this->showEditServiceModal = true;
    }

    public function updateService(): void
    {
        $this->authorizeOwner();

        $this->validate([
            'edit_name' => ['required', 'string', 'min:3', 'max:100'],
            'edit_description' => ['nullable', 'string', 'max:500'],
            'edit_price' => ['required', 'integer', 'min:1000', 'max:50000000'],
            'edit_duration' => ['required', 'integer', 'min:15', 'max:180'],
            'edit_icon' => ['required', 'string', Rule::in(self::ALLOWED_ICONS)],
            'edit_badge_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        $service = Service::findOrFail($this->edit_service_id);
        $service->update([
            'name' => trim($this->edit_name),
            'description' => trim($this->edit_description),
            'price' => $this->edit_price,
            'duration_minutes' => $this->edit_duration,
            'icon' => $this->edit_icon,
            'badge_color' => $this->edit_badge_color,
        ]);

        app(PublicCatalogCache::class)->forgetCatalog();

        $this->showEditServiceModal = false;
        $this->edit_service_id = null;

        $message = 'Layanan '.$service->name.' berhasil diperbarui.';
        session()->flash('success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function deleteService(int $id): void
    {
        $this->authorizeOwner();

        $service = Service::findOrFail($id);

        $hasActiveAppointments = $service->appointments()
            ->whereIn('status', ['pending', 'serving'])
            ->exists();

        if ($hasActiveAppointments) {
            $warning = 'Layanan '.$service->name.' masih memiliki antrean aktif. Selesaikan atau batalkan antrean terlebih dahulu.';
            session()->flash('error', $warning);
            $this->dispatch('toast', type: 'error', message: $warning);

            return;
        }

        $name = $service->name;
        $service->update(['is_active' => false]);
        $service->delete();
        app(PublicCatalogCache::class)->forgetCatalog();

        $message = 'Layanan '.$name.' telah diarsipkan. Riwayat transaksi terdahulu tetap tersimpan aman.';
        session()->flash('success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function toggleServiceStatus(int $id): void
    {
        $this->authorizeOwner();

        $service = Service::findOrFail($id);
        $service->update(['is_active' => ! $service->is_active]);
        app(PublicCatalogCache::class)->forgetCatalog();
        $message = 'Status layanan '.$service->name.' diperbarui.';
        session()->flash('success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    /* ---------------- STAFF CRUD ---------------- */

    public function createStaff(): void
    {
        $this->authorizeOwner();

        $this->new_staff_phone = $this->normalizePhone($this->new_staff_phone);
        $this->new_staff_email = trim($this->new_staff_email);

        $this->validate([
            'new_staff_name' => ['required', 'string', 'min:3', 'max:100'],
            'new_staff_nickname' => ['required', 'string', 'min:2', 'max:50'],
            'new_staff_title' => ['required', 'string', 'min:2', 'max:100'],
            'new_staff_bio' => ['nullable', 'string', 'max:500'],
            'new_staff_phone' => ['required', 'string', 'min:9', 'max:20', 'regex:/^[0-9]{9,15}$/', 'unique:users,phone'],
            'new_staff_email' => ['nullable', 'email', 'max:100', 'unique:users,email'],
            'new_staff_password' => ['nullable', 'string', 'min:6', 'max:128'],
            'new_staff_badge_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [
            'new_staff_name.required' => 'Nama lengkap staf wajib diisi.',
            'new_staff_nickname.required' => 'Nama panggilan staf wajib diisi.',
            'new_staff_phone.required' => 'Nomor HP staf wajib diisi.',
            'new_staff_phone.regex' => 'Format nomor HP tidak valid.',
            'new_staff_phone.unique' => 'Nomor HP ini sudah digunakan akun lain.',
            'new_staff_email.email' => 'Format email tidak valid.',
            'new_staff_email.unique' => 'Email ini sudah digunakan akun lain.',
            'new_staff_password.min' => 'Kata sandi minimal 6 karakter.',
        ]);

        $plainPassword = trim($this->new_staff_password) !== '' ? trim($this->new_staff_password) : '123aja';
        $usedCustomPassword = trim($this->new_staff_password) !== '';

        DB::transaction(function () use ($plainPassword): void {
            $user = User::create([
                'name' => trim($this->new_staff_name),
                'email' => $this->new_staff_email !== '' ? Str::lower($this->new_staff_email) : 'staff.'.strtolower(Str::random(8)).'@gmail.com',
                'phone' => $this->new_staff_phone,
                'password' => Hash::make($plainPassword),
                'role' => 'staff',
            ]);

            StaffProfile::create([
                'user_id' => $user->id,
                'nickname' => trim($this->new_staff_nickname),
                'title' => trim($this->new_staff_title),
                'bio' => trim($this->new_staff_bio) ?: 'Staf groomer profesional berdedikasi tinggi.',
                'avatar' => null,
                'badge_color' => $this->new_staff_badge_color,
                'is_active' => true,
            ]);
        });

        app(PublicCatalogCache::class)->forgetCatalog();

        $this->reset([
            'new_staff_name',
            'new_staff_nickname',
            'new_staff_title',
            'new_staff_phone',
            'new_staff_email',
            'new_staff_password',
            'new_staff_bio',
            'showNewStaffModal',
        ]);

        $message = $usedCustomPassword
            ? 'Staf groomer baru berhasil didaftarkan dengan kata sandi khusus.'
            : 'Staf groomer baru berhasil didaftarkan (Kata sandi awal: 123aja).';
        session()->flash('success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function openEditStaff(int $id): void
    {
        $this->authorizeOwner();

        $staff = StaffProfile::with('user')->findOrFail($id);
        $this->edit_staff_id = $staff->id;
        $this->edit_staff_name = (string) ($staff->user?->name ?? '');
        $this->edit_staff_email = (string) ($staff->user?->email ?? '');
        $this->edit_staff_nickname = $staff->nickname;
        $this->edit_staff_title = $staff->title;
        $this->edit_staff_bio = (string) $staff->bio;
        $this->edit_staff_phone = (string) ($staff->user?->phone ?? '');
        $this->edit_staff_badge_color = preg_match('/^#[0-9A-Fa-f]{6}$/', (string) $staff->badge_color) ? $staff->badge_color : '#FFBA08';

        $this->showEditStaffModal = true;
    }

    public function updateStaff(): void
    {
        $this->authorizeOwner();

        $staff = StaffProfile::with('user')->findOrFail($this->edit_staff_id);
        $this->edit_staff_phone = $this->normalizePhone($this->edit_staff_phone);
        $this->edit_staff_email = trim($this->edit_staff_email);

        $this->validate([
            'edit_staff_name' => ['required', 'string', 'min:3', 'max:100'],
            'edit_staff_nickname' => ['required', 'string', 'min:2', 'max:50'],
            'edit_staff_title' => ['required', 'string', 'min:2', 'max:100'],
            'edit_staff_bio' => ['nullable', 'string', 'max:500'],
            'edit_staff_phone' => ['required', 'string', 'min:9', 'max:20', 'regex:/^[0-9]{9,15}$/', Rule::unique('users', 'phone')->ignore($staff->user_id)],
            'edit_staff_email' => ['nullable', 'email', 'max:100', Rule::unique('users', 'email')->ignore($staff->user_id)],
            'edit_staff_badge_color' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ]);

        DB::transaction(function () use ($staff): void {
            $staff->update([
                'nickname' => trim($this->edit_staff_nickname),
                'title' => trim($this->edit_staff_title),
                'bio' => trim($this->edit_staff_bio),
                'badge_color' => $this->edit_staff_badge_color,
            ]);

            if ($staff->user) {
                $staff->user->update([
                    'name' => trim($this->edit_staff_name),
                    'phone' => $this->edit_staff_phone,
                    'email' => $this->edit_staff_email !== '' ? Str::lower($this->edit_staff_email) : $staff->user->email,
                ]);
            }
        });

        app(PublicCatalogCache::class)->forgetCatalog();

        $this->showEditStaffModal = false;
        $this->edit_staff_id = null;

        $message = 'Data groomer '.$staff->nickname.' berhasil diperbarui.';
        session()->flash('success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function deleteStaff(int $id): void
    {
        $this->authorizeOwner();

        $staff = StaffProfile::with('user')->findOrFail($id);

        $hasActiveAppointments = $staff->appointments()
            ->whereIn('status', ['pending', 'serving'])
            ->exists();

        if ($hasActiveAppointments) {
            $warning = 'Staf '.$staff->nickname.' masih memiliki antrean aktif. Alihkan atau selesaikan antrean terlebih dahulu.';
            session()->flash('error', $warning);
            $this->dispatch('toast', type: 'error', message: $warning);

            return;
        }

        $name = $staff->nickname;
        $user = $staff->user;

        DB::transaction(function () use ($staff, $user): void {
            $staff->update(['is_active' => false]);
            $staff->delete();

            if ($user && $user->id !== Auth::id()) {
                $user->delete();
            }
        });

        app(PublicCatalogCache::class)->forgetCatalog();

        $message = 'Staf groomer '.$name.' telah diarsipkan dari sistem. Riwayat transaksi terdahulu tetap tersimpan aman.';
        session()->flash('success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function toggleStaffStatus(int $id): void
    {
        $this->authorizeOwner();

        $staff = StaffProfile::findOrFail($id);
        $staff->update(['is_active' => ! $staff->is_active]);
        app(PublicCatalogCache::class)->forgetCatalog();
        $message = 'Status groomer '.$staff->nickname.' diperbarui.';
        session()->flash('success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function render()
    {
        $this->authorizeOwner();

        return view('livewire.owner-portal', [
            'totalAppointments' => Appointment::count(),
            'totalRevenue' => Transaction::where('status', 'paid')->sum('amount'),
            'services' => Service::orderBy('id')->get(),
            'staffList' => StaffProfile::with('user')->orderBy('id')->get(),
            'recentTransactions' => Transaction::with(['appointment.service', 'appointment.staff'])
                ->latest()
                ->paginate(8),
            'allowedIcons' => self::ALLOWED_ICONS,
        ])->layout('layouts.app', ['title' => 'Owner Management Portal - AntreanKu']);
    }
}
