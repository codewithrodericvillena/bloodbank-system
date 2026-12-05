<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BloodDrive;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BloodDriveController extends Controller
{
    /**
     * List drives: open ones first, soonest date first.
     */
    public function index(): View
    {
        $drives = BloodDrive::query()
            ->withSlotCount()
            ->orderByRaw("CASE status WHEN 'upcoming' THEN 0 WHEN 'ongoing' THEN 1 ELSE 2 END")
            ->orderBy('drive_date')
            ->paginate(15);

        return view('admin.drives.index', ['drives' => $drives]);
    }

    public function create(): View
    {
        return view('admin.drives.create');
    }

    public function store(Request $request): RedirectResponse
    {
        BloodDrive::create($this->validated($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('admin.drives.index')->with('status', __('Blood drive created.'));
    }

    public function edit(BloodDrive $drive): View
    {
        abort_unless($drive->isEditable(), 403);

        return view('admin.drives.edit', ['drive' => $drive]);
    }

    public function update(Request $request, BloodDrive $drive): RedirectResponse
    {
        abort_unless($drive->isEditable(), 403);

        $drive->update($this->validated($request));

        return redirect()->route('admin.drives.index')->with('status', __('Blood drive updated.'));
    }

    /**
     * Mark a drive ongoing, completed or cancelled.
     */
    public function updateStatus(Request $request, BloodDrive $drive): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['ongoing', 'completed', 'cancelled'])],
        ]);

        if (! in_array($data['status'], $drive->allowedStatuses(), true)) {
            return back()->withErrors([
                'status' => __('A :from drive cannot be changed to :to.', ['from' => $drive->status, 'to' => $data['status']]),
            ]);
        }

        // Both changes happen together or not at all: a cancelled drive must never
        // leave donors "booked" for an event that is not taking place.
        $cancelledBookings = DB::transaction(function () use ($drive, $data): int {
            $drive->update(['status' => $data['status']]);

            if ($data['status'] !== 'cancelled') {
                return 0;
            }

            return $drive->appointments()->active()->update(['status' => 'cancelled']);
        });

        $message = __('Drive marked as :status.', ['status' => $data['status']]);

        if ($cancelledBookings > 0) {
            $message .= ' '.trans_choice(':count booking was cancelled.|:count bookings were cancelled.', $cancelledBookings);
        }

        return back()->with('status', $message);
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'drive_date' => ['required', 'date', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'location' => ['required', 'string', 'max:255'],
            'slots_available' => ['required', 'integer', 'between:1,1000'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
