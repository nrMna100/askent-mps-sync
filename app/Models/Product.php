<?php

namespace App\Models;

use App\Orchid\Filters\Product\ProductArticleFilter;
use App\Orchid\Filters\Product\ProductBarcodeFilter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class Product extends Model
{
    use AsSource, Filterable, Sortable;

    /**
     * @var array
     */
    protected $fillable = [
        'article',
        'barcode',
        'brand_id',
        'category',
        'type',
        'gender',
        'price',
        'count',
        'min_price',
        'discount',
        'image'
    ];

    /**
     * @var array
     */
    protected $allowedFilters = [
        'article' => ProductArticleFilter::class,
        'barcode' => ProductBarcodeFilter::class,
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
        'wb_fbs',
        'wb_fbo_quantity',
        'wb_price',
        'ozon_fbs',
        'ozon_price',
        'yandex_market_fbs',
        'ya_market_price',
    ];

    /**
     * Return product availability
     *
     * @return Model
     */
    public function availability(): Model
    {
        return $this->hasOne(ProductAvailability::class, 'product_id', 'id')->first();
    }

    /**
     * Return linked brand
     *
     * @return HasOne
     */
    public function brand(): ?Model
    {
        return $this->hasOne(Brand::class, 'id', 'brand_id')?->first();
    }

    /**
     * Return linked codes
     *
     * @return Model
     */
    public function codes(): ?Model
    {
        return $this->hasOne(ProductCode::class, 'product_id', 'id')?->first();
    }

    /**
     * Return linked code changes
     */
    public function changes()
    {
        return $this->hasMany(ProductChange::class, 'product_id', 'id');
    }

    /**
     * Return linked prices
     *
     * @return Model|HasOne|object|null
     */
    public function prices(): ?Model
    {
        return $this->hasOne(ProductPrice::class, 'product_id', 'id')?->first();
    }

    /**
     * Return linked stocks
     *
     * @return Model
     */
    public function stocks(): ?Model
    {
        return $this->hasOne(ProductStock::class, 'product_id', 'id')?->first();
    }
}

