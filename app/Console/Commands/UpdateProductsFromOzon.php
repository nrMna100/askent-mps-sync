<?php

namespace App\Console\Commands;

use App\Helpers\OzonHelper;
use App\Models\CodeCompare;
use App\Models\OrderSource;
use App\Models\ProductChange;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use Illuminate\Console\Command;

class UpdateProductsFromOzon extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:update-products-from-ozon';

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
        $source = OrderSource::where('name', 'Ozon')->first();
        if ($source) {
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
                        $current_stock = $stocks->ozon_fbs ?? 0;
                        if ($current_stock != $product->stocks->present) {
                            ProductChange::create([
                                'source' => 'Ozon',
                                'product_id' => $code->product_id,
                                'description' => 'FBS склад',
                                'context' => "{$current_stock} ➞ {$product->stocks->present}",
                            ]);

                            $updated_product_stock = $product->count - ($current_stock - $product->stocks->present);

                            ProductChange::create([
                                'source' => 'CRM',
                                'product_id' => $code->product_id,
                                'description' => 'Остаток',
                                'context' => "{$product->count} ➞ {$updated_product_stock}",
                            ]);

                            $product->fill(['count' => $updated_product_stock])->save();
                        }

                        $stocks->ozon_fbs = $product->stocks->present;
                        $stocks->save();
                    }
                }
            }
        }
    }
}
