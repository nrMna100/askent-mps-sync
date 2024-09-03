<?php

namespace App\Orchid\Layouts\ProductPrice;

use Illuminate\Http\Request;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Layouts\Listener;
use Orchid\Screen\Repository;
use Orchid\Support\Facades\Layout;

class ProductSetPrices extends Listener
{
    /**
     * List of field names for which values will be listened.
     *
     * @var string[]
     */
    protected $targets = [
        'product.wb_old_price',
        'product.wb_discount',
        'product.wb_price',
        'product.ozon_old_price',
        'product.ozon_discount',
        'product.ozon_price',
        'product.ya_market_old_price',
        'product.ya_market_discount',
        'product.ya_market_price'
    ];
    private string $id;

    /**
     * Update state
     *
     * @param \Orchid\Screen\Repository $repository
     * @param \Illuminate\Http\Request $request
     *
     * @return \Orchid\Screen\Repository
     */
    public function handle(Repository $repository, Request $request): Repository
    {
        return $repository
            ->set('product.wb_old_price', $request->input('product.wb_old_price'))
            ->set('product.wb_discount', $request->input('product.wb_discount'))
            ->set('product.wb_price', $this->calcPercentage($request->input('product.wb_old_price'), $request->input('product.wb_discount')))
            ->set('product.ozon_old_price', $request->input('product.ozon_old_price'))
            ->set('product.ozon_discount', $request->input('product.ozon_discount'))
            ->set('product.ozon_price', $this->calcPercentage($request->input('product.ozon_old_price'), $request->input('product.ozon_discount')))
            ->set('product.ya_market_old_price', $request->input('product.ya_market_old_price'))
            ->set('product.ya_market_discount', $request->input('product.ya_market_discount'))
            ->set('product.ya_market_price', $this->calcPercentage($request->input('product.ya_market_old_price'), $request->input('product.ya_market_discount')));
    }

    public function calcPercentage(?int $old_price = null, ?int $discount = null): ?int
    {
        if ($old_price === null) {
            return null;
        }

        if ($discount === null) {
            return $old_price;
        }

        return $old_price - (($old_price * $discount) / 100);
    }

    /**
     * The screen's layout elements.
     *
     * @return \Orchid\Screen\Layout[]|string[]
     */
    protected function layouts(): iterable
    {
        /* Can't get input value like this $request->product['ozon_price'] if input is disabled */
        return [
            Layout::rows([
                Input::make('product.wb_old_price')
                    ->title('Wildberries')
                    ->type('number')
                    ->min(0)
                    ->max(999999)
                    ->step(1)
                    ->help('Старая цена ₽'),
                Input::make('product.wb_discount')
                    ->type('number')
                    ->min(0)
                    ->max(100)
                    ->step(1)
                    ->help('Скидка %'),
                Input::make('product.wb_price')
                    ->type('number')
                    ->help('Цена ₽')
                    ->disabled(),
                Input::make('product.wb_price')
                    ->type('hidden'),
                Input::make('product.ozon_old_price')
                    ->title('Ozon')
                    ->type('number')
                    ->min(0)
                    ->max(999999)
                    ->step(1)
                    ->help('Старая цена ₽'),
                Input::make('product.ozon_discount')
                    ->type('number')
                    ->min(0)
                    ->max(100)
                    ->step(1)
                    ->help('Скидка %'),
                Input::make('product.ozon_price')
                    ->type('number')
                    ->help('Цена ₽')
                    ->disabled(),
                Input::make('product.ozon_price')
                    ->type('hidden'),
                Input::make('product.ya_market_old_price')
                    ->title('Yandex.market')
                    ->type('number')
                    ->min(0)
                    ->max(999999)
                    ->step(1)
                    ->help('Старая цена ₽'),
                Input::make('product.ya_market_discount')
                    ->type('number')
                    ->min(0)
                    ->max(100)
                    ->step(1)
                    ->help('Скидка %'),
                Input::make('product.ya_market_price')
                    ->type('number')
                    ->help('Цена ₽')
                    ->disabled(),
                Input::make('product.ya_market_price')
                    ->type('hidden'),
            ])
        ];
    }
}
