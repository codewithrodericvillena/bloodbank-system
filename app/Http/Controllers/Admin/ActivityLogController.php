<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\View\View;

class ActivityLogController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.activity-log', [
            'logs' => ActivityLog::query()->with('user')->latest('id')->paginate(30),
        ]);
    }
}
