<?php

namespace App\Orchid\Layouts\ProductStocksPending;

use App\Orchid\Filters\Product\Common\ProductArticleFilter;
use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
use Orchid\Screen\Layouts\Selection;

class ProductStocksPendingSelection extends Selection
{
    public function filters(): iterable
    {
        return [
            ProductArticleFilter::class,
            ProductBarcodeFilter::class,
        ];
    }
}
