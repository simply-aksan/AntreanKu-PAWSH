<?php

namespace Tests\Feature;

use App\Livewire\BookingForm;
use App\Livewire\CheckTicket;
use App\Livewire\CustomerDashboard;
use App\Livewire\TicketStatus;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\StaffProfile;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class BookingAndQueueTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    private Service $longService;

    private StaffProfile $staff;

    private StaffProfile $secondStaff;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 8, 8, 30, 0, 'Asia/Jakarta'));

        $this->service = Service::create([
            'name' => 'Basic Fresh Bath & Blow Dry',
            'slug' => 'basic-fresh-bath',
            'description' => 'Mandi segar untuk anabul tercinta.',
            'price' => 55000,
            'duration_minutes' => 30,
            'icon' => 'bath',
            'badge_color' => '#BAE6FD',
            'is_active' => true,
        ]);

        $this->longService = Service::create([
            'name' => 'Full Styling 60m',
            'slug' => 'full-styling-60m',
            'description' => 'Perawatan intensif 60 menit.',
            'price' => 120000,
            'duration_minutes' => 60,
            'icon' => 'scissors',
            'badge_color' => '#FFBA08',
            'is_active' => true,
        ]);

        $staffUser1 = User::create([
            'name' => 'Sari Handayani',
            'email' => 'sari.pawsh@gmail.com',
            'phone' => '081100000002',
            'password' => Hash::make('123aja'),
            'role' => 'staff',
        ]);

        $this->staff = StaffProfile::create([
            'user_id' => $staffUser1->id,
            'nickname' => 'Kak Sari',
            'title' => 'Senior Feline Groomer',
            'bio' => 'Spesialis perawatan kucing.',
            'badge_color' => '#A6F4C5',
            'is_active' => true,
        ]);

        $staffUser2 = User::create([
            'name' => 'Dimas Pratama',
            'email' => 'dimas.pawsh@gmail.com',
            'phone' => '081100000003',
            'password' => Hash::make('123aja'),
            'role' => 'staff',
        ]);

        $this->secondStaff = StaffProfile::create([
            'user_id' => $staffUser2->id,
            'nickname' => 'Mas Dimas',
            'title' => 'Canine Styling Pro',
            'bio' => 'Spesialis gunting anjing.',
            'badge_color' => '#FFBA08',
            'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_landing_page_renders_seo_threejs_mascot_and_floating_toast(): void
    {
        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertSee('PAWSH!');
        $response->assertSee('Basic Fresh Bath & Blow Dry');
        $response->assertSee('Kak Sari');
        $response->assertSee('<meta name="description"', false);
        $response->assertSee('property="og:title"', false);
        $response->assertSee('id="pawsh-cat-3d"', false);
        $response->assertSee('Oyen Mascot 3D');
        $response->assertDontSee('ajax.googleapis.com', false);
        $response->assertSee('fixed top-24 right-4', false);
        $response->assertSee('@toast.window="addToast($event.detail)"', false);
    }

    public function test_guest_is_redirected_to_login_when_accessing_booking_page(): void
    {
        Livewire::test(BookingForm::class)
            ->assertRedirect(route('login'));

        $this->assertEquals(route('booking'), session('url.intended'));
        $this->assertTrue(session()->has('warning'));
    }

    public function test_customer_can_book_appointment_with_price_snapshot(): void
    {
        $today = Carbon::today()->format('Y-m-d');

        $customer = User::create([
            'name' => 'Ahmad Dhani',
            'phone' => '081234567890',
            'password' => Hash::make('123aja'),
            'role' => 'customer',
        ]);
        $this->actingAs($customer);

        Livewire::test(BookingForm::class)
            ->set('service_id', $this->service->id)
            ->set('staff_id', $this->staff->id)
            ->call('nextStep')
            ->assertSet('currentStep', 2)
            ->set('booking_date', $today)
            ->set('time_slot', '10:00')
            ->call('nextStep')
            ->assertSet('currentStep', 3)
            ->set('customer_name', 'Ahmad Dhani')
            ->set('customer_phone', '+62 812-3456-7890')
            ->set('pet_name', 'Milo')
            ->set('pet_type', 'Kucing')
            ->set('notes', 'Bulu agak gimbal di ekor.')
            ->call('submitBooking')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('appointments', [
            'user_id' => $customer->id,
            'customer_name' => 'Ahmad Dhani',
            'customer_phone' => '081234567890',
            'pet_name' => 'Milo',
            'service_id' => $this->service->id,
            'service_name' => 'Basic Fresh Bath & Blow Dry',
            'service_price' => 55000,
            'time_slot' => '10:00',
            'status' => 'pending',
        ]);
    }

    public function test_booking_rejects_past_slots_today_and_multi_slot_overlaps(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 14, 0, 0, 'Asia/Jakarta'));
        $today = Carbon::today()->format('Y-m-d');

        $customer = User::create([
            'name' => 'Pelanggan Uji',
            'phone' => '081234567891',
            'password' => Hash::make('123aja'),
            'role' => 'customer',
        ]);
        $this->actingAs($customer);

        // Past slot 10:00 must be rejected at 14:00
        Livewire::test(BookingForm::class)
            ->set('service_id', $this->service->id)
            ->set('staff_id', $this->staff->id)
            ->set('booking_date', $today)
            ->set('time_slot', '10:00')
            ->set('customer_name', 'Pelanggan Uji')
            ->set('customer_phone', '081234567891')
            ->set('pet_name', 'Milo')
            ->set('pet_type', 'Kucing')
            ->call('submitBooking')
            ->assertHasErrors(['time_slot']);

        // Book 60-minute service at 15:00 -> covers 15:00 and 15:30
        Livewire::test(BookingForm::class)
            ->set('service_id', $this->longService->id)
            ->set('staff_id', $this->staff->id)
            ->set('booking_date', $today)
            ->set('time_slot', '15:00')
            ->set('customer_name', 'Pelanggan Uji')
            ->set('customer_phone', '081234567891')
            ->set('pet_name', 'Milo')
            ->set('pet_type', 'Kucing')
            ->call('submitBooking')
            ->assertHasNoErrors();

        // Attempting to book 15:30 on same staff must fail due to 60-minute overlap
        Livewire::test(BookingForm::class)
            ->set('service_id', $this->service->id)
            ->set('staff_id', $this->staff->id)
            ->set('booking_date', $today)
            ->set('time_slot', '15:30')
            ->set('customer_name', 'Pelanggan Lain')
            ->set('customer_phone', '081234567892')
            ->set('pet_name', 'Chiko')
            ->set('pet_type', 'Kucing')
            ->call('submitBooking')
            ->assertHasErrors(['time_slot']);

        // Attempting 60-minute service at 20:30 must fail due to closing time overflow
        Livewire::test(BookingForm::class)
            ->set('service_id', $this->longService->id)
            ->set('staff_id', $this->staff->id)
            ->set('booking_date', $today)
            ->set('time_slot', '20:30')
            ->set('customer_name', 'Pelanggan Malam')
            ->set('customer_phone', '081234567893')
            ->set('pet_name', 'Oyen')
            ->set('pet_type', 'Kucing')
            ->call('submitBooking')
            ->assertHasErrors(['time_slot']);
    }

    public function test_queues_ahead_count_filters_by_same_staff_and_includes_serving(): void
    {
        $today = Carbon::today()->format('Y-m-d');

        // Same staff: 09:00 serving + 09:30 pending = 2 ahead of 10:00
        Appointment::create([
            'ticket_number' => 'PAW-01',
            'tracking_code' => 'TRK-AHEAD01',
            'customer_name' => 'A',
            'customer_phone' => '081111111101',
            'pet_name' => 'P1',
            'pet_type' => 'Kucing',
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'booking_date' => $today,
            'time_slot' => '09:00',
            'type' => 'online',
            'status' => 'serving',
        ]);

        Appointment::create([
            'ticket_number' => 'PAW-02',
            'tracking_code' => 'TRK-AHEAD02',
            'customer_name' => 'B',
            'customer_phone' => '081111111102',
            'pet_name' => 'P2',
            'pet_type' => 'Kucing',
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'booking_date' => $today,
            'time_slot' => '09:30',
            'type' => 'online',
            'status' => 'pending',
        ]);

        // Different staff at 09:00 must NOT count toward Kak Sari's queue
        Appointment::create([
            'ticket_number' => 'PAW-03',
            'tracking_code' => 'TRK-OTHER03',
            'customer_name' => 'C',
            'customer_phone' => '081111111103',
            'pet_name' => 'P3',
            'pet_type' => 'Kucing',
            'staff_id' => $this->secondStaff->id,
            'service_id' => $this->service->id,
            'booking_date' => $today,
            'time_slot' => '09:00',
            'type' => 'online',
            'status' => 'pending',
        ]);

        Appointment::create([
            'ticket_number' => 'PAW-04',
            'tracking_code' => 'TRK-TARGET04',
            'customer_name' => 'Target',
            'customer_phone' => '081111111104',
            'pet_name' => 'TargetPet',
            'pet_type' => 'Kucing',
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'booking_date' => $today,
            'time_slot' => '10:00',
            'type' => 'online',
            'status' => 'pending',
        ]);

        Livewire::test(TicketStatus::class, ['tracking_code' => 'TRK-TARGET04'])
            ->assertSee('2 antrean di depan Anda');
    }

    public function test_customer_dashboard_and_public_check_ticket_search(): void
    {
        $today = Carbon::today()->format('Y-m-d');
        $customer = User::create([
            'name' => 'Rina Nose',
            'phone' => '081233445566',
            'password' => Hash::make('123aja'),
            'role' => 'customer',
        ]);

        $appointment = Appointment::create([
            'user_id' => $customer->id,
            'ticket_number' => 'PAW-77',
            'tracking_code' => 'TRK-RINA77',
            'customer_name' => 'Rina Nose',
            'customer_phone' => '081233445566',
            'pet_name' => 'Chiko',
            'pet_type' => 'Kucing',
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'booking_date' => $today,
            'time_slot' => '13:00',
            'type' => 'online',
            'status' => 'pending',
        ]);

        $this->actingAs($customer);

        Livewire::test(CustomerDashboard::class)
            ->assertSee('PAW-77')
            ->set('searchQuery', 'PAW-77')
            ->call('searchTicket')
            ->assertHasNoErrors()
            ->assertSee('TRK-RINA77')
            ->call('resetSearch')
            ->assertSet('hasSearched', false);

        // Public CheckTicket works with normalized +62 phone
        Livewire::test(CheckTicket::class)
            ->set('query', '+62 812-3344-5566')
            ->call('search')
            ->assertSee('PAW-77')
            ->assertSee('Chiko');

        // Owner cancels own ticket via TicketStatus
        Livewire::test(TicketStatus::class, ['tracking_code' => 'TRK-RINA77'])
            ->assertSee('Batalkan Janji Temu')
            ->call('cancelAppointment')
            ->assertHasNoErrors();

        $this->assertEquals('cancelled', $appointment->fresh()->status);
    }
}
