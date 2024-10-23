<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductAvailability;
use App\Orchid\Filters\Product\Common\ProductArticleFilter;
use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
use App\Orchid\Filters\Product\Common\ProductCountFilter;
use App\Orchid\Layouts\ProductAvailability\ProductAvailabilitySelection;
use Illuminate\Http\Request;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Components\Cells\Boolean;
use Orchid\Screen\Fields\Switcher;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Alert;
use Orchid\Support\Facades\Layout;
use ReflectionException;

class ProductAvailabilityListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'product_availability' => ProductAvailability::filters([
                ProductArticleFilter::class,
                ProductBarcodeFilter::class,
                ProductCountFilter::class,
            ])
                ->defaultSort('updated_at', 'DESC')
                ->paginate(20)
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Доступность товаров';
    }


    /**
     * The screen's layout elements.
     *
     * @return Layout[]|string[]
     * @throws ReflectionException
     */
    public function layout(): iterable
    {
        return [
            ProductAvailabilitySelection::class,
            Layout::table('product_availability', [
                TD::make('main', 'Основные данные товара')
                    ->render(function ($product_availability) {
                        $data = "<span class='mb-0'>Артикул 1С - " . ($product_availability->product()->article ?? 'NULL');
                        $data .= "<span class='text-muted d-block'>Штрихкод - " . ($product_availability->product()->barcode ?? 'NULL') . "</span>";
                        $data .= "</span>";

                        return $data;
                    }),
                TD::make('wb', 'WB')->usingComponent(Boolean::class)->sort(),
                TD::make('ozon', 'OZON')->usingComponent(Boolean::class)->sort(),
                TD::make('yandex', 'YM')->usingComponent(Boolean::class)->sort(),
                TD::make('actions', 'Действия')
                    ->render(function ($product_availability) {
                        $list = [ModalToggle::make('Изменить доступность товара')
                            ->modal('updateProductAvailabilityModal')
                            ->method('updateProductAvailability')
                            ->modalTitle("Изменить доступность товара «{$product_availability->product()->article}»")
                            ->icon('pencil')
                            ->asyncParameters([
                                'id' => $product_availability->id
                            ]),
                        ];

                        if ($product_availability->isCompletelyTurnedOff()) {
                            $list[] = Button::make('Включить товар на всех МП')
                                ->icon('power')
                                ->method('changeProductAvailabilityForAllMps')
                                ->parameters([
                                    "id" => $product_availability->id
                                ]);
                        } else if ($product_availability->isCompletelyTurnedOn()) {
                            $list[] = Button::make('Выключить товар на всех МП')
                                ->icon('power')
                                ->method('changeProductAvailabilityForAllMps')
                                ->parameters([
                                    "id" => $product_availability->id
                                ]);
                        }

                        return DropDown::make()
                            ->icon('three-dots-vertical')
                            ->list($list);
                    })
                    ->width(150)
                    ->align(TD::ALIGN_RIGHT),
            ]),
            Layout::modal('updateProductAvailabilityModal', [
                Layout::rows([
                    Switcher::make('availability.wb')
                        ->sendTrueOrFalse()
                        ->title('Доступность товара на WB'),
                    Switcher::make('availability.ozon')
                        ->sendTrueOrFalse()
                        ->title('Доступность товара на OZON'),
                    Switcher::make('availability.yandex')
                        ->sendTrueOrFalse()
                        ->title('Доступность товара на YM'),
                ])
            ])
                ->applyButton('Изменить')
                ->async('asyncGetProductAvailability')
        ];
    }

    public function changeProductAvailabilityForAllMps(Request $request): void
    {
        $product_availability = ProductAvailability::find($request->id);

        if ($product_availability->isCompletelyTurnedOff()) {
            $product_availability->update(['wb' => 1, 'ozon' => 1, 'yandex' => 1]);
        } else if ($product_availability->isCompletelyTurnedOn()) {
            $product_availability->update(['wb' => 0, 'ozon' => 0, 'yandex' => 0]);
        }
    }

    public function asyncGetProductAvailability(Request $request): array
    {
        $product_availability = ProductAvailability::find($request->id);

        if (is_null($product_availability)) return [];

        return [
            'availability' => [
                'wb' => $product_availability->wb,
                'ozon' => $product_availability->ozon,
                'yandex' => $product_availability->yandex,
            ]
        ];
    }

    public function updateProductAvailability(Request $request): void
    {
        $product_availability = ProductAvailability::find($request->id);

        if ($product_availability) {
            $product_availability->update($request->availability);
            Alert::success('Доступность товара успешно изменена');
        } else {
            Alert::error('Не удалось изменить доступность товара');
        }
    }
}
