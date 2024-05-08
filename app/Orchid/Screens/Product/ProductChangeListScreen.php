<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductChange;
use Illuminate\Support\Carbon;
use Orchid\Screen\Action;
use Orchid\Screen\Components\Cells\DateTimeSplit;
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
                TD::make('created_at', 'Время')->render(function ($update) {
                    $date = Carbon::parse($update->created_at, 'Europe/Moscow');
                    return sprintf('<time class="mb-0 text-capitalize">%s<span class="text-muted d-block">%s</span></time>',
                        $date->translatedFormat('M j, Y'),
                        $date->translatedFormat('D, h:i'),
                    );
                }),
                TD::make('product_id', 'Продукт'),
                TD::make('description', 'Описание'),
                TD::make('context', 'Изменения'),
            ])
        ];
    }
}
