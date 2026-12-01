<?php

namespace App\Http\Controllers;

use App\Models\Equipment;

class SiteController extends Controller
{
    public function home()
    {
        $rentable = Equipment::rentable();

        return view('home', [
            'featured' => (clone $rentable)->orderByDesc('daily_rate')->limit(6)->get(),
            'rentableCount' => (clone $rentable)->count(),
            'categoryCount' => (clone $rentable)->distinct()->count('category'),
        ]);
    }

    public function services()
    {
        return view('services');
    }

    public function about()
    {
        return view('about');
    }

    public function contact()
    {
        return view('contact');
    }
}
