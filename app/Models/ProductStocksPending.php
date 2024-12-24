<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Screen\AsSource;

class ProductStocksPending extends Model
{
    use AsSource, Filterable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_stocks_pending'; // Set your custom table name here

    /**
     * @var array
     */
    protected $fillable = [
        'updated_at',
        'created_at',
        'product_id',
        'wb_mp_stock',
        'wb_is_updated',
        'ozon_mp_stock',
        'ozon_is_updated',
        'yandex_market_mp_stock',
        'yandex_market_is_updated',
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

    public function product_stocks()
    {
        return $this->hasOne(ProductStock::class, 'product_id', 'product_id')->first();
    }

    public function allAvailableProductsAreUpdated(): bool
    {
        $product_availability = $this->product_availability();
        if (is_null($product_availability)) return false;

        $product_is_updated = true;

        if ($product_availability->wb && !$this->wb_is_updated) $product_is_updated = false;
        if ($product_availability->ozon && !$this->ozon_is_updated) $product_is_updated = false;
        if ($product_availability->yandex && !$this->yandex_market_is_updated) $product_is_updated = false;

        return $product_is_updated;
    }

    public function product_availability()
    {
        return $this->hasOne(ProductAvailability::class, 'product_id', 'product_id')->first();
    }
}
