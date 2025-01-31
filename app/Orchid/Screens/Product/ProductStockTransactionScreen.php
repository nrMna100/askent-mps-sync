<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductStockTransaction;
use App\Orchid\Fields\LinkWithHTML;
use App\Orchid\Filters\Product\Common\ProductArticleFilter;
use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
use App\Orchid\Layouts\ProductStockTransaction\ProductStockTransactionSelection;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Screen;
use Orchid\Screen\TD;
use Orchid\Support\Color;
use Orchid\Support\Facades\Alert;
use Orchid\Support\Facades\Layout;

class ProductStockTransactionScreen extends Screen
{
    public function query(): iterable
    {
        return [
            'product_stock_transactions' => ProductStockTransaction::filters([
                ProductArticleFilter::class,
                ProductBarcodeFilter::class,
            ])
                ->defaultSort('updated_at', 'DESC')
                ->paginate(20)
        ];
    }

    public function name(): ?string
    {
        return 'Список транзакций остатков';
    }

    public function commandBar(): iterable
    {
        return [];
    }

    public function layout(): iterable
    {
        return [
            ProductStockTransactionSelection::class,
            Layout::table('product_stock_transactions', [
                TD::make('product_id', 'Артикул')
                    ->render(function ($product_stock_transaction) {
                        $product = $product_stock_transaction->product();
                        $product_codes = "<span class='mb-0 text-capitalize fw-bold'>{$product->article}";
                        if ($product->barcode) $product_codes .= "<span class='text-muted d-block'>{$product->barcode}</span>";
                        $product_codes .= "</span>";

                        return LinkWithHTML::make($product_codes)
                            ->route('platform.products.info', ['product_id' => $product->id])->style("user-select: auto");
                    }),

                TD::make('dates', 'Даты')
                    ->render(function ($product_stock_transaction) {
                        $result = "<span class='text-muted d-block'>Дата создания: <span class='fw-bold'>{$product_stock_transaction->created_at}</span></span>
                                   <span class='text-muted d-block'>Дата обновления: <span class='fw-bold'>{$product_stock_transaction->updated_at}</span></span>";

                        if ($product_stock_transaction->blocked_at) {
                            $result .= "<span class='text-danger d-block'>Дата начала блокировки: <span class='fw-bold'>{$product_stock_transaction->blocked_at}</span></span>";
                        }

                        return $result;
                    }),

                TD::make('wb_mp_stock', 'Остаток WB')
                    ->render(function ($product_stock_transaction) {
                        return "<span class='text-muted d-block fw-bold'>CRM: {$product_stock_transaction->product_stocks()->wb_fbs}</span>
                                <span class='text-muted d-block fw-bold'>MP: {$product_stock_transaction->wb_mp_stock}</span>";
                    }),

                TD::make('ozon_mp_stock', 'Остаток OZON')
                    ->render(function ($product_stock_transaction) {
                        return "<span class='text-muted d-block fw-bold'>CRM: {$product_stock_transaction->product_stocks()->ozon_fbs}</span>
                                <span class='text-muted d-block fw-bold'>MP: {$product_stock_transaction->ozon_mp_stock}</span>";
                    }),

                TD::make('yandex_market_mp_stock', 'Остаток YANDEX')
                    ->render(function ($product_stock_transaction) {
                        return "<span class='text-muted d-block fw-bold'>CRM: {$product_stock_transaction->product_stocks()->yandex_market_fbs}</span>
                                <span class='text-muted d-block fw-bold'>MP: {$product_stock_transaction->yandex_market_mp_stock}</span>";
                    }),

                TD::make('stocks_are_updated', 'Остатки обновлены')
                    ->render(function ($product_stock_transaction) {
                        $dot_class = $product_stock_transaction->stocks_are_updated ? 'text-success' : 'text-danger';
                        $result = "<span class='fw-bold {$dot_class}'>●</span>";

                        if (!$product_stock_transaction->stocks_are_updated) {
                            $result .= "<span class='text-muted d-block'>Инициатор блокировки: <span class='fw-bold text-uppercase'>{$product_stock_transaction->mp_initiated_block}</span></span>";
                        }

                        return $result;
                    }),

                TD::make('actions', 'Действия')
                    ->render(function ($product_stock_transaction) {
                        return Button::make('Удалить транзакцию')
                            ->icon('trash')
                            ->confirm("Вы уверены, что хотите удалить транзакцию c артикулом {$product_stock_transaction->product()->article}?")
                            ->method('delete_record', [
                                'id' => $product_stock_transaction->id,
                            ])
                            ->type(Color::ERROR);
                    })
            ])
        ];
    }

    public function delete_record($id)
    {
        $product_stock_transaction = ProductStockTransaction::find($id);
        $product_stock_transaction->delete();

        Alert::success("Транзакция с артикулом {$product_stock_transaction->product()->article} была успешно удалена");
    }
}
