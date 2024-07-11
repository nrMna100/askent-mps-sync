<?php

namespace App\Console\Commands;

use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductChange;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExportStocksFromMps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:export-stocks-from-mps';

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

        $wb   = OrderSource::where('name', 'WildBerries')->first();
        $ozon = OrderSource::where('name', 'Ozon')->first();
        $ym   = OrderSource::where('name', 'Яндекс.Маркет')->first();

        $wb_helper   = new WildberriesHelper($wb->token);
        $ozon_helper = new OzonHelper($ozon->token, $ozon->login);
        $ym_helper   = new YandexMarketHelper($ym->token, $ym->login);

        foreach ($products as $product) {
            try {
                if ($product->count !== $product->stocks()->wb_fbs) {
                    if ($wb && $wb_helper->setCount($product->sku, $product->count)) {
                        ProductChange::create([
                            'source' => 'CRM',
                            'product_id' => $product->id,
                            'description' => 'FBS склад (WB)',
                            'context' => "{$product->stocks()->wb_fbs} ➞ {$product->count}",
                        ]);

                        $product->stocks()->fill(['wb_fbs' => $product->count])->save();
                    }
                }
            } catch (\Throwable $e) {
                Log::error("Message: {$e->getMessage()}" . PHP_EOL . "Code: {$e->getCode()}" . PHP_EOL . "File: {$e->getFile()}");
            }

            try {
                if ($product->count !== $product->stocks()->ozon_fbs) {
                    if ($ozon_helper && $ozon_helper->setCount($product->code()->ozon_barcode, (int)$product->code()->ozon_id, $product->count)) {
                        ProductChange::create([
                            'source' => 'CRM',
                            'product_id' => $product->id,
                            'description' => 'FBS склад (OZON)',
                            'context' => "{$product->stocks()->ozon_fbs} ➞ {$product->count}",
                        ]);

                        $product->stocks()->fill(['ozon_fbs' => $product->count])->save();
                    }
                }
            }  catch (\Throwable $e) {
                Log::error("Message: {$e->getMessage()}" . PHP_EOL . "Code: {$e->getCode()}" . PHP_EOL . "File: {$e->getFile()}");
            }

            try {
                if ($product->count !== $product->stocks()->yandex_market_fbs) {
                    if ($ym_helper && $ym_helper->setCount($product->code()->yandex_sku, $product->count)) {
                        ProductChange::create([
                            'source' => 'CRM',
                            'product_id' => $product->id,
                            'description' => 'FBS склад (YM)',
                            'context' => "{$product->stocks()->yandex_market_fbs} ➞ {$product->count}",
                        ]);

                        $product->stocks()->fill(['yandex_market_fbs' => $product->count])->save();
                    }
                }
            } catch (\Throwable $e) {
                Log::error("Message: {$e->getMessage()}" . PHP_EOL . "Code: {$e->getCode()}" . PHP_EOL . "File: {$e->getFile()}");
            }
        }
    }
}
