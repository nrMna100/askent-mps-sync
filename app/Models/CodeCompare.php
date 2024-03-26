<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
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
        'product_code',
        'ozon',
        'wb',
        'yandex'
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
    public function brand() {
        return $this->hasOne(Brand::class, 'id', 'brand_id');
    }
}
