<?php

namespace App\Livewire\Auth;

use App\Concerns\NormalizesPhoneNumber;
use App\Concerns\ValidatesSafeRedirect;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Livewire\Component;

class Login extends Component
{
    use NormalizesPhoneNumber, ValidatesSafeRedirect;

    public string $login = '';

    public string $password = '';

    public bool $remember = false;

    /**
     * @return array<string, string>
     */
    protected function rules(): array
    {
        return [
            'login' => 'required|string|max:120',
            'password' => 'required|string|max:128',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'login.required' => 'Nomor HP atau Email wajib diisi.',
            'password.required' => 'Kata sandi wajib diisi.',
        ];
    }

    public function authenticate()
    {
        $this->validate();

        $rawLogin = trim($this->login);
        $isEmail = filter_var($rawLogin, FILTER_VALIDATE_EMAIL) !== false;
        $loginType = $isEmail ? 'email' : 'phone';
        $normalizedIdentifier = $isEmail ? Str::lower($rawLogin) : $this->normalizePhone($rawLogin);

        $ipAddress = (string) request()->ip();
        $accountThrottleKey = 'login:'.hash('sha256', $normalizedIdentifier.'|'.$ipAddress);
        $ipThrottleKey = 'login-ip:'.hash('sha256', $ipAddress);

        if (RateLimiter::tooManyAttempts($accountThrottleKey, 5) || RateLimiter::tooManyAttempts($ipThrottleKey, 20)) {
            $seconds = max(
                RateLimiter::availableIn($accountThrottleKey),
                RateLimiter::availableIn($ipThrottleKey)
            );
            $this->addError('login', 'Terlalu banyak percobaan masuk. Coba lagi dalam '.$seconds.' detik.');

            return;
        }

        $credentials = [
            $loginType => $normalizedIdentifier,
            'password' => $this->password,
        ];

        if (! Auth::attempt($credentials, $this->remember)) {
            RateLimiter::hit($accountThrottleKey, 60);
            RateLimiter::hit($ipThrottleKey, 60);
            $this->addError('login', 'Kredensial yang dimasukkan tidak cocok dengan catatan kami.');

            return;
        }

        RateLimiter::clear($accountThrottleKey);
        session()->regenerate();

        $user = Auth::user();

        session()->flash('success', 'Selamat datang kembali, '.$user->name.'!');

        $intended = session()->pull('url.intended');
        if ($this->isSafeRedirectUrl($intended)) {
            return $this->redirect($intended, navigate: true);
        }

        if ($user->role === 'owner') {
            return $this->redirect(route('owner'), navigate: true);
        }

        if ($user->role === 'staff') {
            return $this->redirect(route('workstation'), navigate: true);
        }

        return $this->redirect(route('customer-dashboard'), navigate: true);
    }

    public function fillCredentials(string $login, string $password = '123aja'): void
    {
        if (! app()->isLocal()) {
            return;
        }

        $this->login = $login;
        $this->password = $password;
        $this->resetErrorBag();
    }

    public function render()
    {
        return view('livewire.auth.login')
            ->layout('layouts.app', ['title' => 'Masuk ke Akun - AntreanKu']);
    }
}
