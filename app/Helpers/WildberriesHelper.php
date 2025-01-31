<?php

namespace App\Helpers;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductChange;
use App\Models\ProductChangeGroup;
use App\Models\ProductCode;
use App\Models\ProductPrice;
use App\Models\ProductStock;
use App\Models\ProductStockTransaction;
use App\Models\ProductUnsyncWbCode;
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WildberriesHelper
{

    private string $discounts_prices_endpoint;
    private string $marketplace_api_endpoint;
    private string $statistics_endpoint;
    private string $content_api_endpoint;
    private string $token;
    private string $warehouse;


    public function __construct(string $token)
    {
        $this->token = $token;
        $this->discounts_prices_endpoint = 'https://discounts-prices-api.wb.ru';
        $this->marketplace_api_endpoint = 'https://marketplace-api.wildberries.ru';
        $this->content_api_endpoint = 'https://content-api.wildberries.ru';
        $this->statistics_endpoint = 'https://statistics-api.wildberries.ru';
        $this->warehouse = '162167';
        $this->name = "wb";
    }

    /**
     * Get orders for period
     *
     * @param string|null $date_from
     * @return array|null
     */
    public function getOrders(string $date_from = null): ?array
    {
        /*https://dev.wildberries.ru/en/openapi/orders-fbs/#tag/Orders/paths/~1api~1v3~1orders~1new/get*/
        $response = Http::withHeaders($this->getHeaders())
            ->get("https://marketplace-api.wildberries.ru/api/v3/orders", [
                'limit' => 1000,
                'next' => 0,
                'dateFrom' => Carbon::yesterday()->timestamp,
            ]);

        if ($response->successful()) {
            return $response->json()['orders'];
        }
        return null;
    }

    private function getHeaders(): array
    {
        return [
            'Authorization' => $this->token,
            'Content-Type' => 'application/json',
        ];
    }

    public function importStocksFromMps(): void
    {
        $this->syncFboStocks();
        $this->syncFbsStocks();
    }

    public function syncFboStocks(): void
    {
        /* https://openapi.wildberries.ru/statistics/api/ru/#tag/Statistika/paths/~1api~1v1~1supplier~1stocks/get */
        $client = new Client();
        $headers = [
            'Authorization' => $this->token
        ];
        $request = new Request('GET', "{$this->statistics_endpoint}/api/v1/supplier/stocks?dateFrom=2020-01-01", $headers);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            $stocks = json_decode($response->getBody()->getContents());

            if ($stocks) {
                foreach ($stocks as $stock) {
                    $product_id = ProductCode::where('wb_id', $stock->nmId)->first()?->product_id;
                    $product = Product::find($product_id);

                    if (is_null($product)) continue;

                    $product_stocks = ProductStock::where('product_id', $product_id)->firstOrNew();

                    if (!isset($product_stocks->wb_fbo['lastChangeDate'])
                        || Carbon::parse($stock->lastChangeDate) > Carbon::parse($product_stocks->wb_fbo['lastChangeDate'])
                    ) {
                        $current_quantity = $product_stocks->wb_fbo['quantityFull'] ?? 0;
                        $product_stocks->product_id = $product_id;
                        $product_stocks->wb_fbo = [
                            'warehouseName' => $stock->warehouseName,
                            'supplierArticle' => $stock->supplierArticle,
                            'quantity' => $stock->quantity,
                            'quantityFull' => $stock->quantityFull,
                            'inWayToClient' => $stock->inWayToClient,
                            'inWayFromClient' => $stock->inWayFromClient,
                            'Price' => $stock->Price,
                            'Discount' => $stock->Discount,
                            'lastChangeDate' => $stock->lastChangeDate
                        ];
                        $product_stocks->wb_fbo_quantity = $stock->quantity;
                        $product_stocks->save();

                        if ($current_quantity != $stock->quantityFull) {
                            $change_group = ProductChangeGroup::create([
                                'product_id' => $product->id,
                                'description' => 'Автоматическое изменение остатков FBO (WB)',
                            ]);

                            ProductChange::create([
                                'source' => 'WildBerries',
                                'product_id' => $product_id,
                                'description' => 'FBO склад<br>WB ➞ CRM',
                                'context' => "{$current_quantity} ➞ {$stock->quantity}",
                                'payload' => json_encode($stock),
                                'change_group_id' => $change_group->id
                            ]);
                        }
                    }
                }
            }
        }
    }

    public function syncFbsStocks(): void
    {
        /* https://openapi.wildberries.ru/marketplace/api/ru/#tag/Ostatki/paths/~1api~1v3~1stocks~1%7BwarehouseId%7D/post */
        DB::table('product_codes')
            ->orderBy('id')
            ->chunk(500, function ($codes) {
                $wb_barcodes = $codes
                    ->where('wb_barcode', '!=', null)
                    ->pluck('wb_barcode')
                    ->toArray();

                if (empty($wb_barcodes)) return;

                $client = new Client();
                $headers = [
                    'Authorization' => $this->token,
                    'Content-Type' => 'application/json'
                ];
                $body = json_encode(['skus' => $wb_barcodes]);
                $request = new Request('POST', "{$this->marketplace_api_endpoint}/api/v3/stocks/{$this->warehouse}", $headers, $body);
                $response = $client->sendAsync($request)->wait();

                if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
                    $stocks = json_decode($response->getBody()->getContents())?->stocks;

                    if ($stocks) {
                        foreach ($stocks as $stock) {
                            $product_code = ProductCode::where('wb_barcode', $stock->sku)->first();

                            if (is_null($product_code)) continue;

                            $product = Product::find($product_code->product_id);
                            if ($product->barcode !== "2017757314173") {
                                continue;
                            }


                            if (is_null($product) || !$this->productIsAvailable($product)) continue;

                            $product_stocks = ProductStock::where('product_id', $product->id)->firstOrNew();

                            if ($product_stocks->wb_fbs != $stock->amount) {

                                if (!ProductStockTransaction::transactionIsSuccessful($product, $this, $stock->amount)) {
                                    continue;
                                }

                                $current_stock = $product_stocks->wb_fbs ?? 0;

                                if ($current_stock != $stock->amount) {
                                    $change = ProductChange::create([
                                        'source' => 'WildBerries',
                                        'product_id' => $product->id,
                                        'description' => 'FBS склад<br>WB ➞ CRM',
                                        'context' => "{$current_stock} ➞ {$stock->amount}",
                                        'payload' => json_encode($stock),
                                        'change_group_id' => CommonHelper::get_change_group_id_for_fbs($product->id),
                                        'product_mps_availability' => CommonHelper::get_product_mps_availability($product)
                                    ]);
                                    CommonHelper::update_change_group_time_for_fbs($change, $product->id);

                                    if (CommonHelper::zero_product_stock_became_greater($current_stock, $stock->amount)) {
                                        CommonHelper::notify_about_zero_product_stock_became_greater("WB", $product->article, $stock->amount);
                                    }
                                }

                                $updated_product_stock = $product->count - ($current_stock - $stock->amount);

                                $change = ProductChange::create([
                                    'source' => 'CRM',
                                    'product_id' => $product->id,
                                    'description' => 'Остаток<br>WB ➞ CRM',
                                    'context' => "{$product->count} ➞ {$updated_product_stock}",
                                    'change_group_id' => CommonHelper::get_change_group_id_for_fbs($product->id),
                                    'product_mps_availability' => CommonHelper::get_product_mps_availability($product)
                                ]);
                                CommonHelper::update_change_group_time_for_fbs($change, $product->id);

                                $product->fill(['count' => $updated_product_stock])->save();
                            }

                            $product_stocks->fill([
                                'wb_fbs' => $stock->amount,
                                'product_id' => $product->id
                            ])->save();
                        }
                    }
                }
            });
    }

    public function productIsAvailable(Product $product): bool
    {
        return $product->availability()->wb;
    }


    private function fetchOrderIds(string $wbId, string $dateFrom): array
    {
        try {
            $response = Http::withHeaders($this->getHeaders())
                ->get("https://marketplace-api.wildberries.ru/api/v3/orders", [
                    'limit' => 1000,
                    'next' => 0,
                    'dateFrom' => 1736529805,
//                    'dateFrom' => Carbon::parse($dateFrom)->timestamp,
                ]);

            if (!$response->successful()) {
                Log::error("Failed to fetch orders. HTTP status: {$response->status()}");
                return [];
            }

            $data = $response->json();
            return collect($data['orders'])
                ->filter(fn($order) => $order['deliveryType'] === 'fbs' && (string)$order['nmId'] === $wbId)
                ->pluck('id')
                ->toArray();
        } catch (\Exception $e) {
            Log::error("Failed to fetch order IDs: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Fetch order statuses from the Wildberries API.
     */
    private function fetchOrderStatuses(array $orderIds): ?array
    {
        try {
            $response = Http::withHeaders($this->getHeaders())
                ->post("{$this->marketplace_api_endpoint}/api/v3/orders/status", [
                    'orders' => $orderIds,
                ]);

            if (!$response->successful()) {
                Log::error("Failed to fetch order statuses. HTTP status: {$response->status()}");
                return null;
            }

            return $response->json()['orders'] ?? null;
        } catch (\Exception $e) {
            Log::error("Failed to fetch order statuses: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Calculate ordered and returned product counts based on order statuses
     */
    private function calculateOrderStatusCounts(array $orders): object
    {
        $orderedStatuses = ['sold', 'sorted', 'waiting', 'ready_for_pickup', 'postponed_delivery'];
        $returnedStatuses = ['defect', 'canceled', 'canceled_by_client', 'declined_by_client', 'canceled_by_missed_call'];

        $ordered = 0;
        $returned = 0;

        foreach ($orders as $order) {
            if (in_array($order['wbStatus'], $orderedStatuses)) {
                $ordered++;
            } elseif (in_array($order['wbStatus'], $returnedStatuses)) {
                $returned++;
            }
        }

        return (object)["ordered" => $ordered, "returned" => $returned];
    }


    public function getProductOrdersAndRefundsSinceTransactionIsBlocked(ProductStockTransaction $blocked_transaction): ?array
    {
        $productCode = ProductCode::where('product_id', $blocked_transaction->product_id)->first();

        $orderIds = $this->fetchOrderIds($productCode->wb_id, Carbon::parse($blocked_transaction->blocked_at)->timestamp);

        if (!empty($orderIds)) {
            $orders = $this->fetchOrderStatuses($orderIds);

            if (!empty($orders)) {
                return $this->calculateOrderStatusCounts($orders);
            }
        }

        return null;
    }

//    public function productStocksTransactionIsSuccessful(int $product_id): bool
//    {
//        $productStock = ProductStock::where('product_id', $product_id)->first();
//        $pendingStock = ProductStockTransaction::where('product_id', $product_id)->first();
//        $productCode = ProductCode::where('product_id', $product_id)->first();
//
//        $crmStock = $productStock->wb_fbs;
//        $mpStock = $pendingStock->wb_mp_stock;
//        $wbId = $productCode->wb_id;
//
//        $mpStockAdjusted = null;
//        $orderIds = $this->fetchOrderIds($wbId, $pendingStock->blocked_at);
//
//        if (!empty($orderIds)) {
//            $orders = $this->fetchOrderStatuses($orderIds);
//
//            if (!empty($orders)) {
//                [$ordered, $returned] = $this->calculateOrderStatusCounts($orders);
//
//                $mpStockAdjusted = $mpStock + $ordered - $returned;
//            }
//        }
//
//        return !is_null($mpStockAdjusted) && $mpStockAdjusted === $crmStock;
//    }

    public function getOrdersAndReturnsSinceTransitionIsBlocked(ProductStockTransaction $product_stocks_transaction): object
    {
        $orderIds = $this->fetchOrderIds($product_stocks_transaction->product_codes()?->wb_id, $product_stocks_transaction->blocked_at);

        if (!empty($orderIds)) {
            $orders = $this->fetchOrderStatuses($orderIds);

            if (!empty($orders)) {
                return $this->calculateOrderStatusCounts($orders);
            }
        }

        return (object)[];
    }

    public function manageBlockedTransition(ProductStockTransaction $blocked_transaction, ?array $productOrdersAndRefunds): void
    {
        $mpStockAdjusted = null;

        if (!is_null($productOrdersAndRefunds)) {
            $mpStockAdjusted = $blocked_transaction->wb_mp_stock + $productOrdersAndRefunds["ordered"] - $productOrdersAndRefunds["returned"];
        }

        if (!is_null($mpStockAdjusted) && $mpStockAdjusted === $blocked_transaction->product_stocks()->wb_fbs) {
            $blocked_transaction->update([
                'stocks_are_updated' => true,
                'blocked_at' => null
            ]);
        }
    }

    public function importPricesFromMps(): void
    {
        $apiData = $this->getProducts();

        if (is_null($apiData)) return;

        foreach ($apiData as $apiCard) {
            $product = ProductCode::where('wb_id', $apiCard->nmID)->first()?->product();
            if (is_null($product)) continue;

            $old_price = $apiCard->sizes[0]->price;
            $price = $apiCard->sizes[0]->discountedPrice;

            $product_prices = ProductPrice::where('product_id', $product->id)->firstOrNew();
            $product_prices
                ->fill([
                    'product_id' => $product->id,
                    'wb_price' => $price,
                    'wb_discount' => $old_price > 0 ? round(($old_price - $price) * 100 / $old_price) : 0,
                    'wb_old_price' => $old_price
                ])
                ->save();
        }
    }

    /**
     * Get product list
     *
     * @return array|null
     */
    public function getProducts(): ?array
    {
        /* https://openapi.wildberries.ru/prices/api/ru/#tag/Spiski-tovarov/paths/~1api~1v2~1list~1goods~1filter/get */
        $client = new Client();
        $headers = [
            'Authorization' => $this->token
        ];

        $request = new Request('GET', "{$this->discounts_prices_endpoint}/api/v2/list/goods/filter?limit=1000", $headers);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return json_decode($response->getBody()->getContents())?->data?->listGoods;
        }

        return null;
    }

    /**
     * Get statuses list of orders
     *
     * @param array $orders_ids
     * @return array|null
     */
    public function getOrdersStatuses(array $orders_ids): ?array
    {
        /* https://openapi.wildberries.ru/marketplace/api/ru/#tag/Sborochnye-zadaniya/paths/~1api~1v3~1orders~1status/post */
        $client = new Client();
        $headers = [
            'Authorization' => $this->token,
            'Content-Type' => 'application/json'
        ];
        $body = json_encode([
            'orders' => $orders_ids
        ]);

        $request = new Request('POST', "{$this->marketplace_api_endpoint}/api/v3/orders/status", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return json_decode($response->getBody()->getContents())?->orders;
        }

        return null;
    }

    /**
     * Get product info
     *
     * @param string $wb_barcode
     * @return object|null
     */
    public function getNomenclature(string $wb_barcode): ?object
    {
        /* https://openapi.wildberries.ru/content/api/ru/#tag/Prosmotr/paths/~1content~1v2~1get~1cards~1list/post */
        $client = new Client();
        $headers = [
            'Authorization' => $this->token
        ];
        $body = json_encode([
            'settings' => [
                'cursor' => [
                    'limit' => 1
                ],
                'filter' => [
                    'textSearch' => $wb_barcode,
                    'withPhoto' => -1
                ]
            ]
        ]);

        $request = new Request('POST', "{$this->content_api_endpoint}/content/v2/get/cards/list", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return json_decode($response->getBody()->getContents())?->cards[0];
        }

        return null;
    }

    /**
     * Process order
     *
     * @param object $order
     * @return void
     */
    public function processOrder(object $order): void
    {
        if (!Order::where('source', 'WildBerries')->where('external_id', $order->srid)->exists()) {
            $o = new Order();
            $order_status_response = $this->fetchOrderStatuses([$order->nmId]);
            Log::info($order->nmId);
            Log::info(json_encode($order_status_response));
            $o->fill([
                'external_id' => $order->srid,
                'external_created_at' => Carbon::parse($order->date),
                'total' => $order->finishedPrice,
                'product_sku' => $order->nmId,
                'source' => 'WildBerries',
                'payload' => json_encode($order),
                'status' => is_array($order_status_response) ? $order_status_response[0]["wbStatus"] : null
            ]);
            $o->save();
        }
    }

    /**
     * Update product price and discount
     *
     * @param int $wb_id
     * @param int $price
     * @param int $discount
     * @return bool
     */
    public function setPrice(int $wb_id, int $price, int $discount = 0): bool
    {
        /* https://openapi.wildberries.ru/prices/api/ru/#tag/Ustanovka-cen-i-skidok/paths/~1api~1v2~1upload~1task/post */
        $client = new Client();
        $headers = [
            'Authorization' => $this->token
        ];
        $body = json_encode([
            'data' => [
                [
                    'nmID' => $wb_id,
                    'price' => $price,
                    'discount' => $discount
                ]
            ]
        ]);

        $request = new Request('POST', "{$this->discounts_prices_endpoint}/api/v2/upload/task", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return true;
        }

        return false;
    }

    public function exportStocksToMps(Product $product, ProductStock $productStock, ProductStockTransaction $product_stock_transaction): void
    {
        if ($this->productIsAvailable($product) && $this->productExists($product) && $product->count !== $productStock->wb_fbs) {
            $apiResponse = $this->setCount($product->codes()->wb_barcode, $product->count);

            if (CommonHelper::response_is_ok($apiResponse["status_code"])) {
                if (CommonHelper::zero_product_stock_became_greater($productStock->wb_fbs, $product->count)) {
                    CommonHelper::notify_about_zero_product_stock_became_greater("WB", $product->article, $product->count);
                }

                $change = ProductChange::create([
                    'source' => 'CRM',
                    'product_id' => $product->id,
                    'description' => 'FBS склад (WB)<br>CRM ➞ WB',
                    'context' => "{$productStock->wb_fbs} ➞ {$product->count}",
                    'payload' => json_encode($apiResponse["response"]),
                    'change_group_id' => CommonHelper::get_change_group_id_for_fbs($product->id),
                    'product_mps_availability' => CommonHelper::get_product_mps_availability($product)
                ]);
                CommonHelper::update_change_group_time_for_fbs($change, $product->id);

                $productStock->fill(['wb_fbs' => $product->count])->save();
                $product_stock_transaction->fill(["{$this->name}_mp_stock" => $product->count])->save();
            }
        }
    }

    public function productExists(Product $product): bool
    {
        return $product->codes()->wb_barcode && $product->codes()->wb_id;
    }

    /**
     * Update product count in warehouse
     *
     * @param string $barcode
     * @param int $count
     * @return bool
     */
    public function setCount(string $barcode, int $count): array
    {
        /* https://openapi.wildberries.ru/marketplace/api/ru/#tag/Ostatki/paths/~1api~1v3~1stocks~1%7BwarehouseId%7D/put */

        $headers = [
            'Authorization' => $this->token,
            'content-type' => 'application/json'
        ];
        $body = json_encode([
            'stocks' => [
                [
                    'sku' => $barcode,
                    'amount' => $count
                ]
            ]
        ]);

        /* Even if request is OK, we still get null response */
        return CommonHelper::get_json_decoded_response(new Request('PUT', "{$this->marketplace_api_endpoint}/api/v3/stocks/{$this->warehouse}", $headers, $body));
    }

    public function importCodesFromMps(?array $product_ids = null): void
    {
        $limit = 100;
        $total = $limit;
        $updatedAt = null;
        $nmID = null;

        while ($limit <= $total) {
            $apiData = $this->getNomenclatures($limit, $updatedAt, $nmID);

            /*
            Example of response:
            {
                "cards": [],
                "cursor": {
                    "nmID": 0,
                    "total": 0
                }
            }
            */
            if (is_null($apiData) || empty($apiData->cards) || !property_exists($apiData->cursor, 'updatedAt')) break;

            $total = $apiData->cursor->total;
            $updatedAt = $apiData->cursor->updatedAt;
            $nmID = $apiData->cursor->nmID;

            foreach ($apiData->cards as $apiCard) {
                if ($product_ids) {
                    foreach ($product_ids as $product_id) {
                        $product = Product::where('id', $product_id)->where('barcode', $apiCard->sizes[0]->skus[0])->first();

                        if (is_null($product)) continue;

                        $product->codes()->fill([
                            'wb_article' => $apiCard->vendorCode,
                            'wb_barcode' => $apiCard->sizes[0]->skus[0],
                            'wb_id' => $apiCard->nmID
                        ])->save();
                    }
                } else {
                    $product = Product::where('barcode', $apiCard->sizes[0]->skus[0])->first();

                    if (is_null($product)) continue;

                    $product->codes()->fill([
                        'wb_article' => $apiCard->vendorCode,
                        'wb_barcode' => $apiCard->sizes[0]->skus[0],
                        'wb_id' => $apiCard->nmID
                    ])->save();
                }
            }
        }
    }

    public function getNomenclatures(int $limit, ?string $updatedAt = null, ?int $nmID = null): ?object
    {
        /* https://openapi.wildberries.ru/content/api/ru/#tag/Prosmotr/paths/~1content~1v2~1get~1cards~1list/post */
        /* Из документации: Чтобы получить полный список номенклатур, если их больше 100, необходимо воспользоваться пагинацией. */
        $client = new Client();

        $headers = [
            'Authorization' => $this->token
        ];

        $body = json_encode([
            'settings' => [
                'cursor' => [
                    'limit' => $limit,
                    'updatedAt' => $updatedAt,
                    'nmID' => $nmID
                ],
                'filter' => [
                    'withPhoto' => -1
                ]
            ]
        ]);

        $request = new Request('POST', "{$this->content_api_endpoint}/content/v2/get/cards/list", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299)
            return json_decode($response->getBody()->getContents());

        return null;
    }

    public function importUnsyncCodes(): void
    {
        $limit = 100;
        $total = $limit;
        $updatedAt = null;
        $nmID = null;

        while ($limit <= $total) {
            $apiData = $this->getNomenclatures($limit, $updatedAt, $nmID);

            /*
            Example of response:
            {
                "cards": [],
                "cursor": {
                    "nmID": 0,
                    "total": 0
                }
            }
            */
            if (is_null($apiData) || empty($apiData->cards) || !property_exists($apiData->cursor, 'updatedAt')) break;

            $total = $apiData->cursor->total;
            $updatedAt = $apiData->cursor->updatedAt;
            $nmID = $apiData->cursor->nmID;

            foreach ($apiData->cards as $apiCard) {
                Log::info($apiCard->vendorCode);
                if (is_null(ProductCode::where('wb_article', $apiCard->vendorCode)->first()) && is_null(ProductUnsyncWbCode::where('wb_article', $apiCard->vendorCode)->first())) {
                    ProductUnsyncWbCode::create([
                        'wb_article' => $apiCard->vendorCode,
                        'wb_barcode' => $apiCard->sizes[0]->skus[0],
                        'wb_id' => $apiCard->nmID
                    ]);
                }
            }
        }
    }

    private function fetchOrderStatus(string $orderId): ?array
    {
        try {
            $response = Http::withHeaders($this->getHeaders())
                ->post("https://marketplace-api.wildberries.ru/api/v3/orders/status", [
                    'orders' => $orderId,
                ]);

            if (!$response->successful()) {
                Log::error("Failed to fetch order statuses. HTTP status: {$response->status()}");
                return null;
            }

            return $response->json()['orders'] ?? null;
        } catch (\Exception $e) {
            Log::error("Failed to fetch order statuses: " . $e->getMessage());
            return null;
        }
    }
}
