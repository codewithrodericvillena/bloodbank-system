<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DonorController extends Controller
{
    /**
     * List donors, with optional search and blood type filter.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'blood_type' => ['nullable', Rule::in(User::BLOOD_TYPES)],
        ]);

        $donors = User::query()
            ->where('role', 'donor')
            ->when($filters['search'] ?? null, function ($query, $search) {
                $query->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('contact_number', 'like', "%{$search}%");
                });
            })
            ->when($filters['blood_type'] ?? null, fn ($query, $type) => $query->where('blood_type', $type))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.donors.index', [
            'donors' => $donors,
            'filters' => $filters,
        ]);
    }

    /**
     * Show one donor's full profile.
     */
    public function show(User $donor): View
    {
        abort_if($donor->isAdmin(), 404);

        return view('admin.donors.show', ['donor' => $donor]);
    }

    /**
     * Activate or deactivate a donor account.
     */
    public function updateStatus(Request $request, User $donor): RedirectResponse
    {
        abort_if($donor->isAdmin(), 404);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['active', 'deactivated'])],
        ]);

        // forceFill: status is deliberately not mass-assignable.
        $donor->forceFill(['status' => $validated['status']])->save();

        return redirect()
            ->route('admin.donors.show', $donor)
            ->with('status', $donor->isActive() ? __('Account activated.') : __('Account deactivated.'));
    }
}
