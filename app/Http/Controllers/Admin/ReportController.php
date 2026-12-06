<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BloodUnit;
use App\Models\Donation;
use App\Models\User;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        return view('admin.reports');
    }

    /**
     * Download a CSV. POST (not GET) so the activity log records who exported personal data.
     * Medical screening answers and addresses are deliberately left out.
     */
    public function export(string $report): StreamedResponse
    {
        [$header, $rows] = match ($report) {
            'donors' => [
                ['Name', 'Email', 'Contact', 'Blood type', 'Status', 'Last donation'],
                User::query()->where('role', 'donor')->orderBy('name')->lazyById()
                    ->map(fn (User $u) => [$u->name, $u->email, $u->contact_number, $u->blood_type, $u->status, $u->last_donation_date?->toDateString()]),
            ],
            'inventory' => [
                ['Unit ID', 'Blood type', 'Units', 'Collected', 'Expires', 'Status'],
                BloodUnit::query()->orderBy('expiration_date')->lazyById()
                    ->map(fn (BloodUnit $b) => [$b->id, $b->blood_type, $b->units_available, $b->collection_date->toDateString(), $b->expiration_date->toDateString(), $b->status]),
            ],
            'donations' => [
                ['Date', 'Donor', 'Blood type', 'Volume (ml)', 'Unit ID'],
                Donation::query()->with('donor')->orderByDesc('donation_date')->lazyById()
                    ->map(fn (Donation $d) => [$d->donation_date->toDateString(), $d->donor?->name, $d->donor?->blood_type, $d->volume_ml, $d->blood_unit_id]),
            ],
        };

        return response()->streamDownload(function () use ($header, $rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, $header);
            foreach ($rows as $row) {
                fputcsv($out, array_map(self::safeCell(...), $row));
            }
            fclose($out);
        }, "{$report}-".now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Stop spreadsheet formula injection: a name like "=HYPERLINK(...)" must stay text in Excel.
     */
    private static function safeCell(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) ? "'".$value : $value;
    }
}
