<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Filterable;
use Orchid\Filters\Types\Like;
use Orchid\Filters\Types\Where;
use Orchid\Filters\Types\WhereMaxMin;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class Order extends Model
{
    use AsSource, Filterable, Sortable;

    /**
     * @var array
     */
    protected $fillable = [
        'external_id',
        'status',
        'external_created_at',
        'total',
        'product_barcode',
        'source',
        'payload',
        'product_sku',
        'state'
    ];

    /**
     * @var array
     */
    protected $allowedFilters = [
        'state',
        'external_id',
        'status'
    ];

    /**
     * @var array
     */
    protected $allowedSorts = [
        'status',
        'external_created_at',
        'total'
    ];
}
