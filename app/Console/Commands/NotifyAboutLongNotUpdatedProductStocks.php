<?php

namespace App\Console\Commands;

use App\Helpers\TelegramHelper;
use App\Models\ProductStockTransaction;
use Carbon\Carbon;
use Illuminate\Console\Command;

class NotifyAboutLongNotUpdatedProductStocks extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:notify-about-long-not-updated-product-stocks';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Оповещение о не обновленных остатках за длительный промежуток времени';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $tg = new TelegramHelper();

        foreach (ProductStockTransaction::whereNotNull('mp_initiated_block')->get() as $blocked_transaction) {
            if ($blocked_transaction->blocked_at <= Carbon::now()->subMinutes(15)) {
                $tg->sendMessage("Остатки товара: «{$blocked_transaction->product()->article}» не были обновлены c: {$blocked_transaction->blocked_at}", config('services.telegram.groups.info.id'));
            }
        }
    }
}
