<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Filterable;
use Orchid\Screen\AsSource;

class ProductChangeGroupTemp extends Model
{
    use AsSource, Filterable;

    protected $table = 'product_change_groups_temp';

    /**
     * @var array
     */
    protected $fillable = [
        'change_group_id',
    ];

    public function change_group()
    {
        return $this->hasOne(ProductChangeGroup::class, 'id', 'change_group_id');
    }
}
