<?php

namespace App\Orchid\Layouts\ProductStock;

use Illuminate\Http\Request;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\Switcher;
use Orchid\Screen\Layouts\Listener;
use Orchid\Screen\Repository;
use Orchid\Support\Facades\Layout;

class ProductSyncStocks extends Listener
{
    /**
     * List of field names for which values will be listened.
     *
     * @var string[]
     */
    protected $targets = [
        'product.count',
        'product.ozon_fbs',
        'product.wb_fbs',
        'product.yandex_market_fbs',
        'product.sync_stocks',
    ];

    /**
     * The screen's layout elements.
     *
     * @return \Orchid\Screen\Layout[]|string[]
     */
    protected function layouts(): iterable
    {
        return [
            Layout::rows([
                Input::make('product.count')
                    ->title('Кол-во')
                    ->required()
                    ->type('number')
                    ->min(0)
                    ->max(999999)
                    ->step(1),
                Input::make('product.ozon_fbs')
                    ->title('Ozon (FBS)')
                    ->required()
                    ->type('number')
                    ->min(0)
                    ->max(999999)
                    ->step(1),
                Input::make('product.wb_fbs')
                    ->title('Wildberries (FBS)')
                    ->required()
                    ->type('number')
                    ->min(0)
                    ->max(999999)
                    ->step(1),
                Input::make('product.yandex_market_fbs')
                    ->title('Yandex.Market (FBS)')
                    ->required()
                    ->type('number')
                    ->min(0)
                    ->max(999999)
                    ->step(1),
                Switcher::make('product.sync_stocks')
                    ->sendTrueOrFalse()
                    ->title('Вкл/выкл синхронизацию общего кол-ва'),
            ])
        ];
    }

    /**
     * Update state
     *
     * @param \Orchid\Screen\Repository $repository
     * @param \Illuminate\Http\Request  $request
     *
     * @return \Orchid\Screen\Repository
     */
    public function handle(Repository $repository, Request $request): Repository
    {
        $count = $request->input('product.count');
        $sync_stocks = $request->input('product.sync_stocks');

        if ($sync_stocks) {
            return $repository
                ->set('product.count', $count)
                ->set('product.ozon_fbs', $count)
                ->set('product.wb_fbs', $count)
                ->set('product.yandex_market_fbs', $count)
                ->set('product.sync_stocks', $sync_stocks);
        } else {
            return $repository
                ->set('product.count', $count)
                ->set('product.ozon_fbs', $request->input('product.ozon_fbs'))
                ->set('product.wb_fbs', $request->input('product.wb_fbs'))
                ->set('product.yandex_market_fbs', $request->input('product.yandex_market_fbs'))
                ->set('product.sync_stocks', $sync_stocks);
        }
    }
}
