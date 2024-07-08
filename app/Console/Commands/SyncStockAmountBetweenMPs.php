<?php

namespace App\Console\Commands;

use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductChange;
use Illuminate\Console\Command;

class SyncStockAmountBetweenMPs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:sync-stock-amount-between-mps';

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
//        $products = Product::all();
//        if ($products->isEmpty()) return;

        $products = collect(Product::where("barcode", "BV.1.KK.красный")->get());

        foreach ($products as $product) {
            if ($product->count !== $product->stocks->wb_fbs) {
                $wb        = OrderSource::where('name', 'WildBerries')->first();
                $wb_helper = new WildberriesHelper($wb->token);

                $wb_helper->setCount(
                    $product->sku,
                    $product->count
                );

                ProductChange::create([
                    'source' => 'CRM',
                    'product_id'  => $product->id,
                    'description' => 'FBS склад (WB)',
                    'context' => "{$product->stocks->wb_fbs} ➞ {$product->count}",
                    ]);

                $product->stocks->wb_fbs = $product->count;
            }

            if ($product->count !== $product->stocks->yandex_market_fbs) {
                $ym        = OrderSource::where('name', 'Яндекс.Маркет')->first();
                $ym_helper = new YandexMarketHelper($ym->token);

                $ym_helper->setCount(
                    $product->codes()->yandex_sku,
                    $product->count
                );

                ProductChange::create([
                    'source' => 'CRM',
                    'product_id'  => $product->id,
                    'description' => 'FBS склад (YM)',
                    'context' => "{$product->stocks->yandex_market_fbs} ➞ {$product->count}",
                    ]);

                $product->stocks->yandex_market_fbs = $product->count;
            }

            if ($product->count !== $product->stocks->ozon_fbs) {
                $ozon        = OrderSource::where('name', 'Ozon')->first();
                $ozon_helper = new OzonHelper($ozon->token, $ozon->login);

                $ozon_helper->setCount(
                    $product->code()->ozon_barcode,
                    (int)$product->code()->ozon_id,
                    $product->count
                );

                ProductChange::create([
                    'source' => 'CRM',
                    'product_id'  => $product->id,
                    'description' => 'FBS склад (OZON)',
                    'context' => "{$product->stocks->ozon_fbs} ➞ {$product->count}",
                    ]);

                $product->stocks->ozon_fbs = $product->count;
            }
        }
    }
}
