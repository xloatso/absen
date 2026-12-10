<?php

use App\Services\NotificationService;
use App\Services\ScheduledNotifications;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('notifications:tick', function () {
    $count = app(ScheduledNotifications::class)->tick(app(NotificationService::class));
    $this->info("Processed {$count} notifications.");
});
Schedule::command('notifications:tick')->everyMinute()->withoutOverlapping();
