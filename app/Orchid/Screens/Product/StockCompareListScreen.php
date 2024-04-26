<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductStock;
use App\Orchid\Filters\ProductStock\ProductBarcodeFilter;
use App\Orchid\Layouts\ProductStock\ProductStockSelection;
use Orchid\Screen\Action;
use Orchid\Screen\Components\Cells\DateTimeSplit;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Layout;
use ReflectionException;

class StockCompareListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'stocks' => ProductStock::filters([
                ProductBarcodeFilter::class
            ])->defaultSort('updated_at', 'DESC')->paginate()
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Сопоставление остатков';
    }

    /**
     * The screen's action buttons.
     *
     * @return Action[]
     */
    public function commandBar(): iterable
    {
        return [];
    }

    /**
     * The screen's layout elements.
     *
     * @return Layout[]|string[]
     * @throws ReflectionException
     */
    public function layout(): iterable
    {
        return [
            ProductStockSelection::class,
            Layout::table('stocks', [
                TD::make('product_id', 'Артикул')
                    ->render(function ($stock) {
                        $barcode = $stock->product()?->barcode;
                        if ($stock->product()?->sku) {
                            $barcode .= "<span class='d-block text-muted'>{$stock->product()->sku}</span>";
                        }
                        return $barcode;
                    }),
                TD::make('wb_fbo', 'WB (FBO)')
                    ->render(function ($stock) {
                        $product_stockes = null ?? 0;
                        if ($stock->wb_fbo) {
                            foreach ($stock->wb_fbo as $stock_data) {
                                foreach ($stock_data as $data) {
                                    $product_stockes = "<span class='mb-0'><span title='Остаток на складе'>{$data['quantity']}</span></span>";
                                    if ($data['inWayToClient']) {
                                        $product_stockes .= "<span class='d-block text-muted'>";
                                        $product_stockes .= $data['warehouseName'];
                                        $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                                <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                              </svg> ";
                                        $product_stockes .= "</span><span class='d-block text-muted'>";
                                        $product_stockes .= "[{$data['inWayToClient']}]";
                                        $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                                <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                              </svg> ";
                                        $product_stockes .= " Клиент";
                                        $product_stockes .= "</span>";
                                    }
                                    if ($data['inWayFromClient']) {
                                        $product_stockes .= "<span class='d-block text-muted'>";
                                        $product_stockes .= " Клиент";
                                        $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                                <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                              </svg> ";
                                        $product_stockes .= "</span><span class='d-block text-muted'>";
                                        $product_stockes .= "[{$data['inWayFromClient']}]";
                                        $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                                <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                              </svg> ";
                                        $product_stockes .= $data['warehouseName'];
                                        $product_stockes .= "</span>";
                                    }
                                }
                            }
                        }
                        return $product_stockes;
                    })
                    ->align(TD::ALIGN_RIGHT)
                    ->sort()
                    ->width(150),
                TD::make('wb_fbs', 'WB (FBS)')
                    ->render(function ($stock) {
                        return $stock->wb_fbs ?? 0;
                    })
                    ->align(TD::ALIGN_RIGHT)
                    ->sort()
                    ->width(150),
                TD::make('ozon_fbs', 'Ozon (FBS)')
                    ->align(TD::ALIGN_RIGHT)
                    ->sort()
                    ->width(150),
                TD::make('yandex_market_fbo', 'Yandex (FBO)')
                    ->align(TD::ALIGN_RIGHT)
                    ->sort()
                    ->width(150),
                TD::make('yandex_market_fbs', 'Yandex (FBS)')
                    ->align(TD::ALIGN_RIGHT)
                    ->sort()
                    ->width(150),
                TD::make('updated_at', 'Дата обновления')
                    ->usingComponent(DateTimeSplit::class)
                    ->align(TD::ALIGN_RIGHT)
                    ->width(200)
            ])
        ];
    }
}
