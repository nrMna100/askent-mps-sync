<?php

namespace App\Orchid\Screens\Product;

use App\Helpers\CommonHelper;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductAvailability;
use App\Models\ProductChange;
use App\Models\ProductChangeGroup;
use App\Models\ProductCode;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Orchid\Layouts\Product\ProductChangeListLayout;
use App\Orchid\Layouts\Product\ProductChangeListLayoutUngrouped;
use Illuminate\Support\Carbon;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Components\Cells\Boolean;
use Orchid\Screen\Components\Cells\Currency;
use Orchid\Screen\Components\Cells\DateTimeSplit;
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
        $product = Product::find($product_id);
        $orderBarcode = Order::all()->first(function (Order $order) {
            $codes = null;

            switch ($order->source) {
                case 'WildBerries':
                    $codes = ProductCode::where('wb_article', $order->product_barcode)
                        ->first();
                    break;
                case 'Ozon':
                    $codes = ProductCode::where('ozon_article', $order->product_barcode)
                        ->first();
                    break;
                case 'Яндекс.Маркет':
                    $codes = ProductCode::where('yandex_article', $order->product_barcode)->orWhere('yandex_sku', $order->product_barcode)
                        ->first();
                    break;
            }

            return $codes && Product::find(request()->route('product_id'))->article === $codes->product()->article;
        })?->product_barcode;

        return [
            'product' => $product,
            'groups' => ProductChangeGroup::where('product_id', $product_id)->defaultSort('updated_at', 'DESC')->paginate(20),
            'updates' => ProductChange::where('product_id', $product_id)->defaultSort('updated_at', 'DESC')->paginate(20),
            'orders' => Order::where('product_barcode', $orderBarcode)->defaultSort('external_created_at', 'DESC')->paginate(20),
            'product_availability' => ProductAvailability::where('product_id', $product_id)->paginate(1),
            'product_codes' => ProductCode::where('product_id', $product_id)->paginate(1),
            'product_prices' => ProductPrice::where('product_id', $product_id)->paginate(1),
            'product_stocks' => ProductStock::where('product_id', $product_id)->paginate(1),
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
            Layout::split([
                Layout::legend('product', [
                    Sight::make('image', 'Изображение')->render(function ($product) {
                        if ($product->image && $product->image !== 'NULL') {
                            return "<a href='{$product->image}' target='_blank'>
                                          <img src='{$product->image}' height='100' alt='{$product->article}'>
                                        </a>";
                        }
                        return null;
                    }),
                    Sight::make('article', 'Артикул')->render(function ($product) {
                        $product_codes = $product->article;
                        if ($product->barcode) $product_codes .= "<br>" . $product->barcode;

                        return $product_codes;
                    }),
                    Sight::make('category', 'Категория'),
                    Sight::make('type', 'Тип'),
                    Sight::make('brand', 'Бренд')->render(fn($product) => $product->brand()?->name),
                    Sight::make('price', 'Цена')->render(fn($product) => CommonHelper::formatPrice($product->min_price, $product->discount, $product->price)),
                    Sight::make('min_price', 'РРЦ')->render(fn($product) => number_format((int)$product->min_price, 0, ' ', ' ') . ' ₽' ?? '0'),
                    Sight::make('discount', 'Скидка')->render(fn($product) => (int)$product->discount . '%'),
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
                    Sight::make('gender', 'Пол'),
                ]),
                Layout::accordion([
                    'Сгруппированная история изменений' => Layout::table('groups', [
                        TD::make('updated_at', 'Дата обновления')
                            ->width(160)
                            ->render(function ($update) {
                                $date = \Carbon\Carbon::parse($update->updated_at, 'Europe/Moscow');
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
                    'Список заказов' => [
                        Layout::table('orders', [
                            TD::make('product', 'Товар')
                                ->render(function ($order) {
                                    $codes = null;
                                    switch ($order->source) {
                                        case 'WildBerries':
                                            $codes = ProductCode::where('wb_article', $order->product_barcode)
                                                ->first();
                                            break;
                                        case 'Ozon':
                                            $codes = ProductCode::where('ozon_article', $order->product_barcode)
                                                ->first();
                                            break;
                                        case 'Яндекс.Маркет':
                                            $codes = ProductCode::where('yandex_article', $order->product_barcode)->orWhere('yandex_sku', $order->product_barcode)
                                                ->first();
                                            break;
                                    }
                                    if ($codes) {
                                        return $codes->product()->article;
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
                                        ->modalTitle("Информация о заказе товара «{$order->product_barcode}»")
                                        ->icon('filetype-json')
                                        ->asyncParameters([
                                            'payload' => $order->payload,
                                            'product' => $this->product->id,
                                        ]);
                                }),
                        ])
                    ],
                    'Сопоставление кодов' => [
                        Layout::table('product_codes', [
                            TD::make('wb', 'WB')
                                ->render(function ($product_code) {
                                    $data = "<span class='mb-0'>Артикул (vendorCode/supplierArticle) - " . ($product_code->wb_article ?? 'NULL');
                                    $data .= "<span class='text-muted d-block'>Штрихкод (barcode/sku) - " . ($product_code->wb_barcode ?? 'NULL') . "</span>";
                                    $data .= "<span class='text-muted d-block'>ID (nmID) - " . ($product_code->wb_id ?? 'NULL') . "</span>";
                                    $data .= "</span>";

                                    return $data;
                                }),
                            TD::make('ozon', 'OZON')
                                ->render(function ($product_code) {
                                    $data = "<span class='mb-0'>Артикул (offer_id) - " . ($product_code->ozon_article ?? 'NULL');
                                    $data .= "<span class='text-muted d-block'>Штрихкод (barcode) - " . ($product_code->ozon_barcode ?? 'NULL') . "</span>";
                                    $data .= "<span class='text-muted d-block'>ID (product_id) - " . ($product_code->ozon_id ?? 'NULL') . "</span>";
                                    $data .= "<span class='text-muted d-block'>SKU - " . ($product_code->ozon_sku ?? 'NULL') . "</span>";
                                    $data .= "</span>";

                                    return $data;
                                }),
                            TD::make('yandex', 'YM')
                                ->render(function ($product_code) {
                                    $data = "<span class='mb-0'>Артикул (vendorCode) - " . ($product_code->yandex_article ?? 'NULL');
                                    $data .= "<span class='text-muted d-block'>Штрихкод (barcode) - " . ($product_code->yandex_barcode ?? 'NULL') . "</span>";
                                    $data .= "<span class='text-muted d-block'>SKU (shopSku/offerId) - " . ($product_code->yandex_sku ?? 'NULL') . "</span>";
                                    $data .= "</span>";

                                    return $data;
                                }),
                        ])
                    ],
                    'Сопоставление цен' => [
                        Layout::table('product_prices', [
                            TD::make('wb', 'WildBerries')
                                ->render(fn($price) => CommonHelper::formatPrice($price->wb_price, $price->wb_discount, $price->wb_old_price)),
                            TD::make('ozon', 'Ozon')
                                ->render(fn($price) => CommonHelper::formatPrice($price->ozon_price, $price->ozon_discount, $price->ozon_old_price)),
                            TD::make('ya_market', 'Yandex.Market')
                                ->render(fn($price) => CommonHelper::formatPrice($price->ya_market_price, $price->ya_market_discount, $price->ya_market_old_price))
                        ])
                    ],
                    'Сопоставление остатков' => [
                        Layout::table('product_stocks', [
                            TD::make('wb_fbo', 'FBO (WB)')
                                ->render(function ($stock) {
                                    $product_stockes = null ?? 0;
                                    if ($stock->wb_fbo) {
                                        $product_stockes = "<span class='mb-0'><span title='Остаток на складе'>{$stock->wb_fbo['quantity']}</span></span>";
                                        if ($stock->wb_fbo['inWayToClient']) {
                                            $product_stockes .= "<span class='d-block text-muted'>";
                                            $product_stockes .= $stock->wb_fbo['warehouseName'];
                                            $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                        <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                      </svg> ";
                                            $product_stockes .= "</span><span class='d-block text-muted'>";
                                            $product_stockes .= "[{$stock->wb_fbo['inWayToClient']}]";
                                            $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                        <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                      </svg> ";
                                            $product_stockes .= " Клиент";
                                            $product_stockes .= "</span>";
                                        }
                                        if ($stock->wb_fbo['inWayFromClient']) {
                                            $product_stockes .= "<span class='d-block text-muted'>";
                                            $product_stockes .= " Клиент";
                                            $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                        <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                      </svg> ";
                                            $product_stockes .= "</span><span class='d-block text-muted'>";
                                            $product_stockes .= "[{$stock->wb_fbo['inWayFromClient']}]";
                                            $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                        <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                      </svg> ";
                                            $product_stockes .= $stock->wb_fbo['warehouseName'];
                                            $product_stockes .= "</span>";
                                        }
                                    }
                                    return $product_stockes;
                                })
                                ->sort()
                                ->width(150),
                            TD::make('wb_fbs', 'FBS (WB)')
                                ->render(function ($stock) {
                                    return $stock->wb_fbs ?? 0;
                                })
                                ->align(TD::ALIGN_RIGHT)
                                ->sort()
                                ->width(150),
                            TD::make('ozon_fbo', 'FBO (Ozon)')
                                ->render(function ($stock) {
                                    return $stock->ozon_fbo ?? 0;
                                })
                                ->align(TD::ALIGN_RIGHT)
                                ->sort()
                                ->width(150),
                            TD::make('ozon_fbs_reserved', 'Резерв (Ozon)')
                                ->align(TD::ALIGN_RIGHT)
                                ->sort()
                                ->width(150),
                            TD::make('ozon_fbs', 'FBS (Ozon)')
                                ->align(TD::ALIGN_RIGHT)
                                ->sort()
                                ->width(150),
                            TD::make('yandex_market_fbs_reserved', 'Резерв (ЯМ)')
                                ->align(TD::ALIGN_RIGHT)
                                ->sort()
                                ->width(150),
                            TD::make('yandex_market_fbs', 'FBS (ЯМ)')
                                ->align(TD::ALIGN_RIGHT)
                                ->sort()
                                ->width(150),
                            TD::make('updated_at', 'Дата обновления')
                                ->usingComponent(DateTimeSplit::class)
                                ->align(TD::ALIGN_RIGHT)
                                ->width(200)
                        ])
                    ],
                    'Доступность' => [
                        Layout::table('product_availability', [
                            TD::make('wb', 'WB')->usingComponent(Boolean::class),
                            TD::make('ozon', 'OZON')->usingComponent(Boolean::class),
                            TD::make('yandex', 'YM')->usingComponent(Boolean::class),

                        ])
                    ],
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

    public function asyncGetPayload(string $id, Product $product): array
    {
        $change = ProductChange::find($id);

        return [
            'payload' => json_encode(json_decode($change->payload), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT),
            'product' => $product
        ];
    }

    public function asyncGetChangesDetails(string $id, Product $product): array
    {
        return [
            'changes' => ProductChange::defaultSort('updated_at', 'DESC')->where('change_group_id', $id)->get(),
            'product' => $product
        ];
    }

}
