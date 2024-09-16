<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class ProductCode extends Model
{
    use AsSource, Filterable, Sortable;

    /**
     * @var array
     */
    protected $fillable = [
        'product_id',
        'wb_article',
        'wb_barcode',
        'wb_id',
        'ozon_article',
        'ozon_barcode',
        'ozon_id',
        'ozon_sku',
        'yandex_article',
        'yandex_barcode',
        'yandex_sku'
    ];

    protected $allowedFilters = [];

    /**
     * Return linked product
     *
     * @return HasOne
     */
    public function product()
    {
        return $this->hasOne(Product::class, 'id', 'product_id')->first();
    }
}
