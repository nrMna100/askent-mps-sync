<?php

namespace App\Console\Commands;

use App\Helpers\WildberriesHelper;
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
        $source = OrderSource::first();

        $helper = new WildberriesHelper($source->token);
        //$product = $helper->getProductPrices('S.535.SV.vn');
        $product = $helper->getProductPrices('69094090');

        if ($product) {
            dd($product);
        }
    }
}
