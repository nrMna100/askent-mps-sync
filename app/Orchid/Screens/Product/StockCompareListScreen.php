<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductStock;
use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
use App\Orchid\Filters\Product\Common\ProductArticleFilter;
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
                ProductArticleFilter::class,
                ProductBarcodeFilter::class,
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
                        $article = $stock->product()?->article;
                        if ($stock->product()?->barcode) {
                            $article .= "<span class='d-block text-muted'>{$stock->product()->barcode}</span>";
                        }
                        return $article;
                    }),
                TD::make('wb_fbo', 'FBO (WB)')
                    ->render(function ($stock) {
                        $product_stockes = null ?? 0;
                        if ($stock->wb_fbo) {
                            $product_stockes = "<span class='mb-0'><span title='Остаток на складе'>{$stock->wb_fbo['quantity']}</span></span>";
                            if ($stock->wb_fbo['inWayToClient']) {
                                $product_stockes .= "<span class='d-block text-muted'>";
                                $product_stockes .= $stock->wb_fbo['warehouseName'];
                                $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                        <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                      </svg> ";
                                $product_stockes .= "</span><span class='d-block text-muted'>";
                                $product_stockes .= "[{$stock->wb_fbo['inWayToClient']}]";
                                $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                        <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                      </svg> ";
                                $product_stockes .= " Клиент";
                                $product_stockes .= "</span>";
                            }
                            if ($stock->wb_fbo['inWayFromClient']) {
                                $product_stockes .= "<span class='d-block text-muted'>";
                                $product_stockes .= " Клиент";
                                $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                        <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                      </svg> ";
                                $product_stockes .= "</span><span class='d-block text-muted'>";
                                $product_stockes .= "[{$stock->wb_fbo['inWayFromClient']}]";
                                $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                        <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                      </svg> ";
                                $product_stockes .= $stock->wb_fbo['warehouseName'];
                                $product_stockes .= "</span>";
                            }
                        }
                        return $product_stockes;
                    })
                    ->align(TD::ALIGN_RIGHT)
                    ->sort()
                    ->width(150),
                TD::make('wb_fbs', 'FBS (WB)')
                    ->render(function ($stock) {
                        return $stock->wb_fbs ?? 0;
                    })
                    ->align(TD::ALIGN_RIGHT)
                    ->sort()
                    ->width(150),
                TD::make('ozon_fbo', 'FBO (Ozon)')
                    ->render(function ($stock) {
                        return $stock->ozon_fbo ?? 0;
                    })
                    ->align(TD::ALIGN_RIGHT)
                    ->sort()
                    ->width(150),
                TD::make('ozon_fbs_reserved', 'Резерв (Ozon)')
                    ->render(function ($stock) {
                        return $stock->ozon_fbs_reserved ?? 0;
                    })
                    ->align(TD::ALIGN_RIGHT)
                    ->sort()
                    ->width(150),
                TD::make('ozon_fbs', 'FBS (Ozon)')
                    ->render(function ($stock) {
                        return $stock->ozon_fbs ?? 0;
                    })
                    ->align(TD::ALIGN_RIGHT)
                    ->sort()
                    ->width(150),
                TD::make('yandex_market_fbs_reserved', 'Резерв (ЯМ)')
                    ->render(function ($stock) {
                        return $stock->yandex_market_fbs_reserved ?? 0;
                    })
                    ->align(TD::ALIGN_RIGHT)
                    ->sort()
                    ->width(150),
                TD::make('yandex_market_fbs', 'FBS (ЯМ)')
                    ->render(function ($stock) {
                        return $stock->yandex_market_fbs ?? 0;
                    })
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
