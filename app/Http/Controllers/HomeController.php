<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PublicCatalogCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * Display the PAWSH! studio landing page with active catalog, staff, and live queue ticker.
     */
    public function index(PublicCatalogCache $catalogCache): View
    {
        return view('welcome', [
            'services' => $catalogCache->activeServices(),
            'staffProfiles' => $catalogCache->activeStaff(),
            'servingAppointment' => $catalogCache->servingToday(),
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
