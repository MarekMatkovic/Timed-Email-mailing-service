<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;
use App\Http\Controllers\ScheduledMailController;


class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule)
    {
        // ... ostatné schedule volania ...

        // Každú minútu spusti sendDue() z controllera
        $schedule->call(function () {
            // container to resolve controller + GmailService deps
            app(ScheduledMailController::class)->sendDue();
        })->everyMinute();
    }

    // ...
}
