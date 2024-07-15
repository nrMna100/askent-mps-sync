<?php

namespace App\Orchid\Screens\Product;

use App\Models\CodeCompare;
use App\Orchid\Filters\Product\OzonBarcodeFilter;
use App\Orchid\Filters\Product\OzonIdFilter;
use App\Orchid\Filters\Product\OzonSkuFilter;
use App\Orchid\Filters\Product\ProductCode\ProductBarcodeFilter;
use App\Orchid\Filters\Product\ProductCode\ProductSkuFilter;
use App\Orchid\Filters\Product\WbBarcodeFilter;
use App\Orchid\Filters\Product\WbIdFilter;
use App\Orchid\Filters\Product\WbSkuFilter;
use App\Orchid\Filters\Product\YandexBarcodeFilter;
use App\Orchid\Filters\Product\YandexSkuFilter;
use App\Orchid\Layouts\ProductCode\ProductCodeSelection;
use Illuminate\Http\Request;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Components\Cells\DateTimeSplit;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Alert;
use Orchid\Support\Facades\Layout;
use ReflectionException;

class CodeCompareListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'codes' => CodeCompare::filters([
                ProductBarcodeFilter::class,
                ProductSkuFilter::class,
                OzonSkuFilter::class,
                OzonBarcodeFilter::class,
                OzonIdFilter::class,
                WbBarcodeFilter::class,
                WbSkuFilter::class,
                WbIdFilter::class,
                YandexBarcodeFilter::class,
                YandexSkuFilter::class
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
        return 'Сопоставление артикулов';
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
     * @throws ReflectionException
     */
    public function layout(): iterable
    {
        return [
            Layout::modal('updateCodeModal', [
                Layout::rows([
                    Input::make('code.product_barcode')
                        ->title('Артикул'),
                    Input::make('code.ozon_barcode')
                        ->title('Ozon (артикул)'),
                    Input::make('code.ozon_sku')
                        ->title('Ozon (sku)'),
                    Input::make('code.wb_barcode')
                        ->title('WildBerries (артикул)'),
                    Input::make('code.wb_sku')
                        ->title('WildBerries (sku)'),
                    Input::make('code.wb_id')
                        ->title('WildBerries (id)'),
                    Input::make('code.yandex_barcode')
                        ->title('Yandex.market (артикул)'),
                    Input::make('code.yandex_sku')
                        ->title('Yandex.market (sku)'),
                ])
            ])
                ->title('Добавление бренда')
                ->applyButton('Сохранить')
                ->async('asyncGetCode'),
            ProductCodeSelection::class,
            Layout::table('codes', [
                TD::make('product_barcode', 'Код товара')
                    ->render(function ($code){
                        $product_codes = "<span class='mb-0 text-capitalize'>{$code->product_barcode}";
                        if ($code->product()->first()?->sku) $product_codes .= "<span class='text-muted d-block'>{$code->product()->first()?->sku}</span>";
                        $product_codes .= "</span>";

                        return $product_codes;
                    }),
                TD::make('ozon_barcode', 'Ozon')
                    ->render(function ($code){
                        $ozon = "<span class='mb-0 text-capitalize'>{$code->ozon_barcode}";
                        if ($code->ozon_sku) $ozon .= "<span class='text-muted d-block'>SKU - {$code->ozon_sku}</span>";
                        if ($code->ozon_id) $ozon .= "<span class='text-muted d-block'>ID - {$code->ozon_id}</span>";
                        $ozon .= "</span>";

                        return $ozon;
                    }),
                TD::make('wb_barcode', 'WildBerries')
                    ->render(function ($code){
                        $wb = "<span class='mb-0 text-capitalize'>{$code->wb_barcode}";
                        if ($code->wb_sku) $wb .= "<span class='text-muted d-block'>SKU - {$code->wb_sku}</span>";
                        if ($code->wb_id) $wb .= "<span class='text-muted d-block'>ID - {$code->wb_id}</span>";
                        $wb .= "</span>";

                        return $wb;
                    }),
                TD::make('yandex_barcode', 'Yandex.market')
                    ->render(function ($code){
                        $yandex = "<span class='mb-0 text-capitalize'>{$code->yandex_barcode}";
                        if ($code->yandex_sku) $yandex .= "<span class='text-muted d-block'>SKU - {$code->yandex_sku}</span>";
                        if ($code->yandex_id) $yandex .= "<span class='text-muted d-block'>ID - {$code->yandex_id}</span>";
                        $yandex .= "</span>";

                        return $yandex;
                    }),
                TD::make('updated_at', 'Дата обновления')
                    ->usingComponent(DateTimeSplit::class)
                    ->align(TD::ALIGN_RIGHT)
                    ->width(200),
                TD::make('actions', 'Действия')
                    ->render(function ($code) {
                        $actions[] = ModalToggle::make('Отредактировать')
                            ->modalTitle('Редактирование кодов')
                            ->modal('updateCodeModal')
                            ->method('updateCode')
                            ->icon('pencil')
                            ->asyncParameters([
                                'id' => $code->id
                            ]);
                        return DropDown::make()
                            ->icon('three-dots-vertical')
                            ->list($actions);
                    })
                    ->width(150)
                    ->align(TD::ALIGN_RIGHT),
            ])
        ];
    }

    public function asyncGetCode(Request $request):array
    {
        $code = CodeCompare::find($request->id);

        if ($code) {
            return [
                'code' => [
                    'product_barcode' => $code->product_barcode,
                    'ozon_barcode' => $code->ozon_barcode,
                    'ozon_sku' => $code->ozon_sku,
                    'wb_barcode' => $code->wb_barcode,
                    'wb_sku' => $code->wb_sku,
                    'wb_id' => $code->wb_id,
                    'yandex_barcode' => $code->yandex_barcode,
                    'yandex_sku' => $code->yandex_sku,
                ]
            ];
        }

        return [];
    }

    public function updateCode(Request $request):void
    {
        if ($request->id) {
            $code = CodeCompare::find($request->id);
            $code->update($request->code);
            Alert::success('Код успешно обновлён');
        }
    }
}
