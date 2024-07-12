<?php

	namespace App\Orchid\Layouts\Product;

	use Illuminate\Support\Carbon;
    use Orchid\Screen\Components\Cells\DateTimeSplit;
    use Orchid\Screen\Layouts\Table;
    use Orchid\Screen\TD;

    class ProductStockLayout extends Table
	{
        /**
         * Data source.
         *
         * The name of the key to fetch it from the query.
         * The results of which will be elements of the table.
         *
         * @var string
         */
        protected $target = 'stock';

        /**
         * Get the table cells to be displayed.
         *
         * @return TD[]
         */
        protected function columns(): iterable
        {
            return [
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
                    ->sort()
                    ->width(150),
                TD::make('ozon_fbs', 'FBS (Ozon)')
                    ->sort()
                    ->width(150),
                TD::make('yandex_market_fbs_reserved', 'Резерв (ЯМ)')
                    ->sort()
                    ->width(150),
                TD::make('yandex_market_fbs', 'FBS (ЯМ)')
                    ->sort()
                    ->width(150),
                TD::make('updated_at', 'Дата обновления')
                    ->usingComponent(DateTimeSplit::class)
                    ->align(TD::ALIGN_RIGHT)
                    ->width(200)
            ];
        }
	}
