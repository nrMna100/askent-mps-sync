<?php

namespace App\Console\Commands;

use App\Helpers\CommonHelper;
use App\Helpers\TelegramHelper;
use App\Helpers\WildberriesHelper;
use App\Models\OrderSource;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class importUnsyncWbCodes extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-unsync-wb-codes';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Импорт несопоставленных артикулов WB';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tg = new TelegramHelper();

        try {
            $wb = OrderSource::where('name', 'WildBerries')->first();
            $wb_helper = new WildberriesHelper($wb->token);
            $wb_helper->importUnsyncCodes();
        } catch (\Throwable $e) {
            Log::error(CommonHelper::write_error($e));
            $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
        }
    }
}
