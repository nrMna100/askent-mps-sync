<?php

namespace App\Orchid\Screens\Product;

use App\Models\ProductStockTransaction;
use App\Orchid\Fields\LinkWithHTML;
use App\Orchid\Filters\Product\Common\ProductArticleFilter;
use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
use App\Orchid\Layouts\ProductStockTransaction\ProductStockTransactionSelection;
use Orchid\Screen\Actions\Button;
use Orchid\Screen\Components\Cells\Boolean;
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
                ->defaultSort('mp_initiated_block', 'DESC')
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

                TD::make('wb_mp_stock', 'Остатки WB')
                    ->render(function ($product_stock_transaction) {
                        return "<span class='text-muted d-block fw-bold'>CRM: {$product_stock_transaction->product_stocks()->wb_fbs}</span>
                                <span class='text-muted d-block fw-bold'>MP: {$product_stock_transaction->wb_mp_stock}</span>";
                    }),

                TD::make('wb_is_updated', 'Остатки WB обновлены')
                    ->usingComponent(Boolean::class),

                TD::make('ozon_mp_stock', 'Остатки OZON')
                    ->render(function ($product_stock_transaction) {
                        return "<span class='text-muted d-block fw-bold'>CRM: {$product_stock_transaction->product_stocks()->ozon_fbs}</span>
                                <span class='text-muted d-block fw-bold'>MP: {$product_stock_transaction->ozon_mp_stock}</span>";
                    }),

                TD::make('ozon_is_updated', 'Остатки OZON обновлены')
                    ->usingComponent(Boolean::class),

                TD::make('yandex_market_mp_stock', 'Остатки YANDEX')
                    ->render(function ($product_stock_transaction) {
                        return "<span class='text-muted d-block fw-bold'>CRM: {$product_stock_transaction->product_stocks()->yandex_market_fbs}</span>
                                <span class='text-muted d-block fw-bold'>MP: {$product_stock_transaction->yandex_market_mp_stock}</span>";
                    }),

                TD::make('yandex_market_is_updated', 'Остатки YANDEX обновлены')
                    ->usingComponent(Boolean::class),

                TD::make('extra_info', 'Доп. информация')
                    ->render(function ($product_stock_transaction) {
                        $result = "";

                        if ($product_stock_transaction->is_processing) {
                            $result .= "<span class='text-muted d-block'>Транзакция находится в процессе проставления остатков...</span>";
                        }

                        if ($product_stock_transaction->mp_initiated_block) {
                            $result .= "<span class='text-muted d-block'>Инициатор блокировки: <span class='fw-bold text-uppercase'>{$product_stock_transaction->mp_initiated_block}</span></span>";
                        }

                        if ($product_stock_transaction->transaction_initiator) {
                            $result .= "<span class='text-muted d-block'>Инициатор транзакции: <span class='fw-bold text-uppercase'>{$product_stock_transaction->transaction_initiator}</span></span>";
                        }

                        if ($product_stock_transaction->transaction_initiator) {
                            $result .= "<span class='text-muted d-block'>Остаток инициатора транзакции: <span class='fw-bold text-uppercase'>{$product_stock_transaction->transaction_initiator_stock}</span></span>";
                        }

                        return $result;
                    }),

                TD::make('actions', 'Действия')
                    ->render(function ($product_stock_transaction) {
                        return Button::make('Удалить транзакцию')
                            ->icon('trash')
                            ->confirm("Вы уверены, что хотите удалить транзакцию c артикулом {$product_stock_transaction->product()->article}?")
                            ->method('deleteTransaction', [
                                'id' => $product_stock_transaction->id,
                            ])
                            ->type(Color::ERROR);
                    })
            ])
        ];
    }

    public function deleteTransaction($id)
    {
        $product_stock_transaction = ProductStockTransaction::find($id);
        $product_stock_transaction->delete();

        Alert::success("Транзакция с артикулом {$product_stock_transaction->product()->article} была успешно удалена");
    }
}
