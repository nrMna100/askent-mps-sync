<?php

declare(strict_types=1);

namespace App\Orchid\Screens\Product;

use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\CodeCompare;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Models\TechnodomOrder;
use App\Orchid\Filters\Product\OzonBarcodeFilter;
use App\Orchid\Filters\Product\OzonSkuFilter;
use App\Orchid\Filters\Product\ProductBarcodeFilter;
use App\Orchid\Filters\Product\ProductSkuFilter;
use App\Orchid\Filters\Product\WbBarcodeFilter;
use App\Orchid\Filters\Product\WbSkuFilter;
use App\Orchid\Filters\Product\YandexBarcodeFilter;
use App\Orchid\Filters\Product\YandexSkuFilter;
use App\Orchid\Layouts\Product\ProductSelection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Components\Cells\Boolean;
use Orchid\Screen\Components\Cells\Currency;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\Switcher;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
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
                ProductBarcodeFilter::class,
                ProductSkuFilter::class,
                WbBarcodeFilter::class,
                WbSkuFilter::class,
                OzonBarcodeFilter::class,
                OzonSkuFilter::class,
                YandexBarcodeFilter::class,
                YandexSkuFilter::class
            ])->defaultSort('updated_at', 'DESC')->paginate(20)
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
            Link::make('Сопоставление кодов')
                ->icon('arrow-left-right')
                ->route('platform.products.code_compare'),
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
										<td>barcode</td>
										<td>Артикул (строка)</td>
										<td>Да</td>
									</tr>
									<tr>
										<td>sku</td>
										<td>Код товара (строка)</td>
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
										<td>count</td>
										<td>Количество (число)</td>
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
										<td>mp_available</td>
										<td>Наличие (0, 1)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>image</td>
										<td>Картинка (строка)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>ozon_barcode</td>
										<td>Артикул товара для Ozon</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>ozon_sku</td>
										<td>Код товара для Ozon</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>wb_barcode</td>
										<td>Артикул товара для WildBerries</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>wb_sku</td>
										<td>Код товара для WildBerries</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>yandex_barcode</td>
										<td>Артикул товара для Yandex.Market</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>yandex_sku</td>
										<td>Код товара для Yandex.Market</td>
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
                Layout::rows([
                    Input::make('product.wb_old_price')
                        ->title('Wildberries')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1)
                        ->help('Старая цена ₽'),
                    Input::make('product.wb_discount')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1)
                        ->help('Скидка %'),
                    Input::make('product.wb_price')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1)
                        ->help('Цена ₽'),
                    Input::make('product.ozon_old_price')
                        ->title('Ozon')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1)
                        ->help('Старая цена ₽'),
                    Input::make('product.ozon_discount')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1)
                        ->help('Скидка %'),
                    Input::make('product.ozon_price')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1)
                        ->help('Цена ₽'),
                    Input::make('product.ya_market_old_price')
                        ->title('Yandex.market')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1)
                        ->help('Старая цена ₽'),
                    Input::make('product.ya_market_discount')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1)
                        ->help('Скидка %'),
                    Input::make('product.ya_market_price')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1)
                        ->help('Цена ₽'),
                ])
            ])
                ->title('Управление ценами')
                ->applyButton('Обновить')
                ->async('asyncGetProductPrices')
                ->withoutCloseButton(),
            Layout::modal('StockManageModal', [
                Layout::rows([
                    Input::make('product.ozon_fbo')
                        ->title('Ozon (FBO)')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1),
                    Input::make('product.ozon_fbs')
                        ->title('Ozon (FBS)')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1),
                    Input::make('product.wb_fbo')
                        ->title('Wildberries (FBO)')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1),
                    Input::make('product.wb_fbs')
                        ->title('Wildberries (FBS)')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1),
                    Input::make('product.yandex_market_fbo')
                        ->title('Yandex.Market (FBO)')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1),
                    Input::make('product.yandex_market_fbs')
                        ->title('Yandex.Market (FBS)')
                        ->type('number')
                        ->min(0)
                        ->max(999999)
                        ->step(1),
                    Switcher::make('product.sync_stocks')
                        ->title('Синхронизировать остатки')
                        ->sendTrueOrFalse()
                ])
            ])
                ->title('Управление остатками')
                ->applyButton('Обновить')
                ->async('asyncGetProductStocks')
                ->withoutCloseButton(),
            ProductSelection::class,
            Layout::table('products', [
                TD::make('mp_available', 'Наличие')
                    ->usingComponent(Boolean::class)
                    ->width(100)
                    ->defaultHidden(),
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
                TD::make('brand_id', 'Бренд')
                    ->render(function ($product) {
                        return '<span style="color:'.$product->brand()?->color.'" class="fw-bold">'.$product->brand()?->name.'</span>';
                    })
                    ->width(100),
                TD::make('barcode', 'Артикул')
                    ->render(function ($product) {
                        $product_codes = "<span class='mb-0 text-capitalize'>{$product->barcode}";
                        if ($product->sku) $product_codes .= "<span class='text-muted d-block'>{$product->sku}</span>";
                        $product_codes .= "</span>";

                        return $product_codes;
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
                TD::make('price', 'Цена [ozon, wb, yandex]')
                    ->sort()
                    ->width(280)
                    ->render(function ($product) {
                        $mp_prices = $product->prices();
                        $prices = null;
                        if ($product->min_price || $mp_prices->wb_price || $mp_prices->ozon_price || $mp_prices->yandex_market_price) {
                            $prices .= '<span class="text-muted d-block">';
                            $prices .= $this->priceFormat((int)$product->price) ?? '0';
                            $prices .= ' [';
                            $prices .= $mp_prices?->wb_old_price ? $this->priceFormat($mp_prices->wb_old_price) : 0;
                            $prices .= ', ';
                            $prices .= $mp_prices?->ozon_old_price ? $this->priceFormat($mp_prices->ozon_old_price) : 0 . ' | ';
                            $prices .= ', ';
                            $prices .= $mp_prices?->ya_market_old_price ? $this->priceFormat($mp_prices->ya_market_old_price) : 0;
                            $prices .= ']';
                            $prices .= '</span>';
                        }
                        $prices .= '<span class="mb-0 text-capitalize">';
                        $prices .= $this->priceFormat((int)$product->min_price);
                        $prices .= ' [';
                        $prices .= $mp_prices?->wb_price ? $this->priceFormat($mp_prices->wb_price) : 0;
                        $prices .= ', ';
                        $prices .= $mp_prices?->ozon_price ? $this->priceFormat($mp_prices->ozon_price) : 0;
                        $prices .= ', ';
                        $prices .= $mp_prices?->ya_market_price ? $this->priceFormat($mp_prices->ya_market_price) : 0;
                        $prices .= ']';
                        $prices .= '</span>';

                        return $prices;
                    })
                    ->align(TD::ALIGN_RIGHT),
                TD::make('stock', 'FBO [wb]')
                    ->width(150)
                    ->render(function ($product) {
                        $stock = ProductStock::where('product_id', $product->id)->first();
                        $product_stockes = '';
                        if ($stock && $stock->wb_fbo) {
                            foreach ($stock->wb_fbo as $stock_data) {
                                foreach ($stock_data as $data) {
                                    $product_stockes = "<span class='mb-0'><span title='Остаток на складе'>{$data['quantity']}</span></span>";
                                    if ($data['inWayToClient']) {
                                        $product_stockes .= "<span class='d-block text-muted'>";
                                        $product_stockes .= $data['warehouseName'];
                                        $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                                <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                              </svg> ";
                                        $product_stockes .= "[{$data['inWayToClient']}]";
                                        $product_stockes .= "</span><span class='d-block text-muted'>";
                                        $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                                <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                              </svg> ";
                                        $product_stockes .= " Клиент";
                                        $product_stockes .= "</span>";
                                    }
                                    if ($data['inWayFromClient']) {
                                        $product_stockes .= "<span class='d-block text-muted'>";
                                        $product_stockes .= " Клиент";
                                        $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                                <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                              </svg> ";
                                        $product_stockes .= "[{$data['inWayFromClient']}]";
                                        $product_stockes .= "</span><span class='d-block text-muted'>";
                                        $product_stockes .= " <svg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='currentColor' class='bi bi-arrow-left' viewBox='0 0 16 16'>
                                                                <path fill-rule='evenodd' d='M1 8a.5.5 0 0 1 .5-.5h11.793l-3.147-3.146a.5.5 0 0 1 .708-.708l4 4a.5.5 0 0 1 0 .708l-4 4a.5.5 0 0 1-.708-.708L13.293 8.5H1.5A.5.5 0 0 1 1 8'/>
                                                              </svg> ";
                                        $product_stockes .= $data['warehouseName'];
                                        $product_stockes .= "</span>";
                                    }
                                }
                            }
                        }
                        return $product_stockes;
                    })
                    ->align(TD::ALIGN_RIGHT),
                TD::make('ozon_fbs', 'FBS [Ozon]')
                    ->width(120)
                    ->render(function ($product) {
                        return $product->stocks()->ozon_fbs ?? 0;
                    })
                    ->align(TD::ALIGN_RIGHT),
                TD::make('wb_fbs', 'FBS [Wb]')
                    ->width(120)
                    ->render(function ($product) {
                        return $product->stocks()->wb_fbs ?? 0;
                    })
                    ->align(TD::ALIGN_RIGHT),
                TD::make('yandex_fbo', 'FBO [Yandex]')
                    ->width(120)
                    ->render(function ($product) {
                        return $product->stocks()->yandex_market_fbo ?? 0;
                    })
                    ->align(TD::ALIGN_RIGHT),
                TD::make('yandex_fbs', 'FBS [Yandex]')
                    ->width(120)
                    ->render(function ($product) {
                        return $product->stocks()->yandex_market_fbs ?? 0;
                    })
                    ->align(TD::ALIGN_RIGHT),
                TD::make('min_price', 'РРЦ')
                    ->sort()
                    ->width(120)
                    ->usingComponent(Currency::class, decimals: 0, decimal_separator: ',', thousands_separator: ' ', after: '₽')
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
                        return DropDown::make()
                            ->icon('three-dots-vertical')
                            ->list([
                                ModalToggle::make('Управление ценами')
                                   ->icon('cash')
                                   ->modal('PriceManageModal')
                                   ->parameters([
                                       'id' => $product->id
                                   ])
                                   ->method('managePrice'),
                                ModalToggle::make('Управление остатками')
                                    ->icon('file-earmark-binary')
                                    ->modal('StockManageModal')
                                    ->parameters([
                                        'id' => $product->id
                                    ])
                                    ->method('manageStock'),
                            ]);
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
    public function asyncGetProductPrices(string $id):array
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
    public function asyncGetProductStocks(string $id):array
    {
        $stock = Product::find($id)->stocks();
        return [
            'product' => [
                'ozon_fbo'          => (int)$stock?->ozon_fbo,
                'ozon_fbs'          => (int)$stock?->ozon_fbs,
                'wb_fbo'            => (int)$stock?->wb_fbo,
                'wb_fbs'            => (int)$stock?->wb_fbs,
                'yandex_market_fbo' => (int)$stock?->yandex_market_fbo,
                'yandex_market_fbs' => (int)$stock?->yandex_market_fbs,
                'sync_stocks'       => $stock?->sync_stocks
            ]
        ];
    }

    /**
     * Export products
     *
     * @return IOFactory|null
     * @throws Exception
     */
    public function export():?IOFactory
    {
        $products = Product::all();

        if ($products) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setCellValue('A1', 'barcode');
            $sheet->setCellValue('B1', 'brand_id');
            $sheet->setCellValue('C1', 'category');
            $sheet->setCellValue('D1', 'type');
            $sheet->setCellValue('E1', 'gender');
            $sheet->setCellValue('F1', 'count');
            $sheet->setCellValue('G1', 'price');
            $sheet->setCellValue('H1', 'min_price');
            $sheet->setCellValue('I1', 'discount');
            $sheet->setCellValue('J1', 'mp_available');
            $sheet->setCellValue('K1', 'image');
            $sheet->setCellValue('L1', 'ozon_barcode');
            $sheet->setCellValue('M1', 'ozon_sku');
            $sheet->setCellValue('N1', 'wb_barcode');
            $sheet->setCellValue('O1', 'wb_sku');
            $sheet->setCellValue('P1', 'yandex_barcode');
            $sheet->setCellValue('Q1', 'yandex_sku');
            $sheet->setCellValue('R1', 'sku');

            $row = 2;
            foreach ($products as $product) {
                $sheet->setCellValue("A{$row}", $product->barcode);
                $sheet->setCellValue("B{$row}", $product->brand_id);
                $sheet->setCellValue("C{$row}", $product->category);
                $sheet->setCellValue("D{$row}", $product->type);
                $sheet->setCellValue("E{$row}", $product->gender);
                $sheet->setCellValue("F{$row}", $product->count);
                $sheet->setCellValue("G{$row}", $product->price);
                $sheet->setCellValue("H{$row}", $product->min_price);
                $sheet->setCellValue("I{$row}", $product->discount);
                $sheet->setCellValue("J{$row}", $product->mp_available);
                $sheet->setCellValue("K{$row}", $product->image);
                $sheet->setCellValue("L{$row}", $product->code()->first()?->ozon_barcode);
                $sheet->setCellValue("M{$row}", $product->code()->first()?->ozon_sku);
                $sheet->setCellValue("N{$row}", $product->code()->first()?->wb_barcode);
                $sheet->setCellValue("O{$row}", $product->code()->first()?->wb_sku);
                $sheet->setCellValue("P{$row}", $product->code()->first()?->yandex_barcode);
                $sheet->setCellValue("Q{$row}", $product->code()->first()?->yandex_sku);
                $sheet->setCellValue("R{$row}", $product->sku);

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
    public function import(Request $request):void
    {
        if ($request->file('file')) {
            Storage::putFileAs('feed', $request->file('file'), 'products.' . $request->file('file')->clientExtension());

            $spreadsheet = IOFactory::load(Storage::path('feed/products.' . $request->file('file')->clientExtension()));
            $worksheet  = $spreadsheet->getActiveSheet();
            $rows       = $worksheet->toArray();
            $headers    = array_shift($rows);
            $skipped    = 0;
            $processed  = 0;

            if (in_array('barcode', $headers) === false) {
                Alert::error('В файле не найдена колонка с артикулом товара - "barcode"');
            }
            else {
                $brand_id_index         = array_search('brand_id', $headers);
                $barcode_index          = array_search('barcode', $headers);
                $sku_index              = array_search('sku', $headers);
                $category_index         = array_search('category', $headers);
                $type_index             = array_search('type', $headers);
                $gender_index           = array_search('gender', $headers);
                $count_index            = array_search('count', $headers);
                $price_index            = array_search('price', $headers);
                $min_price_index        = array_search('min_price', $headers);
                $discount_index         = array_search('discount', $headers);
                $mp_available_index     = array_search('mp_available', $headers);
                $image_index            = array_search('image', $headers);
                $ozon_barcode_index     = array_search('ozon_barcode', $headers);
                $ozon_sku_index         = array_search('ozon_sku', $headers);
                $wb_barcode_index       = array_search('wb_barcode', $headers);
                $wb_sku_index           = array_search('wb_sku', $headers);
                $yandex_barcode_index   = array_search('yandex_barcode', $headers);
                $yandex_sku_index       = array_search('yandex_sku', $headers);

                foreach ($rows as $row) {
                    if ( $barcode_index === false || !$row[$barcode_index] ) {
                        $skipped++;
                    }
                    else {
                        $brand_id       = $this->processCellValue($row, $brand_id_index, 1);
                        $barcode        = $this->processCellValue($row, $barcode_index);
                        $sku            = $this->processCellValue($row, $sku_index, 1);
                        $category       = $this->processCellValue($row, $category_index);
                        $type           = $this->processCellValue($row, $type_index);
                        $gender         = $this->processCellValue($row, $gender_index, 3);
                        $count          = $this->processCellValue($row, $count_index, 1);
                        $price          = $this->processCellValue($row, $price_index, 2);
                        $min_price      = $this->processCellValue($row, $min_price_index, 2);
                        $discount       = $this->processCellValue($row, $discount_index, 2);
                        $mp_available   = (boolean)$this->processCellValue($row, $mp_available_index, 1);
                        $image          = $row[$image_index] ?? null;

                        $ozon_barcode   = $this->processCellValue($row, $ozon_barcode_index);
                        $ozon_sku       = $this->processCellValue($row, $ozon_sku_index, 1);
                        $wb_barcode     = $this->processCellValue($row, $wb_barcode_index);
                        $wb_sku         = $this->processCellValue($row, $wb_sku_index, 1);
                        $yandex_barcode = $this->processCellValue($row, $yandex_barcode_index);
                        $yandex_sku     = $this->processCellValue($row, $yandex_sku_index, 1);

                        dd($barcode_index, $barcode, $row[$barcode_index]);

                        $product = Product::where('barcode', $barcode)->firstOrNew();
                        $product->fill([
                            'brand_id'      => $brand_id,
                            'barcode'       => $barcode,
                            'sku'           => $sku,
                            'category'      => $category,
                            'type'          => $type,
                            'gender'        => $gender,
                            'count'         => $count,
                            'price'         => $price,
                            'min_price'     => $min_price,
                            'discount'      => $discount,
                            'mp_available'  => $mp_available,
                            'image'         => $image,
                        ])->save();

                        $code_compare = CodeCompare::where('product_id', $product->id)->firstOrNew();
                        $code_compare->product_id = $product->id;
                        if ($barcode) $code_compare->product_barcode = $barcode;
                        if ($ozon_barcode) $code_compare->ozon_barcode = $ozon_barcode;
                        if ($ozon_sku) $code_compare->ozon_sku = $ozon_sku;
                        if ($wb_barcode) $code_compare->wb_barcode = $wb_barcode;
                        if ($wb_sku) $code_compare->wb_sku = $wb_sku;
                        if ($yandex_barcode) $code_compare->yandex_barcode = $yandex_barcode;
                        if ($yandex_sku) $code_compare->yandex_sku = $yandex_sku;
                        $code_compare->save();

                        $processed++;
                    }
                }
            }

            if ($skipped) {
                Alert::error("Пропущено товаров - {$skipped}. Отсутствуют обязательный параметр - barcode");
            }
            if ($processed) {
                Toast::success("Импорт успешно завершён. Обработано товаров - {$processed}");
            }
        }
    }

    /**
     * Update product prices
     *
     * @param Request $request
     * @return void
     */
    public function managePrice(Request $request):void
    {
        $product = Product::find($request->id);
        $price = ProductPrice::where('product_id', $request->id)->firstOrNew();
        $current_price = (object)[
            'wb_price'              => $price->wb_price,
            'wb_discount'           => $price->wb_discount,
            'ozon_price'            => $price->ozon_price,
            'ozon_old_price'        => $price->ozon_old_price,
            'ya_market_price'       => $price->ya_market_price,
            'ya_market_old_price'   => $price->ya_market_old_price,
        ];
        $price->fill($request->product);
        $price->product_id = $request->id;
        $price->save();

        $ozon_update    = 'Нет';
        $wb_update      = 'Нет';
        $yandex_update  = 'Нет';

        // Если указан Ozon id и передана любая цена
        if (
            $product->code()?->ozon_id
            && (isset($request->product['ozon_price']) || isset($request->product['ozon_old_price']))
        ) {
            // Если цена не равна null и изменилась
            if (
                ($request->product['ozon_price'] != null && $current_price->ozon_price != $request->product['ozon_price']) ||
                ($request->product['ozon_old_price'] != null && $current_price->ozon_old_price != $request->product['ozon_old_price'])
            ) {
                $ozon = OrderSource::where('name', 'Ozon')->first();
                if ($ozon) {
                    $ozon_helper = new OzonHelper($ozon->token, $ozon->login);
                    $status = $ozon_helper->setPrice(
                        (int)$product->code()->ozon_id,
                        (string)$request->product['ozon_price'],
                        (string)$request->product['ozon_old_price']
                    );
                    if ($status) $ozon_update = 'Да';
                }
            }

        }
        // Если указан Wb sku и передана любая цена
        if (
            $product->code()?->wb_sku
            && (isset($request->product['wb_price']) || isset($request->product['wb_discount']))
        ) {
            // Если цена не равна null и изменилась
            if (
                ($request->product['wb_price'] != null && $current_price->wb_price != $request->product['wb_price']) ||
                ($request->product['wb_discount'] != null && $current_price->wb_discount != $request->product['wb_discount'])
            ) {
                Toast::success('Цена не равна null и изменилась');
                $wb = OrderSource::where('name', 'WildBerries')->first();
                if ($wb) {
                    $wb_helper = new WildberriesHelper($wb->token);
                    $status = $wb_helper->setPrice(
                        (int)$product->code()->wb_sku,
                        (int)$request->product['wb_price'],
                        (int)$request->product['wb_discount']
                    );
                    if ($status) $wb_update = 'Да';
                }
            }
        }
        // Если указан Yandex sku и передана любая цена
        if (
            $product->code()?->yandex_sku
            && (isset($request->product['ya_market_price']) || isset($request->product['ya_market_discount']))
        ) {
            // Если цена не равна null и изменилась
            if (
                ($request->product['ya_market_price'] != null && $current_price->ya_market_price != $request->product['ya_market_price']) ||
                ($request->product['ya_market_old_price'] != null && $current_price->ya_market_old_price != $request->product['ya_market_old_price'])
            ) {
                $yandex = OrderSource::where('name', 'Яндекс.Маркет')->first();
                if ($yandex) {
                    $yandex_helper = new YandexMarketHelper($yandex->token);
                    $data = [
                        'offerId' => $product->code()?->yandex_sku,
                        'price' => [
                            'value'         => (int)$request->product['ya_market_price'],
                            'currencyId'    => 'RUR'
                        ]
                    ];
                    if ($request->product['ya_market_old_price'] && $request->product['ya_market_old_price'] > $request->product['ya_market_price']) {
                        $data['price']['discountBase'] = (int)$request->product['ya_market_old_price'];
                    }
                    $status = $yandex_helper->setPrice($data);
                    if ($status) $yandex_update = 'Да';
                }
            }
        }

        Alert::success('Цены успешно обновлены!');
        if ($ozon_update === 'Да') {
            Toast::success('Цена в Ozon обновлена');
        }
        if ($wb_update === 'Да') {
            Toast::success('Цена в WildBerries обновлена');
        }
        if ($yandex_update === 'Да') {
            Toast::success('Цена в Yandex.Market обновлена');
        }
    }

    /**
     * Update product prices
     *
     * @param Request $request
     * @return void
     */
    public function manageStock(Request $request):void
    {
        $product = Product::find($request->id);
        $stock = ProductStock::where('product_id', $request->id)->firstOrNew();
        $current_stock = (object)[
            'ozon_fbs'          => $stock->ozon_fbs,
            'wb_fbs'            => $stock->wb_fbs,
            'yandex_market_fbs' => $stock->yandex_market_fbs,
        ];
        $stock->fill($request->product);
        $stock->product_id = $request->id;
        $stock->save();

        $ozon_update    = 'Нет';
        $wb_update      = 'Нет';
        $yandex_update  = 'Нет';

        // Если указан Ozon id и передан остаток
        if (
            $product->code()?->ozon_id
            && (isset($request->product['ozon_fbs']))
        ) {
            // Если остаток не равен null и изменился
            if (
                $request->product['ozon_fbs'] != null
                && $current_stock->ozon_fbs != $request->product['ozon_fbs']
            ) {
                $ozon = OrderSource::where('name', 'Ozon')->first();
                if ($ozon) {
                    $ozon_helper = new OzonHelper($ozon->token, $ozon->login);
                    $status = $ozon_helper->setCount(
                        $product->code()->ozon_barcode,
                        (int)$product->code()->ozon_id,
                        (int)$request->product['ozon_fbs']
                    );
                    if ($status) $ozon_update = 'Да';
                }
            }

        }
        // Если указан wildBerries id и передан остаток
        if (
            $product->sku
            && (isset($request->product['wb_fbs']))
        ) {
            // Если остаток не равен null и изменился
            if (
                $request->product['wb_fbs'] != null
                && $current_stock->wb_fbs != $request->product['wb_fbs']
            ) {
                $wb = OrderSource::where('name', 'WildBerries')->first();
                if ($wb) {
                    $wb_helper = new WildberriesHelper($wb->token);
                    $status = $wb_helper->setCount(
                        $product->sku,
                        (int)$request->product['wb_fbs']
                    );
                    if ($status) $wb_update = 'Да';
                }
            }

        }
        // Если указан Yandex.Market id и передан остаток
        if (
            $product->codes()->yandex_sku
            && (isset($request->product['yandex_market_fbs']))
        ) {
            // Если остаток не равен null и изменился
            if (
                $request->product['yandex_market_fbs'] != null
                && $current_stock->yandex_market_fbs != $request->product['yandex_market_fbs']
            ) {
                $ym = OrderSource::where('name', 'Яндекс.Маркет')->first();
                if ($ym) {
                    $ym_helper = new YandexMarketHelper($ym->token);
                    $status = $ym_helper->setCount(
                        $product->codes()->yandex_sku,
                        (int)$request->product['yandex_market_fbs']
                    );
                    if ($status) $yandex_update = 'Да';
                }
            }

        }

        Alert::success('Остатки успешно обновлены!');
        if ($ozon_update === 'Да') {
            Toast::success('Остаток в Ozon обновлён');
        }
        if ($wb_update === 'Да') {
            Toast::success('Остаток в WildBerries обновлён');
        }
        if ($yandex_update === 'Да') {
            Toast::success('Остаток в Yandex.Market обновлён');
        }
    }

    private function priceFormat(string|int|null $price):?string
    {
        if ($price) return number_format($price, 0, '', ' ') . ' ₽';
        return null;
    }

    /**
     * @param array $data
     * @param int|null $index
     * @param int $type 0 = string, 1 = int, 2 = float, 3 = alphanumeric
     * @return string|int|float|null
     */
    private function processCellValue(array $data, int $index = null, int $type = 0):string|int|float|null
    {
        if (($index === 0 || $index) && isset($data[$index]) && $data[$index]) {
            if ($type === 1) {
                return (int)preg_replace("/[^0-9]/", '', $data[$index]);
            } elseif ($type === 2) {
                return (float)preg_replace("/[^0-9\.]/", '', $data[$index]);
            } elseif ($type === 3) {
                return preg_replace("/[^A-Za-z0-9]/", '', $data[$index]);
            } else {
                return preg_replace("/^[a-zа-яё\d]{1}[a-zа-яё\d\s]*[a-zа-яё\d]{1}$/i", '', $data[$index]);
            }
        }

        return null;
    }
}
