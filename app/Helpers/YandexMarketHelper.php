<?php

namespace App\Helpers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductChange;
use App\Models\ProductCode;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Models\ProductStockTransaction;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class YandexMarketHelper
{
    private string $business_id;
    private string|null $campaign;
    private string $endpoint;
    private string $token;

    public function __construct(string $token, string $campaign = null)
    {
        $this->token = $token;
        $this->business_id = '695773';
        $this->campaign = $campaign;
        $this->endpoint = 'https://api.partner.market.yandex.ru';
        $this->name = "yandex_market";
    }

    /**
     * Get orders for period
     *
     * @param string|null $from_date
     * @return array|null
     */
    public function getOrders(string $from_date = null): ?array
    {
        /* https://yandex.ru/dev/market/partner-api/doc/ru/reference/orders/getOrders */
        $from = $from_date ?? Carbon::now()->subDay()->format('d-m-Y');
        $client = new Client();
        $headers = [
            'Authorization' => $this->token,
        ];
        $request = new Request('GET', "{$this->endpoint}/campaigns/{$this->campaign}/orders?fromDate={$from}", $headers);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return json_decode($response->getBody()->getContents())?->orders;
        }

        return null;
    }

    public function importStocksFromMps(): void
    {
        DB::table('product_codes')->orderBy('id')
            ->chunk(500, function (Collection $product_codes) {
                $apiData = $this->getProductReports(
                    $product_codes
                        ->where('yandex_sku', '!=', null)
                        ->pluck('yandex_sku')
                        ->toArray()
                );

                if (is_null($apiData)) return;

                foreach ($apiData as $apiCard) {
                    $product = ProductCode::where('yandex_sku', $apiCard->shopSku)->first()?->product();
                    if (is_null($product) || !$this->productIsAvailable($product)) continue;

                    if ($product->barcode !== "2017757314173") {
                        continue;
                    }

                    $stocks = ProductStock::where('product_id', $product->id)->first();
                    if (is_null($stocks)) continue;

                    $ya_fbs_reserved = 0;
                    $ya_fbs_stock = 0;
                    $stocks = $product->stocks();

                    $current_fbs_stock = $stocks->yandex_market_fbs ?? 0;
                    $current_fbs_reserved_stock = $stocks->yandex_market_fbs_reserved ?? 0;

                    if (isset($apiCard->warehouses) && is_array($apiCard->warehouses)) {
                        foreach ($apiCard->warehouses as $warehouse) {
                            if (isset($warehouse->stocks) && is_array($warehouse->stocks)) {
                                foreach ($warehouse->stocks as $stock) {
                                    if ($stock->type === 'AVAILABLE')
                                        $ya_fbs_stock = $stock->count ?? 0;
                                    if ($stock->type === 'FREEZE')
                                        $ya_fbs_reserved = $stock->count ?? 0;

                                }
                            }
                        }
                    }

                    if ($current_fbs_stock != $ya_fbs_stock) {

                        if (!ProductStockTransaction::transactionIsSuccessful($product, $this, $ya_fbs_stock)) {
                            continue;
                        }

                        $change = ProductChange::create([
                            'source' => 'Yandex.Market',
                            'product_id' => $product->id,
                            'description' => 'FBS склад<br>YANDEX ➞ CRM',
                            'context' => "{$current_fbs_stock} ➞ {$ya_fbs_stock}",
                            'payload' => property_exists($apiCard, 'warehouses') ? json_encode($apiCard->warehouses) : null,
                            'change_group_id' => CommonHelper::get_change_group_id_for_fbs($product->id),
                            'product_mps_availability' => CommonHelper::get_product_mps_availability($product)
                        ]);
                        CommonHelper::update_change_group_time_for_fbs($change, $product->id);

                        if (CommonHelper::zero_product_stock_became_greater($current_fbs_stock, $ya_fbs_stock)) {
                            CommonHelper::notify_about_zero_product_stock_became_greater("YM", $product->article, $ya_fbs_stock);
                        }

                        $updated_product_stock = $product->count - ($current_fbs_stock - $ya_fbs_stock);

                        $change = ProductChange::create([
                            'source' => 'CRM',
                            'product_id' => $product->id,
                            'description' => 'Остаток<br>YANDEX ➞ CRM',
                            'context' => "{$product->count} ➞ {$updated_product_stock}",
                            'change_group_id' => CommonHelper::get_change_group_id_for_fbs($product->id),
                            'product_mps_availability' => CommonHelper::get_product_mps_availability($product)
                        ]);
                        CommonHelper::update_change_group_time_for_fbs($change, $product->id);

                        $product->fill(['count' => $updated_product_stock])->save();
                    }

                    if ($current_fbs_reserved_stock != $ya_fbs_reserved) {
                        $change = ProductChange::create([
                            'source' => 'Yandex.Market',
                            'product_id' => $product->id,
                            'description' => 'FBS Резерв<br>YANDEX ➞ CRM',
                            'context' => "{$current_fbs_reserved_stock} ➞ {$ya_fbs_reserved}",
                            'payload' => property_exists($apiCard, 'warehouses') ? json_encode($apiCard->warehouses) : null,
                            'change_group_id' => CommonHelper::get_change_group_id_for_fbs($product->id),
                            'product_mps_availability' => CommonHelper::get_product_mps_availability($product)
                        ]);
                        CommonHelper::update_change_group_time_for_fbs($change, $product->id);
                    }

                    $stocks->yandex_market_fbs = $ya_fbs_stock;
                    $stocks->yandex_market_fbs_reserved = $ya_fbs_reserved;
                    $stocks->save();
                }
            });
    }

    /**
     * Get products report
     *
     * @param array $skus
     * @return array|null
     */
    public function getProductReports(array $skus): ?array
    {
        /* https://yandex.ru/dev/market/partner-api/doc/ru/reference/assortment/getGoodsStats */
        /* Из документации: Max items: 500 */
        $client = new Client();
        $headers = [
            'Authorization' => $this->token,
            'Content-Type' => 'application/json'
        ];
        $body = json_encode([
            'shopSkus' => $skus
        ]);
        $request = new Request('POST', "{$this->endpoint}/campaigns/{$this->campaign}/stats/skus", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return json_decode($response->getBody()->getContents())?->result?->shopSkus;
        }

        return null;
    }

    public function productIsAvailable(Product $product): bool
    {
        return $product->availability()->yandex;
    }

