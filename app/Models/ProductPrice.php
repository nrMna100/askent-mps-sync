<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class ProductPrice extends Model
{
    use AsSource, Filterable, Sortable;

    /**
     * @var array
     */
    protected $fillable = [
        'product_id',
        'wb_old_price',
        'wb_discount',
        'wb_price',
        'ozon_old_price',
        'ozon_discount',
        'ozon_price',
        'ya_market_old_price',
        'ya_market_discount',
        'ya_market_price',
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
