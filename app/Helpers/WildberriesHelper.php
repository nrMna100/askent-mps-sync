<?php

    namespace App\Helpers;

    use App\Models\Order;
    use App\Models\Product;
    use App\Models\ProductChange;
    use App\Models\ProductCode;
    use App\Models\ProductPrice;
    use App\Models\ProductStock;
    use Carbon\Carbon;
    use GuzzleHttp\Client;
    use GuzzleHttp\Psr7\Request;
    use Illuminate\Support\Facades\DB;

    class WildberriesHelper
    {

        private string $discounts_prices_endpoint;
        private string $suppliers_endpoint;
        private string $statistics_endpoint;
        private string $token;
        private string $warehouse;

        public function __construct(string $token)
        {
            $this->token = $token;
            $this->discounts_prices_endpoint = 'https://discounts-prices-api.wb.ru';
            $this->suppliers_endpoint = 'https://suppliers-api.wildberries.ru';
            $this->statistics_endpoint = 'https://statistics-api.wildberries.ru';
            $this->warehouse = '162167';
        }

        /**
         * Get orders for period
         *
         * @param string|null $date_from
         * @return array|null
         */
        public function getOrders(string $date_from = null):?array
        {
            /* https://openapi.wildberries.ru/statistics/api/ru/#tag/Statistika/paths/~1api~1v1~1supplier~1orders/get */
            $client = new Client();
            $headers = [
                'Authorization' => $this->token
            ];
            $from = $date_from ?? Carbon::now()->subMinutes(10)->toDateTimeLocalString();
            $request = new Request('GET', "{$this->statistics_endpoint}/api/v1/supplier/orders?dateFrom={$from}", $headers);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents());
            }
            return null;
        }

        public function importStocksFromMps(): void {
            $this->syncFboStocks();
            $this->syncFbsStocks();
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
                        'wb_discount' => round(($old_price - $price) * 100 / $old_price),
                        'wb_old_price' => $old_price
                    ])
                    ->save();
            }
        }


        /**
         * Get statuses list of orders
         *
         * @param array $orders_ids
         * @return array|null
         */
        public function getOrdersStatuses(array $orders_ids):?array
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

            $request = new Request('POST', "{$this->suppliers_endpoint}/api/v3/orders/status", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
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
        public function getNomenclature(string $wb_barcode):?object {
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

            $request = new Request('POST', "{$this->suppliers_endpoint}/content/v2/get/cards/list", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents())?->cards[0];
            }

            return null;
        }

        public function getNomenclatures(int $limit, ?string $updatedAt = null, ?int $nmID = null):?object {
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

            $request = new Request('POST', "{$this->suppliers_endpoint}/content/v2/get/cards/list", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299)
                return json_decode($response->getBody()->getContents());

            return null;
        }

        /**
         * Get product list
         *
         * @return array|null
         */
        public function getProducts():?array
        {
            /* https://openapi.wildberries.ru/prices/api/ru/#tag/Spiski-tovarov/paths/~1api~1v2~1list~1goods~1filter/get */
            $client = new Client();
            $headers = [
                'Authorization' => $this->token
            ];

            $request = new Request('GET', "{$this->discounts_prices_endpoint}/api/v2/list/goods/filter?limit=1000", $headers);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents())?->data?->listGoods;
            }

            return null;
        }

        /**
         * Process order
         *
         * @param object $order
         * @return void
         */
        public function processOrder(object $order):void
        {
            if (!Order::where('source', 'WildBerries')->where('external_id', $order->srid)->exists()) {
                $o = new Order();
                $o->fill([
                    'external_id'           => $order->srid,
                    'external_created_at'   => Carbon::parse($order->date),
                    'total'                 => $order->finishedPrice,
                    'product_sku'           => $order->nmId,
                    'product_barcode'       => $order->supplierArticle,
                    'source'                => 'WildBerries',
                    'payload'               => json_encode($order)
                ]);
                $o->save();
            }
        }

        /**
         * Update product count in warehouse
         *
         * @param string $barcode
         * @param int $count
         * @return bool
         */
        public function setCount(string $barcode, int $count):bool
        {
            /* https://openapi.wildberries.ru/marketplace/api/ru/#tag/Ostatki/paths/~1api~1v3~1stocks~1%7BwarehouseId%7D/put */
            $client = new Client();
            $headers = [
                'Authorization' => $this->token,
                'content-type' => 'application/json'
            ];
            $body = json_encode([
                'stocks' => [
                    [
                        'sku'    => $barcode,
                        'amount' => $count
                    ]
                ]
            ]);

            $request = new Request('PUT', "{$this->suppliers_endpoint}/api/v3/stocks/{$this->warehouse}", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return true;
            }

            return false;
        }

        /**
         * Update product price and discount
         *
         * @param int $wb_id
         * @param int $price
         * @param int $discount
         * @return bool
         */
        public function setPrice(int $wb_id, int $price, int $discount = 0):bool
        {
            /* https://openapi.wildberries.ru/prices/api/ru/#tag/Ustanovka-cen-i-skidok/paths/~1api~1v2~1upload~1task/post */
            $client = new Client();
            $headers = [
                'Authorization' => $this->token
            ];
            $body = json_encode([
                'data' => [
                    [
                        'nmID'      => $wb_id,
                        'price'     => $price,
                        'discount'  => $discount
                    ]
                ]
            ]);

            $request = new Request('POST', "{$this->discounts_prices_endpoint}/api/v2/upload/task", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return true;
            }

            return false;
        }

        public function exportStocksToMps (Product $product, ProductStock $productStock): void
        {
            if ($this->productIsAvailable($product) && $this->productExists($product) && $product->count !== $productStock->wb_fbs) {
                if ($this->setCount($product->codes()->wb_barcode, $product->count)) {
                    ProductChange::create([
                        'source' => 'CRM',
                        'product_id' => $product->id,
                        'description' => 'FBS склад (WB)',
                        'context' => "{$productStock->wb_fbs} ➞ {$product->count}",
                    ]);

                    $productStock->fill(['wb_fbs' => $product->count])->save();
                }
            }
        }

        public function productExists(Product $product):bool
        {
            return $product->codes()->wb_barcode && $product->codes()->wb_id;
        }

        public function productIsAvailable(Product $product):bool
        {
            return $product->availability()->wb;
        }

        public function importCodesFromMps(?array $product_ids = null):void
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

        public function syncFboStocks():void
        {
            /* https://openapi.wildberries.ru/statistics/api/ru/#tag/Statistika/paths/~1api~1v1~1supplier~1stocks/get */
            $client = new Client();
            $headers = [
                'Authorization' => $this->token
            ];
            $request = new Request('GET', "{$this->statistics_endpoint}/api/v1/supplier/stocks?dateFrom=2020-01-01", $headers);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                $stocks = json_decode($response->getBody()->getContents());

                if ($stocks) {
                    foreach ($stocks as $stock) {
                        $product_id = ProductCode::where('wb_id', $stock->nmId)->first()?->product_id;
                        $product = Product::find($product_id);

                        if (is_null($product) || !$this->productIsAvailable($product)) continue;

                        $product_stocks = ProductStock::where('product_id', $product_id)->firstOrNew();

                        if (!isset($product_stocks->wb_fbo['lastChangeDate'])
                            || Carbon::parse($stock->lastChangeDate) > Carbon::parse($product_stocks->wb_fbo['lastChangeDate'])
                        ) {
                            $current_quantity = $product_stocks->wb_fbo['quantityFull'] ?? 0;
                            $product_stocks->product_id = $product_id;
                            $product_stocks->wb_fbo = [
                                'warehouseName'     => $stock->warehouseName,
                                'supplierArticle'   => $stock->supplierArticle,
                                'quantity'          => $stock->quantity,
                                'quantityFull'      => $stock->quantityFull,
                                'inWayToClient'     => $stock->inWayToClient,
                                'inWayFromClient'   => $stock->inWayFromClient,
                                'Price'             => $stock->Price,
                                'Discount'          => $stock->Discount,
                                'lastChangeDate'    => $stock->lastChangeDate
                            ];
                            $product_stocks->save();

                            if ($current_quantity != $stock->quantityFull) {
                                ProductChange::create([
                                    'source' => 'WildBerries',
                                    'product_id' => $product_id,
                                    'description' => 'FBO склад',
                                    'context' => "{$current_quantity} ➞ {$stock->quantity}",
                                ]);
                            }
                        }
                    }
                }
            }
        }

        public function syncFbsStocks():void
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
                        'Content-Type'  => 'application/json'
                    ];
                    $body = json_encode(['skus' => $wb_barcodes]);
                    $request = new Request('POST', "{$this->suppliers_endpoint}/api/v3/stocks/162167", $headers, $body);
                    $response = $client->sendAsync($request)->wait();

                    if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                        $stocks = json_decode($response->getBody()->getContents())?->stocks;
                        if ($stocks) {
                            foreach ($stocks as $stock) {
                                $product_code = ProductCode::where('wb_barcode', $stock->sku)->first();

                                if (is_null($product_code)) continue;

                                $product = Product::find($product_code->product_id);
                                if (is_null($product) || !$this->productIsAvailable($product)) continue;

                                $product_stocks = ProductStock::where('product_id', $product->id)->firstOrNew();

                                if ($product_stocks->wb_fbs != $stock->amount) {
                                    $current_stock = $product_stocks->wb_fbs ?? 0;

                                    if ($current_stock != $stock->amount) {
                                        ProductChange::create([
                                            'source' => 'WildBerries',
                                            'product_id' => $product->id,
                                            'description' => 'FBS склад',
                                            'context' => "{$current_stock} ➞ {$stock->amount}",
                                        ]);
                                    }

                                    $updated_product_stock = $product->count - ($current_stock - $stock->amount);

                                    ProductChange::create([
                                        'source' => 'CRM',
                                        'product_id' => $product->id,
                                        'description' => 'Остаток',
                                        'context' => "{$product->count} ➞ {$updated_product_stock}",
                                    ]);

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
    }
