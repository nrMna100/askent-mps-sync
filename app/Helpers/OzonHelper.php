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
use Carbon\Carbon;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class OzonHelper
{
    private string $client_id;
    private string $endpoint;
    private string $token;
    private int $warehouse_id;

    public function __construct(string $token, string $client_id)
    {
        $this->client_id = $client_id;
        $this->token = $token;
        $this->endpoint = 'https://api-seller.ozon.ru';
        $this->warehouse_id = 22963618894000; /* warehouse_id was get by https://api-seller.ozon.ru/v1/warehouse/list method */
        $this->name = "ozon";
    }

    /**
     * Get orders for period
     *
     * @param string|null $date_from
     * @return array|null
     */
    public function getOrders(string $date_from = null): ?array
    {
        /* https://docs.ozon.ru/api/seller/#operation/PostingAPI_GetFbsPostingUnfulfilledList */
        $client = new Client();
        $headers = [
            'Api-Key' => $this->token,
            'Client-Id' => $this->client_id,
            'Content-Type' => 'application/json'
        ];
        $from = $date_from ?? Carbon::now()->subDay()->toIso8601String();
        $to = Carbon::now()->toIso8601String();
        $body = json_encode([
            'dir' => 'ASC',
            'filter' => [
                'cutoff_from' => $from,
                'cutoff_to' => $to,
                'delivery_method_id' => [],
                'provider_id' => [],
                'warehouse_id' => []
            ],
            'limit' => 100,
            'offset' => 0,
            'with' => [
                'analytics_data' => true,
                'barcodes' => true,
                'financial_data' => true,
                'translit' => true
            ]
        ]);

        $request = new Request('POST', "{$this->endpoint}/v3/posting/fbs/unfulfilled/list", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {

            return json_decode($response->getBody()->getContents())?->result?->postings;
        }

        return null;
    }

    public function importStocksFromMps(): void
    {
        $limit = 1000;
        $total = $limit;
        $lastId = null;

        while ($limit <= $total) {
            $apiData = $this->getProductInfoStocks($limit, $lastId);

            if (is_null($apiData)) break;

            $total = $apiData->result->total;
            $lastId = $apiData->result->last_id;

            foreach ($apiData->result->items as $apiCard) {
                $product_codes = ProductCode::where('ozon_article', $apiCard->offer_id)->first();
                if (is_null($product_codes)) continue;

                $product = Product::find($product_codes->product_id);
                if ($product->barcode !== "2017757314173") {
                    continue;
                }

                if (is_null($product)) continue;

                $product_stocks = ProductStock::where('product_id', $product->id)->first();
                if (is_null($product_stocks)) continue;

                $apiCardStocks = [];
                $apiFbsResponse = null;
                $apiFboResponse = null;

                foreach ($apiCard->stocks as $stocks) {
                    if ($stocks->type === 'fbs') {
                        $apiFbsResponse = $stocks;
                        $apiCardStocks["fbs_present"] = $stocks->present;
                        $apiCardStocks["fbs_reserved"] = $stocks->reserved;
                    } else if ($stocks->type === 'fbo') {
                        $apiFboResponse = $stocks;
                        $apiCardStocks["fbo_present"] = $stocks->present;
                    }
                }

                if ($product_stocks->ozon_fbo !== $apiCardStocks["fbo_present"]) {
                    $change_group = ProductChangeGroup::create([
                        'product_id' => $product->id,
                        'description' => 'Автоматическое изменение остатков FBO (OZON)',
                    ]);

                    ProductChange::create([
                        'source' => 'Ozon',
                        'product_id' => $product->id,
                        'description' => 'FBO склад<br>OZON ➞ CRM',
                        'context' => "{$product_stocks->ozon_fbo} ➞ {$apiCardStocks["fbo_present"]}",
                        'payload' => json_encode($apiFboResponse),
                        'change_group_id' => $change_group->id
                    ]);
                }

                $product_stocks->ozon_fbo = $apiCardStocks["fbo_present"];
                $product_stocks->save();

                if (!$this->productIsAvailable($product)) continue;

                $product_fbs_stocks = $product_stocks->ozon_fbs ?? 0;

                if ($product_stocks->ozon_fbs_reserved !== $apiCardStocks["fbs_reserved"]) {
                    $change = ProductChange::create([
                        'source' => 'Ozon',
                        'product_id' => $product->id,
                        'description' => 'FBS Резерв<br>OZON ➞ CRM',
                        'context' => "{$product_stocks->ozon_fbs_reserved} ➞ {$apiCardStocks["fbs_reserved"]}",
                        'payload' => json_encode($apiFbsResponse),
                        'change_group_id' => CommonHelper::get_change_group_id_for_fbs($product->id),
                        'product_mps_availability' => CommonHelper::get_product_mps_availability($product)
                    ]);

                    CommonHelper::update_change_group_time_for_fbs($change, $product->id);
                }

                $product_stocks->ozon_fbs_reserved = $apiCardStocks["fbs_reserved"];
                $product_stocks->save();

//                $product_fbs_stocks_without_reserve = 0;
                $product_fbs_stocks_without_reserve = $apiCardStocks["fbs_present"] - $product_stocks->ozon_fbs_reserved;


                if ($product_fbs_stocks !== $product_fbs_stocks_without_reserve) {

                    if (!ProductStockTransaction::transactionIsSuccessful($product, $this, $product_fbs_stocks_without_reserve)) {
                        continue;
                    }

                    $change = ProductChange::create([
                        'source' => 'Ozon',
                        'product_id' => $product->id,
                        'description' => 'FBS склад<br>OZON ➞ CRM',
                        'context' => "{$product_fbs_stocks} ➞ {$product_fbs_stocks_without_reserve}",
                        'payload' => json_encode($apiFbsResponse),
                        'change_group_id' => CommonHelper::get_change_group_id_for_fbs($product->id),
                        'product_mps_availability' => CommonHelper::get_product_mps_availability($product)
                    ]);
                    CommonHelper::update_change_group_time_for_fbs($change, $product->id);

                    if (CommonHelper::zero_product_stock_became_greater($product_fbs_stocks, $product_fbs_stocks_without_reserve)) {
                        CommonHelper::notify_about_zero_product_stock_became_greater("OZON", $product->article, $product_fbs_stocks_without_reserve);
                    }

                    $updated_product_stock = $product->count - ($product_fbs_stocks - $product_fbs_stocks_without_reserve);

                    ProductChange::create([
                        'source' => 'CRM',
                        'product_id' => $product->id,
                        'description' => 'Остаток<br>OZON ➞ CRM',
                        'context' => "{$product->count} ➞ {$updated_product_stock}",
                        'change_group_id' => CommonHelper::get_change_group_id_for_fbs($product->id),
                        'product_mps_availability' => CommonHelper::get_product_mps_availability($product)
                    ]);

                    $product->fill(['count' => $updated_product_stock])->save();
                }

                $product_stocks->ozon_fbs = $product_fbs_stocks_without_reserve;
                $product_stocks->save();
            }
        }
    }

    public function getProductInfoStocks(int $limit, ?string $lastId = null): ?object
    {
        /* https://docs.ozon.ru/api/seller/#operation/ProductAPI_GetProductInfoStocksV3 */
        /* Из документации: Количество значений на странице. Минимум — 1, максимум — 1000. */
        $client = new Client();
        $headers = [
            'Client-Id' => $this->client_id,
            'Api-Key' => $this->token
        ];
        $body = json_encode([
            'filter' => [
                'visibility' => 'All'
            ],
            'limit' => $limit,
            'last_id' => $lastId
        ]);

        $request = new Request('POST', "{$this->endpoint}/v3/product/info/stocks", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return json_decode($response->getBody()->getContents());
        }

        return null;
    }

    public function productIsAvailable(Product $product): bool
    {
        return $product->availability()->ozon;
    }

//    public function productStocksTransactionIsSuccessful(int $product_id): bool
//    {
//        $productStock = ProductStock::where('product_id', $product_id)->first();
//        $pendingStock = ProductStockTransaction::where('product_id', $product_id)->first();
//        $productCode = ProductCode::where('product_id', $product_id)->first();
//
//        $crmStock = $productStock->ozon_fbs;
//        $mpStock = $pendingStock->ozon_mp_stock;
//        $ozonArticle = $productCode->ozon_article;
//
//        $mpStockAdjusted = null;
//        $orders = $this->fetchOzonOrders($pendingStock->blocked_at);
//
//        if (!is_null($orders)) {
//            $productOrders = $this->filterProductOrders($orders, $ozonArticle);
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
        $orders = $this->fetchOzonOrders($product_stocks_transaction->blocked_at);

        if (!is_null($orders)) {
            $productOrders = $this->filterProductOrders($orders, $product_stocks_transaction->product_codes()?->ozon_article);

            return $this->calculateOrderStatusCounts($productOrders);
        }

        return (object)[];
    }

    private function fetchOzonOrders(string $dateFrom): ?array
    {
        $headers = [
            'Client-Id' => $this->client_id,
            'Api-Key' => $this->token,
        ];

        $body = [
            'filter' => [
//                'since' => Carbon::parse($dateFrom)->toIso8601String(),
                'since' => "2024-12-10T16:50:00+03:00",
                'to' => Carbon::now()->toIso8601String(),
            ],
            'limit' => 1000,
        ];

        try {
            $response = Http::withHeaders($headers)
                ->post("{$this->endpoint}/v3/posting/fbs/list", $body);

            return $response->json('result.postings');
        } catch (\Exception $e) {
            Log::error("Failed to fetch Ozon orders: " . $e->getMessage());
            return null;
        }
    }

    private function filterProductOrders(array $orders, string $ozonArticle): array
    {
        $filteredOrders = [];

        foreach ($orders as $order) {
            foreach ($order['products'] as $product) {
                if ($product['offer_id'] === $ozonArticle) {
                    $filteredOrders[] = [
                        'order_status' => $order['status'],
                        'quantity' => $product['quantity'],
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
            'acceptance_in_progress', 'arbitration', 'awaiting_approve', 'awaiting_deliver',
            'awaiting_packaging', 'awaiting_registration', 'awaiting_verification',
            'client_arbitration', 'delivering', 'delivered', 'sent_by_seller',
        ];

        $returnedStatuses = [
            'cancelled', 'not_accepted', 'cancelled_from_split_pending',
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
        $apiData = $this->getProducts();

        if (is_null($apiData)) return;

        foreach ($apiData as $apiCard) {
            $product = ProductCode::where('ozon_article', $apiCard->offer_id)->first()?->product();
            if (is_null($product)) continue;

            $old_price = (int)$apiCard->old_price;
            $price = (int)$apiCard->price;

            $product_prices = ProductPrice::where('product_id', $product->id)->firstOrNew();
            $product_prices
                ->fill([
                    'product_id' => $product->id,
                    'ozon_price' => $price,
                    'ozon_discount' => $old_price > 0 ? round(($old_price - $price) * 100 / $old_price) : 0,
                    'ozon_old_price' => $old_price
                ])
                ->save();
        }
    }

    /**
     * Get products ids
     *
     * @return object|null
     */
    public function getProducts(): ?array
    {
        /* https://docs.ozon.ru/api/seller/#operation/ProductAPI_GetProductList */
        $client = new Client();
        $headers = [
            'Client-Id' => $this->client_id,
            'Api-Key' => $this->token
        ];
        $body = json_encode([
            'limit' => 1000
        ]);

        $request = new Request('POST', "{$this->endpoint}/v2/product/list", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            $items = json_decode($response->getBody()->getContents())?->result?->items;
            if ($items) {
                $ids = array_column($items, 'product_id');

                if ($ids) {
                    return $this->getProductsInfo($ids);
                }
            }
        }

        return null;
    }

    /**
     * Get products info
     *
     * @param array $products_ids
     * @return array|null
     */
    public function getProductsInfo(array $products_ids): ?array
    {
        /* https://docs.ozon.ru/api/seller/#operation/ProductAPI_GetProductInfoListV2 */
        $client = new Client();
        $headers = [
            'Client-Id' => $this->client_id,
            'Api-Key' => $this->token
        ];
        $body = json_encode([
            'product_id' => $products_ids
        ]);

        $request = new Request('POST', "{$this->endpoint}/v2/product/info/list", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return json_decode($response->getBody()->getContents())?->result?->items;
        }

        return null;
    }

    public function exportStocksToMps(Product $product, ProductStock $productStock, ProductStockTransaction $product_stock_transaction): void
    {
        if ($this->productIsAvailable($product) && $this->productExists($product) && $product->count !== $productStock->ozon_fbs) {
            $apiResponse = $this->setCount($product->codes()->ozon_article, (int)$product->codes()->ozon_id, $product->count);

            if (CommonHelper::response_is_ok($apiResponse["status_code"])) {
                $change = ProductChange::create([
                    'source' => 'CRM',
                    'product_id' => $product->id,
                    'description' => 'FBS склад (OZON)<br>CRM ➞ OZON',
                    'context' => "{$productStock->ozon_fbs} ➞ {$product->count}",
                    'payload' => json_encode($apiResponse["response"]),
                    'change_group_id' => CommonHelper::get_change_group_id_for_fbs($product->id),
                    'product_mps_availability' => CommonHelper::get_product_mps_availability($product)
                ]);
                CommonHelper::update_change_group_time_for_fbs($change, $product->id);

                if ($apiResponse["response"]?->result[0]->updated) {
                    if (CommonHelper::zero_product_stock_became_greater($productStock->ozon_fbs, $product->count)) {
                        CommonHelper::notify_about_zero_product_stock_became_greater("OZON", $product->article, $product->count);
                    }

                    $productStock->fill(['ozon_fbs' => $product->count])->save();
                    $product_stock_transaction->fill(["{$this->name}_mp_stock" => $product->count])->save();
                } else {
                    $tg = new TelegramHelper();
                    $tg->sendMessage("Не удалось экспортировать остатки OZON для товара {$product->article} с {$productStock->ozon_fbs} на {$product->count}", config('services.telegram.groups.errors.id'));
                }
            }
        }
    }

    public function productExists(Product $product): bool
    {
        return $product->codes()->ozon_article && $product->codes()->ozon_id;
    }

    public function setCount(string $ozon_barcode, int $ozon_id, int $stock): array
    {
        /* https://docs.ozon.ru/api/seller/#operation/ProductAPI_ProductsStocksV2 */
        $headers = [
            'Client-Id' => $this->client_id,
            'Api-Key' => $this->token
        ];
        $body = json_encode([
            'stocks' => [
                [
                    'offer_id' => $ozon_barcode,
                    'product_id' => $ozon_id,
                    'stock' => $stock,
                    'warehouse_id' => $this->warehouse_id
                ]
            ]
        ]);

        return CommonHelper::get_json_decoded_response(new Request('POST', "{$this->endpoint}/v2/products/stocks", $headers, $body));
    }

    public function importCodesFromMps(?array $product_ids = null): void
    {
        $limit = 1000;
        $total = $limit;
        $lastId = null;

        $ozon_ids = [];

        /* Add ozon article, barcode and id */
        while ($limit <= $total) {
            $apiData = $this->getProductAttributes($limit, $lastId);

            if (is_null($apiData)) break;

            $total = $apiData->total;
            $lastId = $apiData->last_id;

            foreach ($apiData->result as $apiCard) {
                if ($product_ids) {
                    foreach ($product_ids as $product_id) {
                        $product = Product::where('id', $product_id)->where('barcode', $apiCard->barcode)->first();

                        if (is_null($product)) continue;

                        $product->codes()->fill([
                            'ozon_article' => $apiCard->offer_id,
                            'ozon_barcode' => $apiCard->barcode,
                            'ozon_id' => $apiCard->id,
                        ])->save();

                        $ozon_ids[] = $apiCard->id;
                    }
                } else {
                    $product = Product::where('barcode', $apiCard->barcode)->first();

                    if (is_null($product)) continue;

                    $product->codes()->fill([
                        'ozon_article' => $apiCard->offer_id,
                        'ozon_barcode' => $apiCard->barcode,
                        'ozon_id' => $apiCard->id,
                    ])->save();

                    $ozon_ids[] = $apiCard->id;
                }
            }
        }

        /* Add ozon sku */
        if (empty($ozon_ids)) return;

        $apiData = $this->getProductsInfo($ozon_ids);

        if (is_null($apiData)) return;

        foreach ($apiData as $apiCard) {
            if ($product_ids) {
                foreach ($product_ids as $product_id) {
                    $product = Product::where('id', $product_id)->where('barcode', $apiCard->barcode)->first();

                    if (is_null($product)) continue;

                    $product->codes()->fill([
                        'ozon_sku' => $apiCard->sku,
                    ])->save();
                }
            } else {
                $product = Product::where('barcode', $apiCard->barcode)->first();

                if (is_null($product)) continue;

                $product->codes()->fill([
                    'ozon_sku' => $apiCard->sku,
                ])->save();
            }
        }
    }

    public function getProductAttributes(int $limit, ?string $lastId = null): ?object
    {
        /* https://docs.ozon.ru/api/seller/#operation/ProductAPI_GetProductAttributesV3 */
        /* Из документации: Количество значений на странице. Минимум — 1, максимум — 1000. */
        $client = new Client();
        $headers = [
            'Client-Id' => $this->client_id,
            'Api-Key' => $this->token
        ];
        $body = json_encode([
            'filter' => [
                'visibility' => 'All'
            ],
            'limit' => $limit,
            'last_id' => $lastId
        ]);

        $request = new Request('POST', "{$this->endpoint}/v3/products/info/attributes", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return json_decode($response->getBody()->getContents());
        }

        return null;
    }

    public function getProductAttribute(string $ozon_id): ?object
    {
        /* https://docs.ozon.ru/api/seller/#operation/ProductAPI_GetProductAttributesV3 */
        $client = new Client();
        $headers = [
            'Client-Id' => $this->client_id,
            'Api-Key' => $this->token
        ];
        $body = json_encode([
            'filter' => [
                'product_id' => [
                    $ozon_id
                ],
                'visibility' => 'All'
            ],
            'limit' => 1,
        ]);

        $request = new Request('POST', "{$this->endpoint}/v3/products/info/attributes", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return json_decode($response->getBody()->getContents());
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
        if (!Order::where('source', 'Ozon')->where('external_id', $order->order_id)->exists()) {
            $o = new Order();
            $o->fill([
                'external_id' => $order->order_id,
                'status' => $order->status,
                'external_created_at' => Carbon::parse($order->in_process_at),
                'total' => $order->products[0]?->price,
                'product_barcode' => $order->products[0]?->offer_id,
                'source' => 'Ozon',
                'payload' => json_encode($order)
            ]);
            $o->save();
        }
    }

    /**
     * Set product price
     *
     * @param int $ozon_sku
     * @param string $price
     * @param string $old_price
     * @return bool
     */
    public function setPrice(int $ozon_sku, string $price, string $old_price = '0'): bool
    {
        /* https://docs.ozon.ru/api/seller/#operation/ProductAPI_ProductStocksByWarehouseFbs */
        $client = new Client();
        $headers = [
            'Client-Id' => $this->client_id,
            'Api-Key' => $this->token
        ];
        $body = json_encode([
            'prices' => [
                [
                    'product_id' => $ozon_sku,
                    'price' => $price,
                    'old_price' => $old_price
                ]
            ]
        ]);

        $request = new Request('POST', "{$this->endpoint}/v1/product/import/prices", $headers, $body);
        $response = $client->sendAsync($request)->wait();

        if ($response->getStatusCode() >= 200 && $response->getStatusCode() <= 299) {
            return true;
        }

        return false;
    }
}
