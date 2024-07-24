<?php

namespace App\Models;

use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Platform\Concerns\Sortable;
use Orchid\Screen\AsSource;

class ProductCode extends Model
{
    use AsSource, Filterable, Sortable;

    /**
     * @var array
     */
    protected $fillable = [
        'product_id',
        'wb_article',
        'wb_barcode',
        'wb_id',
        'ozon_article',
        'ozon_barcode',
        'ozon_id',
        'yandex_article',
        'yandex_barcode',
        'yandex_sku'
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

    public static function importCodesFromWb(?array $product_code_ids = null):void
    {
        $wb        = OrderSource::where('name', 'WildBerries')->first();
        $wb_helper = new WildberriesHelper($wb->token);
        $wb_helper->importCodesFromMps($product_code_ids);
    }
    public static function importCodesFromOzon(?array $product_code_ids = null):void
    {
        $ozon = OrderSource::where('name', 'Ozon')->first();
        $ozon_helper = new OzonHelper($ozon->token, $ozon->login);
        $ozon_helper->importCodesFromMps($product_code_ids);
    }
    public static function importCodesFromYandex(?array $product_code_ids = null):void
    {
        $ym   = OrderSource::where('name', 'Яндекс.Маркет')->first();
        $ym_helper   = new YandexMarketHelper($ym->token, $ym->login);
        $ym_helper->importCodesFromMps($product_code_ids);
    }
}
