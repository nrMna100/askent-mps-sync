<?php

namespace App\Orchid\Screens\Order;

use App\Models\CodeCompare;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Orchid\Screen\Action;
use Orchid\Screen\Components\Cells\Currency;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Layout;
use ReflectionException;

class OrderInfoScreen extends Screen
{
    public $order_id;
    public $order;

    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query($order_id): iterable
    {
        $order = Order::where('external_id', $order_id)->first();
        if ($order?->state) {
            $state = match ($order->state) {
                1 => 'Выполнен',
                2 => 'Отменён',
                3 => 'Ошибка',
                default => 'Оформлен',
            };
        }
        if ($order?->source) {
            $product_code = match($order->source) {
                'Ozon' => CodeCompare::where('ozon_sku', $order->product_sku)->first()?->product_barcode,
                'WildBerries' => CodeCompare::where('wb_barcode', $order->product_barcode)->first()?->product_barcode,
                'Яндекс.Маркет' => CodeCompare::where('yandex_barcode', $order->product_barcode)->first()?->product_barcode,
            };
        }

        return [
            'order_id'  => $order_id,
            'order'     => $order,
            'state'     => $state ?? null,
            'products'   => isset($product_code) && $product_code ? Product::where('barcode', $product_code)->get() : null
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Информация о заказе ' . $this->order_id;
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
            Layout::split([
                Layout::rows([
                    Input::make('order.source')
                        ->title('Источник заказа'),
                    Input::make('order.external_id')
                        ->title('ID заказа'),
                    Input::make('order.total')
                        ->title('Сумма заказа'),
                    Input::make('state')
                        ->title('Состояние заказа'),
                    Input::make('order.status')
                        ->title('Статус заказа'),
                    Input::make('order.external_created_at')
                        ->title('Дата создания'),
                    Input::make('order.updated_at')
                        ->title('Дата обновления'),
                ]),
                Layout::accordion([
                    'Информация о товаре' =>
                        Layout::table('products', [
                            TD::make('image', 'Картинка')
                                ->render(function ($product) {
                                    if ($product->image && $product->image !== 'NULL') {
                                        return "<a href='{$product->image}' target='_blank'>
                                      <img src='{$product->image}' height='40' alt='{$product->barcode}'>
                                    </a>";
                                    }

                                    return null;
                                })
                                ->width(80),
                            TD::make('barcode', 'Артикул')
                                ->render(function ($product) {
                                    $product_codes = "<span class='mb-0 text-capitalize'>{$product->barcode}";
                                    if ($product->sku) $product_codes .= "<span class='text-muted d-block'>{$product->sku}</span>";
                                    $product_codes .= "</span>";

                                    return $product_codes;
                                })
                                ->width(220),
                            TD::make('brand_id', 'Бренд')
                                ->render(function ($product) {
                                    return '<span style="color:'.$product->brand()?->color.'" class="fw-bold">'.$product->brand()?->name.'</span>';
                                })
                                ->width(120),
                            TD::make('price', 'Цена')
                                ->render(function ($product) {
                                    $price = match($this->order->source) {
                                        'Ozon' => $product->prices()?->ozon_price,
                                        'WildBerries' => $product->prices()?->wb_price,
                                        'Яндекс.Маркет' => $product->prices()?->yandex_price,
                                    };
                                    return is_integer($price) ? number_format($price, 0, null, ' ') . ' ₽' : null;
                                })
                                ->width(100)
                        ]),
                    'История изменения статусов' =>
                        Layout::table('statuses', [
                            TD::make('status', 'Статус'),
                            TD::make('created_at', 'Создание')
                                ->render(function ($status) {
                                    $date = Carbon::parse($status->created_at);

                                    return sprintf('<time class="mb-0 text-capitalize">%s<span class="text-muted d-block">%s</span></time>',
                                        $date->translatedFormat('j M, Y'),
                                        $date->translatedFormat('D, H:i:s'),
                                    );
                                })
                                ->sort()
                                ->width('150px')
                                ->align(TD::ALIGN_RIGHT),
                        ]),
                ]),
            ])->ratio('30/70')
        ];
    }
}
