<?php

namespace App\Http\Controllers;

use App\Support\Insights;

class DashboardController extends Controller
{
    public function __invoke()
    {
        return view('dashboard', [
            'insights' => Insights::payload(),
        ]);
    }
}
