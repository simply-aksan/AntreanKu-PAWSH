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

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private Service $service;

    private StaffProfile $staff;

    private User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow(Carbon::create(2026, 12, 8, 8, 30, 0, 'Asia/Jakarta'));

        $this->service = Service::create([
            'name' => 'Basic Fresh Bath & Blow Dry',
            'slug' => 'basic-fresh-bath',
            'description' => 'Mandi segar anabul.',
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
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_security_headers_and_csp_are_applied_without_x_powered_by(): void
    {
        $response = $this->get(route('home'));

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Cross-Origin-Opener-Policy', 'same-origin');
        $response->assertHeader('X-Permitted-Cross-Domain-Policies', 'none');
        $this->assertNotEmpty($response->headers->get('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('X-Powered-By'));
    }

    public function test_guest_and_other_customer_cannot_cancel_ticket_via_tracking_page(): void
    {
        $today = Carbon::today()->format('Y-m-d');

        $owner = User::create([
            'name' => 'Pemilik Asli',
            'phone' => '081234567899',
            'password' => Hash::make('123aja'),
            'role' => 'customer',
        ]);

        $attacker = User::create([
            'name' => 'Penyerang',
            'phone' => '089999888777',
            'password' => Hash::make('123aja'),
            'role' => 'customer',
        ]);

        $appointment = Appointment::create([
            'user_id' => $owner->id,
            'ticket_number' => 'PAW-41',
            'tracking_code' => 'TRK-GUESTIDOR1',
            'customer_name' => 'Pemilik Asli',
            'customer_phone' => '081234567899',
            'pet_name' => 'Mochi',
            'pet_type' => 'Kucing',
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'booking_date' => $today,
            'time_slot' => '15:00',
            'type' => 'online',
            'status' => 'pending',
        ]);

        // Guest sees masked phone and no cancel button
        $response = $this->get(route('ticket-status', ['tracking_code' => 'TRK-GUESTIDOR1']));
        $response->assertStatus(200);
        $response->assertDontSee('Batalkan Janji Temu');
        $response->assertDontSee('081234567899');
        $response->assertSee('0812*****899');

        Livewire::test(TicketStatus::class, ['tracking_code' => 'TRK-GUESTIDOR1'])
            ->call('openCancelModal')
            ->assertForbidden();

        Livewire::test(TicketStatus::class, ['tracking_code' => 'TRK-GUESTIDOR1'])
            ->call('cancelAppointment')
            ->assertForbidden();

        // Another authenticated customer is also forbidden
        $this->actingAs($attacker);

        Livewire::test(TicketStatus::class, ['tracking_code' => 'TRK-GUESTIDOR1'])
            ->assertDontSee('Batalkan Janji Temu')
            ->call('cancelAppointment')
            ->assertForbidden();

        $this->assertEquals('pending', $appointment->fresh()->status);

        // Staff is authorized to cancel
        $this->actingAs($this->staffUser);

        Livewire::test(TicketStatus::class, ['tracking_code' => 'TRK-GUESTIDOR1'])
            ->assertSee('Batalkan Janji Temu')
            ->call('cancelAppointment')
            ->assertHasNoErrors();

        $this->assertEquals('cancelled', $appointment->fresh()->status);
    }

    public function test_booking_binds_user_id_and_blocks_idor_across_dashboards(): void
    {
        $today = Carbon::today()->format('Y-m-d');

        $owner = User::create([
            'name' => 'Pemesan Asli',
            'phone' => '081234000111',
            'password' => Hash::make('123aja'),
            'role' => 'customer',
        ]);

        $attacker = User::create([
            'name' => 'Penyerang',
            'phone' => null,
            'email' => 'attacker@gmail.com',
            'password' => Hash::make('123aja'),
            'role' => 'customer',
        ]);

        $this->actingAs($owner);

        Livewire::test(BookingForm::class)
            ->set('service_id', $this->service->id)
            ->set('staff_id', $this->staff->id)
            ->set('booking_date', $today)
            ->set('time_slot', '18:00')
            ->set('customer_name', 'Pemesan Asli')
            ->set('customer_phone', '081234000111')
            ->set('pet_name', 'Coco')
            ->set('pet_type', 'Kucing')
            ->call('submitBooking')
            ->assertHasNoErrors();

        $appointment = Appointment::where('pet_name', 'Coco')->firstOrFail();
        $this->assertEquals($owner->id, $appointment->user_id);

        $this->actingAs($attacker);

        Livewire::test(CustomerDashboard::class)
            ->call('cancelTicket', $appointment->id)
            ->assertForbidden();

        $this->assertEquals('pending', $appointment->fresh()->status);
    }

    public function test_public_check_ticket_blocks_partial_and_sequential_enumeration(): void
    {
        $today = Carbon::today()->format('Y-m-d');

        Appointment::create([
            'ticket_number' => 'PAW-88',
            'tracking_code' => 'TRK-SECRET888',
            'customer_name' => 'Rahasia Pelanggan',
            'customer_phone' => '081888777666',
            'pet_name' => 'Snowy',
            'pet_type' => 'Kucing',
            'staff_id' => $this->staff->id,
            'service_id' => $this->service->id,
            'booking_date' => $today,
            'time_slot' => '17:00',
            'type' => 'online',
            'status' => 'pending',
        ]);

        Livewire::test(CheckTicket::class)
            ->set('query', '08188')
            ->call('search')
            ->assertDontSee('Rahasia Pelanggan');

        Livewire::test(CheckTicket::class)
            ->set('query', 'PAW-88')
            ->call('search')
            ->assertDontSee('TRK-SECRET888');

        Livewire::test(CheckTicket::class)
            ->set('query', 'TRK-SECRET888')
            ->call('search')
            ->assertSee('PAW-88')
            ->assertSee('Snowy');

        // Malformed tracking_code rejected by route regex constraint
        $this->get('/tiket/NOT-VALID')->assertStatus(404);
    }
}
