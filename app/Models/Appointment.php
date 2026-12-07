<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Appointment extends Model
{
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'ticket_number',
        'tracking_code',
        'customer_name',
        'customer_phone',
        'pet_name',
        'pet_type',
        'staff_id',
        'service_id',
        'service_name',
        'service_price',
        'booking_date',
        'time_slot',
        'type',
        'status',
        'notes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'booking_date' => 'date',
            'service_price' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_id')->withTrashed();
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class)->withTrashed();
    }

    public function transaction(): HasOne
    {
        return $this->hasOne(Transaction::class);
    }

    /**
     * Resolve immutable service name snapshot with fallback to related service.
     */
    public function getResolvedServiceNameAttribute(): string
    {
        return $this->service_name ?: ($this->service?->name ?? 'Layanan Terarsip');
    }

    /**
     * Resolve immutable service price snapshot with fallback to related service.
     */
    public function getResolvedServicePriceAttribute(): int
    {
        if ($this->service_price !== null) {
            return (int) $this->service_price;
        }

        return (int) ($this->service?->price ?? 0);
    }

    public function getMaskedPhoneAttribute(): string
    {
        $phone = trim((string) $this->customer_phone);
        $len = strlen($phone);

        if ($len >= 8) {
            return substr($phone, 0, 4).str_repeat('*', $len - 7).substr($phone, -3);
        }

        return '****';
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu Giliran',
            'serving' => 'Sedang Dilayani',
            'completed' => 'Selesai & Siap Dijemput',
            'cancelled' => 'Dibatalkan',
            'no_show' => 'Tidak Hadir (No-Show)',
            default => ucfirst($this->status),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'bg-[#FFBA08] text-black',
            'serving' => 'bg-[#BEE1E6] text-black',
            'completed' => 'bg-[#A7D7C5] text-black',
            'cancelled' => 'bg-[#F28482] text-black',
            'no_show' => 'bg-stone-200 text-stone-700',
            default => 'bg-white text-black',
        };
    }
}
