<?php

namespace App\Http\Controllers;

use App\Support\Assistant\Assistant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssistantController extends Controller
{
    /** How many exchanges the page remembers. */
    private const KEEP = 20;

    public function show(Request $request): View
    {
        return view('assistant', ['chat' => $request->session()->get('assistant.chat', [])]);
    }

    public function ask(Request $request): RedirectResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:500']]);

        $chat = $request->session()->get('assistant.chat', []);
        $previous = $chat === [] ? null : end($chat)['reply']['intent'];

        $chat[] = ['question' => $data['message'], 'reply' => Assistant::reply($data['message'], $request->user(), $previous)];

        $request->session()->put('assistant.chat', array_slice($chat, -self::KEEP));

        return redirect()->route('assistant.show')->withFragment('latest');
    }

    public function clear(Request $request): RedirectResponse
    {
        $request->session()->forget('assistant.chat');

        return redirect()->route('assistant.show');
    }
}
