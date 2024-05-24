<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductPrice;
use App\Orchid\Filters\Product\ProductCode\ProductSkuFilter;
use App\Orchid\Filters\Product\ProductPrice\ProductBarcodeFilter;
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
                ProductBarcodeFilter::class,
                ProductSkuFilter::class,
            ])->paginate()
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
                        $product = "<span class='mb-0 text-capitalize'>{$price->product()?->barcode}";
                        if ($price->product()?->sku) $product .= "<span class='text-muted d-block'>{$price->product()?->sku}</span>";
                        $product .= "</span>";

                        return $product;
                    }),
                TD::make('wb', 'WildBerries')
                    ->render(function ($price) {
                        $wb_price = '';
                        if ($price->wb_old_price) $wb_price = "<span class='d-block text-muted text-decoration-line-through'>{$this->priceFormat($price->wb_old_price)} ₽</span>";
                        $wb_price .= "<span class='mb-0 text-capitalize'>{$this->priceFormat($price->wb_price)} ₽";
                        if ($price->wb_discount) $wb_price .= " (-{$price->wb_discount}%)";
                        $wb_price .= "</span>";

                        return $wb_price;
                    }),
                TD::make('ozon', 'Ozon')
                    ->render(function ($price) {
                        $ozon_price = '';
                        if ($price->ozon_old_price) $ozon_price = "<span class='d-block text-muted text-decoration-line-through'>{$this->priceFormat($price->ozon_old_price)} ₽</span>";
                        $ozon_price .= "<span class='mb-0 text-capitalize'>{$this->priceFormat($price->ozon_price)} ₽";
                        if ($price->ozon_discount) $ozon_price .= " (-{$price->ozon_discount}%)";
                        $ozon_price .= "</span>";

                        return $ozon_price;
                    }),
                TD::make('ya_market', 'Yandex.Market')
                    ->render(function ($price) {
                        $ya_market_price = '';
                        if ($price->ya_market_old_price) $ya_market_price = "<span class='d-block text-muted text-decoration-line-through'>{$this->priceFormat($price->ya_market_old_price)} ₽</span>";
                        $ya_market_price .= "<span class='mb-0 text-capitalize'>{$this->priceFormat($price->ya_market_price)} ₽";
                        if ($price->ya_market_discount) $ya_market_price .= " (-{$price->ya_market_discount}%)";
                        $ya_market_price .= "</span>";

                        return $ya_market_price;
                    })
            ])
        ];
    }

    private function priceFormat(string|int|null $price):?string
    {
        if ($price) return number_format($price, 0, '', ' ');
        return null;
    }
}
