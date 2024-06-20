<?php

namespace App\Orchid\Screens\Product;

use App\Helpers\CommonHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\CodeCompare;
use App\Models\Order;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductChange;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Orchid\Layouts\Product\ProductChangeListLayout;
use App\Orchid\Layouts\Product\ProductStockLayout;
use Illuminate\Support\Carbon;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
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
    public $common_helper;
    public $product;

    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query($product_id): iterable
    {
        $product = Product::find($product_id);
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
            'product'       => $product,
            'updates'       => ProductChange::where('product_id', $product_id)->defaultSort('created_at', 'DESC')->paginate(20),
            'orders'        => Order::where('product_barcode', $orderBarcode)->defaultSort('external_created_at', 'DESC')->paginate(20),
            'stock'         => [$product->stocks()],
            'common_helper' => new CommonHelper()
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
     * @return Action[]
     */
    public function commandBar(): iterable
    {
        return [
            DropDown::make('Получить остатки')
                ->icon('arrow-left-right')
                ->list([
                    Button::make('Яндекс.Маркет')
                        ->method('syncStock')
                        ->parameters([
                            'id' => $this->product->id
                        ]),
                    Button::make('WildBerries')
                        ->method('syncStock')
                        ->parameters([
                            'id' => $this->product->id
                        ]),
                    Button::make('Ozon')
                        ->method('syncStock')
                        ->parameters([
                            'id' => $this->product->id
                        ])
                ]),
        ];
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
                            return null;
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
                        return $this->common_helper->formatPrice($product);
                    }),
                    Sight::make('min_price', 'РРЦ')->render(fn ($product) => number_format((int)$product->min_price, 0, ' ', ' ') . '₽' ?? '0'),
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
                    'Остатки' => ProductStockLayout::class,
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

    public function syncStock($id):void
    {
        $product = Product::find($id);
        $source = OrderSource::where('name', 'Яндекс.Маркет')->first();
        if ($source) {
            $yandex_helper = new YandexMarketHelper($source->token, $source->login);
            if ($product->code()?->yandex_sku) {
                $ya_products = $yandex_helper->getProducts([$product->code()?->yandex_sku]);

                if ($ya_products) {
                    foreach ($ya_products as $ya_product) {
                        if (isset($ya_product->shopSku)) {
                            $ya_fbo_stock = 0;
                            $ya_fbs_stock = 0;
                            $stocks = $product->stocks();

                            $current_fbs_stock = $stocks->yandex_market_fbs ?? 0;
                            $current_fbo_stock = $stocks->yandex_market_fbo ?? 0;

                            if (isset($ya_product->warehouses) && is_array($ya_product->warehouses)) {
                                foreach ($ya_product->warehouses as $warehouse) {
                                    if (isset($warehouse->stocks) && is_array($warehouse->stocks)) {
                                        foreach ($warehouse->stocks as $stock) {
                                            if ($stock->type === 'AVAILABLE') {
                                                $ya_fbs_stock = $stock->count ?? 0;
                                            }
                                            if ($stock->type === 'FREEZE') {
                                                $ya_fbo_stock = $stock->count ?? 0;
                                            }
                                        }
                                    }
                                }
                            }
                            $stocks->yandex_market_fbs = $ya_fbs_stock;
                            $stocks->yandex_market_fbo = $ya_fbo_stock;
                            $stocks->save();

                            if ($current_fbs_stock != $ya_fbs_stock) {
                                ProductChange::create([
                                    'source'        => 'Yandex.Market',
                                    'product_id'    => $product->id,
                                    'description'   => 'FBS склад',
                                    'context'       => "{$current_fbs_stock} ➞ {$ya_fbs_stock}",
                                ]);
                            }
                            if ($current_fbo_stock != $ya_fbo_stock) {
                                ProductChange::create([
                                    'source'        => 'Yandex.Market',
                                    'product_id'    => $product->id,
                                    'description'   => 'FBO склад',
                                    'context'       => "{$current_fbo_stock} ➞ {$ya_fbo_stock}",
                                ]);
                            }
                        }
                    }
                }
            }
        }

    }
}
