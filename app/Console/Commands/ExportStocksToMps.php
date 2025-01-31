<?php

namespace App\Console\Commands;

use App\Helpers\CommonHelper;
use App\Helpers\OzonHelper;
use App\Helpers\TelegramHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductChangeGroupTemp;
use App\Models\ProductStock;
use App\Models\ProductStockTransaction;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExportStocksToMps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:export-stocks-to-mps';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Экспорт остатков товаров на МП';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $productStocks = collect([ProductStock::where("product_id", 4)->first()]);
//        $productStocks = ProductStock::all();
        if ($productStocks->isEmpty()) return;

        $tg = new TelegramHelper();

        foreach ($productStocks as $productStock) {
            if (is_null($productStock->product()->count)) continue;

            $product = Product::find($productStock->product_id);

            if (is_null($product) || $product->availability()->isCompletelyTurnedOff()) continue;

            $product_stock_transaction = ProductStockTransaction::where('product_id', $product->id)->first();
            if (is_null($product_stock_transaction) || $product_stock_transaction?->stocks_are_updated) continue;

            foreach (OrderSource::all() as $source) {
                if ($source->name === 'WildBerries') {
                    try {
                        $helper = new WildberriesHelper($source->token);
                        $helper->exportStocksToMps($product, $productStock, $product_stock_transaction);
                    } catch (\Throwable $e) {
                        Log::error(CommonHelper::write_error($e));
                        $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
                    }
                }

                if ($source->name === 'Ozon') {
                    try {
                        $helper = new OzonHelper($source->token, $source->login);
                        $helper->exportStocksToMps($product, $productStock, $product_stock_transaction);
                    } catch (\Throwable $e) {
                        Log::error(CommonHelper::write_error($e));
                        $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
                    }
                }

                if ($source->name === 'Яндекс.Маркет') {
                    try {
                        $helper = new YandexMarketHelper($source->token, $source->login);
                        $helper->exportStocksToMps($product, $productStock, $product_stock_transaction);
                    } catch (\Throwable $e) {
                        Log::error(CommonHelper::write_error($e));
                        $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
                    }
                }
            }

            $product_stock_transaction->update(['mp_initiated_transaction' => null]);

            ProductChangeGroupTemp::where("change_group_id", CommonHelper::get_change_group_id_for_fbs($product->id, false))?->delete();
        }
    }
}
