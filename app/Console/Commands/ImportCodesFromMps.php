<?php

namespace App\Console\Commands;

use App\Helpers\CommonHelper;
use App\Models\ProductCode;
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

        try {
            ProductCode::importCodesFromWb();
        } catch (\Throwable $e) {
            Log::error(CommonHelper::write_error($e));
            $this->error('WB codes import has failed');
            $has_errors = true;
        }

        try {
            ProductCode::importCodesFromOzon();
        } catch (\Throwable $e) {
            Log::error(CommonHelper::write_error($e));
            $this->error('OZON codes import has failed');
            $has_errors = true;
        }

        try {
            ProductCode::importCodesFromYandex();
        } catch (\Throwable $e) {
            Log::error(CommonHelper::write_error($e));
            $this->error('YANDEX codes import has failed');
            $has_errors = true;
        }

        if ( !$has_errors )
            $this->info('Codes has been successfully imported');
    }
}
