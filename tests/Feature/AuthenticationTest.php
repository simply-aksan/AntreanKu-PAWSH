<?php

namespace Tests\Feature;

use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Models\StaffProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private User $ownerUser;

    private User $staffUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ownerUser = User::create([
            'name' => 'Dr. Hendra',
            'email' => 'owner.pawsh@gmail.com',
            'phone' => '081100000001',
            'password' => Hash::make('123aja'),
            'role' => 'owner',
        ]);

        $this->staffUser = User::create([
            'name' => 'Sari Handayani',
            'email' => 'sari.pawsh@gmail.com',
            'phone' => '081100000002',
            'password' => Hash::make('123aja'),
            'role' => 'staff',
        ]);

        StaffProfile::create([
            'user_id' => $this->staffUser->id,
            'nickname' => 'Kak Sari',
            'title' => 'Senior Feline Groomer',
            'bio' => 'Spesialis perawatan kucing.',
            'badge_color' => '#A6F4C5',
            'is_active' => true,
        ]);
    }

    public function test_customer_can_register_with_normalized_phone_number(): void
    {
        Livewire::test(Register::class)
            ->set('name', 'Pelanggan Baru')
            ->set('phone', '+62 819-9988-8777')
            ->set('password', 'secret123')
            ->set('password_confirmation', 'secret123')
            ->call('registerCustomer')
            ->assertHasNoErrors()
            ->assertRedirect(route('customer-dashboard'));

        $this->assertDatabaseHas('users', [
            'name' => 'Pelanggan Baru',
            'phone' => '081999888777',
            'role' => 'customer',
        ]);

        $this->assertAuthenticated();
    }

    public function test_user_can_login_using_email_or_normalized_phone(): void
    {
        Livewire::test(Login::class)
            ->set('login', '+62 811-0000-0001')
            ->set('password', '123aja')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('owner'));

        $this->assertAuthenticatedAs($this->ownerUser);
    }

    public function test_login_redirects_to_intended_booking_url_and_blocks_open_redirect(): void
    {
        $customer = User::create([
            'name' => 'Intended User',
            'phone' => '087777777777',
            'password' => Hash::make('123aja'),
            'role' => 'customer',
        ]);

        session()->put('url.intended', route('booking'));

        Livewire::test(Login::class)
            ->set('login', '087777777777')
            ->set('password', '123aja')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('booking'));

        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();

        session()->put('url.intended', 'http://localhost.evil.com/phish');

        Livewire::test(Login::class)
            ->set('login', $customer->phone)
            ->set('password', '123aja')
            ->call('authenticate')
            ->assertHasNoErrors()
            ->assertRedirect(route('customer-dashboard'));
    }

    public function test_login_rate_limiter_blocks_brute_force_attempts(): void
    {
        for ($i = 0; $i < 5; $i++) {
            Livewire::test(Login::class)
                ->set('login', 'owner.pawsh@gmail.com')
                ->set('password', 'wrong-password')
                ->call('authenticate')
                ->assertHasErrors(['login']);
        }

        Livewire::test(Login::class)
            ->set('login', 'owner.pawsh@gmail.com')
            ->set('password', '123aja')
            ->call('authenticate')
            ->assertHasErrors(['login']);

        $this->assertGuest();
    }

    public function test_demo_autofill_is_hidden_and_disabled_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertDontSee('Autofill Akun Demo Lokal');

        Livewire::test(Login::class)
            ->call('fillCredentials', 'owner.pawsh@gmail.com')
            ->assertSet('login', '')
            ->assertSet('password', '');
    }

    public function test_demo_autofill_works_in_local_environment(): void
    {
        $this->app->detectEnvironment(fn (): string => 'local');

        $response = $this->get(route('login'));
        $response->assertStatus(200);
        $response->assertSee('Autofill Akun Demo Lokal');
        $response->assertSee('123aja');

        Livewire::test(Login::class)
            ->call('fillCredentials', 'owner.pawsh@gmail.com')
            ->assertSet('login', 'owner.pawsh@gmail.com')
            ->assertSet('password', '123aja');
    }

    public function test_role_and_guest_middlewares_enforce_route_boundaries(): void
    {
        // Guest redirected to login on protected routes
        $this->get(route('owner'))->assertRedirect(route('login'));
        $this->get(route('workstation'))->assertRedirect(route('login'));
        $this->get(route('customer-dashboard'))->assertRedirect(route('login'));

        // Customer blocked from owner & workstation, allowed on customer-dashboard
        $customer = User::create([
            'name' => 'Regular Customer',
            'phone' => '081200001111',
            'password' => Hash::make('123aja'),
            'role' => 'customer',
        ]);
        $this->actingAs($customer);
        $this->get(route('owner'))->assertStatus(403);
        $this->get(route('workstation'))->assertStatus(403);
        $this->get(route('customer-dashboard'))->assertStatus(200);
        $this->get(route('login'))->assertRedirect();

        // Staff blocked from owner & customer-dashboard, allowed on workstation
        $this->actingAs($this->staffUser);
        $this->get(route('owner'))->assertStatus(403);
        $this->get(route('customer-dashboard'))->assertStatus(403);
        $this->get(route('workstation'))->assertStatus(200);
    }
}
