<?php

namespace App\Orchid\Screens\Product;

use App\Models\CodeCompare;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductChange;
use App\Orchid\Layouts\Product\ProductChangeListLayout;
use Illuminate\Support\Carbon;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Components\Cells\Boolean;
use Orchid\Screen\Components\Cells\Currency;
use Orchid\Screen\Fields\Code;
use Orchid\Screen\Layouts\Modal;
use Orchid\Screen\Screen;
use Orchid\Screen\Sight;
use Orchid\Screen\TD;
use Orchid\Support\Facades\Layout;

class ProductInfoScreen extends Screen
{
    public $product;

    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query($product_id): iterable
    {
        $this->product = Product::find($product_id);

        $orderBarcode = Order::all()->first(function (Order $order) {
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

            return $codes && Product::find(request()->route('product_id'))->barcode === $codes->product_barcode;
        })?->product_barcode;

        return [
            'product' => $this->product,
            'updates' => ProductChange::where('product_id', $product_id)->defaultSort('created_at', 'DESC')->paginate(20),
            'orders'  => Order::where('product_barcode', $orderBarcode)->defaultSort('external_created_at', 'DESC')->paginate(20)
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Информация о товаре';
    }

    /**
     * The screen's action buttons.
     *
     * @return \Orchid\Screen\Action[]
     */
    public function commandBar(): iterable
    {
        return [];
    }

    /**
     * The screen's layout elements.
     *
     * @return \Orchid\Screen\Layout[]|string[]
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

            Layout::split([
                Layout::legend('product', [
                    Sight::make('image', 'Изображение')->render(function ($product) {
                        if ($product->image && $product->image !== 'NULL') {
                            return "<a href='{$product->image}' target='_blank'>
                                      <img src='{$product->image}' height='100' alt='{$product->barcode}'>
                                    </a>";
                        }
                    }),
                    Sight::make('barcode', 'Артикул')->render(function ($product) {
                        $product_codes = $product->barcode;
                        if ($product->sku) $product_codes .= "<br>" . $product->sku;

                        return $product_codes;
                    }),
                    Sight::make('category', 'Категория'),
                    Sight::make('type', 'Тип'),
                    Sight::make('brand', 'Бренд')->render(fn ($product) => $product->brand()?->name),
                    Sight::make('price', 'Цена')->render(function ($product) {
                        $price = null;

                        if ($product->discount && $product->price) $price = "<span class='d-block text-muted text-decoration-line-through'>" . priceFormat((int)$product->price) . "</span>";
                        $price .= "<span class='mb-0 text-capitalize'>" . (priceFormat((int)$product->min_price) ?? "0");
                        if ($product->discount && $product->price) $price .= " (-" . (int)$product->discount . "%)";
                        $price .= "</span>";

                        return $price;
                    }),
                    Sight::make('min_price', 'РРЦ')->render(fn ($product) => priceFormat((int)$product->min_price) ?? "0"),
                    Sight::make('discount', 'Скидка')->render(fn ($product) => (int)$product->discount . '%'),
                    Sight::make('count', 'Кол-во'),
                    Sight::make('created_at', 'Дата создания')->render(function ($product) {
                        $date = Carbon::parse($product->created_at);

                        return sprintf('<time class="mb-0 text-capitalize">%s<span class="text-muted d-block">%s</span></time>',
                            $date->translatedFormat('j M, Y'),
                            $date->translatedFormat('D, H:i:s'),
                        );
                    }),
                    Sight::make('created_at', 'Дата обновления')->render(function ($product) {
                        $date = Carbon::parse($product->updated_at);

                        return sprintf('<time class="mb-0 text-capitalize">%s<span class="text-muted d-block">%s</span></time>',
                            $date->translatedFormat('j M, Y'),
                            $date->translatedFormat('D, H:i:s'),
                        );
                    }),
                    Sight::make('mp_available', 'Наличие')->usingComponent(Boolean::class),
                    Sight::make('gender', 'Пол'),
                ]),
                Layout::accordion([
                    'История изменений' => ProductChangeListLayout::class,
                    'Список заказов' => [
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
                                            'payload' => $order->payload,
                                            'product' => $this->product->id,
                                        ]);
                                }),
                        ])
                    ]
                ]),
            ])->ratio('40/60'),
        ];
    }

    public function asyncGetOrderPayload(string $payload, Product $product): array
    {
        return [
            'payload' => json_encode(json_decode($payload), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            'product' => $product
        ];
    }
}
