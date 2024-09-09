<?php

	namespace App\Orchid\Layouts\Product;

	use App\Orchid\Filters\Product\QuickFilter;
    use Orchid\Filters\Filter;
    use Orchid\Screen\Layouts\Selection;

    class ProductQuickFilters extends Selection
	{
        public $template = 'product.quick_filters';

        /**
         * @return Filter[]
         */
        public function filters(): iterable
        {
            return [
                QuickFilter::class
            ];
        }
	}
