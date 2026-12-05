<?php

namespace App\Http\Controllers;

use App\Models\BloodDrive;
use App\Models\BloodUnit;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * The public home page. Only counts and colours are shown: no donor or patient data.
     */
    public function __invoke(): View
    {
        return view('home', [
            'stock' => BloodUnit::stockSummary(),
            'nextDrive' => BloodDrive::upcoming()->withSlotCount()->orderBy('drive_date')->orderBy('start_time')->first(),
        ]);
    }
}
