<?php

namespace App\Orchid\Screens\Product;

use App\Helpers\CommonHelper;
use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductCode;
use App\Models\ProductUnsyncWbCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Fields\Group;
use Orchid\Screen\Fields\Select;
use Orchid\Screen\Screen;
use Orchid\Support\Color;
use Orchid\Support\Facades\Alert;
use Orchid\Support\Facades\Layout;
use Orchid\Support\Facades\Toast;

class ProductCompareArticlesScreen extends Screen
{
    public function query(): iterable
    {
        return [];
    }

    public function name(): ?string
    {
        return 'Сопоставить артикулы 1С и WB';
    }

    public function commandBar(): iterable
    {
        return [Button::make('Импортировать несопоставленные артикулы с WB')
            ->icon("arrow-down-circle")
            ->method('importUnsyncWbArticles')];
    }

    public function layout(): iterable
    {
        return [
            Layout::rows([
                Group::make([
                    Select::make('article')
                        ->fromQuery(Product::whereIn('id', ProductCode::where('wb_article', null)->pluck('product_id')->toArray()), 'article')
                        ->help('Выберите артикул 1С для сопоставления')
                        ->title('Артикул 1C'),
                    Select::make('wb_article')
                        ->fromModel(ProductUnsyncWbCode::class, 'wb_article')
                        ->help('Выберите артикул WB для сопоставления')
                        ->title('Артикул WB')
                ]),
                Button::make('Сопоставить артикулы')
                    ->type(Color::DEFAULT)
                    ->method('syncArticles')
            ])
        ];
    }

    public function syncArticles(Request $request): void
    {
        $product = Product::find($request->article);
        $product_unsync_wb_article = ProductUnsyncWbCode::find($request->wb_article);

        if (is_null($product) && is_null($product_unsync_wb_article)) {
            Toast::error("Артикул 1С и артикул WB не указаны")->autoHide(false);;
            return;
        }

        if (is_null($product)) {
            Toast::error("Артикул 1С не указан")->autoHide(false);;
            return;
        }

        if (is_null($product_unsync_wb_article)) {
            Toast::error("Артикул WB не указан")->autoHide(false);;
            return;
        }

        $product->update(['barcode' => $product_unsync_wb_article->wb_barcode]);
        $product->codes()->update([
            'wb_article' => $product_unsync_wb_article->wb_article,
            'wb_barcode' => $product_unsync_wb_article->wb_barcode,
            'wb_id' => $product_unsync_wb_article->wb_id,
        ]);

        Toast::success("Артикул 1С «{$product->article}» успешно сопоставлен с артикулом WB «{$product_unsync_wb_article->wb_article}»!")->autoHide(false);;
        $product_unsync_wb_article->delete();

        $this->importProductCodes([$product->id]);
    }

    public function importProductCodes(?array $product_ids = null): void
    {
        $success_messages = [];
        $error_messages = [];

        foreach (OrderSource::all() as $source) {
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

    public function importUnsyncWbArticles()
    {
        try {
            $wb = OrderSource::where('name', 'WildBerries')->first();
            $wb_helper = new WildberriesHelper($wb->token);
            $wb_helper->importUnsyncCodes();

            Toast::success("Несопоставленные артикулы WB успешно импортированы!")->autoHide(false);;
        } catch (\Throwable $e) {
            Log::error(CommonHelper::write_error($e));
            Toast::error("Не удалось импортировать несопоставленные артикулы WB!")->autoHide(false);;
        }
    }
}
