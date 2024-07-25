<?php

namespace App\Console\Commands;

use App\Helpers\CommonHelper;
use App\Helpers\OzonHelper;
use App\Helpers\TelegramHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ImportPricesFromMps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-prices-from-mps';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Импорт цен товаров с МП';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tg = new TelegramHelper();

        foreach (OrderSource::all() as $source) {
            if ($source->name === 'WildBerries') {
                try {
                    $helper = new WildberriesHelper($source->token);
                    $helper->importPricesFromMps();
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
                }
            }

            if ($source->name === 'Ozon') {
                try {
                    $helper = new OzonHelper($source->token, $source->login);
                    $helper->importPricesFromMps();
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
                }
            }

            if ($source->name === 'Яндекс.Маркет') {
                try {
                    $helper = new YandexMarketHelper($source->token, $source->login);
                    $helper->importPricesFromMps();
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
                }
            }
        }
    }
}
