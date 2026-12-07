<?php

namespace Tests\Feature;

use App\Livewire\OwnerPortal;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\Transaction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class OwnerPortalTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    private StaffProfile $staff;

    private User $ownerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = Service::create([
            'name' => 'Basic Fresh Bath & Blow Dry',
            'slug' => 'basic-fresh-bath',
            'description' => 'Mandi segar untuk anabul.',
            'price' => 55000,
            'duration_minutes' => 30,
            'icon' => 'bath',
            'badge_color' => '#BAE6FD',
            'is_active' => true,
        ]);

        $staffUser = User::create([
            'name' => 'Sari Handayani',
            'email' => 'sari.pawsh@gmail.com',
            'phone' => '081100000002',
            'password' => Hash::make('123aja'),
            'role' => 'staff',
        ]);

        $this->staff = StaffProfile::create([
            'user_id' => $staffUser->id,
            'nickname' => 'Kak Sari',
            'title' => 'Senior Feline Groomer',
            'bio' => 'Spesialis kucing.',
            'badge_color' => '#A6F4C5',
            'is_active' => true,
        ]);

        $this->ownerUser = User::create([
            'name' => 'Dr. Hendra',
            'email' => 'owner.pawsh@gmail.com',
            'phone' => '081100000001',
            'password' => Hash::make('123aja'),
            'role' => 'owner',
        ]);
    }

    public function test_owner_can_manage_services_and_staff_crud(): void
    {
        $this->actingAs($this->ownerUser);

        Livewire::test(OwnerPortal::class)
            ->call('openEditService', $this->service->id)
            ->set('edit_name', 'Paket Bath & Spa Mewah')
            ->set('edit_price', 75000)
            ->set('edit_duration', 45)
            ->set('edit_icon', 'heart')
            ->call('updateService')
            ->assertHasNoErrors();

        $this->assertEquals('Paket Bath & Spa Mewah', $this->service->fresh()->name);
        $this->assertEquals(75000, $this->service->fresh()->price);
        $this->assertEquals('heart', $this->service->fresh()->icon);

        Livewire::test(OwnerPortal::class)
            ->set('new_staff_name', 'Maya Anggraini')
            ->set('new_staff_nickname', 'Kak Maya')
            ->set('new_staff_title', 'Spesialis Kucing Ras')
            ->set('new_staff_phone', '081299998888')
            ->set('new_staff_email', 'maya.pawsh@gmail.com')
            ->set('new_staff_password', 'secret77')
            ->call('createStaff')
            ->assertHasNoErrors();

        $createdStaff = StaffProfile::with('user')->where('nickname', 'Kak Maya')->firstOrFail();
        $this->assertEquals('maya.pawsh@gmail.com', $createdStaff->user->email);
        $this->assertTrue(Hash::check('secret77', $createdStaff->user->password));

        Livewire::test(OwnerPortal::class)
            ->call('openEditStaff', $createdStaff->id)
            ->set('edit_staff_title', 'Master Feline Stylist')
            ->call('updateStaff')
            ->assertHasNoErrors();

        $this->assertEquals('Master Feline Stylist', $createdStaff->fresh()->title);

        Livewire::test(OwnerPortal::class)
            ->call('deleteStaff', $createdStaff->id)
            ->assertHasNoErrors();

        $this->assertSoftDeleted('staff_profiles', ['id' => $createdStaff->id]);
        $this->assertSoftDeleted('users', ['id' => $createdStaff->user_id]);
    }

    public function test_deleting_service_or_staff_preserves_paid_financial_ledger(): void
    {
        $this->actingAs($this->ownerUser);
        $today = Carbon::today()->format('Y-m-d');

        $appointment = Appointment::create([
            'ticket_number' => 'PAW-80',
            'tracking_code' => 'TRK-LEDGER80',
            'customer_name' => 'Pelanggan Lunas',
            'customer_phone' => '081200998877',
            'pet_name' => 'Milo',
            'pet_type' => 'Kucing',
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'service_name' => $this->service->name,
            'service_price' => $this->service->price,
            'booking_date' => $today,
            'time_slot' => '10:00',
            'type' => 'online',
            'status' => 'completed',
        ]);

        $transaction = Transaction::create([
            'appointment_id' => $appointment->id,
            'invoice_number' => 'INV-LEDGER-001',
            'amount' => 55000,
            'payment_method' => 'qris',
            'status' => 'paid',
            'paid_at' => Carbon::now(),
            'cashier_name' => 'Dr. Hendra',
        ]);

        Livewire::test(OwnerPortal::class)
            ->call('deleteService', $this->service->id)
            ->call('deleteStaff', $this->staff->id)
            ->assertHasNoErrors();

        // Both archived via soft delete, financial records 100% preserved!
        $this->assertSoftDeleted('services', ['id' => $this->service->id]);
        $this->assertSoftDeleted('staff_profiles', ['id' => $this->staff->id]);
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'service_price' => 55000]);
        $this->assertDatabaseHas('transactions', ['id' => $transaction->id, 'amount' => 55000, 'status' => 'paid']);
    }

    public function test_deleting_service_or_staff_with_active_appointments_is_blocked(): void
    {
        $this->actingAs($this->ownerUser);

        Appointment::create([
            'ticket_number' => 'PAW-81',
            'tracking_code' => 'TRK-ACTIVE81',
            'customer_name' => 'Pelanggan Aktif',
            'customer_phone' => '081200998811',
            'pet_name' => 'Oyen',
            'pet_type' => 'Kucing',
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'booking_date' => Carbon::today()->format('Y-m-d'),
            'time_slot' => '11:00',
            'type' => 'online',
            'status' => 'pending',
        ]);

        Livewire::test(OwnerPortal::class)
            ->call('deleteService', $this->service->id)
            ->call('deleteStaff', $this->staff->id);

        $this->assertNotSoftDeleted('services', ['id' => $this->service->id]);
        $this->assertNotSoftDeleted('staff_profiles', ['id' => $this->staff->id]);
    }

    public function test_owner_portal_rejects_css_injection_in_badge_color(): void
    {
        $this->actingAs($this->ownerUser);

        Livewire::test(OwnerPortal::class)
            ->set('new_name', 'Paket Tes Warna')
            ->set('new_price', 50000)
            ->set('new_duration', 30)
            ->set('new_badge_color', '#FFBA08; background:url(javascript:alert(1))')
            ->call('createService')
            ->assertHasErrors(['new_badge_color']);
    }
}
