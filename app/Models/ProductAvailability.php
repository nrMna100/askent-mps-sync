<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class ProductAvailability extends Model
{
    use AsSource, Filterable, Sortable;

    protected $table = 'product_availability';

    /**
     * @var array
     */
    protected $fillable = [
        'product_id',
        'wb',
        'ozon',
        'yandex'
    ];

    /**
     * @var array
     */
    protected $allowedSorts = [
        'wb',
        'ozon',
        'yandex'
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

    public function isCompletelyTurnedOff(): bool
    {
        return max($this->wb, $this->ozon, $this->yandex) === 0;
    }

    public function isCompletelyTurnedOn(): bool
    {
        return min($this->wb, $this->ozon, $this->yandex) === 1;
    }
}
