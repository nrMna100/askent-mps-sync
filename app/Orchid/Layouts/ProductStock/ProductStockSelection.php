<?php

	namespace App\Orchid\Layouts\ProductStock;

	use App\Orchid\Filters\ProductStock\ProductBarcodeFilter;
    use Orchid\Screen\Layouts\Selection;

    class ProductStockSelection extends Selection
	{
        public function filters():iterable
        {
            return [
                ProductBarcodeFilter::class
            ];
        }
	}
