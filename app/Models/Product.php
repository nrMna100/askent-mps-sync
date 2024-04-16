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
        'min_price',
        'discount',
        'mp_available',
        'image'
    ];

    /**
     * @var array
     */
    protected $allowedFilters = [
        'category' => Where::class,
        'code' => Like::class,
        'name' => Like::class,
        'price' => WhereMaxMin::class,
        'min_price' => WhereMaxMin::class,
        'discount' => WhereMaxMin::class,
    ];

    /**
     * @var array
     */
    protected $allowedSorts = [
        'code',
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
    public function brand()
    {
        return $this->hasOne(Brand::class, 'id', 'brand_id');
    }

    /**
     * Return linked code compares
     *
     * @return HasOne
     */
    public function code()
    {
        return $this->hasOne(CodeCompare::class, 'product_id', 'id');
    }
}
