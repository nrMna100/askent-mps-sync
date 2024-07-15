<?php

	namespace App\Orchid\Layouts\ProductCode;

	use App\Orchid\Filters\Product\OzonBarcodeFilter;
    use App\Orchid\Filters\Product\OzonIdFilter;
    use App\Orchid\Filters\Product\OzonSkuFilter;
    use App\Orchid\Filters\Product\ProductCode\ProductBarcodeFilter;
    use App\Orchid\Filters\Product\ProductCode\ProductSkuFilter;
    use App\Orchid\Filters\Product\WbBarcodeFilter;
    use App\Orchid\Filters\Product\WbIdFilter;
    use App\Orchid\Filters\Product\WbSkuFilter;
    use App\Orchid\Filters\Product\YandexBarcodeFilter;
    use App\Orchid\Filters\Product\YandexSkuFilter;
    use Orchid\Screen\Layouts\Selection;

    class ProductCodeSelection extends Selection
	{
        public function filters():iterable
        {
            return [
                ProductBarcodeFilter::class,
                ProductSkuFilter::class,
                WbBarcodeFilter::class,
                WbSkuFilter::class,
                WbIdFilter::class,
                OzonBarcodeFilter::class,
                OzonSkuFilter::class,
                OzonIdFilter::class,
                YandexBarcodeFilter::class,
                YandexSkuFilter::class
            ];
        }
	}
