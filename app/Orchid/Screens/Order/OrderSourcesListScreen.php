<?php

namespace App\Orchid\Screens\Order;

use App\Models\OrderSource;
use Illuminate\Http\Request;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Components\Cells\Boolean;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\Select;
use Orchid\Screen\Fields\Switcher;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Alert;
use Orchid\Support\Facades\Layout;

class OrderSourcesListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'sources' => OrderSource::paginate()
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Список источников заказов';
    }

    /**
     * The screen's action buttons.
     *
     * @return Action[]
     */
    public function commandBar(): iterable
    {
        return [
            ModalToggle::make('Добавить источник')
                ->method('createOrUpdateSource')
                ->modal('createOrUpdateSourceModal')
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
            Layout::modal('createOrUpdateSourceModal', [
                Layout::rows([
                    Switcher::make('source.is_active')
                        ->sendTrueOrFalse()
                        ->title('Активность'),
                    Select::make('source.name')
                        ->options([
                            'Ozon'          => 'Ozon',
                            'WildBerries'   => 'WildBerries',
                            'Яндекс.Маркет' => 'Яндекс.Маркет'
                        ])
                        ->title('Название'),
                    Input::make('source.login')
                        ->title('Логин'),
                    Input::make('source.token')
                        ->title('Токен'),
                ])
            ])
                ->title('Добавление источника')
                ->applyButton('Сохранить')
                ->async('asyncGetSource'),
            Layout::table('sources', [
                TD::make('is_active', 'Активность')
                    ->usingComponent(Boolean::class)
                    ->width(120),
                TD::make('name', 'Название')
                    ->width(300),
                TD::make('login', 'Логин')
                    ->render(function ($source){
                        if ($source->login) {
                            return '*****';
                        }
                        return null;
                    })
                    ->width(300),
                TD::make('token', 'Токен')
                    ->render(function ($source){
                        if ($source->token) {
                            return '*****';
                        }
                        return null;
                    }),
                TD::make('actions', 'Действия')
                    ->render(function ($source) {
                        $actions[] = ModalToggle::make('Отредактировать')
                            ->modalTitle('Информация об источнике - ' . $source->name)
                            ->modal('createOrUpdateSourceModal')
                            ->method('createOrUpdateSource')
                            ->icon('pencil')
                            ->asyncParameters([
                                'id' => $source->id
                            ]);
                        $actions[] = Button::make('Удалить')
                            ->method('deleteSource')
                            ->icon('trash')
                            ->parameters([
                                'id' => $source->id
                            ]);
                        return DropDown::make()
                            ->icon('three-dots-vertical')
                            ->list($actions);
                    })
                    ->width(150)
                    ->align(TD::ALIGN_RIGHT)
            ])
        ];
    }

    public function asyncGetSource(Request $request):array
    {
        $source = OrderSource::find($request->id);

        if ($source) {
            return [
                'source' => [
                    'is_active' => $source->is_active,
                    'name' => $source->name,
                    'login' => $source->login,
                    'token' => $source->token,
                ]
            ];
        }

        return [];
    }

    public function createOrUpdateSource(Request $request):void
    {
        if ($request->id) {
            $source = OrderSource::find($request->id);
            $source->update($request->source);
            Alert::success('Источник заказов успешно обновлён');
        }
        else {
            OrderSource::create($request->source);
            Alert::success('Источник заказов успешно добавлен');
        }
    }

    public function deleteSource(Request $request):void
    {
        if ($request->id) {
            OrderSource::find($request->id)->delete();
            Alert::success('Источник заказов успешно удалён');
        }
    }
}
