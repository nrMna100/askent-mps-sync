<?php

namespace App\Console\Commands;

use App\Helpers\OzonHelper;
use App\Helpers\TelegramHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use Illuminate\Console\Command;

class ImportStocksFromMps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-stocks-from-mps';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Импорт остатков товаров с МП';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tg = new TelegramHelper();

        foreach (OrderSource::all() as $source) {
//            if ($source->name === 'WildBerries') {
//                $helper = new WildberriesHelper($source->token);
//                $helper->importStocksFromMps();
//            }

            if ($source->name === 'Ozon') {
                $helper = new OzonHelper($source->token, $source->login);
                $helper->importStocksFromMps();
            }

            if ($source->name === 'Яндекс.Маркет') {
                $helper = new YandexMarketHelper($source->token, $source->login);
                $helper->importStocksFromMps();
            }
        }
    }
}
