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
        'wb_is_updated',
        'ozon_mp_stock',
        'ozon_is_updated',
        'yandex_market_mp_stock',
        'yandex_market_is_updated',
        'transaction_initiator',
        'transaction_initiator_stock',
        'is_processing',
        'blocked_at',
        'mp_initiated_block',
    ];

    /**
     * @var array
     */
    protected $attributes = [
        'wb_is_updated' => false,
        'ozon_is_updated' => false,
        'yandex_market_is_updated' => false,
        'is_processing' => false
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

    static function newMpStockIsSuccessfullyProcessed(Product $product, object $mp_helper_instance, int $mp_stock): bool
    {
        $product_stocks_transaction = self::firstOrCreate(
            ['product_id' => $product->id],
            [
                'wb_mp_stock' => $product->stocks()->wb_fbs,
                'ozon_mp_stock' => $product->stocks()->ozon_fbs,
                'yandex_market_mp_stock' => $product->stocks()->yandex_market_fbs,
                'transaction_initiator' => $mp_helper_instance->name,
                'transaction_initiator_stock' => $mp_stock,
                'wb_is_updated' => true,
                'ozon_is_updated' => true,
                'yandex_market_is_updated' => true,
            ]
        );

        if ($product_stocks_transaction->isBlocked() && $product_stocks_transaction["{$mp_helper_instance->name}_mp_stock"] !== $mp_stock) {
            $product_stocks_transaction->notifyAboutStockChangesWhileTransactionIsBlocked($mp_helper_instance->name, $mp_stock);
        }

        if ($product_stocks_transaction->isBlocked() || $product_stocks_transaction->is_processing) {
            return false;
        }

        $data_to_update = ["{$mp_helper_instance->name}_mp_stock" => $mp_stock];

        /* При том случае если инициатор транзакции один из МП*/
        if (is_null($product_stocks_transaction->transaction_initiator) && $mp_stock !== 0) {
            $data_to_update["transaction_initiator"] = $mp_helper_instance->name;
        }
        if (is_null($product_stocks_transaction->transaction_initiator_stock) && $mp_stock !== 0) {
            $data_to_update["transaction_initiator_stock"] = $mp_stock;
        }

        $product_stocks_transaction->update($data_to_update);
        
        if (!$product_stocks_transaction->transactionInitiatorStockIsEqualToMpStock($mp_stock) && $mp_stock !== 0) {
            $product_stocks_transaction->blockMp($mp_helper_instance);
            return false;
        } else {
            $data_to_update["is_processing"] = true;

            if ($mp_stock == 0) {
                if (!$product_stocks_transaction["{$mp_helper_instance->name}_is_updated"]) {
                    $data_to_update["{$mp_helper_instance->name}_is_updated"] = true;
                }

                $data_to_update["transaction_initiator"] = $mp_helper_instance->name;
                $data_to_update["transaction_initiator_stock"] = $mp_stock;
            }

            $product_stocks_transaction->update($data_to_update);
            return true;
        }
    }

    static public function sameMpStockIsSuccessfullyProcessed(Product $product, object $mp_helper_instance, int $mp_stock): void
    {
        $product_stocks_transaction = self::where('product_id', $product->id)->first();

        if ($product_stocks_transaction && !$product_stocks_transaction->is_processing && !$product_stocks_transaction->allMpsAreUpdated()) {

            if ($product_stocks_transaction->isBlocked()) {
                if ($product_stocks_transaction->mp_initiated_block == $mp_helper_instance->name && $product_stocks_transaction->transactionInitiatorStockIsEqualToMpStock($mp_stock)) {
                    $product_stocks_transaction->unblockMp();

                    $product_stocks_transaction->update([
                        "{$mp_helper_instance->name}_is_updated" => true,
                        "{$mp_helper_instance->name}_mp_stock" => $product_stocks_transaction->transaction_initiator_stock
                    ]);

                    if ($product_stocks_transaction->allMpsAreUpdated()) {
                        $product_stocks_transaction->resetTransactionInitiator();
                    }
                }
            } else {
                if (!$product_stocks_transaction["{$mp_helper_instance->name}_is_updated"] && $product_stocks_transaction->transactionInitiatorStockIsEqualToMpStock($mp_stock)) {

                    $product_stocks_transaction->update(["{$mp_helper_instance->name}_is_updated" => true]);

                    if ($product_stocks_transaction->allMpsAreUpdated()) {
                        $product_stocks_transaction->resetTransactionInitiator();
                    }
                }
            }

        }
    }

    private function notifyAboutStockChangesWhileTransactionIsBlocked(string $mp_name, int $mp_stock): void
    {
        $tg = new TelegramHelper();
        $tg->sendMessage(
            sprintf(
                "В момент заблокированной транзакции произошло изменение остатка товара на %s с артикулом «%s. Остаток: %d -> %d",
                $mp_name,
                $this->product()->article,
                $this->product_stocks()["{$mp_name}_fbs"],
                $mp_stock
            ),
            config('services.telegram.groups.info.id')
        );
    }

    private function transactionInitiatorStockIsEqualToMpStock(int $mp_stock): bool
    {
        return $this->transaction_initiator_stock == $mp_stock;
    }

    private function allMpsAreUpdated(): bool
    {
        return $this->wb_is_updated && $this->ozon_is_updated && $this->yandex_market_is_updated;
    }

    public function isBlocked(): bool
    {
        return (bool)$this->mp_initiated_block;
    }

    private function blockMp(object $mp_helper_instance): void
    {
        $blocked_data = [
            "mp_initiated_block" => $mp_helper_instance->name,
        ];

        if (is_null($this->blocked_at)) {
            $blocked_data['blocked_at'] = now();
        }

        $this->update($blocked_data);
    }

    private function unblockMp(): void
    {
        $this->update([
            "blocked_at" => null,
            "mp_initiated_block" => null,
        ]);
    }

    private function resetTransactionInitiator(): void
    {
        $this->update([
            'transaction_initiator' => null,
            'transaction_initiator_stock' => null,
        ]);
    }
}
