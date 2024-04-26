<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Filterable;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class OrderStatus extends Model
{
    use AsSource, Filterable, Sortable;

    /**
     * @var array
     */
    protected $fillable = [
        'order_id',
        'status'
    ];

    /**
     * @var array
     */
    protected $allowedSorts = [
        'created_at',
        'updated_at'
    ];

    public function product() {
        return $this->hasOne(Order::class, 'id', 'order_id');
    }
}
