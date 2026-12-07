<?php

namespace Tests\Feature;

use App\Livewire\CashierWorkstation;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CashierWorkstationTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    private StaffProfile $staff;

    private User $staffUser;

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

        $this->staffUser = User::create([
            'name' => 'Sari Handayani',
            'email' => 'sari.pawsh@gmail.com',
            'phone' => '081100000002',
            'password' => Hash::make('123aja'),
            'role' => 'staff',
        ]);

        $this->staff = StaffProfile::create([
            'user_id' => $this->staffUser->id,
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

    public function test_staff_and_owner_can_serve_and_settle_payment(): void
    {
        $today = Carbon::today()->format('Y-m-d');

        $appointment = Appointment::create([
            'ticket_number' => 'PAW-20',
            'tracking_code' => 'TRK-PAY20',
            'customer_name' => 'Dewi Sandra',
            'customer_phone' => '089988776655',
            'pet_name' => 'Luna',
            'pet_type' => 'Anjing Kecil',
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'service_name' => $this->service->name,
            'service_price' => $this->service->price,
            'booking_date' => $today,
            'time_slot' => '13:00',
            'type' => 'online',
            'status' => 'pending',
        ]);

        $this->actingAs($this->staffUser);

        Livewire::test(CashierWorkstation::class)
            ->set('selectedDate', $today)
            ->call('startServing', $appointment->id);

        $this->assertEquals('serving', $appointment->fresh()->status);

        $this->actingAs($this->ownerUser);

        Livewire::test(CashierWorkstation::class)
            ->set('selectedDate', $today)
            ->set('payingAppointmentId', $appointment->id)
            ->set('payment_method', 'qris')
            ->call('confirmPayment')
            ->assertHasNoErrors();

        $this->assertEquals('completed', $appointment->fresh()->status);
        $this->assertDatabaseHas('transactions', [
            'appointment_id' => $appointment->id,
            'payment_method' => 'qris',
            'status' => 'paid',
            'amount' => 55000,
        ]);
    }

    public function test_walk_in_links_registered_customer_and_blocks_conflicts_and_invalid_time(): void
    {
        $this->actingAs($this->staffUser);
        $today = Carbon::today()->format('Y-m-d');

        $registeredCustomer = User::create([
            'name' => 'Pelanggan Datang Langsung',
            'phone' => '085544332211',
            'password' => Hash::make('123aja'),
            'role' => 'customer',
        ]);

        // Invalid time 99:99 must be rejected
        Livewire::test(CashierWorkstation::class)
            ->set('selectedDate', $today)
            ->set('walkIn_customer_name', 'Pelanggan Datang Langsung')
            ->set('walkIn_customer_phone', '085544332211')
            ->set('walkIn_pet_name', 'Rocky')
            ->set('walkIn_pet_type', 'Anjing Kecil')
            ->set('walkIn_service_id', $this->service->id)
            ->set('walkIn_staff_id', $this->staff->id)
            ->set('walkIn_time_slot', '99:99')
            ->call('submitWalkIn')
            ->assertHasErrors(['walkIn_time_slot']);

        // Valid walk-in succeeds and links user_id automatically
        Livewire::test(CashierWorkstation::class)
            ->set('selectedDate', $today)
            ->set('walkIn_customer_name', 'Pelanggan Datang Langsung')
            ->set('walkIn_customer_phone', '+62 855-4433-2211')
            ->set('walkIn_pet_name', 'Rocky')
            ->set('walkIn_pet_type', 'Anjing Kecil')
            ->set('walkIn_service_id', $this->service->id)
            ->set('walkIn_staff_id', $this->staff->id)
            ->set('walkIn_time_slot', '15:30')
            ->call('submitWalkIn')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointments', [
            'user_id' => $registeredCustomer->id,
            'customer_name' => 'Pelanggan Datang Langsung',
            'customer_phone' => '085544332211',
            'pet_name' => 'Rocky',
            'type' => 'walk_in',
            'time_slot' => '15:30',
            'service_price' => 55000,
        ]);

        // Second walk-in on identical staff, date, and slot must fail conflict check
        Livewire::test(CashierWorkstation::class)
            ->set('selectedDate', $today)
            ->set('walkIn_customer_name', 'Pelanggan Bentrok')
            ->set('walkIn_customer_phone', '085544332299')
            ->set('walkIn_pet_name', 'Bobi')
            ->set('walkIn_pet_type', 'Kucing')
            ->set('walkIn_service_id', $this->service->id)
            ->set('walkIn_staff_id', $this->staff->id)
            ->set('walkIn_time_slot', '15:30')
            ->call('submitWalkIn')
            ->assertHasErrors(['walkIn_time_slot']);
    }
}
