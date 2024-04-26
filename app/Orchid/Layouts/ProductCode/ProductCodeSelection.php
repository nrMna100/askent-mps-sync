<?php

	namespace App\Orchid\Layouts\ProductCode;

	use App\Orchid\Filters\ProductCode\ProductCompareFilter;
    use Orchid\Screen\Layouts\Selection;

    class ProductCodeSelection extends Selection
	{
        public function filters():iterable
        {
            return [
                ProductCompareFilter::class
            ];
        }
	}
