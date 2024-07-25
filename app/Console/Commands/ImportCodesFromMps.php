<?php

namespace App\Console\Commands;

use App\Helpers\CommonHelper;
use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ImportCodesFromMps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-codes-from-mps';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Импорт кодов из МП';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $has_errors = false;

        foreach (OrderSource::all() as $source) {
            if ($source->name === 'WildBerries') {
                try {
                    $helper = new WildberriesHelper($source->token);
                    $helper->importCodesFromMps();
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $this->error('WB codes import has failed');
                    $has_errors = true;
                }
            }

            if ($source->name === 'Ozon') {
                try {
                    $helper = new OzonHelper($source->token, $source->login);
                    $helper->importCodesFromMps();
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $this->error('OZON codes import has failed');
                    $has_errors = true;
                }
            }

            if ($source->name === 'Яндекс.Маркет') {
                try {
                    $helper = new YandexMarketHelper($source->token, $source->login);
                    $helper->importCodesFromMps();
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $this->error('YANDEX codes import has failed');
                    $has_errors = true;
                }
            }
        }

        if ( !$has_errors )
            $this->info('Codes has been successfully imported');
    }
}
