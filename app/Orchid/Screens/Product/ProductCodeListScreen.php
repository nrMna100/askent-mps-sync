<?php

namespace App\Orchid\Screens\Product;

use App\Helpers\CommonHelper;
use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use App\Models\ProductCode;
use App\Orchid\Filters\Product\Common\ProductArticleFilter;
use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
use App\Orchid\Filters\Product\ProductCode\OzonArticleFilter;
use App\Orchid\Filters\Product\ProductCode\OzonBarcodeFilter;
use App\Orchid\Filters\Product\ProductCode\OzonIdFilter;
use App\Orchid\Filters\Product\ProductCode\OzonSkuFilter;
use App\Orchid\Filters\Product\ProductCode\WbBarcodeFilter;
use App\Orchid\Filters\Product\ProductCode\WbIdFilter;
use App\Orchid\Filters\Product\ProductCode\YandexBarcodeFilter;
use App\Orchid\Filters\Product\ProductCode\YandexSkuFilter;
use App\Orchid\Filters\Product\WbArticleFilter;
use App\Orchid\Filters\Product\YandexArticleFilter;
use App\Orchid\Layouts\ProductCode\ProductCodeSelection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Orchid\Screen\Action;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Actions\DropDown;
use Orchid\Screen\Actions\ModalToggle;
use Orchid\Screen\Fields\Input;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Color;
use Orchid\Support\Facades\Alert;
use Orchid\Support\Facades\Layout;
use ReflectionException;

class ProductCodeListScreen extends Screen
{
    /**
     * Fetch data to be displayed on the screen.
     *
     * @return array
     */
    public function query(): iterable
    {
        return [
            'product_codes' => ProductCode::filters([
                ProductArticleFilter::class,
                ProductBarcodeFilter::class,
                WbArticleFilter::class,
                WbBarcodeFilter::class,
                WbIdFilter::class,
                OzonArticleFilter::class,
                OzonBarcodeFilter::class,
                OzonIdFilter::class,
                OzonSkuFilter::class,
                YandexArticleFilter::class,
                YandexBarcodeFilter::class,
                YandexSkuFilter::class,
            ])
                ->defaultSort('updated_at', 'DESC')
                ->paginate(20)
        ];
    }

    /**
     * The name of the screen displayed in the header.
     *
     * @return string|null
     */
    public function name(): ?string
    {
        return 'Сопоставление кодов';
    }

    /**
     * The screen's action buttons.
     *
     * @return Action[]
     */
    public function commandBar(): iterable
    {
        return [
            DropDown::make()
                ->icon('three-dots-vertical')
                ->list([
                    Button::make('Импортировать коды')
                        ->icon('cloud-download')
                        ->method('importProductCodes')
                ])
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
            ProductCodeSelection::class,
            Layout::modal('updateCodesModal', [
                Layout::rows([
                    Input::make('code.wb_article')
                        ->title('Артикул WB'),
                    Input::make('code.wb_barcode')
                        ->title('Штрихкод WB'),
                    Input::make('code.wb_id')
                        ->title('ID WB'),
                    Input::make('code.ozon_article')
                        ->title('Артикул OZON'),
                    Input::make('code.ozon_barcode')
                        ->title('Штрихкод OZON'),
                    Input::make('code.ozon_id')
                        ->title('ID OZON'),
                    Input::make('code.ozon_sku')
                        ->title('SKU OZON'),
                    Input::make('code.yandex_article')
                        ->title('Артикул YM'),
                    Input::make('code.yandex_barcode')
                        ->title('Штрихкод YM'),
                    Input::make('code.yandex_sku')
                        ->title('SKU YM'),
                ])
            ])
                ->title('Добавление бренда')
                ->applyButton('Сохранить')
                ->async('asyncGetCodes'),
            Layout::table('product_codes', [
                TD::make('main', 'Основные данные')
                    ->render(function ($product_code) {
                        $data = "<span class='mb-0'>Артикул 1С - " . ($product_code->product()->article ?? 'NULL');
                        $data .= "<span class='text-muted d-block'>Штрихкод - " . ($product_code->product()->barcode ?? 'NULL') . "</span>";
                        $data .= "</span>";

                        return $data;
                    }),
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
                TD::make('actions', 'Действия')
                    ->render(function ($product_code) {
                        return DropDown::make()
                            ->icon('three-dots-vertical')
                            ->list([
                                ModalToggle::make('Отредактировать')
                                    ->modalTitle("Редактирование кодов товара «{$product_code->product()->article}»")
                                    ->modal('updateCodesModal')
                                    ->method('updateCodes')
                                    ->icon('pencil')
                                    ->asyncParameters([
                                        'id' => $product_code->id
                                    ]),
                                Button::make('Импортировать коды')
                                    ->icon('cloud-download')
                                    ->method('importProductCodes')
                                    ->parameters([
                                        "product_ids" => [$product_code->product_id]
                                    ])
                            ]);
                    })
                    ->width(150)
                    ->align(TD::ALIGN_RIGHT),
            ])
        ];
    }

    public function asyncGetCodes(Request $request): array
    {
        $product_codes = ProductCode::find($request->id);

        if ($product_codes) {
            return [
                'code' => [
                    'wb_article' => $product_codes->wb_article,
                    'wb_barcode' => $product_codes->wb_barcode,
                    'wb_id' => $product_codes->wb_id,
                    'ozon_article' => $product_codes->ozon_article,
                    'ozon_barcode' => $product_codes->ozon_barcode,
                    'ozon_id' => $product_codes->ozon_id,
                    'ozon_sku' => $product_codes->ozon_sku,
                    'yandex_article' => $product_codes->yandex_article,
                    'yandex_barcode' => $product_codes->yandex_barcode,
                    'yandex_sku' => $product_codes->yandex_sku,
                ]
            ];
        }

        return [];
    }

    public function updateCodes(Request $request): void
    {
        if ($request->id) {
            $productCodes = ProductCode::find($request->id);
            $productCodes->update($request->code);
            Alert::success('Коды успешно изменены');
        }
    }

    public function importProductCodes(Request $request): void
    {
        $success_messages = [];
        $error_messages = [];

        foreach (OrderSource::all() as $source) {
            if ($source->name === 'WildBerries') {
                try {
                    $helper = new WildberriesHelper($source->token);
                    $helper->importCodesFromMps($request->product_ids);
                    $success_messages[] = "Коды успешно импортированы с WB";
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $error_messages[] = "Не удалось импортировать коды с WB";
                }
            }

            if ($source->name === 'Ozon') {
                try {
                    $helper = new OzonHelper($source->token, $source->login);
                    $helper->importCodesFromMps($request->product_ids);
                    $success_messages[] = "Коды успешно импортированы с OZON";
                } catch (\Throwable $e) {
                    Log::error(CommonHelper::write_error($e));
                    $error_messages[] = "Не удалось импортировать коды с OZON";
                }
            }

            if ($source->name === 'Яндекс.Маркет') {
                try {
                    $helper = new YandexMarketHelper($source->token, $source->login);
                    $helper->importCodesFromMps($request->product_ids);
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
}
