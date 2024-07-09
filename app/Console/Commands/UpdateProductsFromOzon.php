<?php

namespace App\Console\Commands;

use App\Helpers\OzonHelper;
use App\Models\CodeCompare;
use App\Models\OrderSource;
use App\Models\Product;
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
            $apiProducts = $helper->getProducts();
            foreach ($apiProducts as $apiProduct) {
                $old_price = $apiProduct->price;
                $price = strlen($apiProduct->marketing_price) ? $apiProduct->marketing_price : $apiProduct->old_price;

                $code = CodeCompare::where('ozon_barcode', $apiProduct->offer_id)->first();
                if ($code?->product_id) {
                    $code->fill([
                        'ozon_sku' => $apiProduct->sku,
                        'ozon_id' => $apiProduct->id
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
                        if ($current_stock != $apiProduct->stocks->present) {
                            $product = Product::find($code->product_id);

                            ProductChange::create([
                                'source' => 'Ozon',
                                'product_id' => $code->product_id,
                                'description' => 'FBS склад',
                                'context' => "{$current_stock} ➞ {$apiProduct->stocks->present}",
                            ]);

                            $updated_product_stock = $product->count - ($current_stock - $apiProduct->stocks->present);

                            ProductChange::create([
                                'source' => 'CRM',
                                'product_id' => $code->product_id,
                                'description' => 'Остаток',
                                'context' => "{$product->count} ➞ {$updated_product_stock}",
                            ]);

                            $product->fill(['count' => $updated_product_stock])->save();
                        }

                        $stocks->ozon_fbs = $apiProduct->stocks->present;
                        $stocks->save();
                    }
                }
            }
        }
    }
}
