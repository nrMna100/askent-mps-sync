<?php

namespace App\Orchid\Screens\Product;

use App\Helpers\CommonHelper;
use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductChange;
use App\Models\ProductChangeGroup;
use App\Models\ProductStock;
use App\Models\ProductStockTransaction;
use App\Orchid\Classes\PricesManager;
use App\Orchid\Fields\LinkWithHTML;
use App\Orchid\Layouts\Product\ProductQuickFilters;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Orchid\Platform\Models\User;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Color;
use Orchid\Support\Facades\Alert;
use Orchid\Support\Facades\Layout;

class ProductCommonListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'products' => Product::filters(ProductQuickFilters::class)
                ->join('product_codes', 'product_codes.product_id', '=', 'products.id')
                ->join('product_stocks', 'product_stocks.product_id', '=', 'products.id')
                ->join('product_prices', 'product_prices.product_id', '=', 'products.id')
                ->select('products.*',
                    'product_codes.wb_article',
                    'product_codes.wb_barcode',
                    'product_codes.wb_id',
                    'product_codes.ozon_article',
                    'product_codes.ozon_barcode',
                    'product_codes.ozon_id',
                    'product_codes.ozon_sku',
                    'product_codes.yandex_article',
                    'product_codes.yandex_barcode',
                    'product_codes.yandex_sku',
                    'product_stocks.wb_fbo_quantity',
                    'product_stocks.wb_fbo',
                    'product_stocks.wb_fbs',
                    'product_stocks.ozon_fbs_reserved',
                    'product_stocks.ozon_fbo',
                    'product_stocks.ozon_fbs',
                    'product_stocks.yandex_market_fbs_reserved',
                    'product_stocks.yandex_market_fbs',
                    'product_prices.wb_old_price',
                    'product_prices.wb_discount',
                    'product_prices.wb_price',
                    'product_prices.ozon_old_price',
                    'product_prices.ozon_discount',
                    'product_prices.ozon_price',
                    'product_prices.ya_market_old_price',
                    'product_prices.ya_market_discount',
                    'product_prices.ya_market_price',
                )
                ->defaultSort('article')
                ->paginate()
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Общая информация';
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
            Layout::modal('PriceManageModal', [
                Layout::view('product.price_management_modal')
            ])
                ->applyButton('Обновить')
                ->async('asyncGetProductPrices')
                ->size('modal-lg')
                ->withoutCloseButton(),
            Layout::modal('StockManageModal', [
                Layout::view('product.stock_management_modal')
            ])
                ->applyButton('Обновить')
                ->async('asyncGetProductStocks')
                ->size('modal-lg')
                ->withoutCloseButton(),
            ProductQuickFilters::class,
            Layout::table('products', [
                TD::make('image', 'Картинка')
                    ->render(function ($product) {
                        if ($product->image && $product->image !== 'NULL') {
                            return "<a href='{$product->image}' target='_blank'>
                                      <img src='{$product->image}' height='40' alt='{$product->article}'>
                                    </a>";
                        }

                        return null;
                    })
                    ->width(80),
                TD::make('brand_id', 'Бренд')
                    ->render(function ($product) {
                        return '<span style="color:' . $product->brand()?->color . '" class="fw-bold">' . $product->brand()?->name . '</span>';
                    })
                    ->width(100),
                TD::make('article', 'Артикул'),
                TD::make('min_price', 'РРЦ Мин')
                    ->render(function ($product) {
                        if ($product->min_price && $product->min_price !== 'NULL') {
                            return number_format($product->min_price, 0, '', ' ') . ' ₽';
                        }
                        return null;
                    })
                    ->width(150),
                TD::make('id', '')->render(function ($product) {
                    if (!is_null($product->wb_id)) {
                        return LinkWithHTML::make(
                            '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-box-arrow-up-right" viewBox="0 0 16 16">
                                <path fill-rule="evenodd" d="M8.636 3.5a.5.5 0 0 0-.5-.5H1.5A1.5 1.5 0 0 0 0 4.5v10A1.5 1.5 0 0 0 1.5 16h10a1.5 1.5 0 0 0 1.5-1.5V7.864a.5.5 0 0 0-1 0V14.5a.5.5 0 0 1-.5.5h-10a.5.5 0 0 1-.5-.5v-10a.5.5 0 0 1 .5-.5h6.636a.5.5 0 0 0 .5-.5"/>
                                <path fill-rule="evenodd" d="M16 .5a.5.5 0 0 0-.5-.5h-5a.5.5 0 0 0 0 1h3.793L6.146 9.146a.5.5 0 1 0 .708.708L15 1.707V5.5a.5.5 0 0 0 1 0z"/>
                              </svg>'
                        )
                            ->href("https://www.wildberries.ru/catalog/{$product->wb_id}/detail.aspx")
                            ->target('_blank');
                    }

                    return null;
                })
                    ->style('background-color: #f8d7da;'),
                TD::make('wb_fbo_quantity', 'FBO')->render(function ($product) {
                    return $product->wb_fbo_quantity ?? 0;
                })
                    ->sort()
                    ->style('background-color: #f8d7da;'),
                TD::make('wb_fbs', 'FBS')
                    ->render(function ($product) {
                        return $product->wb_fbs ?? 0;
                    })
                    ->sort()
                    ->style('background-color: #f8d7da;'),
                TD::make('wb_price', 'Цена')
                    ->render(function ($product) {
                        return CommonHelper::formatPrice($product->wb_price, $product->wb_discount, $product->wb_old_price);
                    })
                    ->sort()
                    ->style('background-color: #f8d7da;'),
                TD::make('id', '')->render(function ($product) {
                    if (!is_null($product->ozon_sku)) {
                        return LinkWithHTML::make(
                            '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-box-arrow-up-right" viewBox="0 0 16 16">
                                <path fill-rule="evenodd" d="M8.636 3.5a.5.5 0 0 0-.5-.5H1.5A1.5 1.5 0 0 0 0 4.5v10A1.5 1.5 0 0 0 1.5 16h10a1.5 1.5 0 0 0 1.5-1.5V7.864a.5.5 0 0 0-1 0V14.5a.5.5 0 0 1-.5.5h-10a.5.5 0 0 1-.5-.5v-10a.5.5 0 0 1 .5-.5h6.636a.5.5 0 0 0 .5-.5"/>
                                <path fill-rule="evenodd" d="M16 .5a.5.5 0 0 0-.5-.5h-5a.5.5 0 0 0 0 1h3.793L6.146 9.146a.5.5 0 1 0 .708.708L15 1.707V5.5a.5.5 0 0 0 1 0z"/>
                              </svg>'
                        )
                            ->href("https://www.ozon.ru/product/{$product->ozon_sku}/")
                            ->target('_blank');
                    };

                    return null;
                })
                    ->style('background-color: #c5e8ef;'),
                TD::make('ozon_fbs_reserved', 'Резерв')->render(function ($product) {
                    return $product->ozon_fbs_reserved ?? 0;
                })
                    ->style('background-color: #c5e8ef;'),
                TD::make('id', 'FBO')->render(function ($product) {
                    return $product->ozon_fbo ?? 0;
                })
                    ->style('background-color: #c5e8ef;'),
                TD::make('ozon_fbs', 'FBS')->render(function ($product) {
                    return $product->ozon_fbs ?? 0;
                })
                    ->sort()
                    ->style('background-color: #c5e8ef;'),
                TD::make('ozon_price', 'Цена')
                    ->render(function ($product) {
                        return CommonHelper::formatPrice($product->ozon_price, $product->ozon_discount, $product->ozon_old_price);
                    })
                    ->sort()
                    ->style('background-color: #c5e8ef;'),
                TD::make('id', 'Резерв')->render(function ($product) {
                    return $product->stocks()?->yandex_market_fbs_reserved ?? 0;
                })
                    ->style('background-color: #fff3cd;'),
                TD::make('yandex_market_fbs', 'FBS')->render(function ($product) {
                    return $product->yandex_market_fbs ?? 0;
                })
                    ->sort()
                    ->style('background-color: #fff3cd;'),
                TD::make('ya_market_price', 'Цена')
                    ->render(function ($product) {
                        return CommonHelper::formatPrice($product->ya_market_price, $product->ya_market_discount, $product->ya_market_old_price);
                    })
                    ->sort()
                    ->style('background-color: #fff3cd;'),
                TD::make('actions', 'Действия')
                    ->render(function ($product) {
                        $product_stock_transaction = ProductStockTransaction::where('product_id', $product->id)->first();

                        if (is_null($product_stock_transaction) || (!$product_stock_transaction->isBlocked() && !$product_stock_transaction->is_processing)) {
                            return DropDown::make()
                                ->icon('three-dots-vertical')
                                ->list([
                                    ModalToggle::make('Управление ценами')
                                        ->icon('cash')
                                        ->modal('PriceManageModal')
                                        ->modalTitle("Управление ценами товара «{$product->article}»")
                                        ->parameters([
                                            'id' => $product->id
                                        ])
                                        ->method('managePrices'),
                                    ModalToggle::make('Управление остатками')
                                        ->icon('file-earmark-binary')
                                        ->modal('StockManageModal')
                                        ->modalTitle("Управление остатками товара «{$product->article}»")
                                        ->parameters([
                                            'id' => $product->id
                                        ])
                                        ->method('manageStock')
                                ]);
                        } else {
                            return DropDown::make()
                                ->icon('three-dots-vertical')
                                ->list([
                                    ModalToggle::make('Управление ценами')
                                        ->icon('cash')
                                        ->modal('PriceManageModal')
                                        ->modalTitle("Управление ценами товара «{$product->article}»")
                                        ->parameters([
                                            'id' => $product->id
                                        ])
                                        ->method('managePrices'),
                                ]);
                        }
                    })
                    ->width('100px')
                    ->align(TD::ALIGN_RIGHT),
            ])
        ];
    }

    /**
     * Get product prices
     *
     * @param string $id
     * @return array[]
     */
    public function asyncGetProductPrices(string $id): array
    {
        $price = Product::find($id)->prices();
        return [
            'product' => [
                'wb_old_price' => $price?->wb_old_price,
                'wb_discount' => $price?->wb_discount,
                'wb_price' => $price?->wb_price,
                'ozon_old_price' => $price?->ozon_old_price,
                'ozon_discount' => $price?->ozon_discount,
                'ozon_price' => $price?->ozon_price,
                'ya_market_old_price' => $price?->ya_market_old_price,
                'ya_market_discount' => $price?->ya_market_discount,
                'ya_market_price' => $price?->ya_market_price,
            ]
        ];
    }

    /**
     * Get product stocks
     *
     * @param string $id
     * @return array[]
     */
    public function asyncGetProductStocks(string $id): array
    {
        $stock = Product::find($id)->stocks();
        $product = Product::find($id);
        return [
            'product' => [
                'count' => (int)$product->count,
                'ozon_fbs' => (int)$stock?->ozon_fbs,
                'wb_fbs' => (int)$stock?->wb_fbs,
                'yandex_market_fbs' => (int)$stock?->yandex_market_fbs,
                'sync_stocks' => true
            ]
        ];
    }

    /**
     * Update product prices
     *
     * @param Request $request
     * @return void
     */
    public function managePrices(Request $request): void
    {
        PricesManager::getInstance($request);
    }

    /**
     * Update product stocks
     *
     * @param Request $request
     * @return void
     */
    public function manageStock(Request $request): void
    {
        $product = Product::find($request->id);
        $stock = ProductStock::where('product_id', $request->id)->first();
        $product_stocks_transaction = ProductStockTransaction::firstOrCreate(
            ['product_id' => $product->id],
            ['transaction_initiator' => "crm"]
        );

        $product_stocks_transaction->update([
            'wb_is_updated' => false,
            'ozon_is_updated' => false,
            'yandex_market_is_updated' => false,
        ]);

        $current_stock = (object)[
            'count' => $product->count,
            'ozon_fbs' => (int)$stock->ozon_fbs,
            'wb_fbs' => (int)$stock->wb_fbs,
            'yandex_market_fbs' => (int)$stock->yandex_market_fbs,
        ];

        $updates = [];
        $change_group = null;

        if ($product->count != $request->product['count']) {
            if (is_null($change_group)) {
                $change_group = ProductChangeGroup::create([
                    'product_id' => $product->id,
                    'description' => 'Ручное изменение остатков FBS',
                ]);
            }

            $updates["count"] = [
                'is_updated' => true,
                'message' => 'Общий остаток успешно обновлен'
            ];

            $product->update(['count' => (int)$request->product['count']]);
            $product_stocks_transaction->update(['transaction_initiator_stock' => (int)$request->product['count']]);

            ProductChange::create([
                'source' => 'user',
                'source_detailed' => User::find(Auth::id())->name,
                'product_id' => $product->id,
                'description' => 'Управление остатками<br>Клиент ➞ CRM',
                'context' => "{$current_stock->count} ➞ {$request->product['count']}",
                'change_group_id' => $change_group->id
            ]);
        }

        if ($current_stock->ozon_fbs != $request->product['ozon_fbs']) {
            $ozon = OrderSource::where('name', 'Ozon')->first();
            $ozon_helper = new OzonHelper($ozon->token, $ozon->login);

            if ($ozon_helper->productExists($product)) {
                $apiResponse = $ozon_helper->setCount(
                    $product->codes()->ozon_article,
                    (int)$product->codes()->ozon_id,
                    (int)$request->product['ozon_fbs']
                );

                if (CommonHelper::response_is_ok($apiResponse["status_code"]) && $apiResponse["response"]?->result[0]->updated) {
                    if (is_null($change_group)) {
                        $change_group = ProductChangeGroup::create([
                            'product_id' => $product->id,
                            'description' => 'Ручное изменение остатков FBS',
                        ]);
                    }

                    $updates["ozon"] = [
                        'is_updated' => true,
                        'message' => 'Остаток OZON (FBS) успешно обновлен'
                    ];

                    $stock->update(['ozon_fbs' => (int)$request->product['ozon_fbs']]);
                    $product_stocks_transaction->update(['ozon_mp_stock' => (int)$request->product['ozon_fbs']]);

                    ProductChange::create([
                        'source' => 'user',
                        'source_detailed' => User::find(Auth::id())->name,
                        'product_id' => $product->id,
                        'description' => 'Управление остатками<br>Клиент ➞ OZON (FBS)',
                        'context' => "{$current_stock->ozon_fbs} ➞ {$request->product['ozon_fbs']}",
                        'payload' => json_encode($apiResponse["response"]),
                        'change_group_id' => $change_group->id
                    ]);
                } else {
                    $updates["ozon"] = [
                        'is_updated' => false,
                        'message' => 'Не удалось обновить остаток OZON (FBS)'
                    ];
                }
            } else {
                $updates["ozon"] = [
                    'is_updated' => false,
                    'message' => 'Не удалось обновить остаток OZON (FBS)'
                ];
            }
        }

        if ($current_stock->wb_fbs != $request->product['wb_fbs']) {
            $wb = OrderSource::where('name', 'WildBerries')->first();
            $wb_helper = new WildberriesHelper($wb->token);

            if ($wb_helper->productExists($product)) {
                $apiResponse = $wb_helper->setCount(
                    $product->codes()->wb_barcode,
                    (int)$request->product['wb_fbs']
                );

                if (CommonHelper::response_is_ok($apiResponse["status_code"])) {
                    if (is_null($change_group)) {
                        $change_group = ProductChangeGroup::create([
                            'product_id' => $product->id,
                            'description' => 'Ручное изменение остатков FBS',
                        ]);
                    }

                    $updates["wb"] = [
                        'is_updated' => true,
                        'message' => 'Остаток WB (FBS) успешно обновлен'
                    ];

                    $stock->update(['wb_fbs' => (int)$request->product['wb_fbs']]);
                    $product_stocks_transaction->update(['wb_mp_stock' => (int)$request->product['wb_fbs']]);

                    ProductChange::create([
                        'source' => 'user',
                        'source_detailed' => User::find(Auth::id())->name,
                        'product_id' => $product->id,
                        'description' => 'Управление остатками<br>Клиент ➞ WB (FBS)',
                        'context' => "{$current_stock->wb_fbs} ➞ {$request->product['wb_fbs']}",
                        'payload' => json_encode($apiResponse["response"]),
                        'change_group_id' => $change_group->id
                    ]);
                } else {
                    $updates["wb"] = [
                        'is_updated' => false,
                        'message' => 'Не удалось обновить остаток WB (FBS)'
                    ];
                }
            } else {
                $updates["wb"] = [
                    'is_updated' => false,
                    'message' => 'Не удалось обновить остаток WB (FBS)'
                ];
            }
        }

        if ($current_stock->yandex_market_fbs != $request->product['yandex_market_fbs']) {
            $ym = OrderSource::where('name', 'Яндекс.Маркет')->first();
            $ym_helper = new YandexMarketHelper($ym->token, $ym->login);

            if ($ym_helper->productExists($product)) {
                $apiResponse = $ym_helper->setCount(
                    $product->codes()->yandex_sku,
                    (int)$request->product['yandex_market_fbs']
                );

                if (CommonHelper::response_is_ok($apiResponse["status_code"])) {
                    if (is_null($change_group)) {
                        $change_group = ProductChangeGroup::create([
                            'product_id' => $product->id,
                            'description' => 'Ручное изменение остатков FBS',
                        ]);
                    }

                    $updates["yandex"] = [
                        'is_updated' => true,
                        'message' => 'Остаток YM (FBS) успешно обновлен'
                    ];
                    $stock->update(['yandex_market_fbs' => (int)$request->product['yandex_market_fbs']]);
                    $product_stocks_transaction->update(['yandex_market_mp_stock' => (int)$request->product['yandex_market_fbs']]);

                    ProductChange::create([
                        'source' => 'user',
                        'source_detailed' => User::find(Auth::id())->name,
                        'product_id' => $product->id,
                        'description' => 'Управление остатками<br>Клиент ➞ YM (FBS)',
                        'context' => "{$current_stock->yandex_market_fbs} ➞ {$request->product['yandex_market_fbs']}",
                        'payload' => json_encode($apiResponse["response"]),
                        'change_group_id' => $change_group->id
                    ]);
                } else {
                    $updates["yandex"] = [
                        'is_updated' => false,
                        'message' => 'Не удалось обновить остаток YM (FBS)'
                    ];
                }
            } else {
                $updates["yandex"] = [
                    'is_updated' => false,
                    'message' => 'Не удалось обновить остаток YM (FBS)'
                ];
            }
        }

        if (empty($updates)) return;

        $color = Color::WARNING();

        if (!in_array(false, array_values(array_column($updates, 'is_updated')))) {
            $color = Color::SUCCESS();
        } else if (!in_array(true, array_values(array_column($updates, 'is_updated')))) {
            $color = Color::ERROR();
        }

        Alert::view('alerts.linebreak', $color, [
            'messages' => array_values(array_column($updates, 'message'))
        ]);
    }
}
