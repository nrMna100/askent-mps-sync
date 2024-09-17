<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductChange;
use App\Orchid\Layouts\Product\ProductChangeListLayout;
use Orchid\Screen\Action;
use Orchid\Screen\Fields\Code;
use Orchid\Screen\Layouts\Modal;
use Orchid\Screen\Screen;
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
            'updates' => ProductChange::defaultSort('created_at', 'DESC')->paginate(40)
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
            Layout::modal('payloadModal', [
                Layout::rows([
                    Code::make('payload')
                ])
            ])
                ->async('asyncGetPayload')
                ->size(Modal::SIZE_LG)
                ->withoutApplyButton(),
            ProductChangeListLayout::class,
        ];
    }

    public function asyncGetPayload(string $id): array
    {
        $change = ProductChange::find($id);

        return [
            'payload' => json_encode(json_decode($change->payload), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        ];
    }
}

