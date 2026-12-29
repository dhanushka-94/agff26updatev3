<?php

namespace App\Http\Controllers;

use App\Support\Insights;

class InsightsController extends Controller
{
    public function __invoke()
    {
        return view('insights', ['insights' => Insights::payload()]);
    }
}
