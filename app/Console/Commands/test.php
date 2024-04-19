<?php

namespace App\Console\Commands;

use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use Illuminate\Console\Command;

class test extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $source = OrderSource::where('name', 'WildBerries')->first();

        $helper = new WildberriesHelper($source->token);
        $helper->syncFbsStocks();
        $helper->syncFboStocks();
    }
}
