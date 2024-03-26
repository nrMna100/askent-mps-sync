<?php

namespace App\Orchid\Screens\Product;

use App\Models\Brand;
use App\Models\CodeCompare;
use Illuminate\Http\Request;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Alert;
use Orchid\Support\Facades\Layout;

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
            'codes' => CodeCompare::paginate(20)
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
     */
    public function layout(): iterable
    {
        return [
            Layout::modal('updateCodeModal', [
                Layout::rows([
                    Input::make('code.product_code')
                        ->title('Код товара'),
                    Input::make('code.ozon')
                        ->title('Код для Ozon'),
                    Input::make('code.wb')
                        ->title('Код для WildBerries'),
                    Input::make('code.yandex')
                        ->title('Код для Yandex.market'),
                ])
            ])
                ->title('Добавление бренда')
                ->applyButton('Сохранить')
                ->async('asyncGetCode'),
            Layout::table('codes', [
                TD::make('product_code', 'Код товара'),
                TD::make('ozon', 'Код для Ozon'),
                TD::make('wb', 'Код для WildBerries'),
                TD::make('yandex', 'Код для Yandex.market'),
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
                    ->width('150px')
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
                    'product_code' => $code->product_code,
                    'ozon' => $code->ozon,
                    'wb' => $code->wb,
                    'yandex' => $code->yandex,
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
