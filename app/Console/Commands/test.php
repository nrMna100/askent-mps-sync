<?php

namespace App\Console\Commands;

use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\CodeCompare;
use App\Models\OrderSource;
use App\Models\Product;
use Illuminate\Console\Command;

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
        $source = OrderSource::where('name', 'Ozon')->first();

        $helper = new OzonHelper($source->token, $source->login);
        $product = $helper->getProductsInfo([
            '1546131258'
        ]);

        $products = $helper->getProducts();
        foreach ($products as $product) {
            $codes = CodeCompare::where('ozon_barcode', $product->offer_id)->first();
            if ($codes) {
                $codes->fill([
                    'ozon_sku' => $product->sku
                ])->save();
            } else {
                $p = Product::where('sku', $product->barcode)->first();
                if ($p) {
                    CodeCompare::create([
                        'product_id' => $p->id,
                        'ozon_barcode' => $product->offer_id,
                        'ozon_sku' => $product->sku
                    ]);
                }
            }
        }
    }
}
