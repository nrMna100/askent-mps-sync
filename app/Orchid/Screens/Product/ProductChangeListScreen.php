<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductChange;
use Orchid\Screen\Action;
use Orchid\Screen\Components\Cells\DateTime;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Layout;

class ProductChangeListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'updates' => ProductChange::paginate(20)
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'История изменений';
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
            Layout::table('updates', [
                TD::make('source', 'Источник'),
                TD::make('created_at', 'Время')
                    ->usingComponent(DateTime::class),
                TD::make('product_id', 'Продукт'),
                TD::make('description', 'Описание'),
                TD::make('context', 'Изменения'),
            ])
        ];
    }
}
