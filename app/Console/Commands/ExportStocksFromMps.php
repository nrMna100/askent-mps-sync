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
use App\Models\ProductStock;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ExportStocksFromMps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:export-stocks-from-mps';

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
        $productStocks = ProductStock::all();
        if ($productStocks->isEmpty()) return;

        $tg = new TelegramHelper();

        $wb   = OrderSource::where('name', 'WildBerries')->first();
        $ozon = OrderSource::where('name', 'Ozon')->first();
        $ym   = OrderSource::where('name', 'Яндекс.Маркет')->first();

        $wb_helper   = new WildberriesHelper($wb->token);
        $ozon_helper = new OzonHelper($ozon->token, $ozon->login);
        $ym_helper   = new YandexMarketHelper($ym->token, $ym->login);

        foreach ($productStocks as $productStock) {
            if (is_null($productStock->product()->count)) continue;

            $product = Product::where('id', $productStock->product_id)->first();

            try {
                if ($productStock->product()->count !== $productStock->wb_fbs) {
                    if ($wb && $wb_helper->setCount($product->sku, $productStock->product()->count)) {
                        ProductChange::create([
                            'source' => 'CRM',
                            'product_id' => $product->id,
                            'description' => 'FBS склад (WB)',
                            'context' => "{$productStock->wb_fbs} ➞ {$productStock->product()->count}",
                        ]);

                        $productStock->fill(['wb_fbs' => $productStock->product()->count])->save();
                    }
                }
            } catch (\Throwable $e) {
                Log::error(CommonHelper::write_error($e));
                $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
            }

            try {
                if ($productStock->product()->count !== $productStock->ozon_fbs) {
                    if ($ozon_helper && $ozon_helper->setCount($product->code()->ozon_barcode, (int)$product->code()->ozon_id, $productStock->product()->count)) {
                        ProductChange::create([
                            'source' => 'CRM',
                            'product_id' => $product->id,
                            'description' => 'FBS склад (OZON)',
                            'context' => "{$productStock->ozon_fbs} ➞ {$productStock->product()->count}",
                        ]);

                        $productStock->fill(['ozon_fbs' => $productStock->product()->count])->save();
                    }
                }
            }  catch (\Throwable $e) {
                Log::error(CommonHelper::write_error($e));
                $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
            }

            try {
                if ($productStock->product()->count !== $productStock->yandex_market_fbs) {
                    if ($ym_helper && $ym_helper->setCount($product->code()->yandex_sku, $productStock->product()->count)) {
                        ProductChange::create([
                            'source' => 'CRM',
                            'product_id' => $product->id,
                            'description' => 'FBS склад (YM)',
                            'context' => "{$productStock->yandex_market_fbs} ➞ {$productStock->product()->count}",
                        ]);

                        $productStock->fill(['yandex_market_fbs' => $productStock->product()->count])->save();
                    }
                }
            } catch (\Throwable $e) {
                Log::error(CommonHelper::write_error($e));
                $tg->sendMessage(CommonHelper::write_error($e), config('services.telegram.groups.errors.id'));
            }
        }
    }
}
