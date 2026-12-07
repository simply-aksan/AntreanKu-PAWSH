<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\LogoutController;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\BookingForm;
use App\Livewire\CashierWorkstation;
use App\Livewire\CheckTicket;
use App\Livewire\CustomerDashboard;
use App\Livewire\OwnerPortal;
use App\Livewire\TicketStatus;
use App\Livewire\UserProfile;
use Illuminate\Support\Facades\Route;

// Public Pages
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/katalog', [HomeController::class, 'catalog'])->name('catalog');

Route::get('/booking', BookingForm::class)->name('booking');
Route::get('/tiket/{tracking_code}', TicketStatus::class)
    ->where('tracking_code', 'TRK-[A-Za-z0-9]+')
    ->name('ticket-status');
Route::get('/cek-tiket', CheckTicket::class)->name('check-ticket');

// Authentication Routes
Route::middleware('guest')->group(function (): void {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', Register::class)->name('register');
});

Route::post('/logout', LogoutController::class)
    ->middleware('auth')
    ->name('logout');

// Role Protected Dashboards & Profile
Route::middleware('auth')->group(function (): void {
    Route::get('/profil', UserProfile::class)->name('profile');
    Route::get('/customer/dashboard', CustomerDashboard::class)
        ->middleware('role:customer')
        ->name('customer-dashboard');
    Route::get('/app/workstation', CashierWorkstation::class)
        ->middleware('role:owner,staff')
        ->name('workstation');
    Route::get('/app/owner', OwnerPortal::class)
        ->middleware('role:owner')
        ->name('owner');
});
