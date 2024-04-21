<?php

namespace App\Console\Commands;

use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Models\CodeCompare;
use App\Models\OrderSource;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use Illuminate\Console\Command;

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
                    $old_price = $product->sizes[0]->price;
                    $price = $product->sizes[0]->discountedPrice;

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
                    //dd($product);
                    $old_price = $product->price;
                    $price = strlen($product->marketing_price) ? $product->marketing_price : $product->old_price;

                    $code = CodeCompare::where('ozon_barcode', $product->offer_id)->first();
                    if ($code?->product_id) {
                        $code->fill([
                            'ozon_sku' => $product->sku
                        ])->save();
                        $prices = ProductPrice::where('product_id', $code->product_id)->firstOrNew();
                        $prices
                            ->fill([
                                'product_id' => $code->product_id,
                                'ozon_price' => $price,
                                'ozon_discount' => round(($old_price - $price) * 100 / $old_price),
                                'ozon_old_price' => $old_price
                            ])
                            ->save();
                        $stocks = ProductStock::where('product_id', $code->product_id)->first();
                        if ($stocks) {
                            $stocks->ozon_fbs = $product->stocks->present;
                            $stocks->save();
                        }
                    }
                }
            }
        }
    }
}
