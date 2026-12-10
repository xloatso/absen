<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use App\Services\ScheduledNotifications;
use Illuminate\Http\Request;

class SchedulerController extends Controller
{
    public function __invoke(Request $request, ScheduledNotifications $scheduler, NotificationService $notifier)
    {
        $token = config('services.notifications.scheduler_token');
        abort_unless(is_string($token) && strlen($token) >= 32 && hash_equals($token, (string) $request->bearerToken()), 403);

        return response()->json(['processed' => $scheduler->tick($notifier)])->header('Cache-Control', 'no-store');
    }
}
