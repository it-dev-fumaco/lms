<?php

declare(strict_types=1);

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        // $schedule->command('laz:refresh_token')->daily();
        // $schedule->command('laz:auto-confirm')->everyMinute();
        // $schedule->command('laz:auto-cancel')->everyMinute();
        // $schedule->command('laz:auto-return')->everyMinute();
        //
        // $schedule->command('tiktok:refresh_token')->everyTwoHours();
        // $schedule->command('tk:auto-confirm')->everyMinute();
        // $schedule->command('tk:auto-cancel')->everyMinute();
        // $schedule->command('tk:auto-return')->everyMinute();
        //
        $schedule->command('shopee:access-token:refresh')->everyTenMinutes();
        $schedule->command('shopee:create-waybills')->everyFifteenMinutes()->withoutOverlapping();
        // $schedule->command('shopee:sync-waybills')->everyFifteenMinutes()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     *
     * @return void
     */
    protected function commands()
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
