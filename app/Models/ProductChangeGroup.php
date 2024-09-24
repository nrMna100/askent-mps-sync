<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Screen\AsSource;

class ProductChangeGroup extends Model
{
    use AsSource, Filterable;

    /**
     * @var array
     */
    protected $fillable = [
        'updated_at',
        'created_at',
        'description',
        'product_id',
    ];

    public function changes()
    {
        return $this->hasMany(ProductChange::class, 'change_group_id', 'id');
    }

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
