<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * The donor's messages, newest first.
     */
    public function index(Request $request): View
    {
        return view('notifications.index', [
            'notifications' => $this->donor($request)->notifications()->paginate(15),
        ]);
    }

    /**
     * Mark one message as read, then take the donor to book a donation.
     */
    public function markRead(Request $request, string $id): RedirectResponse
    {
        // Looked up through the donor's own notifications, so nobody can touch someone else's.
        $this->donor($request)->notifications()->findOrFail($id)->markAsRead();

        return back();
    }

    public function markAllRead(Request $request): RedirectResponse
    {
        $this->donor($request)->unreadNotifications->markAsRead();

        return back()->with('status', __('All messages marked as read.'));
    }

    /**
     * Only donors have a message centre; admins run the clinic.
     */
    private function donor(Request $request)
    {
        abort_if($request->user()->isAdmin(), 403);

        return $request->user();
    }
}
