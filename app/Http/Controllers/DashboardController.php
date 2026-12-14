<?php

namespace App\Http\Controllers;

use App\Models\AlertSetting;
use App\Models\Incident;
use App\Models\Router;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function landing(): View
    {
        return view('landing');
    }

    public function dashboard(): View
    {
        return view('dashboard', [
            'routers' => Router::orderBy('id')->get(),
            'incidents' => Incident::with('router')->latest()->limit(12)->get(),
            'settings' => AlertSetting::first(),
        ]);
    }
}
