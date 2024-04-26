<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;
use Orchid\Filters\Types\WhereMaxMin;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class CodeCompare extends Model
{
    use AsSource, Filterable, Sortable;

    /**
     * @var array
     */
    protected $fillable = [
        'product_id',
        'product_barcode',
        'ozon_barcode',
        'ozon_id',
        'ozon_sku',
        'wb_barcode',
        'wb_id',
        'wb_sku',
        'yandex_barcode',
        'yandex_id',
        'yandex_sku'
    ];

    /**
     * @var array
     */
    protected $allowedFilters = [
        'category' => Where::class,
        'barcode' => Like::class,
        'name' => Like::class,
        'price' => WhereMaxMin::class,
        'min_price' => WhereMaxMin::class,
        'discount' => WhereMaxMin::class,
    ];

    /**
     * @var array
     */
    protected $allowedSorts = [
        'barcode',
        'category',
        'name',
        'price',
        'min_price',
        'discount',
    ];

    /**
     * Return linked brand
     *
     * @return HasOne
     */
    public function brand() {
        return $this->hasOne(Brand::class, 'id', 'brand_id');
    }

    public function product() {
        return $this->hasOne(Product::class, 'id', 'product_id');
    }
}
