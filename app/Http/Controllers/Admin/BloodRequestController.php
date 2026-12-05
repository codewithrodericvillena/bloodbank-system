<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BloodRequest;
use App\Models\BloodUnit;
use App\Notifications\UrgentBloodRequest;
use App\Support\DonorMatch;
use App\Support\DonorMatcher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BloodRequestController extends Controller
{
    /**
     * Requests, open and most urgent first, next to what the inventory holds.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(BloodRequest::STATUSES)],
            'urgency' => ['nullable', Rule::in(BloodRequest::URGENCIES)],
        ]);

        $requests = BloodRequest::query()
            ->with('requester')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['urgency'] ?? null, fn ($query, $urgency) => $query->where('urgency', $urgency))
            ->orderByRaw("CASE status WHEN 'open' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE urgency WHEN 'critical' THEN 0 WHEN 'moderate' THEN 1 ELSE 2 END")
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.requests.index', [
            'requests' => $requests,
            'filters' => $filters,
            // Units on the shelf per blood type, e.g. ['O-' => 3], so staff see at a glance if stock covers a request.
            'stock' => BloodUnit::available()->selectRaw('blood_type, SUM(units_available) as units')->groupBy('blood_type')->pluck('units', 'blood_type'),
        ]);
    }

    /**
     * Who can give this blood right now? Compatible, active, eligible donors, best first.
     */
    public function donors(BloodRequest $bloodRequest, DonorMatcher $matcher): View|RedirectResponse
    {
        if ($bloodRequest->status !== 'open') {
            return redirect()->route('admin.requests.index')
                ->withErrors(['status' => __('Donors can only be matched for an open request.')]);
        }

        $candidates = $matcher->candidates($bloodRequest);

        return view('admin.requests.donors', [
            'bloodRequest' => $bloodRequest,
            'matches' => $matcher->rank($candidates),
            'notifiedIds' => $this->notifiedDonorIds($bloodRequest),
            'ineligible' => $candidates->reject(fn (DonorMatch $match) => $match->isEligible())->values(),
            'stock' => (int) BloodUnit::available()->where('blood_type', $bloodRequest->requested_blood_type)->sum('units_available'),
        ]);
    }

    /**
     * Send an urgent in-app notification to every matched donor who has not had one yet.
     */
    public function notify(BloodRequest $bloodRequest, DonorMatcher $matcher): RedirectResponse
    {
        if ($bloodRequest->status !== 'open') {
            return redirect()->route('admin.requests.index')
                ->withErrors(['status' => __('Donors can only be notified for an open request.')]);
        }

        $matches = $matcher->rank($matcher->candidates($bloodRequest));
        $alreadyNotified = $this->notifiedDonorIds($bloodRequest);

        $toNotify = $matches->reject(fn (DonorMatch $match) => in_array($match->donor->id, $alreadyNotified, true));

        Notification::send($toNotify->map->donor, new UrgentBloodRequest($bloodRequest));

        $message = $toNotify->isEmpty()
            ? __('Nobody new to notify.')
            : trans_choice('Notified :count donor.|Notified :count donors.', $toNotify->count());

        $skipped = $matches->count() - $toNotify->count();
        if ($skipped > 0) {
            $message .= ' '.trans_choice(':count donor had already been notified.|:count donors had already been notified.', $skipped);
        }

        return redirect()->route('admin.requests.donors', $bloodRequest)->with('status', $message);
    }

    /**
     * Ids of donors who already received this request's notification.
     *
     * @return list<int>
     */
    private function notifiedDonorIds(BloodRequest $bloodRequest): array
    {
        return DatabaseNotification::query()
            ->where('type', UrgentBloodRequest::class)
            ->where('data->blood_request_id', $bloodRequest->id)
            ->pluck('notifiable_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * Record a new request for blood.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'requested_blood_type' => ['required', Rule::in(BloodUnit::BLOOD_TYPES)],
            'units_needed' => ['required', 'integer', 'between:1,50'],
            'urgency' => ['required', Rule::in(BloodRequest::URGENCIES)],
            'patient_note' => ['nullable', 'string', 'max:255'],
        ]);

        BloodRequest::create($data + ['requested_by' => $request->user()->id]);

        return redirect()->route('admin.requests.index')->with('status', __('Blood request recorded.'));
    }

    /**
     * Mark a request fulfilled or cancelled.
     */
    public function updateStatus(Request $request, BloodRequest $bloodRequest): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['fulfilled', 'cancelled'])],
        ]);

        if (! in_array($data['status'], $bloodRequest->allowedStatuses(), true)) {
            return back()->withErrors([
                'status' => __('A :from request cannot be changed to :to.', ['from' => $bloodRequest->status, 'to' => $data['status']]),
            ]);
        }

        $bloodRequest->update(['status' => $data['status']]);

        return back()->with('status', __('Request marked as :status.', ['status' => $data['status']]));
    }
}
