<?php

namespace App\Orchid\Layouts\ProductPrice;

use App\Orchid\Filters\Product\ProductCode\ProductSkuFilter;
use App\Orchid\Filters\Product\ProductPrice\ProductBarcodeFilter;
use Orchid\Filters\Filter;
use Orchid\Screen\Layouts\Selection;

class ProductPriceSelection extends Selection
{
    /**
     * @return Filter[]
     */
    public function filters(): iterable
    {
        return [
            ProductBarcodeFilter::class,
            ProductSkuFilter::class,
        ];
    }
}
