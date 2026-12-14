<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\StaffProfile;
use Carbon\Carbon;
use Illuminate\Contracts\Cache\Repository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class PublicCatalogCache
{
    private const SERVICES_KEY = 'pawsh:catalog:active_services:v2';

    private const STAFF_KEY = 'pawsh:catalog:active_staff:v2';

    private const SERVING_PREFIX = 'pawsh:queue:serving:v2:';

    private const CATALOG_TTL_SECONDS = 300;

    private const SERVING_TTL_SECONDS = 10;

    /**
     * Resolve local fast cache store (file on local/Vercel, array during PHPUnit).
     */
    private function store(): Repository
    {
        return Cache::store(app()->runningUnitTests() ? 'array' : 'file');
    }

    /**
     * Fetch active grooming services ordered by ID from local fast cache.
     * Stores plain scalar arrays for full compatibility with Laravel 13 serializable_classes=false.
     *
     * @return Collection<int, Service>
     */
    public function activeServices(): Collection
    {
        /** @var array<int, array<string, mixed>> $rows */
        $rows = $this->store()->remember(
            self::SERVICES_KEY,
            self::CATALOG_TTL_SECONDS,
            static fn (): array => Service::query()
                ->select(['id', 'name', 'slug', 'description', 'price', 'duration_minutes', 'icon', 'badge_color', 'is_active'])
                ->where('is_active', true)
                ->orderBy('id')
                ->get()
                ->map(static fn (Service $service): array => $service->getAttributes())
                ->all()
        );

        return Service::hydrate($rows);
    }

    /**
     * Fetch active staff profiles ordered by ID from local fast cache.
     * Stores plain scalar arrays for full compatibility with Laravel 13 serializable_classes=false.
     *
     * @return Collection<int, StaffProfile>
     */
    public function activeStaff(): Collection
    {
        /** @var array<int, array<string, mixed>> $rows */
        $rows = $this->store()->remember(
            self::STAFF_KEY,
            self::CATALOG_TTL_SECONDS,
            static fn (): array => StaffProfile::query()
                ->select(['id', 'user_id', 'nickname', 'title', 'bio', 'avatar', 'badge_color', 'is_active'])
                ->where('is_active', true)
                ->orderBy('id')
                ->get()
                ->map(static fn (StaffProfile $staff): array => $staff->getAttributes())
                ->all()
        );

        return StaffProfile::hydrate($rows);
    }

    /**
     * Fetch today's currently serving appointment (caches empty state safely as scalar array).
     */
    public function servingToday(): ?Appointment
    {
        $today = Carbon::today()->format('Y-m-d');

        /** @var array{row: ?array<string, mixed>} $cached */
        $cached = $this->store()->remember(
            self::SERVING_PREFIX.$today,
            self::SERVING_TTL_SECONDS,
            static function () use ($today): array {
                $appointment = Appointment::query()
                    ->select(['id', 'ticket_number', 'pet_name', 'status', 'booking_date'])
                    ->whereDate('booking_date', $today)
                    ->where('status', 'serving')
                    ->first();

                return ['row' => $appointment?->getAttributes()];
            }
        );

        if ($cached['row'] === null) {
            return null;
        }

        return Appointment::hydrate([$cached['row']])->first();
    }

    /**
     * Invalidate cached services and staff catalogs after Owner/Staff mutations.
     */
    public function forgetCatalog(): void
    {
        $store = $this->store();
        $store->forget(self::SERVICES_KEY);
        $store->forget(self::STAFF_KEY);
    }

    /**
     * Invalidate today's cached serving queue ticker after status transitions.
     */
    public function forgetServingToday(): void
    {
        $this->store()->forget(self::SERVING_PREFIX.Carbon::today()->format('Y-m-d'));
    }
}
