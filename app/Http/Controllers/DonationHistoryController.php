<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DonationHistoryController extends Controller
{
    /**
     * The donor's own donation history, newest first, with totals.
     */
    public function __invoke(Request $request): View
    {
        $donor = $request->user();

        abort_if($donor->isAdmin(), 403);

        return view('history', [
            'donations' => $donor->donations()
                ->with('appointment.drive')
                ->orderByDesc('donation_date')
                ->orderByDesc('id')
                ->paginate(15),
            'count' => $donor->donations()->count(),
            'totalMl' => (int) $donor->donations()->sum('volume_ml'),
        ]);
    }
}
