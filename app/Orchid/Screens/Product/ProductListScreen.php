<?php

declare(strict_types=1);

namespace App\Orchid\Screens\Product;

use App\Models\CodeCompare;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\Link;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Components\Cells\Boolean;
use Orchid\Screen\Components\Cells\Currency;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Fields\Select;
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
            'products' => Product::filters()->paginate(20)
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
            ModalToggle::make('Импорт')
                ->modal('importModal')
                ->icon('cloud-upload')
                ->method('import'),
            Button::make('Экспорт')
                ->icon('cloud-download')
                ->method('export')
                ->rawClick(),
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
										<td>brand_id</td>
										<td>ID бренда (число)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>code</td>
										<td>Код товара (строка)</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>category</td>
										<td>Категория (стркоа)</td>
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
										<td>ozon_code</td>
										<td>Код товара для Ozon</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>wb_code</td>
										<td>Код товара для WildBerries</td>
										<td>Нет</td>
									</tr>
									<tr>
										<td>yandex_code</td>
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
            Layout::table('products', [
                TD::make('mp_available', 'Наличие')->usingComponent(Boolean::class)
                    ->width(100),
                TD::make('barcode', 'Артикул')
                    ->width(150),
                TD::make('brand_id', 'Бренд')
                    ->render(function ($product) {
                        return '<span style="color:'.$product->brand()->first()?->color.'" class="fw-bold">'.$product->brand()->first()?->name.'</span>';
                    })
                    ->width(120),
                TD::make('code', 'Код')
                    ->sort()
                    ->width(220),
                TD::make('category', 'Категория')
                    ->sort()
                    ->width(200),
                TD::make('type', 'Тип')
                    ->sort()
                    ->width(200),
                TD::make('gender', 'Пол')
                    ->width(150),
                TD::make('price', 'Цена')
                    ->sort()
                    ->width(150)
                    ->usingComponent(Currency::class, decimals: 0, decimal_separator: ',', thousands_separator: ' ', after: '₽'),
                TD::make('min_price', 'РРЦ')
                    ->sort()
                    ->width(150)
                    ->usingComponent(Currency::class, decimals: 0, decimal_separator: ',', thousands_separator: ' ', after: '₽'),
                TD::make('discount', 'Скидка')
                    ->width(150)
                    ->sort()
                    ->render(function ($product) {
                        return (int)$product->discount . '%';
                    }),
            ])
        ];
    }

    /**
     * Export products
     *
     * @param Request $request
     * @return IOFactory|null
     * @throws Exception
     */
    public function export(Request $request):?IOFactory
    {
        $products = Product::whereIn('supplier_id', $request->supplier_id ?? [])->get();

        if ($products) {
            $spreadsheet = new Spreadsheet();
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setCellValue('A1', 'is_available');
            $sheet->setCellValue('B1', 'name');
            $sheet->setCellValue('C1', 'category');
            $sheet->setCellValue('D1', 'merchant_code');
            $sheet->setCellValue('E1', 'merchant_price');
            $sheet->setCellValue('F1', 'merchant_rating');
            $sheet->setCellValue('G1', 'supplier_code');
            $sheet->setCellValue('H1', 'supplier_price');
            $sheet->setCellValue('I1', 'supplier_id');
            $sheet->setCellValue('J1', 'supplier_rating');
            $sheet->setCellValue('K1', 'income');

            $row = 2;
            foreach ($products as $product) {
                $sheet->setCellValue("A{$row}", $product->is_available);
                $sheet->setCellValue("B{$row}", $product->name);
                $sheet->setCellValue("C{$row}", $product->category);
                $sheet->setCellValue("D{$row}", $product->merchant_code);
                $sheet->setCellValue("E{$row}", $product->merchant_price);
                $sheet->setCellValue("F{$row}", $product->merchant_rating);
                $sheet->setCellValue("G{$row}", $product->supplier_code);
                $sheet->setCellValue("H{$row}", $product->supplier_price);
                $sheet->setCellValue("I{$row}", $product->supplier_id);
                $sheet->setCellValue("J{$row}", $product->supplier_rating);
                $sheet->setCellValue("K{$row}", $product->income);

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
                $brand_id_index = array_search('brand_id', $headers);
                $barcode_index = array_search('barcode', $headers);
                $code_index = array_search('code', $headers);
                $category_index = array_search('category', $headers);
                $type_index = array_search('type', $headers);
                $gender_index = array_search('gender', $headers);
                $count_index = array_search('count', $headers);
                $price_index = array_search('price', $headers);
                $min_price_index = array_search('min_price', $headers);
                $discount_index = array_search('discount', $headers);
                $mp_available_index = array_search('mp_available', $headers);
                $ozon_code_index = array_search('ozon_code', $headers);
                $wb_code_index = array_search('wb_code', $headers);
                $yandex_code_index = array_search('yandex_code', $headers);


                foreach ($rows as $row) {
                    if ( !$barcode_index || !$row[$barcode_index] ) {
                        $skipped++;
                    }
                    else {
                        $brand_id       = (int)preg_replace("/[^0-9]/", '', $row[$brand_id_index]);
                        $barcode        = (int)preg_replace("/[^0-9]/", '', $row[$barcode_index]);
                        $code           = preg_replace("/^[a-zа-яё\d]{1}[a-zа-яё\d\s]*[a-zа-яё\d]{1}$/i", '', $row[$code_index]);
                        $category       = preg_replace("/^[a-zа-яё\d]{1}[a-zа-яё\d\s]*[a-zа-яё\d]{1}$/i", '', $row[$category_index]);
                        $type           = preg_replace("/^[a-zа-яё\d]{1}[a-zа-яё\d\s]*[a-zа-яё\d]{1}$/i", '', $row[$type_index]);
                        $gender         = $row[$gender_index] ? preg_replace("/[^A-Za-z0-9]/", '', $row[$gender_index]) : null;
                        $count          = (int)preg_replace("/[^0-9\.]/", '', $row[$count_index]);
                        $price          = (float)preg_replace("/[^0-9\.]/", '', $row[$price_index]);
                        $min_price      = (float)preg_replace("/[^0-9\.]/", '', $row[$min_price_index]);
                        $discount       = (float)preg_replace("/[^0-9\.]/", '', $row[$discount_index]);
                        $mp_available   = (boolean)preg_replace("/[^0-9\.]/", '', $row[$mp_available_index]);

                        $ozon_code      = $ozon_code_index && $row[$ozon_code_index] ? preg_replace("/^[a-zа-яё\d]{1}[a-zа-яё\d\s]*[a-zа-яё\d]{1}$/i", '', $row[$ozon_code_index]) : null;
                        $wb_code        = $wb_code_index && $row[$wb_code_index] ? preg_replace("/^[a-zа-яё\d]{1}[a-zа-яё\d\s]*[a-zа-яё\d]{1}$/i", '', $row[$wb_code_index]) : null;
                        $yandex_code    = $yandex_code_index && $row[$yandex_code_index] ? preg_replace("/^[a-zа-яё\d]{1}[a-zа-яё\d\s]*[a-zа-яё\d]{1}$/i", '', $row[$yandex_code_index]) : null;

                        $product = Product::where('barcode', $barcode)->firstOrNew();
                        $product->fill([
                            'brand_id'      => $brand_id,
                            'barcode'       => $barcode,
                            'code'          => $code,
                            'category'      => $category,
                            'type'          => $type,
                            'gender'        => $gender,
                            'count'         => $count,
                            'price'         => $price,
                            'min_price'     => $min_price,
                            'discount'      => $discount,
                            'mp_available'  => $mp_available,
                        ])->save();

                        $code_compare = CodeCompare::where('product_id', $product->id)->firstOrNew();
                        $code_compare->product_id = $product->id;
                        $code_compare->product_code = $code;
                        if ($ozon_code) $code_compare->ozon = $ozon_code;
                        if ($wb_code) $code_compare->wb = $wb_code;
                        if ($yandex_code) $code_compare->yandex = $yandex_code;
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
}
