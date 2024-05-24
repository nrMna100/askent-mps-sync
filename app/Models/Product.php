<?php

namespace App\Models;

use App\Orchid\Filters\Product\ProductBarcodeFilter;
use App\Orchid\Filters\Product\ProductSkuFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;
use Ramsey\Collection\Collection;

class Product extends Model
{
    use AsSource, Filterable, Sortable;

    /**
     * @var array
     */
    protected $fillable = [
        'barcode',
        'sku',
        'brand_id',
        'category',
        'type',
        'gender',
        'price',
        'count',
        'min_price',
        'discount',
        'mp_available',
        'image'
    ];

    /**
     * @var array
     */
    protected $allowedFilters = [
        'barcode' => ProductBarcodeFilter::class,
        'sku' => ProductSkuFilter::class,
    ];

    /**
     * @var array
     */
    protected $allowedSorts = [
        'code',
        'category',
        'name',
        'price',
        'count',
        'min_price',
        'discount',
    ];

    /**
     * Return linked brand
     *
     * @return HasOne
     */
    public function brand()
    {
        return $this->hasOne(Brand::class, 'id', 'brand_id')->first();
    }

    /**
     * Return linked code changes
     */
    public function changes()
    {
        return $this->hasMany(ProductChange::class, 'product_id', 'id');
    }

    /**
     * Return linked code compares
     *
     * @return HasOne
     */
    public function code()
    {
        return $this->hasOne(CodeCompare::class, 'product_id', 'id')->first();
    }

    /**
     * Return linked prices
     *
     * @return Model|HasOne|object|null
     */
    public function prices()
    {
        return $this->hasOne(ProductPrice::class, 'product_id', 'id')->first();
    }

    /**
     * Return linked stocks
     *
     * @return Model|HasOne|object|null
     */
    public function stocks()
    {
        return $this->hasOne(ProductStock::class, 'product_id', 'id')->first();
    }
}

