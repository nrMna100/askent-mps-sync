<?php

	namespace App\Orchid\Layouts\Product;

	use App\Orchid\Filters\Product\OzonArticleFilter;
    use App\Orchid\Filters\Product\ProductArticleFilter;
    use App\Orchid\Filters\Product\ProductBarcodeFilter;
    use App\Orchid\Filters\Product\QuickFilter;
    use App\Orchid\Filters\Product\WbArticleFilter;
    use App\Orchid\Filters\Product\YandexArticleFilter;
    use Orchid\Filters\Filter;
    use Orchid\Screen\Layouts\Selection;

    /**
     * @return Filter[]
     */
    class ProductSelection extends Selection
	{
        public function filters():iterable
        {
            return [
                QuickFilter::class,
                ProductArticleFilter::class,
                ProductBarcodeFilter::class,
                WbArticleFilter::class,
                OzonArticleFilter::class,
                YandexArticleFilter::class,
            ];
        }
	}
