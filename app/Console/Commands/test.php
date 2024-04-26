<?php

namespace App\Console\Commands;

use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\CodeCompare;
use App\Models\Order;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class test extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:test';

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
        $helper = new YandexMarketHelper($source->token, $source->login);

        /*
        $skus = Product::where('sku', '!=', null)->take(500)->pluck('sku')->toArray();
        $products = $helper->getProducts($skus);

        if ($products) {
            foreach ($products as $product) {
                $codes = CodeCompare::where('yandex_sku', $product->marketSku)->first();
                $codes->yandex_sku = $product->shopSku;
                $codes->save();
            }
        }
        */

        DB::table('products')->orderBy('id')->chunk(500, function ($products) use ($helper) {
            $skus = $products->where('sku', '!=', '0')->pluck('sku')->toArray();
            $ya_products = $helper->getProducts($skus);
            if ($ya_products) {
                foreach ($ya_products as $product) {
                    if (isset($product->shopSku)) {
                        $codes = CodeCompare::where('yandex_sku', $product->shopSku)->first();
                        if ($codes) {
                            if ($codes->product_id) {
                                $prices = ProductPrice::where('product_id', $codes->product_id)->first();
                                if ($prices) {
                                    $prices->ya_market_price = $product->price;
                                    $prices->save();
                                }
                                $stocks = ProductStock::where('product_id', $codes->product_id)->first();
                                if ($stocks) {
                                    $ya_fbo_stock = 0;
                                    $ya_fbs_stock = 0;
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
                                }
                            }
                        }
                    } else {
                        //dd($product);
                    }
                }
            }
        });
    }
}
