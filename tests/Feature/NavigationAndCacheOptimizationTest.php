<?php

namespace Tests\Feature;

use App\Livewire\CashierWorkstation;
use App\Livewire\OwnerPortal;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use App\Services\PublicCatalogCache;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class NavigationAndCacheOptimizationTest extends TestCase
{
    use RefreshDatabase;

    private function createActiveService(string $name = 'Basic Fresh Bath'): Service
    {
        return Service::create([
            'name' => $name,
            'slug' => 'basic-fresh-bath-'.uniqid(),
            'description' => 'Perawatan higienis harian untuk anabul.',
            'price' => 55000,
            'duration_minutes' => 30,
            'icon' => 'bath',
            'badge_color' => '#A7D7C5',
            'is_active' => true,
        ]);
    }

    private function createActiveStaff(?User $user = null): StaffProfile
    {
        $staffUser = $user ?? User::create([
            'name' => 'Sari Handayani',
            'email' => 'sari.'.uniqid().'@gmail.com',
            'phone' => '0811'.random_int(10000000, 99999999),
            'password' => Hash::make('123aja'),
            'role' => 'staff',
        ]);

        return StaffProfile::create([
            'user_id' => $staffUser->id,
            'nickname' => 'Kak Sari',
            'title' => 'Senior Feline Specialist',
            'bio' => 'Berpengalaman merawat kucing dengan lembut.',
            'badge_color' => '#FFBA08',
            'is_active' => true,
        ]);
    }

    public function test_public_catalog_cache_serves_warm_homepage_with_zero_database_queries(): void
    {
        $service = $this->createActiveService();
        $staff = $this->createActiveStaff();

        $cache = app(PublicCatalogCache::class);

        // Prime cache (including null servingToday state)
        $this->assertCount(1, $cache->activeServices());
        $this->assertCount(1, $cache->activeStaff());
        $this->assertNull($cache->servingToday());
        $this->assertSame($service->id, $cache->activeServices()->first()->id);
        $this->assertSame($staff->id, $cache->activeStaff()->first()->id);

        // Warm reads should execute zero SQL queries
        DB::enableQueryLog();
        DB::flushQueryLog();

        $response = $this->get(route('home'));
        $response->assertOk();

        $this->assertCount(0, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function test_owner_portal_mutations_invalidate_public_catalog_cache(): void
    {
        $owner = User::factory()->create(['role' => 'owner']);
        $cache = app(PublicCatalogCache::class);

        // Prime empty catalog cache
        $this->assertCount(0, $cache->activeServices());

        Livewire::actingAs($owner)
            ->test(OwnerPortal::class)
            ->set('new_name', 'Royal Organic Spa')
            ->set('new_description', 'Spa organik lengkap untuk anabul.')
            ->set('new_price', 150000)
            ->set('new_duration', 60)
            ->set('new_icon', 'sparkles')
            ->set('new_badge_color', '#FFBA08')
            ->call('createService')
            ->assertHasNoErrors();

        $freshServices = $cache->activeServices();
        $this->assertCount(1, $freshServices);
        $this->assertSame('Royal Organic Spa', $freshServices->first()->name);
    }

    public function test_cashier_workstation_invalidates_serving_ticker_cache(): void
    {
        $staffUser = User::factory()->create(['role' => 'staff']);
        $staff = $this->createActiveStaff($staffUser);
        $service = $this->createActiveService();
        $today = Carbon::today()->format('Y-m-d');

        $appointment = Appointment::create([
            'ticket_number' => 'PAW-09',
            'tracking_code' => 'TRK-CACHE0001',
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'pet_name' => 'Mochi',
            'pet_type' => 'Kucing',
            'staff_id' => $staff->id,
            'service_id' => $service->id,
            'service_name' => $service->name,
            'service_price' => $service->price,
            'booking_date' => $today,
            'time_slot' => '10:00',
            'type' => 'online',
            'status' => 'pending',
        ]);

        $cache = app(PublicCatalogCache::class);
        $this->assertNull($cache->servingToday());

        Livewire::actingAs($staffUser)
            ->test(CashierWorkstation::class)
            ->call('startServing', $appointment->id);

        $serving = $cache->servingToday();
        $this->assertNotNull($serving);
        $this->assertSame('PAW-09', $serving->ticket_number);
    }

    public function test_navigation_uses_spa_prefetch_without_guest_booking_hover_side_effects(): void
    {
        $this->createActiveService();
        $this->createActiveStaff();

        $homeHtml = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('href="'.route('check-ticket').'" wire:navigate.hover', $homeHtml);
        $this->assertStringContainsString('href="'.route('login').'" wire:navigate.hover', $homeHtml);
        $this->assertStringContainsString('href="'.route('register').'" wire:navigate.hover', $homeHtml);
        // Guest booking CTA must use wire:navigate (not .hover) to avoid leaking flash warnings on hover
        $this->assertStringNotContainsString('href="'.route('booking').'" wire:navigate.hover', $homeHtml);

        $customer = User::factory()->create(['role' => 'customer']);
        $authHomeHtml = $this->actingAs($customer)->get(route('home'))->assertOk()->getContent();
        $this->assertStringContainsString('href="'.route('booking').'" wire:navigate.hover', $authHomeHtml);
    }

    public function test_file_cache_serialization_roundtrip_hydrates_models_under_laravel_13_defaults(): void
    {
        $service = $this->createActiveService('File Cache Bath');
        $staff = $this->createActiveStaff();

        $fileStore = Cache::store('file');
        $key = 'test:pawsh:file_roundtrip:'.uniqid();

        try {
            $fileStore->put($key, [
                'services' => [$service->getAttributes()],
                'staff' => [$staff->getAttributes()],
            ], 30);

            $decoded = $fileStore->get($key);
            $this->assertIsArray($decoded);

            $hydratedServices = Service::hydrate($decoded['services']);
            $hydratedStaff = StaffProfile::hydrate($decoded['staff']);

            $this->assertSame('File Cache Bath', $hydratedServices->first()->name);
            $this->assertSame('Kak Sari', $hydratedStaff->first()->nickname);
        } finally {
            $fileStore->forget($key);
        }
    }
}
