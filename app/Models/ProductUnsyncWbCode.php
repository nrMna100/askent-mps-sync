<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductUnsyncWbCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'wb_article',
        'wb_barcode',
        'wb_id'
    ];
}
