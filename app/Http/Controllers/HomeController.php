<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Service;
use App\Models\StaffProfile;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Display the PAWSH! studio landing page with active catalog, staff, and live queue ticker.
     */
    public function index(): View
    {
        return view('welcome', [
            'services' => Service::query()
                ->select(['id', 'name', 'slug', 'description', 'price', 'duration_minutes', 'icon', 'badge_color'])
                ->where('is_active', true)
                ->orderBy('id')
                ->get(),
            'staffProfiles' => StaffProfile::query()
                ->select(['id', 'nickname', 'title', 'bio', 'avatar', 'badge_color'])
                ->where('is_active', true)
                ->orderBy('id')
                ->get(),
            'servingAppointment' => Appointment::query()
                ->select(['id', 'ticket_number', 'pet_name', 'status', 'booking_date'])
                ->whereDate('booking_date', Carbon::today()->format('Y-m-d'))
                ->where('status', 'serving')
                ->first(),
        ]);
    }

    /**
     * Redirect legacy /katalog path to the catalog section on the homepage.
     */
    public function catalog(): RedirectResponse
    {
        return redirect('/#katalog');
    }
}
