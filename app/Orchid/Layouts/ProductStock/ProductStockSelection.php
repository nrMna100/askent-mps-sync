<?php

	namespace App\Orchid\Layouts\ProductStock;

	use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
    use App\Orchid\Filters\Product\Common\ProductArticleFilter;
    use Orchid\Screen\Layouts\Selection;

    class ProductStockSelection extends Selection
	{
        public function filters():iterable
        {
            return [
                ProductArticleFilter::class,
                ProductBarcodeFilter::class,
            ];
        }
	}
