<?php

namespace App\Livewire;

use App\Services\GeminiConsultantService;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;

class AiConsultantModal extends Component
{
    public bool $isOpen = false;

    public string $petQuery = '';

    public ?array $result = null;

    public array $presetChips = [
        'Bulu gimbal & kusut parah',
        'Gatal-gatal, ada jamur & kutu',
        'Kucing persia perawatan rutin',
        'Anjing kotor & bau sehabis main',
        'Perawatan relaksasi & spa wangi',
    ];

    public function openModal(?string $preset = null): void
    {
        $this->isOpen = true;
        if ($preset) {
            $this->petQuery = $preset;
            $this->askAi(app(GeminiConsultantService::class));
        }
    }

    public function closeModal(): void
    {
        $this->isOpen = false;
        $this->resetErrorBag();
    }

    public function selectPreset(string $preset): void
    {
        $this->petQuery = $preset;
        $this->askAi(app(GeminiConsultantService::class));
    }

    public function askAi(GeminiConsultantService $consultant): void
    {
        $throttleKey = 'ai-consult:'.hash('sha256', (string) request()->ip());
        if (RateLimiter::tooManyAttempts($throttleKey, 10)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->addError('petQuery', 'Batas permintaan AI tercapai. Silakan tunggu '.$seconds.' detik.');

            return;
        }

        $this->validate([
            'petQuery' => 'required|string|min:3|max:500',
        ], [
            'petQuery.required' => 'Silakan ceritakan kondisi atau keluhan anabul Anda.',
            'petQuery.min' => 'Ceritakan kondisi minimal 3 karakter.',
        ]);

        RateLimiter::hit($throttleKey, 60);

        $this->result = $consultant->consult($this->petQuery);
    }

    public function resetConsultation(): void
    {
        $this->petQuery = '';
        $this->result = null;
        $this->resetErrorBag();
    }

    public function applyAndBook()
    {
        $this->isOpen = false;

        $params = array_filter([
            'service' => ! empty($this->result['recommended_service_id']) ? (int) $this->result['recommended_service_id'] : null,
            'staff' => ! empty($this->result['recommended_staff_id']) ? (int) $this->result['recommended_staff_id'] : null,
        ]);

        return $this->redirect(route('booking', $params), navigate: true);
    }

    public function render()
    {
        return view('livewire.ai-consultant-modal');
    }
}
