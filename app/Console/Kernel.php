<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     *
     * @param  \Illuminate\Console\Scheduling\Schedule  $schedule
     * @return void
     */
    protected function schedule(Schedule $schedule)
    {
        $schedule->command('laz:refresh_token')->daily();
        $schedule->command('tiktok:refresh_token')->everyTwoHours();
        $schedule->command('token:status')->everyFourHours();

        if(env('AUTO_CONFIRM_ORDERS') == true){
            $schedule->command('laz:auto-confirm')->everyMinute();
            $schedule->command('tk:auto-confirm')->everyMinute();
        }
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
