<?php

namespace App\Orchid\Screens\Product;

use App\Helpers\CommonHelper;
use App\Models\ProductPrice;
use App\Orchid\Filters\Product\Common\ProductArticleFilter;
use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
use App\Orchid\Layouts\ProductPrice\ProductPriceSelection;
use Orchid\Screen\Action;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Layout;

class PriceCompareListScreen extends Screen
{

    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'prices' => ProductPrice::filters([
                ProductArticleFilter::class,
                ProductBarcodeFilter::class,
            ])->paginate(),
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Сопоставление цен';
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
     */
    public function layout(): iterable
    {
        return [
            ProductPriceSelection::class,
            Layout::table('prices', [
                TD::make('product', 'Товар')
                    ->render(function ($price) {
                        $product = "<span class='mb-0 text-capitalize'>{$price->product()?->article}";
                        if ($price->product()?->barcode) $product .= "<span class='text-muted d-block'>{$price->product()?->barcode}</span>";
                        $product .= "</span>";

                        return $product;
                    }),
                TD::make('wb', 'WildBerries')
                    ->render(fn ($price) => CommonHelper::formatPrice($price->wb_price, $price->wb_discount, $price->wb_old_price)),
                TD::make('ozon', 'Ozon')
                    ->render(fn ($price) => CommonHelper::formatPrice($price->ozon_price, $price->ozon_discount, $price->ozon_old_price)),
                TD::make('ya_market', 'Yandex.Market')
                    ->render(fn ($price) => CommonHelper::formatPrice($price->ya_market_price, $price->ya_market_discount, $price->ya_market_old_price))
            ])
        ];
    }
}
