<?php

declare(strict_types=1);

namespace App\Orchid\Screens\Product;

use App\Helpers\CommonHelper;
use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductAvailability;
use App\Models\ProductChange;
use App\Models\ProductChangeGroup;
use App\Models\ProductCode;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Models\ProductStockTransaction;
use App\Orchid\Classes\PricesManager;
use App\Orchid\Fields\LinkWithHTML;
use App\Orchid\Filters\Product\OzonArticleFilter;
use App\Orchid\Filters\Product\ProductArticleFilter;
use App\Orchid\Filters\Product\ProductBarcodeFilter;
use App\Orchid\Filters\Product\WbArticleFilter;
use App\Orchid\Filters\Product\YandexArticleFilter;
use App\Orchid\Layouts\Product\ProductSelection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Orchid\Platform\Models\User;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Color;
use Orchid\Support\Facades\Alert;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Exception;
use ReflectionException;

class ProductListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'products' => Product::filters([
                ProductArticleFilter::class,
                ProductBarcodeFilter::class,
                WbArticleFilter::class,
                OzonArticleFilter::class,
                YandexArticleFilter::class,
            ])
                ->defaultSort('article')
                ->paginate(20)
        ];
    }

    /**
     * The name of the screen displayed in the header.
     */
    public function name(): ?string
    {
        return 'Список товаров';
    }

    /**
     * The screen's action buttons.
     *
     * @return Action[]
     */
    public function commandBar(): iterable
    {
        return [
            Link::make('Общая информация')
                ->icon('list')
                ->route('platform.products.common'),
            Link::make('Сопоставить артикулы')
                ->icon('arrow-left-right')
                ->route('platform.products.compare_articles'),
            Link::make('Доступность товаров')
                ->icon('arrow-left-right')
                ->route('platform.products.product_availability'),
            Link::make('Сопоставление кодов')
                ->icon('arrow-left-right')
                ->route('platform.products.product_codes'),
            Link::make('Сопоставление цен')
                ->icon('arrow-left-right')
                ->route('platform.products.price_compare'),
            Link::make('Сопоставление остатков')
                ->icon('arrow-left-right')
                ->route('platform.products.stock_compare'),
            DropDown::make()
                ->icon('three-dots-vertical')
                ->list([
                    ModalToggle::make('Импорт')
                        ->modal('importModal')
                        ->icon('cloud-upload')
                        ->method('import'),
                    Button::make('Экспорт')
                        ->icon('cloud-download')
                        ->method('export')
                        ->rawClick(),
                ])
        ];
    }

    /**
     * The screen's layout elements.
     *
     * @return Layout[]
     * @throws ReflectionException
     */
    public function layout(): iterable
    {
        return [
            Layout::modal('importModal', [
                Layout::rows([
                    Input::make('file')
                        ->accept('.csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel')
                        ->type('file')
                        ->title('Файл (csv, xls, xlsx)')
                        ->help('
							<style>
								.help {
									    margin-top: 20px;
									    width: 100%;
                                        border: 1px solid #d3d6da;
								}
								.help th,
								.help td {
									padding: 4px 8px;
									border: 1px solid #d3d6da;
								}
							</style>
							<table class="help">
								<thead>
									<tr>
										<th>Ключ</th>
										<th>Наименование</th>
										<th>Обязательность</th>
									</tr>
								</thead>
								<tbody>
									<tr>
										<td>article</td>
										<td>Артикул (строка)</td>
										<td>Да</td>
									</tr>
									<tr>
										<td>barcode</td>
										<td>Штрихкод (строка)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>brand_id</td>
										<td>ID бренда (число)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>category</td>
										<td>Категория (строка)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>type</td>
										<td>Тип товара (строка)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>gender</td>
										<td>Пол товара (строка)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>price</td>
										<td>Цена (число)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>min_price</td>
										<td>Минимальная цена (число)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>discount</td>
										<td>Скидка (число)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>image</td>
										<td>Картинка (строка)</td>
										<td>Нет</td>
									</tr>
								</tbody>
							</table>'
                        )
                ])
            ])
                ->title('Импорт товаров')
                ->applyButton('Запустить')
                ->withoutCloseButton(),
            Layout::modal('PriceManageModal', [
                Layout::view('product.price_management_modal')
                //ProductSetPrices::class,
            ])
                ->applyButton('Обновить')
                ->async('asyncGetProductPrices')
                ->size('modal-lg')
                ->withoutCloseButton(),
            Layout::modal('StockManageModal', [
                Layout::view('product.stock_management_modal')
                //ProductSyncStocks::class,
            ])
                ->applyButton('Обновить')
                ->async('asyncGetProductStocks')
                ->size('modal-lg')
                ->withoutCloseButton(),
            ProductSelection::class,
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
                TD::make('article', 'Артикул')->render(function ($product) {
                    $product_codes = "<span class='mb-0 text-capitalize fw-bold'>{$product->article}";
                    if ($product->barcode) $product_codes .= "<span class='text-muted d-block'>{$product->barcode}</span>";
                    $product_codes .= "</span>";

                    return LinkWithHTML::make($product_codes)
                        ->route('platform.products.info', ['product_id' => $product->id])->style("user-select: auto");
                }),
                TD::make('category', 'Категория')
                    ->sort()
                    ->width(200)
                    ->defaultHidden(),
                TD::make('type', 'Тип')
                    ->sort()
                    ->width(200)
                    ->defaultHidden(),
                TD::make('gender', 'Пол')
                    ->width(150)
                    ->defaultHidden(),
                TD::make('price', 'Цена')
                    ->sort()
                    ->width(150)
                    ->render(fn($product) => CommonHelper::formatPrice($product->min_price, $product->discount, $product->price)),
                TD::make('count', 'Кол-во')
                    ->sort()
                    ->width(120)
                    ->render(function ($product) {
                        return $product->count ?? 0;
                    })
                    ->align(TD::ALIGN_RIGHT),
                TD::make('min_price', 'РРЦ')
                    ->sort()
                    ->width(120)
                    ->render(function ($product) {
                        return number_format((int)$product->min_price, 0, ' ', ' ') . ' ₽' ?? "0";
                    })
                    ->align(TD::ALIGN_RIGHT)
                    ->defaultHidden(),
                TD::make('discount', 'Скидка')
                    ->width(150)
                    ->sort()
                    ->render(function ($product) {
                        return (int)$product->discount . '%';
                    })
                    ->align(TD::ALIGN_RIGHT)
                    ->defaultHidden(),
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
                'sync_prices' => true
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
     * Export products
     *
     * @return IOFactory|null
     * @throws Exception
     */
    public function export(): ?IOFactory
    {
        $products = Product::all();

        if ($products) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setCellValue('A1', 'article');
            $sheet->setCellValue('B1', 'barcode');
            $sheet->setCellValue('C1', 'count');
            $sheet->setCellValue('D1', 'category');
            $sheet->setCellValue('E1', 'type');
            $sheet->setCellValue('F1', 'gender');
            $sheet->setCellValue('G1', 'brand_id');
            $sheet->setCellValue('H1', 'price');
            $sheet->setCellValue('I1', 'min_price');
            $sheet->setCellValue('J1', 'discount');
            $sheet->setCellValue('K1', 'image');
            $sheet->setCellValue('L1', 'ozon_fbo');
            $sheet->setCellValue('M1', 'wb_fbo');

            $row = 2;
            foreach ($products as $product) {
                $product_stocks = ProductStock::where('product_id', $product->id)->first();

                $sheet->setCellValue("A{$row}", $product->article);
                $sheet->setCellValue("B{$row}", $product->barcode);
                $sheet->setCellValue("C{$row}", $product->count);
                $sheet->setCellValue("D{$row}", $product->category);
                $sheet->setCellValue("E{$row}", $product->type);
                $sheet->setCellValue("F{$row}", $product->gender);
                $sheet->setCellValue("G{$row}", $product->brand_id);
                $sheet->setCellValue("H{$row}", $product->price);
                $sheet->setCellValue("I{$row}", $product->min_price);
                $sheet->setCellValue("J{$row}", $product->discount);
                $sheet->setCellValue("K{$row}", $product->image);
                $sheet->setCellValue("L{$row}", $product_stocks ? $product_stocks->ozon_fbo : 0);
                $sheet->setCellValue("M{$row}", $product_stocks ? $product_stocks->wb_fbo_quantity : 0);

                $row++;
            }

            $writer = IOFactory::createWriter($spreadsheet, 'Xlsx');
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="export.xlsx"');
            $writer->save('php://output');
            exit();
        }

        return null;
    }

    /**
     * Import products
     *
     * @param Request $request
     * @return void
     */
    public function import(Request $request): void
    {
        if ($request->file('file')) {
            Storage::putFileAs('feed', $request->file('file'), 'products.' . $request->file('file')->clientExtension());

            $spreadsheet = IOFactory::load(Storage::path('feed/products.' . $request->file('file')->clientExtension()));
            $worksheet = $spreadsheet->getActiveSheet();
            $rows = $worksheet->toArray();
            $headers = array_shift($rows);
            $skipped = 0;
            $processed = 0;
            $product_ids_for_barcode_update = [];
            $error_messages = [];

            if (in_array('article', $headers) === false) {
                $error_messages[] = 'В файле не найдена обязательная колонка "article"';
            }

            if (!empty($error_messages)) {
                Alert::view('alerts.linebreak', Color::ERROR(), [
                    'messages' => $error_messages
                ]);
                return;
            }

            /* id the columns. */
            $article_index = array_search('article', $headers);
            $barcode_index = array_search('barcode', $headers);
            $brand_id_index = array_search('brand_id', $headers);
            $category_index = array_search('category', $headers);
            $type_index = array_search('type', $headers);
            $gender_index = array_search('gender', $headers);
            $price_index = array_search('price', $headers);
            $min_price_index = array_search('min_price', $headers);
            $discount_index = array_search('discount', $headers);
            $image_index = array_search('image', $headers);

            $row_index = 1; /* We count from number 1, because from this number the products start counting. */
            $error_row_indexes = [];
            foreach ($rows as $row) {
                $row_index++;
                if (!$this->rowHasAtLeastOneValueNotNull($row))
                    continue;

                if (!$this->processCellValue($row, $article_index)) {
                    $skipped++;
                    $error_row_indexes[] = $row_index;
                    continue;
                }
                $article = $this->processCellValue($row, $article_index);

                $barcode = $this->processCellValue($row, $barcode_index, 1);
                $brand_id = $this->processCellValue($row, $brand_id_index, 1);
                $category = $this->processCellValue($row, $category_index);
                $type = $this->processCellValue($row, $type_index);
                $gender = $this->processCellValue($row, $gender_index, 3);
                $price = $this->processCellValue($row, $price_index, 2);
                $min_price = $this->processCellValue($row, $min_price_index, 2);
                $discount = $this->processCellValue($row, $discount_index, 2);
                $image = $this->processCellValue($row, $image_index, 5);

                if (is_null(Product::where('article', $article)->first())) {
                    $product = Product::create([
                        'article' => $article,
                    ]);

                    if ($barcode) {
                        $product->barcode = $barcode;
                        $product_ids_for_barcode_update[] = $product->id;
                    }
                    if ($brand_id) $product->brand_id = $brand_id;
                    if ($category) $product->category = $category;
                    if ($type) $product->type = $type;
                    if ($gender) $product->gender = $gender;
                    if ($price) $product->price = $price;
                    if ($min_price) $product->min_price = $min_price;
                    if ($discount) $product->discount = $discount;
                    if ($image) $product->image = $image;

                    $product->save();

                    ProductCode::create(['product_id' => $product->id]);
                    ProductPrice::create(['product_id' => $product->id]);
                    ProductAvailability::create(['product_id' => $product->id]);
                    ProductStock::create(['product_id' => $product->id]);
                    /* Мы не должны создавать ProductStock с остатком равным count продукта, потому что при
                    импорте кол-ва общий остаток станет равен 0, потому что при размещении товара на МП, его
                    остаток равен 0. То есть на МП никто ничего не проставляет. Остаток у новых товаров на МП нулевой.
                    Клиент проставляет остатки в crm. */
                } else {
                    $product = Product::where('article', $article)->first();

                    if ($barcode && (int)$product->barcode !== $barcode) {
                        $product_ids_for_barcode_update[] = $product->id;
                        $product->barcode = $barcode;
                    }
                    if ($brand_id && (int)$product->brand_id !== $brand_id) $product->brand_id = $brand_id;
                    if ($category && $product->category !== $category) $product->category = $category;
                    if ($type && $product->type !== $type) $product->type = $type;
                    if ($gender && $product->gender !== $gender) $product->gender = $gender;
                    if ($price && $product->price !== $price) $product->price = $price;
                    if ($min_price && $product->min_price !== $min_price) $product->min_price = $min_price;
                    if ($discount && $product->discount !== $discount) $product->discount = $discount;
                    if ($image && $product->image !== $image) $product->image = $image;

                    $product->save();
                }
                $processed++;
            }

            if ($skipped || $processed) {
                $toast_messages = [];
                $toast_color = Color::WARNING();

                if ($skipped) {
                    $toast_messages[] = "Пропущено товаров - {$skipped}. Отсутствует обязательный параметр - article у товаров со следующими индексами в таблице: " . implode(', ', $error_row_indexes);
                }
                if ($processed) {
                    $toast_messages[] = "Обработано товаров - {$processed}";
                }

                if ($skipped && !$processed) {
                    $toast_color = Color::ERROR();
                } else if (!$skipped && $processed) {
                    $toast_color = Color::SUCCESS();
                }

                Toast::view('alerts.linebreak', $toast_color, [
                    'messages' => $toast_messages
                ]);
            }

            if (!empty($product_ids_for_barcode_update)) {
                $this->importProductCodes($product_ids_for_barcode_update);
            }
        }
    }

    private function rowHasAtLeastOneValueNotNull(array $row): bool
    {
        return count(array_filter($row, function ($value) {
                return $value !== null;
            })) > 0;
    }

    /**
     * @param array $data
     * @param int|bool|null $index
     * @param int $type 0 = string, 1 = int, 2 = float, 3 = alphanumeric, 4 = sku/barcode and int, 5 = links
     * @return string|int|float|null
     */
    private function processCellValue(array $data, int|bool $index = null, int $type = 0): string|int|float|null
    {
        if (($index === 0 || $index) && is_int($index) && isset($data[$index]) && $data[$index]) {
            if ($type === 1) {
                return (int)preg_replace("/[^0-9]/", '', $data[$index]);
            } elseif ($type === 2) {
                return (float)preg_replace("/[^0-9.]/", '', $data[$index]);
            } elseif ($type === 3) {
                return preg_replace("/[^A-Za-z0-9]/", '', $data[$index]);
            } elseif ($type === 4) {
                return preg_replace("/[^a-zа-яё\d.\/\-]/iu", '', $data[$index]);
            } elseif ($type === 5) {
                return (preg_match("/(https?:\/\/\S+)/", $data[$index], $matches) && isset($matches[0])) ? $matches[0] : null;
            } else {
                return preg_replace("/^[a-zа-яё\d]{1}[a-zа-яё\d\s]*[a-zа-яё\d]{1}$/i", '', $data[$index]);
            }
        }

        return null;
    }

    public function importProductCodes(?array $product_ids = null): void
    {
        $success_messages = [];
        $error_messages = [];

        foreach (OrderSource::all() as $source) {
            if ($source->name === 'WildBerries') {
                try {
                    $helper = new WildberriesHelper($source->token);
                    $helper->importCodesFromMps($product_ids);
                    $success_messages[] = "Коды успешно импортированы с WB";
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $error_messages[] = "Не удалось импортировать коды с WB";
                }
            }

            if ($source->name === 'Ozon') {
                try {
                    $helper = new OzonHelper($source->token, $source->login);
                    $helper->importCodesFromMps($product_ids);
                    $success_messages[] = "Коды успешно импортированы с OZON";
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $error_messages[] = "Не удалось импортировать коды с OZON";
                }
            }

            if ($source->name === 'Яндекс.Маркет') {
                try {
                    $helper = new YandexMarketHelper($source->token, $source->login);
                    $helper->importCodesFromMps($product_ids);
                    $success_messages[] = "Коды успешно импортированы с YANDEX";
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $error_messages[] = "Не удалось импортировать коды с YANDEX";
                }
            }
        }

        if (empty($error_messages)) {
            Alert::success("Коды успешно импортированы");
        } else if (empty($success_messages)) {
            Alert::error("Не удалось импортировать коды");
        } else {
            Alert::view('alerts.linebreak', Color::WARNING(), [
                'messages' => array_merge($success_messages, $error_messages)
            ]);
        }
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
