<?php

namespace App\Console\Commands;

use App\Helpers\YandexMarketHelper;
use App\Models\CodeCompare;
use App\Models\OrderSource;
use App\Models\ProductChange;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdateProductsFromYandexMarket extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update-products-from-yandex-market';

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
        $source = OrderSource::where('name', 'Яндекс.Маркет')->first();
        if ($source) {
            $helper = new YandexMarketHelper($source->token, $source->login);

            DB::table('code_compares')->orderBy('id')
                ->chunk(500, function ($ya_products) use ($helper) {
                    $skus = $ya_products
                        ->where('yandex_sku', '!=', '0')
                        ->where('yandex_sku', '!=', null)
                        ->pluck('yandex_sku')
                        ->toArray();
                    $ya_products = $helper->getProducts($skus);

                    if ($ya_products) {
                        foreach ($ya_products as $ya_product) {

                            if (isset($ya_product->shopSku)) {
                                $product = CodeCompare::where('yandex_sku', $ya_product->shopSku)->first()?->product;

                                if ($product) {
                                    $prices = ProductPrice::where('product_id', $product->id)->first();
                                    if ($prices && isset($ya_product->price)) {
                                        $prices->ya_market_price = $ya_product->price;
                                        $prices->save();
                                    }

                                    $stocks = ProductStock::where('product_id', $product->id)->first();
                                    if ($stocks) {
                                        $ya_fbo_stock = 0;
                                        $ya_fbs_stock = 0;
                                        $stocks = $product->stocks();

                                        $current_fbs_stock = $stocks->yandex_market_fbs ?? 0;
                                        $current_fbo_stock = $stocks->yandex_market_fbo ?? 0;

                                        if (isset($ya_product->warehouses) && is_array($ya_product->warehouses)) {
                                            foreach ($ya_product->warehouses as $warehouse) {
                                                if (isset($warehouse->stocks) && is_array($warehouse->stocks)) {
                                                    foreach ($warehouse->stocks as $stock) {
                                                        if ($stock->type === 'AVAILABLE') {
                                                            $ya_fbs_stock = $stock->count ?? 0;
                                                        }
                                                        if ($stock->type === 'FREEZE') {
                                                            $ya_fbo_stock = $stock->count ?? 0;
                                                        }
                                                    }
                                                }
                                            }
                                        }

                                        if ($current_fbs_stock != $ya_fbs_stock) {
                                            ProductChange::create([
                                                'source'      => 'Yandex.Market',
                                                'product_id'  => $product->id,
                                                'description' => 'FBS склад',
                                                'context'     => "{$current_fbs_stock} ➞ {$ya_fbs_stock}",
                                            ]);

                                            $updated_product_stock = $product->count - ($current_fbs_stock - $ya_fbs_stock);

                                            ProductChange::create([
                                                'source' => 'CRM',
                                                'product_id' => $product->product_id,
                                                'description' => 'Остаток',
                                                'context' => "{$product->count} ➞ {$updated_product_stock}",
                                            ]);

                                            $product->fill(['count' => $updated_product_stock])->save();
                                        }

                                        if ($current_fbo_stock != $ya_fbo_stock) {
                                            ProductChange::create([
                                                'source'      => 'Yandex.Market',
                                                'product_id'  => $product->id,
                                                'description' => 'FBO склад',
                                                'context'     => "{$current_fbo_stock} ➞ {$ya_fbo_stock}",
                                            ]);
                                        }

                                        $stocks->yandex_market_fbs = $ya_fbs_stock;
                                        $stocks->yandex_market_fbo = $ya_fbo_stock;
                                        $stocks->save();
                                    }
                                }
                            }
                        }
                    }
                });
        }
    }
}
