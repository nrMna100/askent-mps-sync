<?php

namespace App\Orchid\Layouts\Product;

use Illuminate\Support\Carbon;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Layouts\Table;
use Orchid\Screen\TD;

class ProductChangeListLayout extends Table
{
    /**
     * Data source.
     *
     * The name of the key to fetch it from the query.
     * The results of which will be elements of the table.
     *
     * @var string
     */
    protected $target = 'updates';

    protected $template = 'product.changes_table';

    /**
     * Get the table cells to be displayed.
     *
     * @return TD[]
     */
    protected function columns(): iterable
    {
        return [
            TD::make('source', 'Источник')
                ->render(function ($change) {
                    $source = match ($change->source) {
                        'Ozon' => 'OZON',
                        'WildBerries' => 'WB',
                        'Yandex.Market' => 'YM',
                        'CRM' => 'CRM',
                        'user' => $change->source_detailed,
                    };

                    return $source;
                })
                ->width(100)
                ->align(TD::ALIGN_CENTER)
                ->style('background-color: transparent; font-weight: 700'),
            TD::make('created_at', 'Время')
                ->width(150)
                ->render(function ($update) {
                    $date = Carbon::parse($update->created_at, 'Europe/Moscow');
                    return sprintf('<time class="mb-0 text-capitalize">%s<span class="text-muted d-block">%s</span></time>',
                        $date->translatedFormat('M j, Y'),
                        $date->translatedFormat('D, H:i:s.v'),
                    );
                }),
            TD::make('product_id', 'Продукт')
                ->render(function ($change) {
                    return $change->product()?->article;
                }),
            TD::make('description', 'Описание')
                ->width(200)
                ->alignRight(),
            TD::make('context', 'Изменения')
                ->render(function ($change) {
                    return $change->context;
                })
                ->width(300)
                ->alignRight(),
            TD::make('payload', 'Ответ API')
                ->render(function ($change) {
                    if ($change->payload) {
                        return ModalToggle::make()
                            ->modal('payloadModal')
                            ->icon('filetype-json')
                            ->modalTitle("Ответ API для товара «{$change->product()?->article}»")
                            ->asyncParameters([
                                'id' => $change->id
                            ]);
                    }

                    return null;
                })
                ->width(150)
                ->alignRight(),
        ];
    }
}
