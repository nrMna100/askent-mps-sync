<?php

namespace App\Console\Commands;

use App\Helpers\TelegramHelper;
use App\Models\ProductStocksPending;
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
        $products_stocks_pending = ProductStocksPending::all();

        foreach ($products_stocks_pending as $product_stocks_pending) {
            $minutes_not_updated = 30;
            if (!$product_stocks_pending->allAvailableProductsAreUpdated() && !$product_stocks_pending->updated_at() <= Carbon::now()->subMinutes($minutes_not_updated)) {
                $tg->sendMessage("Остатки товара: «{$product_stocks_pending->product->article}» не были обновлены за последние {$minutes_not_updated} минут", config('services.telegram.groups.info.id'));
            }
        }
    }
}