//    public function productStocksTransactionIsSuccessful(int $product_id): bool
//    {
//        $productStock = ProductStock::where('product_id', $product_id)->first();
//        $pendingStock = ProductStockTransaction::where('product_id', $product_id)->first();
//        $productCode = ProductCode::where('product_id', $product_id)->first();
//
//        $crmStock = $productStock->yandex_market_fbs;
//        $mpStock = $pendingStock->yandex_market_mp_stock;
//        $yandexSku = $productCode->yandex_sku;
//
//        $mpStockAdjusted = null;
//        $orders = $this->fetchYandexOrders($pendingStock->blocked_at);
//
//        if (!is_null($orders)) {
//            $productOrders = $this->filterProductOrders($orders, $yandexSku);
//
//            [$ordered, $returned] = $this->calculateOrderStatusCounts($productOrders);
//
//            $mpStockAdjusted = $mpStock + $ordered - $returned;
//        }
//
//        return !is_null($mpStockAdjusted) && $mpStockAdjusted === $crmStock;
//    }

    public function getOrdersAndReturnsSinceTransitionIsBlocked(ProductStockTransaction $product_stocks_transaction): object
    {
        $orders = $this->fetchYandexOrders($product_stocks_transaction->blocked_at);

        if (!is_null($orders)) {
            $productOrders = $this->filterProductOrders($orders, $product_stocks_transaction->product_codes()?->yandex_sku);

            return $this->calculateOrderStatusCounts($productOrders);
        }

        return (object)[];
    }

    private function fetchYandexOrders($blockedAtTime): ?array
    {
        $headers = [
            'Authorization' => $this->token,
        ];

        try {
            $response = Http::withHeaders($headers)
                ->get("{$this->endpoint}/campaigns/{$this->campaign}/orders", [
                    'fromDate' => Carbon::now()->subDay()->format('d-m-Y'),
//                    'fromDate' => '20-01-2025',
                ]);

            $yesterday_orders = $response->json('orders');

            $orders_since_transaction_is_blocked = [];

            if (!is_null($yesterday_orders)) {
                foreach ($yesterday_orders as $order) {
//                    if (Carbon::parse('21-01-2025 17:16:39') <= Carbon::parse($order["updatedAt"])) {
                    if ($blockedAtTime <= Carbon::parse($order["updatedAt"])) {
                        $orders_since_transaction_is_blocked[] = $order;
                    }
                }
            }

            return $orders_since_transaction_is_blocked;

        } catch (\Exception $e) {
            Log::error("Failed to fetch Yandex orders: " . $e->getMessage());
            return null;
        }
    }

    private function filterProductOrders(array $orders, string $yandexSku): array
    {
        $filteredOrders = [];

        foreach ($orders as $order) {
            foreach ($order['items'] as $product) {
                if ($product['offerId'] === $yandexSku) {
                    $filteredOrders[] = [
                        'order_status' => $order['status'],
                        'quantity' => $product['count'],
                    ];
                    break;
                }
            }
        }

        return $filteredOrders;
    }

    private function calculateOrderStatusCounts(array $productOrders): object
    {
        $orderedStatuses = [
            'DELIVERED', 'DELIVERY', 'PICKUP', 'PROCESSING', 'PENDING',
            'UNPAID', 'PLACING', 'RESERVED',
        ];

        $returnedStatuses = [
            'RETURNED', 'PARTIALLY_RETURNED', 'CANCELLED',
        ];

        $ordered = 0;
        $returned = 0;

        foreach ($productOrders as $order) {
            if (in_array($order['order_status'], $orderedStatuses)) {
                $ordered += $order['quantity'];
            } elseif (in_array($order['order_status'], $returnedStatuses)) {
                $returned += $order['quantity'];
            }
        }

        return (object)["ordered" => $ordered, "returned" => $returned];
    }

    public function importPricesFromMps(): void
    {
        $page_token = null;
        do {
            $apiData = $this->getProducts(200, $page_token);

            if (is_null($apiData)) break;

            $page_token = property_exists($apiData->result->paging, 'nextPageToken') ? $apiData->result->paging->nextPageToken : null;

            foreach ($apiData->result->offerMappings as $apiCard) {
                $product = ProductCode::where('yandex_sku', $apiCard->offer->offerId)->first()?->product();
                if (is_null($product) || !property_exists($apiCard->offer, 'basicPrice')) continue;

                $old_price = property_exists($apiCard->offer->basicPrice, 'discountBase') ? $apiCard->offer->basicPrice->discountBase : 0;
                $price = $apiCard->offer->basicPrice->value;

                $product_prices = ProductPrice::where('product_id', $product->id)->firstOrNew();
                $product_prices
                    ->fill([
                        'product_id' => $product->id,
                        'ya_market_price' => $price,
                        'ya_market_discount' => $old_price > 0 ? round(($old_price - $price) * 100 / $old_price) : 0,
                        'ya_market_old_price' => $old_price
                    ])
                    ->save();
            }
        } while (!is_null($page_token));
    }

    public function getProducts(int $limit, ?string $page_token = null): ?object
    {
        /* https://yandex.ru/dev/market/partner-api/doc/ru/reference/business-assortment/getOfferMappings */
        /* Из документации: Лимит: 600 запросов в минуту, не более 200 товаров в одном запросе */
        $client = new Client();
        $headers = [
            'Authorization' => $this->token,
            'Content-Type' => 'application/json'
        ];

        $request = new Request('POST', "{$this->endpoint}/businesses/{$this->business_id}/offer-mappings?limit={$limit}&page_token={$page_token}", $headers);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return json_decode($response->getBody()->getContents());
        }

        return null;
    }

    public function getProduct(string $offerId): ?object
    {
        /* https://yandex.ru/dev/market/partner-api/doc/ru/reference/business-assortment/getOfferMappings */
        /* Из документации: Лимит: 600 запросов в минуту, не более 200 товаров в одном запросе */
        $client = new Client();
        $headers = [
            'Authorization' => $this->token,
            'Content-Type' => 'application/json'
        ];

        $body = json_encode([
            'offerIds' => [
                $offerId
            ]
        ]);

        $request = new Request('POST', "{$this->endpoint}/businesses/{$this->business_id}/offer-mappings", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return json_decode($response->getBody()->getContents());
        }

        return null;
    }

    public function exportStocksToMps(Product $product, ProductStock $productStock, ProductStockTransaction $product_stock_transaction): void
    {
        if ($this->productIsAvailable($product) && $this->productExists($product) && $product->count !== $productStock->yandex_market_fbs) {

            $apiResponse = $this->setCount($product->codes()->yandex_sku, $product->count);

            if (CommonHelper::response_is_ok($apiResponse["status_code"])) {
                if (CommonHelper::zero_product_stock_became_greater($productStock->yandex_market_fbs, $product->count)) {
                    CommonHelper::notify_about_zero_product_stock_became_greater("YM", $product->article, $product->count);
                }

                $change = ProductChange::create([
                    'source' => 'CRM',
                    'product_id' => $product->id,
                    'description' => 'FBS склад (YM)<br>CRM ➞ YANDEX',
                    'context' => "{$productStock->yandex_market_fbs} ➞ {$product->count}",
                    'payload' => json_encode($apiResponse["response"]),
                    'change_group_id' => CommonHelper::get_change_group_id_for_fbs($product->id),
                    'product_mps_availability' => CommonHelper::get_product_mps_availability($product)
                ]);
                CommonHelper::update_change_group_time_for_fbs($change, $product->id);

                $productStock->fill(['yandex_market_fbs' => $product->count])->save();
                $product_stock_transaction->fill(["{$this->name}_mp_stock" => $product->count])->save();
            }
        }
    }

    public function productExists(Product $product): bool
    {
        return $product->codes()->yandex_barcode && $product->codes()->yandex_sku;
    }

    public function setCount(string $sku, int $count): array
    {
        /* https://yandex.ru/dev/market/partner-api/doc/ru/reference/stocks/updateStocks */
        $headers = [
            'Authorization' => $this->token,
            'Content-Type' => 'application/json'
        ];
        $body = json_encode([
            'skus' => [
                [
                    'sku' => $sku,
                    'items' => [
                        [
                            'count' => $count,
                            'updatedAt' => Carbon::now()->toIso8601String()
                        ]
                    ]
                ]
            ]
        ]);

        return CommonHelper::get_json_decoded_response(new Request('PUT', "{$this->endpoint}/campaigns/{$this->campaign}/offers/stocks", $headers, $body));
    }

    /**
     * Process order
     *
     * @param object $order
     * @return void
     */
    public function processOrder(object $order): void
    {
        if (!Order::where('source', 'Яндекс.Маркет')->where('external_id', $order->id)->exists()) {
            $o = new Order();
            $o->fill([
                'external_id' => $order->id,
                'status' => $order->status,
                'external_created_at' => Carbon::parse($order->creationDate),
                'total' => $order->buyerItemsTotal,
                'product_barcode' => $order->items[0]?->shopSku,
                'source' => 'Яндекс.Маркет',
                'payload' => json_encode($order)
            ]);
            $o->save();
        }
    }

    public function importCodesFromMps(?array $product_ids = null): void
    {
        $page_token = null;
        do {
            $apiData = $this->getProducts(200, $page_token);

            if (is_null($apiData)) break;

            $page_token = property_exists($apiData->result->paging, 'nextPageToken') ? $apiData->result->paging->nextPageToken : null;

            foreach ($apiData->result->offerMappings as $apiCard) {
                if ($product_ids) {
                    foreach ($product_ids as $product_id) {
                        $api_barcode = $apiCard->offer->barcodes[0] ?? null;
                        if (is_null($api_barcode)) continue;

                        $product = Product::where('id', $product_id)->where('barcode', $api_barcode)->first();

                        if (is_null($product)) continue;

                        $product->codes()->fill([
                            'yandex_article' => property_exists($apiCard->offer, 'vendorCode') ? $apiCard->offer->vendorCode : null,
                            'yandex_barcode' => $api_barcode,
                            'yandex_sku' => $apiCard->offer->offerId,
                        ])->save();
                    }
                } else {
                    $api_barcode = $apiCard->offer->barcodes[0] ?? null;
                    if (is_null($api_barcode)) continue;

                    $product = Product::where('barcode', $api_barcode)->first();

                    if (is_null($product)) continue;

                    $product->codes()->fill([
                        'yandex_article' => property_exists($apiCard->offer, 'vendorCode') ? $apiCard->offer->vendorCode : null,
                        'yandex_barcode' => $api_barcode,
                        'yandex_sku' => $apiCard->offer->offerId,
                    ])->save();
                }
            }
        } while (!is_null($page_token));
    }

    /**
     * Update product price and discount in cabinet
     *
     * @param array $offers
     * @return bool
     */
    public function setPriceInCabinet(array $offers): bool
    {
        /* https://yandex.ru/dev/market/partner-api/doc/ru/reference/business-assortment/updateBusinessPrices */
        $client = new Client();
        $headers = [
            'Authorization' => $this->token,
            'Content-Type' => 'application/json'
        ];
        $body = json_encode([
            'offers' => [$offers]
        ]);
        $request = new Request('POST', "{$this->endpoint}/businesses/{$this->business_id}/offer-prices/updates", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return true;
        }

        return false;
    }

    /**
     * Update product price and discount in cabinet
     *
     * @param array $offers
     * @return bool
     */
    public function setPriceInStore(array $offers): bool
    {
        /* https://yandex.ru/dev/market/partner-api/doc/ru/reference/assortment/updatePrices */
        $client = new Client();
        $headers = [
            'Authorization' => $this->token,
            'Content-Type' => 'application/json'
        ];
        $body = json_encode([
            'offers' => [$offers]
        ]);
        $request = new Request('POST', "{$this->endpoint}/campaigns/{$this->campaign}/offer-prices/updates", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return true;
        }

        return false;
    }
}
