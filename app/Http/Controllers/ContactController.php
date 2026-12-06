<?php

namespace App\Http\Controllers;

use App\Models\ContactMessage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function create(): View
    {
        return view('contact');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'subject' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:2000'],
            'website' => ['nullable', 'string'],
        ]);

        // Honeypot: real people never see this field. Bots fill it and get a fake "thanks".
        if (filled($data['website'] ?? null)) {
            return redirect()->route('contact.create')->with('status', __('Thanks! We received your message.'));
        }

        ContactMessage::create($data);

        return redirect()->route('contact.create')->with('status', __('Thanks! We received your message.'));
    }
}
