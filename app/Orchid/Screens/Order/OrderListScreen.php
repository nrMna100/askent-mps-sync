<?php

namespace App\Orchid\Screens\Order;

use App\Models\CodeCompare;
use App\Models\Order;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Components\Cells\Currency;
use Orchid\Screen\Fields\Code;
use Orchid\Screen\Layouts\Modal;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Layout;
use ReflectionException;

class OrderListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'orders' => Order::defaultSort('external_created_at', 'DESC')->paginate(20)
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Список заказов';
    }

    /**
     * The screen's action buttons.
     *
     * @return Action[]
     */
    public function commandBar(): iterable
    {
        return [
            Link::make('Источники заказов')
                ->route('platform.orders.sources')
                ->icon('cloud-check')
        ];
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
            Layout::modal('orderPayloadModal', [
                Layout::rows([
                    Code::make('payload')
                ])
            ])
                ->async('asyncGetOrderPayload')
                ->size(Modal::SIZE_LG)
                ->withoutApplyButton()
                ->title('Информация о заказе'),
            Layout::table('orders', [
                TD::make('product', 'Товар')
                    ->render(function ($order) {
                        $codes = null;
                        switch ($order->source) {
                            case 'WildBerries':
                                $codes = CodeCompare::where('wb_barcode', $order->product_barcode)
                                    ->first();
                                break;
                            case 'Ozon':
                                $codes = CodeCompare::where('ozon_barcode', $order->product_barcode)
                                ->first();
                                break;
                            case 'Яндекс.Маркет':
                                $codes = CodeCompare::where('yandex_barcode', $order->product_barcode)
                                    ->first();
                                break;
                        }
                        if ($codes) {
                            return $codes->product_barcode;
                        }

                        return null;
                    }),
                TD::make('external_id', 'ID заказа')
                    ->render(function ($order) {
                        return Link::make($order->external_id)
                            ->route('platform.orders.info', $order->external_id);
                    })
                    ->defaultHidden(),
                TD::make('status', 'Статус'),
                TD::make('external_created_at', 'Создан'),
                TD::make('total', 'Сумма')
                    ->usingComponent(Currency::class, decimals: 0, decimal_separator: ',', thousands_separator: ' ', after: '₽'),
                TD::make('source', 'Источник'),
                TD::make('payload', 'Данные заказа')
                    ->render(function ($order) {
                        return ModalToggle::make()
                            ->modal('orderPayloadModal')
                            ->icon('filetype-json')
                            ->asyncParameters([
                                'payload' => $order->payload
                            ]);
                    }),
            ])
        ];
    }

    /**
     * Get order payload
     *
     * @param string $payload
     * @return array
     */
    public function asyncGetOrderPayload(string $payload): array
    {
        return [
            'payload' => json_encode(json_decode($payload), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
        ];
    }
}
