<?php

namespace App\Orchid\Layouts\ProductStockTransaction;

use App\Orchid\Filters\Product\Common\ProductArticleFilter;
use App\Orchid\Filters\Product\Common\ProductBarcodeFilter;
use Orchid\Screen\Layouts\Selection;

class ProductStockTransactionSelection extends Selection
{
    public function filters(): iterable
    {
        return [
            ProductArticleFilter::class,
            ProductBarcodeFilter::class,
        ];
    }
}
