<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductStocksPending;
use App\Orchid\Fields\LinkWithHTML;
use App\Orchid\Filters\Product\Common\ProductArticleFilter;
use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
use App\Orchid\Layouts\ProductStocksPending\ProductStocksPendingSelection;
use Orchid\Screen\Components\Cells\Boolean;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Layout;

class ProductStocksPendingScreen extends Screen
{
    public function query(): iterable
    {
        return [
            'products_stocks_pending' => ProductStocksPending::filters([
                ProductArticleFilter::class,
                ProductBarcodeFilter::class,
            ])
                ->defaultSort('updated_at', 'DESC')
                ->paginate(20)
        ];
    }

    public function name(): ?string
    {
        return 'Список товаров с не обновленными остатками';
    }

    public function commandBar(): iterable
    {
        return [];
    }

    public function layout(): iterable
    {
        return [
            ProductStocksPendingSelection::class,
            Layout::table('products_stocks_pending', [
                TD::make('product_id', 'Артикул')
                    ->render(function ($product_stocks_pending) {
                        $product = $product_stocks_pending->product();
                        $product_codes = "<span class='mb-0 text-capitalize fw-bold'>{$product->article}";
                        if ($product->barcode) $product_codes .= "<span class='text-muted d-block'>{$product->barcode}</span>";
                        $product_codes .= "</span>";

                        return LinkWithHTML::make($product_codes)
                            ->route('platform.products.info', ['product_id' => $product->id])->style("user-select: auto");
                    }),

                TD::make('wb_mp_stock', 'Остаток WB')
                    ->render(function ($product_stocks_pending) {
                        return "<span class='text-muted d-block fw-bold'>MP: {$product_stocks_pending->product_stocks()->wb_fbs}</span>
                                <span class='text-muted d-block fw-bold'>CRM: {$product_stocks_pending->wb_mp_stock}</span>";
                    }),
                TD::make('wb_is_updated', 'Остаток WB обновлен')
                    ->usingComponent(Boolean::class),

                TD::make('ozon_mp_stock', 'Остаток OZON')
                    ->render(function ($product_stocks_pending) {
                        return "<span class='text-muted d-block fw-bold'>MP: {$product_stocks_pending->product_stocks()->ozon_fbs}</span>
                                <span class='text-muted d-block fw-bold'>CRM: {$product_stocks_pending->ozon_mp_stock}</span>";
                    }),
                TD::make('ozon_is_updated', 'Остаток OZON обновлен')
                    ->usingComponent(Boolean::class),

                TD::make('yandex_market_mp_stock', 'Остаток YANDEX')
                    ->render(function ($product_stocks_pending) {
                        return "<span class='text-muted d-block fw-bold'>MP: {$product_stocks_pending->product_stocks()->yandex_market_fbs}</span>
                                <span class='text-muted d-block fw-bold'>CRM: {$product_stocks_pending->yandex_market_mp_stock}</span>";
                    }),
                TD::make('yandex_market_is_updated', 'Остаток YANDEX обновлен')
                    ->usingComponent(Boolean::class),
            ])
        ];
    }
}
