<?php

namespace App\Console\Commands;

use App\Helpers\CommonHelper;
use App\Helpers\OzonHelper;
use App\Helpers\TelegramHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductChange;
use App\Models\ProductCode;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ImportStocksFromMps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:import-stocks-from-mps';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Импорт остатков товаров с МП';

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
                    $apiProducts = $helper->getProducts();
                    foreach ($apiProducts as $apiProduct) {
                        $product_code_id = ProductCode::where('wb_id', $apiProduct->nmID)->first()?->product_id;

                        if ($product_code_id && Product::find($product_code_id)?->mp_available) {
                            $old_price = $apiProduct->sizes[0]->price;
                            $price = $apiProduct->sizes[0]->discountedPrice;

                            $prices = ProductPrice::where('product_id', $product_code_id)->firstOrNew();
                            $prices
                                ->fill([
                                    'product_id' => $product_code_id,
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
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
                }
            }

            if ($source->name === 'Ozon') {
                try {
                    $helper = new OzonHelper($source->token, $source->login);
                    $apiProducts = $helper->getProducts();
                    foreach ($apiProducts as $apiProduct) {
                        $old_price = $apiProduct->price;
                        $price = strlen($apiProduct->marketing_price) ? $apiProduct->marketing_price : $apiProduct->old_price;

                        $product_code = ProductCode::where('ozon_article', $apiProduct->offer_id)->first();
                        if (!$product_code) continue;

                        $product = Product::find($product_code->product_id);

                        if (!$product->mp_available) continue;

                        if (!is_null($product_code)) {
                            $prices = ProductPrice::where('product_id', $product_code->product_id)->firstOrNew();
                            $prices
                                ->fill([
                                    'product_id' => $product_code->product_id,
                                    'ozon_price' => $price,
                                    'ozon_discount' => round(($old_price - $price) * 100 / $old_price),
                                    'ozon_old_price' => $old_price
                                ])
                                ->save();
                            $stocks = ProductStock::where('product_id', $product_code->product_id)->first();
                            if ($stocks) {
                                $current_stock = $stocks->ozon_fbs ?? 0;

                                if ($stocks->ozon_fbs_reserved !== $apiProduct->stocks->reserved) {
                                    ProductChange::create([
                                        'source' => 'Ozon',
                                        'product_id' => $product_code->product_id,
                                        'description' => 'FBS Резерв',
                                        'context' => "{$stocks->ozon_fbs_reserved} ➞ {$apiProduct->stocks->reserved}",
                                    ]);
                                }
                                $stocks->ozon_fbs_reserved = $apiProduct->stocks->reserved;
                                $stocks->save();

                                $current_stock_minus_reserved = $apiProduct->stocks->present - $stocks->ozon_fbs_reserved;

                                if ($current_stock !== $current_stock_minus_reserved) {
                                    $product = Product::find($product_code->product_id);

                                    ProductChange::create([
                                        'source' => 'Ozon',
                                        'product_id' => $product_code->product_id,
                                        'description' => 'FBS склад',
                                        'context' => "{$current_stock} ➞ {$current_stock_minus_reserved}",
                                    ]);

                                    $updated_product_stock = $product->count - ($current_stock - $current_stock_minus_reserved);

                                    ProductChange::create([
                                        'source' => 'CRM',
                                        'product_id' => $product_code->product_id,
                                        'description' => 'Остаток',
                                        'context' => "{$product->count} ➞ {$updated_product_stock}",
                                    ]);

                                    $product->fill(['count' => $updated_product_stock])->save();
                                }

                                $stocks->ozon_fbs = $current_stock_minus_reserved;
                                $stocks->save();
                            }
                        }
                    }
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
                }
            }

            if ($source->name === 'Яндекс.Маркет') {
                try {
                    $helper = new YandexMarketHelper($source->token, $source->login);

                    DB::table('product_codes')->orderBy('id')
                        ->chunk(500, function ($ya_products) use ($helper) {
                            $skus = $ya_products
                                ->where('yandex_sku', '!=', null)
                                ->pluck('yandex_sku')
                                ->toArray();
                            $ya_products = $helper->getProductReports($skus);

                            if ($ya_products) {
                                foreach ($ya_products as $ya_product) {

                                    if (isset($ya_product->shopSku)) {
                                        $product = ProductCode::where('yandex_sku', $ya_product->shopSku)->first()?->product();

                                        if ($product && $product->mp_available) {
                                            $prices = ProductPrice::where('product_id', $product->id)->first();
                                            if ($prices && isset($ya_product->price)) {
                                                $prices->ya_market_price = $ya_product->price;
                                                $prices->save();
                                            }

                                            $stocks = ProductStock::where('product_id', $product->id)->first();
                                            if ($stocks) {
                                                $ya_fbs_reserved = 0;
                                                $ya_fbs_stock = 0;
                                                $stocks = $product->stocks();

                                                $current_fbs_stock = $stocks->yandex_market_fbs ?? 0;
                                                $current_fbs_reserved_stock = $stocks->yandex_market_fbs_reserved ?? 0;

                                                if (isset($ya_product->warehouses) && is_array($ya_product->warehouses)) {
                                                    foreach ($ya_product->warehouses as $warehouse) {
                                                        if (isset($warehouse->stocks) && is_array($warehouse->stocks)) {
                                                            foreach ($warehouse->stocks as $stock) {
                                                                if ($stock->type === 'AVAILABLE') {
                                                                    $ya_fbs_stock = $stock->count ?? 0;
                                                                }
                                                                if ($stock->type === 'FREEZE') {
                                                                    $ya_fbs_reserved = $stock->count ?? 0;
                                                                }
                                                            }
                                                        }
                                                    }
                                                }

                                                if ($current_fbs_stock != $ya_fbs_stock) {
                                                    ProductChange::create([
                                                        'source' => 'Yandex.Market',
                                                        'product_id' => $product->id,
                                                        'description' => 'FBS склад',
                                                        'context' => "{$current_fbs_stock} ➞ {$ya_fbs_stock}",
                                                    ]);

                                                    $updated_product_stock = $product->count - ($current_fbs_stock - $ya_fbs_stock);

                                                    ProductChange::create([
                                                        'source' => 'CRM',
                                                        'product_id' => $product->id,
                                                        'description' => 'Остаток',
                                                        'context' => "{$product->count} ➞ {$updated_product_stock}",
                                                    ]);

                                                    $product->fill(['count' => $updated_product_stock])->save();
                                                }

                                                if ($current_fbs_reserved_stock != $ya_fbs_reserved) {
                                                    ProductChange::create([
                                                        'source' => 'Yandex.Market',
                                                        'product_id' => $product->id,
                                                        'description' => 'FBS Резерв',
                                                        'context' => "{$current_fbs_reserved_stock} ➞ {$ya_fbs_reserved}",
                                                    ]);
                                                }

                                                $stocks->yandex_market_fbs = $ya_fbs_stock;
                                                $stocks->yandex_market_fbs_reserved = $ya_fbs_reserved;
                                                $stocks->save();
                                            }
                                        }
                                    }
                                }
                            }
                        });
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
                }
            }
        }
    }
}
