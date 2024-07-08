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
        $schedule->command('app:update-products-from-ozon')->everyFiveMinutes();
        $schedule->command('app:update-products-from-yandex-market')->everyFiveMinutes();
        $schedule->command('app:update-products-from-wb')->everyFiveMinutes();
        $schedule->command('app:sync-stock-amount-between-mps')->everyFiveMinutes();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
