<?php

namespace App\Console\Commands;

use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\CodeCompare;
use App\Models\Order;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductChange;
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
        foreach (OrderSource::all() as $source) {
            if ($source->name === 'WildBerries') {
                $helper = new WildberriesHelper($source->token);
                $helper->syncFboStocks();
                $helper->syncFbsStocks();
            }
        }

        /*
        $source = OrderSource::where('name', 'Яндекс.Маркет')->first();
        $helper = new YandexMarketHelper($source->token, $source->login);

        DB::table('products')
            ->orderBy('id')
            ->chunk(200, function ($products) use ($helper) {
                $skus = $products->where('sku', '!=', '0')->pluck('sku')->toArray();
                $ya_products = $helper->getProductList($skus);
                if ($ya_products) {
                    foreach ($ya_products as $product) {
                        if (isset($product->offer->offerId)) {
                            $p = Product::where('sku', $product->offer->offerId)->first();
                            if ($p) {
                                $codes = CodeCompare::where('product_id', $p->id)->firstOrNew();
                                $codes->fill([
                                    'product_id'        => $p->id,
                                    'product_barcode'   => $p->barcode,
                                    'yandex_barcode'    => $product->offer?->vendorCode ?? null,
                                    'yandex_sku'        => $product->mapping?->marketSku ?? null,
                                    'yandex_id'         => $product->mapping?->marketModelId ?? null
                                ])->save();
                            }
                        }
                    }
                }
            });
        */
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
    }
}
