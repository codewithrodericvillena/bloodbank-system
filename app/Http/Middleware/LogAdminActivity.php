<?php

namespace App\Http\Middleware;

use App\Models\ActivityLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Audit trail: records every admin write (POST/PATCH/PUT/DELETE) that actually succeeded.
 * Only the route, target path and new status are kept: never form input (patient notes, passwords).
 */
class LogAdminActivity
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $failed = $response->getStatusCode() >= 400 || $request->session()->get('errors')?->any();

        if (! $request->isMethodSafe() && ! $failed) {
            $status = $request->input('status');

            ActivityLog::create([
                'user_id' => $request->user()?->id,
                'action' => $request->route()?->getName() ?? $request->path(),
                'target' => $request->path(),
                'detail' => is_string($status) ? mb_substr($status, 0, 50) : null,
                'ip_address' => $request->ip(),
            ]);
        }

        return $response;
    }
}
