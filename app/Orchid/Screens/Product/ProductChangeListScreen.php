<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductChange;
use App\Models\ProductChangeGroup;
use App\Orchid\Layouts\Product\ProductChangeListLayout;
use App\Orchid\Layouts\Product\ProductChangeListLayoutUngrouped;
use Carbon\Carbon;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Fields\Code;
use Orchid\Screen\Layouts\Modal;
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
            'groups' => ProductChangeGroup::defaultSort('updated_at', 'DESC')->paginate(20),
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
            Layout::modal('changesDetailsModal', [
                ProductChangeListLayout::class,
            ])
                ->async('asyncGetChangesDetails')
                ->size(Modal::SIZE_LG)
                ->withoutApplyButton(),
            Layout::modal('payloadModal', [
                Layout::rows([
                    Code::make('payload')
                ])
            ])
                ->async('asyncGetPayload')
                ->size(Modal::SIZE_LG)
                ->withoutApplyButton(),
            Layout::accordion([
                'Сгруппированная история изменений' => Layout::table('groups', [
                    TD::make('updated_at', 'Дата обновления')
                        ->width(160)
                        ->render(function ($update) {
                            $date = Carbon::parse($update->updated_at, 'Europe/Moscow');
                            return sprintf('<time class="mb-0 text-capitalize">%s<span class="text-muted d-block">%s</span></time>',
                                $date->translatedFormat('M j, Y'),
                                $date->translatedFormat('D, H:i:s'),
                            );
                        }),
                    TD::make('created_at', 'Дата создания')
                        ->width(150)
                        ->render(function ($update) {
                            $date = Carbon::parse($update->created_at, 'Europe/Moscow');
                            return sprintf('<time class="mb-0 text-capitalize">%s<span class="text-muted d-block">%s</span></time>',
                                $date->translatedFormat('M j, Y'),
                                $date->translatedFormat('D, H:i:s'),
                            );
                        }),
                    TD::make('product_id', 'Продукт')
                        ->render(function ($group) {
                            return $group->product()?->article;
                        }),
                    TD::make('description', 'Описание')
                        ->width(200),
                    TD::make('details', 'Подробности')
                        ->render(function ($group) {
                            return ModalToggle::make()
                                ->modal('changesDetailsModal')
                                ->icon('eye')
                                ->modalTitle("Подробности товара «{$group->product()?->article}»")
                                ->asyncParameters([
                                    'id' => $group->id
                                ]);
                        })
                        ->width(150)
                        ->alignRight(),

                ]),
                'Несгруппированная история изменений' => ProductChangeListLayoutUngrouped::class,
            ])
        ];
    }

    public function asyncGetPayload(string $id): array
    {
        $change = ProductChange::find($id);

        return [
            'payload' => json_encode(json_decode($change->payload), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)
        ];
    }

    public function asyncGetChangesDetails(string $id): array
    {
        return [
            'changes' => ProductChange::defaultSort('updated_at', 'DESC')->where('change_group_id', $id)->get()
        ];
    }
}

