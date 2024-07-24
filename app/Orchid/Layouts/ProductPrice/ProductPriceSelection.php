<?php

namespace App\Orchid\Layouts\ProductPrice;

use App\Orchid\Filters\Product\Common\ProductArticleFilter;
use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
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
            ProductArticleFilter::class,
            ProductBarcodeFilter::class,
        ];
    }
}
