<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class ProductChange extends Model
{
    use AsSource, Filterable, Sortable;

    protected $dateFormat = 'Y-m-d H:i:s.v';

    /**
     * @var array
     */
    protected $fillable = [
        'source',
        'source_detailed',
        'product_id',
        'description',
        'context',
        'payload',
        'change_group_id',
        'product_mps_availability'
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

    public function change_group()
    {
        return $this->hasOne(ProductChangeGroup::class, 'id', 'change_group_id')->first();
    }
}
