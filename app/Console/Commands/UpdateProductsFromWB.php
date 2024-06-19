<?php

namespace App\Console\Commands;

use App\Helpers\WildberriesHelper;
use App\Models\CodeCompare;
use App\Models\OrderSource;
use App\Models\ProductPrice;
use Illuminate\Console\Command;

class UpdateProductsFromWB extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update-products-from-wb';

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
        }
    }
}
