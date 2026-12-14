<?php

namespace App\Livewire;

use App\Concerns\NormalizesPhoneNumber;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Services\PublicCatalogCache;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

class UserProfile extends Component
{
    use NormalizesPhoneNumber;

    // Profile Fields
    public string $name = '';

    public string $phone = '';

    public ?string $email = null;

    // Staff-Specific Fields
    public ?string $nickname = '';

    public ?string $title = '';

    public ?string $bio = '';

    // Password Fields
    public string $current_password = '';

    public string $new_password = '';

    public string $new_password_confirmation = '';

    public function mount()
    {
        if (! Auth::check()) {
            return $this->redirect(route('login'), navigate: true);
        }

        $user = Auth::user();
        $this->name = $user->name;
        $this->phone = (string) $user->phone;
        $this->email = $user->email;

        if ($user->role === 'staff' && $user->staffProfile) {
            $this->nickname = $user->staffProfile->nickname;
            $this->title = $user->staffProfile->title;
            $this->bio = $user->staffProfile->bio;
        }
    }

    public function updateProfile(): void
    {
        abort_unless(Auth::check(), 401);

        $user = Auth::user();

        $this->name = trim($this->name);
        $this->phone = $this->normalizePhone($this->phone);
        $this->email = $this->email !== null && trim($this->email) !== '' ? Str::lower(trim($this->email)) : null;

        if ($user->role === 'staff') {
            $this->nickname = trim((string) $this->nickname);
            $this->title = trim((string) $this->title);
            $this->bio = trim((string) $this->bio);
        }

        $rules = [
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'phone' => [
                'required',
                'string',
                'min:9',
                'max:20',
                'regex:/^[0-9]{9,15}$/',
                Rule::unique('users', 'phone')->ignore($user->id),
            ],
            'email' => [
                'nullable',
                'email',
                'max:100',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
        ];

        if ($user->role === 'staff') {
            $rules['nickname'] = ['required', 'string', 'min:2', 'max:50'];
            $rules['title'] = ['required', 'string', 'min:2', 'max:100'];
            $rules['bio'] = ['nullable', 'string', 'max:300'];
        }

        $messages = [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 3 karakter.',
            'phone.required' => 'Nomor WhatsApp / HP wajib diisi.',
            'phone.regex' => 'Format nomor WhatsApp hanya boleh angka valid.',
            'phone.unique' => 'Nomor WhatsApp ini sudah digunakan oleh akun lain.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email ini sudah digunakan oleh akun lain.',
            'nickname.required' => 'Nama panggilan groomer wajib diisi.',
            'nickname.min' => 'Nama panggilan minimal 2 karakter.',
            'title.required' => 'Spesialisasi / jabatan groomer wajib diisi.',
            'title.min' => 'Spesialisasi minimal 2 karakter.',
        ];

        $this->validate($rules, $messages);

        $user->name = $this->name;
        $user->phone = $this->phone;
        $user->email = $this->email;
        $user->save();

        if ($user->role === 'staff' && $user->staffProfile) {
            $user->staffProfile->update([
                'nickname' => $this->nickname,
                'title' => $this->title,
                'bio' => $this->bio !== '' ? $this->bio : null,
            ]);
            app(PublicCatalogCache::class)->forgetCatalog();
        }

        $message = 'Data profil Anda berhasil disimpan.';
        session()->flash('profile_success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function updatePassword(): void
    {
        abort_unless(Auth::check(), 401);

        $this->validate([
            'current_password' => 'required|current_password:web',
            'new_password' => 'required|string|min:6|different:current_password',
            'new_password_confirmation' => 'required|same:new_password',
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini yang Anda masukkan salah.',
            'new_password.required' => 'Kata sandi baru wajib diisi.',
            'new_password.min' => 'Kata sandi baru minimal 6 karakter.',
            'new_password.different' => 'Kata sandi baru harus berbeda dari kata sandi saat ini.',
            'new_password_confirmation.required' => 'Konfirmasi kata sandi baru wajib diisi.',
            'new_password_confirmation.same' => 'Konfirmasi kata sandi tidak cocok dengan kata sandi baru.',
        ]);

        $user = Auth::user();
        $user->password = Hash::make($this->new_password);
        $user->save();

        $this->reset(['current_password', 'new_password', 'new_password_confirmation']);

        $message = 'Kata sandi berhasil diperbarui.';
        session()->flash('password_success', $message);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function saveAvatar(string $base64Data): void
    {
        abort_unless(Auth::check(), 401);

        $user = Auth::user();

        if (! preg_match('/^data:image\/(\w+);base64,/', $base64Data, $matches)) {
            $this->addError('avatar', 'Format gambar tidak valid.');

            return;
        }

        $imageType = strtolower($matches[1]);
        if (! in_array($imageType, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $this->addError('avatar', 'Format gambar harus JPG, PNG, atau WEBP.');

            return;
        }

        $data = substr($base64Data, strpos($base64Data, ',') + 1);
        $decodedData = base64_decode($data, true);

        if ($decodedData === false || @getimagesizefromstring($decodedData) === false) {
            $this->addError('avatar', 'File yang diunggah bukan gambar valid.');

            return;
        }

        if (strlen($decodedData) > 3 * 1024 * 1024) {
            $this->addError('avatar', 'Ukuran foto maksimal adalah 3 MB.');

            return;
        }

        $isServerless = isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || ! is_writable(public_path());

        if ($isServerless) {
            $storedAvatarValue = $base64Data;
        } else {
            $avatarDir = public_path('uploads/avatars');
            if (! file_exists($avatarDir)) {
                mkdir($avatarDir, 0755, true);
            }

            if ($user->avatar && ! str_starts_with($user->avatar, 'data:image/') && file_exists(public_path($user->avatar))) {
                @unlink(public_path($user->avatar));
            }

            $fileName = 'avatar_'.$user->id.'_'.time().'.png';
            $storedAvatarValue = 'uploads/avatars/'.$fileName;
            file_put_contents(public_path($storedAvatarValue), $decodedData);
        }

        $user->avatar = $storedAvatarValue;
        $user->save();

        if ($user->role === 'staff' && $user->staffProfile) {
            $user->staffProfile->update([
                'avatar' => $storedAvatarValue,
            ]);
            app(PublicCatalogCache::class)->forgetCatalog();
        }

        $freshUrl = $user->fresh()->avatar_url;
        $cacheBustedUrl = $freshUrl && ! str_starts_with($freshUrl, 'data:') ? $freshUrl.'?v='.time() : $freshUrl;

        $message = 'Foto profil berhasil disimpan dan diperbarui.';
        session()->flash('profile_success', $message);
        $this->dispatch('avatar-updated', url: $cacheBustedUrl);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function deleteAvatar(): void
    {
        abort_unless(Auth::check(), 401);

        $user = Auth::user();

        if ($user->avatar && ! str_starts_with($user->avatar, 'data:image/') && file_exists(public_path($user->avatar))) {
            @unlink(public_path($user->avatar));
        }

        $user->avatar = null;
        $user->save();

        if ($user->role === 'staff' && $user->staffProfile) {
            $user->staffProfile->update([
                'avatar' => null,
            ]);
            app(PublicCatalogCache::class)->forgetCatalog();
        }

        $message = 'Foto profil telah dihapus dan dikembalikan ke inisial nama.';
        session()->flash('profile_success', $message);
        $this->dispatch('avatar-updated', url: null);
        $this->dispatch('toast', type: 'success', message: $message);
    }

    public function render()
    {
        $user = Auth::user();

        $stats = [];
        if ($user->role === 'customer') {
            $userPhone = trim((string) ($user->phone ?? ''));
            $scopeToOwner = function ($query) use ($user, $userPhone): void {
                $query->where('user_id', $user->id);

                if ($userPhone !== '') {
                    $query->orWhere(function ($legacy) use ($userPhone): void {
                        $legacy->whereNull('user_id')
                            ->where('customer_phone', $userPhone);
                    });
                }
            };

            $stats['total_tickets'] = Appointment::where($scopeToOwner)->count();
            $stats['active_tickets'] = Appointment::where($scopeToOwner)
                ->whereIn('status', ['pending', 'serving'])
                ->count();
        } elseif ($user->role === 'staff') {
            $staffProfile = $user->staffProfile;
            $stats['handled_tickets'] = $staffProfile
                ? Appointment::where('staff_id', $staffProfile->id)->where('status', 'completed')->count()
                : 0;
            $stats['today_tickets'] = $staffProfile
                ? Appointment::where('staff_id', $staffProfile->id)
                    ->whereDate('booking_date', now()->format('Y-m-d'))
                    ->count()
                : 0;
        } elseif ($user->role === 'owner') {
            $stats['total_services'] = Service::count();
            $stats['total_staff'] = StaffProfile::count();
            $stats['total_appointments'] = Appointment::count();
        }

        return view('livewire.user-profile', [
            'user' => $user,
            'stats' => $stats,
        ])->layout('layouts.app', ['title' => 'Pengaturan Profil - AntreanKu']);
    }
}
