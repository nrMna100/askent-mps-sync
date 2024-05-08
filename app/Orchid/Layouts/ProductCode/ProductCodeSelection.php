<?php

	namespace App\Orchid\Layouts\ProductCode;

	use App\Orchid\Filters\Product\OzonBarcodeFilter;
    use App\Orchid\Filters\Product\OzonSkuFilter;
    use App\Orchid\Filters\Product\ProductBarcodeFilter;
    use App\Orchid\Filters\Product\ProductSkuFilter;
    use App\Orchid\Filters\Product\WbBarcodeFilter;
    use App\Orchid\Filters\Product\WbSkuFilter;
    use App\Orchid\Filters\Product\YandexBarcodeFilter;
    use App\Orchid\Filters\Product\YandexSkuFilter;
    use App\Orchid\Filters\ProductCode\ProductCompareFilter;
    use Orchid\Screen\Layouts\Selection;

    class ProductCodeSelection extends Selection
	{
        public function filters():iterable
        {
            return [
                ProductCompareFilter::class,
                ProductBarcodeFilter::class,
                ProductSkuFilter::class,
                WbBarcodeFilter::class,
                WbSkuFilter::class,
                OzonBarcodeFilter::class,
                OzonSkuFilter::class,
                YandexBarcodeFilter::class,
                YandexSkuFilter::class
            ];
        }
	}
