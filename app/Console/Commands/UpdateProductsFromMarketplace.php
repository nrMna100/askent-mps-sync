<?php

namespace App\Console\Commands;

use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\CodeCompare;
use App\Models\OrderSource;
use App\Models\ProductChange;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class UpdateProductsFromMarketplace extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update-products-from-marketplace';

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
        foreach (OrderSource::all() as $source) {
            if ($source->name === 'WildBerries') {
                $helper = new WildberriesHelper($source->token);
                $products = $helper->getProducts();
                foreach ($products as $product) {
                    $old_price  = $product->sizes[0]->price;
                    $price      = $product->sizes[0]->discountedPrice;

                    $product_id = CodeCompare::where('wb_sku', $product->nmID)->first()?->product_id;
                    if ($product_id) {
                        $prices = ProductPrice::where('product_id', $product_id)->firstOrNew();
                        $prices
                            ->fill([
                                'product_id' => $product_id,
                                'wb_price' => $price,
                                'wb_discount' => round(($old_price - $price) * 100 / $old_price),
                                'wb_old_price' => $old_price
                            ])
                            ->save();
                    }
                }

                // Обновление FBO остатков
                $helper->syncFboStocks();
                // Обновление FBS остатков
                $helper->syncFbsStocks();
            }
            if ($source->name === 'Ozon') {
                $helper = new OzonHelper($source->token, $source->login);
                $products = $helper->getProducts();
                foreach ($products as $product) {
                    $old_price = $product->price;
                    $price = strlen($product->marketing_price) ? $product->marketing_price : $product->old_price;

                    $code = CodeCompare::where('ozon_barcode', $product->offer_id)->first();
                    if ($code?->product_id) {
                        $code->fill([
                            'ozon_sku' => $product->sku,
                            'ozon_id' => $product->id
                        ])->save();
                        $prices = ProductPrice::where('product_id', $code->product_id)->firstOrNew();
                        $prices
                            ->fill([
                                'product_id'        => $code->product_id,
                                'ozon_price'        => $price,
                                'ozon_discount'     => round(($old_price - $price) * 100 / $old_price),
                                'ozon_old_price'    => $old_price
                            ])
                            ->save();
                        $stocks = ProductStock::where('product_id', $code->product_id)->first();
                        if ($stocks) {
                            $current_stock = $product_stocks->ozon_fbs ?? 0;
                            if ($current_stock != $product->stocks->present) {
                                ProductChange::create([
                                    'source' => 'Ozon',
                                    'product_id' => $code->product_id,
                                    'description' => 'FBS склад',
                                    'context' => "{$current_stock} ➞ {$product->stocks->present}",
                                ]);
                            }

                            $stocks->ozon_fbs = $product->stocks->present;
                            $stocks->save();
                        }
                    }
                }
            }
            if ($source->name === 'Яндекс.Маркет') {
                $helper = new YandexMarketHelper($source->token, $source->login);

                DB::table('products')->orderBy('id')->chunk(500, function ($products) use ($helper) {
                    $skus = $products
                        ->where('sku', '!=', '0')
                        ->where('sku', '!=', null)
                        ->pluck('sku')
                        ->toArray();
                    $ya_products = $helper->getProducts($skus);
                    if ($ya_products) {
                        foreach ($ya_products as $product) {
                            if (isset($product->shopSku)) {
                                $codes = CodeCompare::where('yandex_sku', $product->shopSku)->first();
                                if ($codes) {
                                    if ($codes->product_id) {
                                        $prices = ProductPrice::where('product_id', $codes->product_id)->first();
                                        if ($prices && isset($product->price)) {
                                            $prices->ya_market_price = $product->price;
                                            $prices->save();
                                        }
                                        $stocks = ProductStock::where('product_id', $codes->product_id)->first();
                                        if ($stocks) {
                                            $ya_fbo_stock = 0;
                                            $ya_fbs_stock = 0;

                                            $current_fbs_stock = $stocks->yandex_market_fbs;
                                            $current_fbo_stock = $stocks->yandex_market_fbo;

                                            if (isset($product->warehouses) && is_array($product->warehouses)) {
                                                foreach ($product->warehouses as $warehouse) {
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
                                            $stocks->yandex_market_fbs = $ya_fbs_stock;
                                            $stocks->yandex_market_fbo = $ya_fbo_stock;
                                            $stocks->save();

                                            if ($current_fbs_stock != $ya_fbs_stock) {
                                                ProductChange::create([
                                                    'source'        => 'Yandex.Market',
                                                    'product_id'    => $codes->product_id,
                                                    'description'   => 'FBS склад',
                                                    'context'       => "{$current_fbs_stock} ➞ {$ya_fbs_stock}",
                                                ]);
                                            }
                                            if ($current_fbo_stock != $ya_fbo_stock) {
                                                ProductChange::create([
                                                    'source'        => 'Yandex.Market',
                                                    'product_id'    => $codes->product_id,
                                                    'description'   => 'FBO склад',
                                                    'context'       => "{$current_fbo_stock} ➞ {$ya_fbo_stock}",
                                                ]);
                                            }
                                        }
                                    }
                                }
                            }
                        }
                    }
                });
            }
        }
    }
}
