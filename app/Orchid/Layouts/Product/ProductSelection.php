<?php

	namespace App\Orchid\Layouts\Product;

	use App\Orchid\Filters\Product\OzonBarcodeFilter;
    use App\Orchid\Filters\Product\OzonSkuFilter;
    use App\Orchid\Filters\Product\ProductBarcodeFilter;
    use App\Orchid\Filters\Product\ProductSkuFilter;
    use App\Orchid\Filters\Product\WbBarcodeFilter;
    use App\Orchid\Filters\Product\WbSkuFilter;
    use App\Orchid\Filters\Product\YandexBarcodeFilter;
    use App\Orchid\Filters\Product\YandexSkuFilter;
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
