<?php

use App\Jobs\SendClockInReminderJob;
use App\Jobs\SendDailyLogReminderJob;
use App\Jobs\SendMentorMorningSummaryJob;
use App\Services\NotificationService;
use App\Services\ScheduledNotifications;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new SendClockInReminderJob)
    ->weekdays()
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new SendDailyLogReminderJob)
    ->weekdays()
    ->at('23:50')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new SendMentorMorningSummaryJob)
    ->weekdays()
    ->at('08:15')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Artisan::command('notifications:tick', function () {
    $count = app(ScheduledNotifications::class)->tick(app(NotificationService::class));
    $this->info("Processed {$count} notifications.");
});
Schedule::call(fn () => app(NotificationService::class)->processPending(10))->name('notification-outbox')->everyMinute()->withoutOverlapping();
