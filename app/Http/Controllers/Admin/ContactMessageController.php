<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactMessageController extends Controller
{
    public function index(Request $request): View
    {
        $unreadOnly = $request->query('filter') === 'unread';

        return view('admin.messages.index', [
            'messages' => ContactMessage::query()
                ->when($unreadOnly, fn ($query) => $query->whereNull('read_at'))
                ->latest()
                ->paginate(20)
                ->withQueryString(),
            'unreadOnly' => $unreadOnly,
            'unreadCount' => ContactMessage::whereNull('read_at')->count(),
        ]);
    }

    /**
     * Opening a message marks it as read.
     */
    public function show(ContactMessage $message): View
    {
        $message->read_at ??= now();
        $message->save();

        return view('admin.messages.show', ['message' => $message]);
    }

    public function markUnread(ContactMessage $message): RedirectResponse
    {
        $message->forceFill(['read_at' => null])->save();

        return redirect()->route('admin.messages.index')->with('status', __('Marked as unread.'));
    }

    public function destroy(ContactMessage $message): RedirectResponse
    {
        $message->delete();

        return redirect()->route('admin.messages.index')->with('status', __('Message deleted.'));
    }
}
