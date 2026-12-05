<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BloodUnit;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    /**
     * Stock per blood type, plus the list of blood units.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'blood_type' => ['nullable', Rule::in(BloodUnit::BLOOD_TYPES)],
            'status' => ['nullable', Rule::in(BloodUnit::STATUSES)],
        ]);

        // Total available units per blood type, e.g. ['O+' => 12, 'A-' => 3].
        $totals = BloodUnit::available()
            ->selectRaw('blood_type, SUM(units_available) as units')
            ->groupBy('blood_type')
            ->pluck('units', 'blood_type');

        $stock = collect(BloodUnit::BLOOD_TYPES)->mapWithKeys(fn (string $type) => [
            $type => [
                'units' => (int) ($totals[$type] ?? 0),
                'level' => BloodUnit::stockLevel((int) ($totals[$type] ?? 0)),
            ],
        ]);

        $units = BloodUnit::query()
            ->with('donor')
            ->when($filters['blood_type'] ?? null, fn ($query, $type) => $query->where('blood_type', $type))
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->orderByRaw("CASE status WHEN 'available' THEN 0 WHEN 'reserved' THEN 1 ELSE 2 END")
            ->orderBy('expiration_date')
            ->paginate(20)
            ->withQueryString();

        $donors = User::query()
            ->where('role', 'donor')
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'blood_type']);

        return view('admin.inventory.index', [
            'stock' => $stock,
            'units' => $units,
            'donors' => $donors,
            'filters' => $filters,
        ]);
    }

    /**
     * Reserve, release, use or discard a blood unit.
     */
    public function updateStatus(Request $request, BloodUnit $unit): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['available', 'reserved', 'used', 'discarded'])],
        ]);

        if (! in_array($data['status'], $unit->allowedStatuses(), true)) {
            return back()->withErrors([
                'status' => __('This :from unit cannot be changed to :to.', [
                    'from' => $unit->status,
                    'to' => $data['status'],
                ]),
            ]);
        }

        $unit->update(['status' => $data['status']]);

        return back()->with('status', __('Unit marked as :status.', ['status' => $data['status']]));
    }

    /**
     * Record a newly collected blood unit.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'donor_id' => ['required', Rule::exists('users', 'id')->where('role', 'donor')->where('status', 'active')],
            'blood_type' => ['required', Rule::in(BloodUnit::BLOOD_TYPES)],
            'units_available' => ['required', 'integer', 'between:1,10'],
            'collection_date' => ['required', 'date', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        // A unit must match its donor's blood type, when the donor knows it.
        $donor = User::findOrFail($data['donor_id']);
        if ($donor->blood_type !== 'Unknown' && $donor->blood_type !== $data['blood_type']) {
            throw ValidationException::withMessages([
                'blood_type' => __("This donor's blood type is :type.", ['type' => $donor->blood_type]),
            ]);
        }

        BloodUnit::create($data + [
            'expiration_date' => Carbon::parse($data['collection_date'])->addDays(BloodUnit::SHELF_LIFE_DAYS),
        ]);

        return redirect()->route('admin.inventory.index')->with('status', __('Blood unit added.'));
    }
}
