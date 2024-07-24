<?php

	namespace App\Orchid\Layouts\ProductCode;

    use App\Orchid\Filters\Product\ProductCode\OzonArticleFilter;
    use App\Orchid\Filters\Product\Common\ProductArticleFilter;
    use App\Orchid\Filters\Product\ProductCode\OzonBarcodeFilter;
    use App\Orchid\Filters\Product\ProductCode\OzonIdFilter;
    use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
    use App\Orchid\Filters\Product\ProductCode\WbBarcodeFilter;
    use App\Orchid\Filters\Product\ProductCode\WbIdFilter;
    use App\Orchid\Filters\Product\ProductCode\YandexBarcodeFilter;
    use App\Orchid\Filters\Product\ProductCode\YandexSkuFilter;
    use App\Orchid\Filters\Product\WbArticleFilter;
    use App\Orchid\Filters\Product\YandexArticleFilter;
    use Orchid\Screen\Layouts\Selection;

    class ProductCodeSelection extends Selection
	{
        public function filters():iterable
        {
            return [
                ProductArticleFilter::class,
                ProductBarcodeFilter::class,
                WbArticleFilter::class,
                WbBarcodeFilter::class,
                WbIdFilter::class,
                OzonArticleFilter::class,
                OzonBarcodeFilter::class,
                OzonIdFilter::class,
                YandexArticleFilter::class,
                YandexBarcodeFilter::class,
                YandexSkuFilter::class,
            ];
        }
	}
