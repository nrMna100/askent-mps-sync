<?php

namespace App\Orchid\Screens\Brand;

use App\Models\Brand;
use Illuminate\Http\Request;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Color;
use Orchid\Support\Facades\Alert;
use Orchid\Support\Facades\Layout;

class BrandListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'brands' => Brand::filters()->paginate()
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Список брендов';
    }

    /**
     * The screen's action buttons.
     *
     * @return Action[]
     */
    public function commandBar(): iterable
    {
        return [
            ModalToggle::make('Добавить бренд')
                ->method('createOrUpdateBrand')
                ->modal('createOrUpdateBrandModal')
                ->icon('plus-square')
        ];
    }

    /**
     * The screen's layout elements.
     *
     * @return Layout[]|string[]
     */
    public function layout(): iterable
    {
        return [
            Layout::modal('createOrUpdateBrandModal', [
                Layout::rows([
                    Input::make('brand.name')
                        ->title('Название'),
                    Input::make('brand.color')
                        ->type('color')
                        ->title('Цвет')
                ])
            ])
                ->title('Добавление бренда')
                ->applyButton('Сохранить')
                ->async('asyncGetBrand'),
            Layout::table('brands', [
                TD::make('name', 'Название')
                    ->render(function ($brand) {
                        return '<span style="color:'.$brand->color.'" class="fw-bold">'.$brand->name.'</span>';
                    })
                    ->sort()
                    ->filter(Input::make('name'))
                    ->width(200),
                TD::make('color', 'Цвет')
                    ->render(function ($brand) {
                    return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="'.$brand->color.'" class="bi bi-square-fill" viewBox="0 0 16 16">
                          <path d="M0 2a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2z"/>
                        </svg>';
                }),
                TD::make('actions', 'Действия')
                    ->render(function ($brand) {
                        $actions[] = ModalToggle::make('Отредактировать')
                            ->modalTitle('Информация о бренде - ' . $brand->name)
                            ->modal('createOrUpdateBrandModal')
                            ->method('createOrUpdateBrand')
                            ->icon('pencil')
                            ->asyncParameters([
                                'id' => $brand->id
                            ]);
                        $actions[] = Button::make('Удалить')
                            ->method('brandDelete')
                            ->icon('trash')
                            ->parameters([
                                'id' => $brand->id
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

    public function asyncGetBrand(Request $request):array
    {
        $brand = Brand::find($request->id);

        if ($brand) {
            return [
                'brand' => [
                    'name' => $brand->name,
                    'color' => $brand->color,
                ]
            ];
        }

        return [];
    }

    public function createOrUpdateBrand(Request $request):void
    {
        if ($request->id) {
            $brand = Brand::find($request->id);
            $brand->update($request->brand);
            Alert::success('Бренд успешно обновлён');
        }
        else {
            Brand::create($request->brand);
            Alert::success('Бренд успешно добавлен');
        }
    }

    public function brandDelete(Request $request):void
    {
        if ($request->id) {
            Brand::find($request->id)->delete();
            Alert::success('Бренд успешно удалён');
        }
    }
}
