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
    protected $table = 'product_stock_transactions'; // Set your custom table name here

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
        // Find or create the product stock transaction record
        $product_stocks_transaction = self::firstOrCreate(
            ['product_id' => $product->id],
            [
                'wb_mp_stock' => $product->stocks()->wb_fbs,
                'ozon_mp_stock' => $product->stocks()->ozon_fbs,
                'yandex_market_mp_stock' => $product->stocks()->yandex_market_fbs,
                'mp_initiated_transaction' => $mp_helper_instance->name,
            ]
        );

        // Update the transaction if it wasn't initiated
        if (is_null($product_stocks_transaction->mp_initiated_transaction)) {
            $product_stocks_transaction->update(['mp_initiated_transaction' => $mp_helper_instance->name]);
        }

        if ($product_stocks_transaction->isMpInitiatedTransaction($mp_helper_instance)) {
            $product_stocks_transaction->update(["{$mp_helper_instance->name}_mp_stock" => $mp_stock]);

            if ($product_stocks_transaction->stocks_are_updated) {
                if ($mp_stock !== 0) {
                    $product_stocks_transaction->blockTransaction($mp_helper_instance);

                    $ordersAndReturnsSinceTransitionIsBlocked = $mp_helper_instance->getOrdersAndReturnsSinceTransitionIsBlocked($product_stocks_transaction);
                    if (!self::mpStockIsAdjusted($ordersAndReturnsSinceTransitionIsBlocked, $mp_stock, $product_stocks_transaction->product_stocks()["{$mp_helper_instance->name}_fbs"])) {
                        if ($ordersAndReturnsSinceTransitionIsBlocked?->ordered > 1) {
                            self::sendTelegramNotification($product_stocks_transaction->getMessageAboutOrderWhenTransactionIsBlocked($mp_helper_instance->name));
                        }

                        return false;
                    }

                    $product_stocks_transaction->update(self::$necessaryParamsForTransactionToBeSuccessful);
                }
            } else {
                $ordersAndReturnsSinceTransitionIsBlocked = $mp_helper_instance->getOrdersAndReturnsSinceTransitionIsBlocked($product_stocks_transaction);
                if (!self::mpStockIsAdjusted($ordersAndReturnsSinceTransitionIsBlocked, $mp_stock, $product_stocks_transaction->product_stocks()["{$mp_helper_instance->name}_fbs"])) {
                    if ($ordersAndReturnsSinceTransitionIsBlocked?->ordered > 1) {
                        self::sendTelegramNotification($product_stocks_transaction->getMessageAboutOrderWhenTransactionIsBlocked($mp_helper_instance->name));
                    }

                    return false;
                }

                $product_stocks_transaction->update(self::$necessaryParamsForTransactionToBeSuccessful);
            }
        } else {
            if (!$product_stocks_transaction->stocks_are_updated) {

                $ordersAndReturnsSinceTransitionIsBlocked = $mp_helper_instance->getOrdersAndReturnsSinceTransitionIsBlocked($product_stocks_transaction);
                if (!self::mpStockIsAdjusted($ordersAndReturnsSinceTransitionIsBlocked, $mp_stock, $product_stocks_transaction->product_stocks()["{$mp_helper_instance->name}_fbs"]) && $ordersAndReturnsSinceTransitionIsBlocked?->ordered > 1) {
                    self::sendTelegramNotification($product_stocks_transaction->getMessageAboutOrderWhenTransactionIsBlocked($mp_helper_instance->name));
                }

                return false;
            }

            if ($product_stocks_transaction->mpInitiatedTransactionHasZeroStock()) {
                return false;
            }
        }

        return true;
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

    private function blockTransaction(object $mp_helper_instance): void
    {
        $blocked_data = [
            "mp_initiated_block" => $mp_helper_instance->name,
            "stocks_are_updated" => false,
        ];

        if (is_null($this->blocked_at)) {
            $blocked_data['blocked_at'] = now();
        }

        $this->update($blocked_data);
    }

    private function mpInitiatedTransactionHasZeroStock(): bool
    {
        return $this["{$this->mp_initiated_transaction}_mp_stock"] === 0;
    }

    private function isMpInitiatedTransaction(object $mp_helper_instance): bool
    {
        return $this->mp_initiated_transaction === $mp_helper_instance->name;
    }

    private function getMessageAboutOrderWhenTransactionIsBlocked(string $mp_name): string
    {
        $crmStock = "{$mp_name}_fbs";
        $mpStock = "{$mp_name}_mp_stock";

        return "Тестирование: В момент заблокированной транзакции произошел заказ на {$mp_name} товара с артикулом «{$this->product()->article}». Остаток: {$this->product_stocks()->$crmStock} -> {$this->$mpStock}";
    }
}
