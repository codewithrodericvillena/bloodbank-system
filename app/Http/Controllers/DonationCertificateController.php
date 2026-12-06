<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class DonationCertificateController extends Controller
{
    /**
     * A printable thank-you certificate (use the browser's "Save as PDF").
     * Looked up through the donor's own donations, so someone else's id is a 404.
     */
    public function __invoke(Request $request, int $donation): View
    {
        $donation = $request->user()->donations()->with('appointment.drive')->findOrFail($donation);

        return view('certificate', ['donation' => $donation, 'donor' => $request->user()]);
    }
}
