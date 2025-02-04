<?php

namespace App\Models;

use App\Helpers\TelegramHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Orchid\Filters\Filterable;
use Orchid\Screen\AsSource;

class ProductStockTransaction extends Model
{
    use AsSource, Filterable;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product_stock_transactions';

    /**
     * @var array
     */
    protected $fillable = [
        'updated_at',
        'created_at',
        'product_id',
        'wb_mp_stock',
        'ozon_mp_stock',
        'yandex_market_mp_stock',
        'stocks_are_updated',
        'blocked_at',
        'mp_initiated_block',
        'mp_initiated_transaction'
    ];

    /**
     * @var array
     */
    protected $attributes = [
        'stocks_are_updated' => true,
    ];

    /**
     * @var array
     */
    static protected array $necessaryParamsForTransactionToBeSuccessful = [
        'stocks_are_updated' => true,
        'blocked_at' => null,
        'mp_initiated_block' => null,
        'mp_initiated_transaction' => null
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

    public function product_codes()
    {
        return $this->hasOne(ProductCode::class, 'product_id', 'product_id')->first();
    }

    static function transactionIsSuccessful(Product $product, object $mp_helper_instance, int $mp_stock): bool
    {
        $product_stocks_transaction = self::firstOrCreate(
            ['product_id' => $product->id],
            [
                'wb_mp_stock' => $product->stocks()->wb_fbs,
                'ozon_mp_stock' => $product->stocks()->ozon_fbs,
                'yandex_market_mp_stock' => $product->stocks()->yandex_market_fbs,
                'mp_initiated_transaction' => $mp_helper_instance->name,
            ]
        );

        if (is_null($product_stocks_transaction->mp_initiated_transaction)) {
            $product_stocks_transaction->update(['mp_initiated_transaction' => $mp_helper_instance->name]);
        }

        if ($product_stocks_transaction->isMpInitiatedTransaction($mp_helper_instance)) {
            $product_stocks_transaction->update(["{$mp_helper_instance->name}_mp_stock" => $mp_stock]);

            if ($product_stocks_transaction->stocks_are_updated && $mp_stock !== 0) {
                $product_stocks_transaction->blockTransaction($mp_helper_instance);
            }

            if (!$product_stocks_transaction->stocks_are_updated || $mp_stock !== 0) {
                $ordersAndReturnsSinceTransitionIsBlocked = $mp_helper_instance->getOrdersAndReturnsSinceTransitionIsBlocked($product_stocks_transaction);

                if (is_null($ordersAndReturnsSinceTransitionIsBlocked)) {
                    return false;
                }

                if (!self::mpStockIsAdjusted($ordersAndReturnsSinceTransitionIsBlocked, $mp_stock, $product_stocks_transaction->product_stocks()["{$mp_helper_instance->name}_fbs"])) {
                    if ($ordersAndReturnsSinceTransitionIsBlocked->ordered > 0 || $ordersAndReturnsSinceTransitionIsBlocked->returned > 0) {
                        self::sendTelegramNotification($product_stocks_transaction->getMessageAboutOrderWhenTransactionIsBlocked($mp_helper_instance->name, $mp_stock));
                    }

                    return false;
                }

                $product_stocks_transaction->update(self::$necessaryParamsForTransactionToBeSuccessful);
            }
        } else {
            if (!$product_stocks_transaction->stocks_are_updated) {
                $ordersAndReturnsSinceTransitionIsBlocked = $mp_helper_instance->getOrdersAndReturnsSinceTransitionIsBlocked($product_stocks_transaction);

                if (!is_null($ordersAndReturnsSinceTransitionIsBlocked) && ($ordersAndReturnsSinceTransitionIsBlocked->ordered > 0 || $ordersAndReturnsSinceTransitionIsBlocked->returned > 0)) {
                    self::sendTelegramNotification($product_stocks_transaction->getMessageAboutOrderWhenTransactionIsBlocked($mp_helper_instance->name, $mp_stock));
                }

                return false;
            }

            if ($product_stocks_transaction->mpInitiatedTransactionHasZeroStock()) {
                return false;
            }
        }

        return true;
    }


    static public function makeTransactionSuccessfulIfCurrentMpIsBlocked(Product $product, object $mp_helper_instance, int $mp_stock): void
    {
        $blocked_transaction = self::where('product_id', $product->id)->where('stocks_are_updated', false)->where('mp_initiated_block', $mp_helper_instance->name);

        if ($blocked_transaction->exists()) {
            $blocked_transaction->first()->update(array_merge(["{$mp_helper_instance->name}_mp_stock" => $mp_stock], self::$necessaryParamsForTransactionToBeSuccessful));
        }
    }

    static public function mpStockIsAdjusted(object $ordersAndReturnsSinceTransitionIsBlocked, int $mp_stock, int $crm_stock): bool
    {
        return $mp_stock + $ordersAndReturnsSinceTransitionIsBlocked->ordered - $ordersAndReturnsSinceTransitionIsBlocked->returned === $crm_stock;
    }

    static public function sendTelegramNotification(string $message): void
    {
        $tg = new TelegramHelper();
        $tg->sendMessage(
            $message,
            config('services.telegram.groups.info.id')
        );
    }

    private function mpInitiatedTransactionHasZeroStock(): bool
    {
        return $this["{$this->mp_initiated_transaction}_mp_stock"] === 0;
    }

    private function isMpInitiatedTransaction(object $mp_helper_instance): bool
    {
        return $this->mp_initiated_transaction === $mp_helper_instance->name;
    }

    private function blockTransaction(object $mp_helper_instance): void
    {
        $blocked_data = [
            "mp_initiated_block" => $mp_helper_instance->name,
            "stocks_are_updated" => false,
        ];

        if (is_null($this->blocked_at)) {
            /* As import-stocks-from-mps command fires up every 5 minutes, we need to subtract 5 minutes from the current time to get possible orders/returns since the previous command */
            $blocked_data['blocked_at'] = now()->subMinutes(5);
        }

        $this->update($blocked_data);
    }

    private function getMessageAboutOrderWhenTransactionIsBlocked(string $mp_name, int $mp_stock): string
    {
        $currentStock = $this->product_stocks()["{$mp_name}_fbs"];

        return sprintf(
            "В момент заблокированной транзакции произошел %s товара на %s с артикулом «%s». Остаток: %d -> %d",
            $currentStock > $mp_stock ? "заказ" : "возврат",
            $mp_name,
            $this->product()->article,
            $currentStock,
            $mp_stock
        );
    }
}
