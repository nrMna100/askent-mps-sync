<?php

	namespace App\Orchid\Layouts\Product;

    use App\Orchid\Fields\LinkWithHTML;
    use Orchid\Screen\Layouts\Table;
    use Orchid\Screen\TD;

    class ProductCommonListLayout extends Table
	{
        /**
         * Data source.
         *
         * The name of the key to fetch it from the query.
         * The results of which will be elements of the table.
         *
         * @var string
         */
        protected $target = 'products';

        protected $template = 'product.common_table';

        /**
         * Get the table cells to be displayed.
         *
         * @return TD[]
         */
        protected function columns(): iterable
        {
            return [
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
                    ->render(function ($product){
                        if ($product->min_price && $product->min_price !== 'NULL') {
                            return number_format($product->min_price, 0, '', ' ') . ' ₽';
                        }
                        return null;
                    })
                    ->width(150),
                TD::make('id', '')->render(function($product){
                    return LinkWithHTML::make(
                        '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-box-arrow-up-right" viewBox="0 0 16 16">
                                <path fill-rule="evenodd" d="M8.636 3.5a.5.5 0 0 0-.5-.5H1.5A1.5 1.5 0 0 0 0 4.5v10A1.5 1.5 0 0 0 1.5 16h10a1.5 1.5 0 0 0 1.5-1.5V7.864a.5.5 0 0 0-1 0V14.5a.5.5 0 0 1-.5.5h-10a.5.5 0 0 1-.5-.5v-10a.5.5 0 0 1 .5-.5h6.636a.5.5 0 0 0 .5-.5"/>
                                <path fill-rule="evenodd" d="M16 .5a.5.5 0 0 0-.5-.5h-5a.5.5 0 0 0 0 1h3.793L6.146 9.146a.5.5 0 1 0 .708.708L15 1.707V5.5a.5.5 0 0 0 1 0z"/>
                              </svg>'
                        )
                        ->href("https://www.wildberries.ru/catalog/{$product->codes()?->wb_id}/detail.aspx");
                })
                    ->style('background-color: #f8d7da;'),
                TD::make('id', 'FBO')->render(function($product) {
                    return isset($product->stocks()?->wb_fbo['quantity']) ? $product->stocks()->wb_fbo['quantity'] : null;
                })
                    ->style('background-color: #f8d7da;'),
                TD::make('id', 'FBS')->render(function($product) {
                    return $product->stocks()?->wb_fbs;
                })
                    ->style('background-color: #f8d7da;'),
                TD::make('id', 'Цена')
                    ->render(function ($product){
                        if ($product->prices()?->wb_price && $product->prices()?->wb_price !== 'NULL') {
                            return number_format($product->prices()->wb_price, 0, '', ' ') . ' ₽';
                        }
                        return null;
                    })
                    ->style('background-color: #f8d7da;'),
                TD::make('id', '')->render(function($product){
                    return LinkWithHTML::make(
                        '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-box-arrow-up-right" viewBox="0 0 16 16">
                                <path fill-rule="evenodd" d="M8.636 3.5a.5.5 0 0 0-.5-.5H1.5A1.5 1.5 0 0 0 0 4.5v10A1.5 1.5 0 0 0 1.5 16h10a1.5 1.5 0 0 0 1.5-1.5V7.864a.5.5 0 0 0-1 0V14.5a.5.5 0 0 1-.5.5h-10a.5.5 0 0 1-.5-.5v-10a.5.5 0 0 1 .5-.5h6.636a.5.5 0 0 0 .5-.5"/>
                                <path fill-rule="evenodd" d="M16 .5a.5.5 0 0 0-.5-.5h-5a.5.5 0 0 0 0 1h3.793L6.146 9.146a.5.5 0 1 0 .708.708L15 1.707V5.5a.5.5 0 0 0 1 0z"/>
                              </svg>'
                    )
                        ->href("#");
                })
                    ->style('background-color: #c5e8ef;'),
                TD::make('id', 'FBO')->render(function($product) {
                    return $product->stocks()?->ozon_fbo;
                })
                    ->style('background-color: #c5e8ef;'),
                TD::make('id', 'FBS')->render(function($product) {
                    return $product->stocks()?->ozon_fbs;
                })
                    ->style('background-color: #c5e8ef;'),
                TD::make('id', 'Цена')
                    ->render(function ($product){
                        if ($product->prices()?->ozon_price && $product->prices()?->ozon_price !== 'NULL') {
                            return number_format($product->prices()->ozon_price, 0, '', ' ') . ' ₽';
                        }
                        return null;
                    })
                    ->style('background-color: #c5e8ef;'),
                TD::make('id', '')->render(function($product){
                    return LinkWithHTML::make(
                        '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-box-arrow-up-right" viewBox="0 0 16 16">
                                <path fill-rule="evenodd" d="M8.636 3.5a.5.5 0 0 0-.5-.5H1.5A1.5 1.5 0 0 0 0 4.5v10A1.5 1.5 0 0 0 1.5 16h10a1.5 1.5 0 0 0 1.5-1.5V7.864a.5.5 0 0 0-1 0V14.5a.5.5 0 0 1-.5.5h-10a.5.5 0 0 1-.5-.5v-10a.5.5 0 0 1 .5-.5h6.636a.5.5 0 0 0 .5-.5"/>
                                <path fill-rule="evenodd" d="M16 .5a.5.5 0 0 0-.5-.5h-5a.5.5 0 0 0 0 1h3.793L6.146 9.146a.5.5 0 1 0 .708.708L15 1.707V5.5a.5.5 0 0 0 1 0z"/>
                              </svg>'
                    )
                        ->href("#");
                })
                    ->style('background-color: #fff3cd;'),
                TD::make('id', 'Резерв')->render(function($product) {
                    return $product->stocks()?->yandex_market_fbs_reserved;
                })
                    ->style('background-color: #fff3cd;'),
                TD::make('id', 'FBS')->render(function($product) {
                    return $product->stocks()?->yandex_market_fbs;
                })
                    ->style('background-color: #fff3cd;'),
                TD::make('id', 'Цена')
                    ->render(function ($product){
                        if ($product->prices()?->ya_market_price && $product->prices()?->ya_market_price !== 'NULL') {
                            return number_format($product->prices()->ya_market_price, 0, '', ' ') . ' ₽';
                        }
                        return null;
                    })
                    ->style('background-color: #fff3cd;'),
            ];
        }
	}
