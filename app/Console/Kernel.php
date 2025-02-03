<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        $schedule->command('app:get-orders')->everyFiveMinutes();
        $schedule->command('app:import-stocks-from-mps')->everyFiveMinutes();
        $schedule->command('app:export-stocks-to-mps')->everyFiveMinutes();
        $schedule->command('app:import-prices-from-mps')->everyThirtyMinutes();
        $schedule->command('app:import-codes-from-mps')->daily();
        $schedule->command('app:import-unsync-wb-codes')->daily();
        $schedule->command('app:notify-about-long-not-updated-product-stocks')->everyFifteenMinutes();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');

        require base_path('routes/console.php');
    }
}
