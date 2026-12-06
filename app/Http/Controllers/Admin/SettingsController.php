<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', ['limits' => Setting::stockThresholds()]);
    }

    /**
     * Only the stock limits are editable. Donor eligibility rules are clinical safety rules and stay in code.
     */
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'stock_critical' => ['required', 'integer', 'min:0', 'max:1000'],
            'stock_low' => ['required', 'integer', 'gt:stock_critical', 'max:1000'],
            'stock_moderate' => ['required', 'integer', 'gt:stock_low', 'max:1000'],
        ]);

        foreach ($data as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        return redirect()->route('admin.settings.edit')->with('status', __('Settings saved.'));
    }
}
