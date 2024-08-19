<?php

namespace App\Orchid\Layouts\ProductAvailability;

use App\Orchid\Filters\Product\Common\ProductArticleFilter;
use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
use App\Orchid\Filters\Product\Common\ProductCountFilter;
use Orchid\Filters\Filter;
use Orchid\Screen\Layouts\Selection;

class ProductAvailabilitySelection extends Selection
{
    /**
     * @return Filter[]
     */
    public function filters(): iterable
    {
        return [
            ProductArticleFilter::class,
            ProductBarcodeFilter::class,
            ProductCountFilter::class,
        ];
    }
}
