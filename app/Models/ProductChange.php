<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Orchid\Filters\Filterable;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class ProductChange extends Model
{
    use AsSource, Filterable, Sortable;

    /**
     * @var array
     */
    protected $fillable = [
        'source',
        'product_id',
        'description',
        'context',
    ];
}
