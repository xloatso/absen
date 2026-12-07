<?php

use App\Jobs\SendClockInReminderJob;
use App\Jobs\SendDailyLogReminderJob;
use App\Jobs\SendMentorMorningSummaryJob;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new SendClockInReminderJob())
    ->weekdays()
    ->everyMinute()
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new SendDailyLogReminderJob())
    ->weekdays()
    ->at('23:50')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();

Schedule::job(new SendMentorMorningSummaryJob())
    ->weekdays()
    ->at('08:15')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();
