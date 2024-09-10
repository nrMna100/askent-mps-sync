<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class ProductStock extends Model
{
    use AsSource, Filterable, Sortable;

    /**
     * @var array
     */
    protected $fillable = [
        'product_id',
        'wb_fbo',
        'wb_fbo_quantity',
        'wb_fbs',
        'ozon_fbo',
        'ozon_fbs',
        'ozon_fbs_reserved',
        'yandex_market_fbs_reserved',
        'yandex_market_fbs',
        'sync_stocks',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'wb_fbo' => 'array',
        'wb_fbs' => 'array',
        'ozon_fbo' => 'array',
        'wb_fbo_quantity' => 'array',
        'ozon_fbs' => 'array',
        'ozon_fbs_reserved' => 'array',
        'yandex_market_fbs_reserved' => 'array',
        'yandex_market_fbs' => 'array',
        'sync_stocks' => 'boolean'
    ];

    /**
     * @var array
     */
    protected $allowedFilters = [

    ];

    /**
     * @var array
     */
    protected $allowedSorts = [
        'wb_fbo',
        'wb_fbs',
        'ozon_fbo',
        'wb_fbo_quantity',
        'ozon_fbs',
        'ozon_fbs_reserved',
        'yandex_market_fbs_reserved',
        'yandex_market_fbs',
    ];

    /**
     * Get linked product
     *
     * @return Model|HasOne|object|null
     */
    public function product()
    {
        return $this->hasOne(Product::class, 'id', 'product_id')->first();
    }
}
