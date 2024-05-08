<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductChange;
use App\Orchid\Layouts\Product\ProductChangeListLayout;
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
            'updates' => ProductChange::defaultSort('created_at', 'DESC')->paginate(20)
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
            ProductChangeListLayout::class,
        ];
    }
}
