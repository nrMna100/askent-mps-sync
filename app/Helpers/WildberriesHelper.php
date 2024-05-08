<?php

	namespace App\Helpers;

    use App\Models\CodeCompare;
    use App\Models\Order;
    use App\Models\Product;
    use App\Models\ProductChange;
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
            $client = new Client();
            $headers = [
                'Authorization' => $this->token
            ];
            $from = $date_from ?? Carbon::now()->subMinutes(5)->toIso8601String();
            $request = new Request('GET', "{$this->statistics_endpoint}/api/v1/supplier/orders?dateFrom={$from}", $headers);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents());
            }

            return null;
        }

        /**
         * Get statuses list of orders
         *
         * @param array $orders_ids
         * @return array|null
         */
        public function getOrdersStatuses(array $orders_ids):?array
        {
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
        public function getProductInfo(string $wb_barcode):?object {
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

        /**
         * Get product prices and discounts
         *
         * @param string $wb_sku
         * @return object|null
         */
        public function getProductPrices(string $wb_sku):?object
        {
            $client = new Client();
            $headers = [
                'Authorization' => $this->token
            ];

            $request = new Request('GET', "{$this->discounts_prices_endpoint}/api/v2/list/goods/filter?limit=1&filterNmID={$wb_sku}", $headers);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents())?->data?->listGoods[0];
            }

            return null;
        }

        /**
         * Get product list
         *
         * @return array|null
         */
        public function getProducts():?array
        {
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
         * @param string $sku
         * @param int $count
         * @return bool
         */
        public function setCount(string $sku, int $count):bool
        {
            $client = new Client();
            $headers = [
                'Authorization' => $this->token
            ];
            $body = json_encode([
                'stocks' => [
                    [
                        'sku'    => $sku,
                        'amount' => $count
                    ]
                ]
            ]);

            $request = new Request('POST', "{$this->suppliers_endpoint}/api/v3/stocks/{$this->warehouse}", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return true;
            }

            return false;
        }

        /**
         * Update product price and discount
         *
         * @param int $wb_sku
         * @param int $price
         * @param int $discount
         * @return bool
         */
        public function setPrice(int $wb_sku, int $price, int $discount = 0):bool
        {
            $client = new Client();
            $headers = [
                'Authorization' => $this->token
            ];
            $body = json_encode([
                'data' => [
                    [
                        'nmID'      => $wb_sku,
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

        public function syncFboStocks():void
        {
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
                        $product_id = CodeCompare::where('wb_sku', $stock->nmId)->first()?->product_id;
                        $current_quantity = 0;

                        if ($product_id) {
                            $product_stocks = ProductStock::where('product_id', $product_id)->firstOrNew();

                            if (isset($product_stocks->wb_fbo[$stock->nmId])) {
                                $quantity           = $product_stocks->wb_fbo[$stock->nmId]['quantity'] ?? 0;
                                $inWayToClient      = $product_stocks->wb_fbo[$stock->nmId]['inWayToClient'] ?? 0;
                                $inWayFromClient    = $product_stocks->wb_fbo[$stock->nmId]['inWayFromClient'] ?? 0;
                                $current_quantity   = $quantity;

                                $product_stocks->wb_fbo[$stock->nmId] = [
                                    'warehouseName'     => $stock->warehouseName,
                                    'supplierArticle'   => $stock->supplierArticle,
                                    'quantity'          => $quantity + $stock->quantity,
                                    'inWayToClient'     => $inWayToClient + $stock->inWayToClient,
                                    'inWayFromClient'   => $inWayFromClient + $stock->inWayFromClient,
                                    'Price'             => $stock->Price,
                                    'Discount'          => $stock->Discount,
                                    'lastChangeDate'    => $stock->lastChangeDate
                                ];
                            } else {
                                $product_stocks->product_id = $product_id;
                                $product_stocks->wb_fbo = [
                                    [
                                        $stock->nmId => [
                                            'warehouseName'     => $stock->warehouseName,
                                            'supplierArticle'   => $stock->supplierArticle,
                                            'quantity'          => $stock->quantity,
                                            'inWayToClient'     => $stock->inWayToClient,
                                            'inWayFromClient'   => $stock->inWayFromClient,
                                            'Price'             => $stock->Price,
                                            'Discount'          => $stock->Discount,
                                            'lastChangeDate'    => $stock->lastChangeDate
                                        ]
                                    ]
                                ];
                            }
                            $product_stocks->save();

                            if ($current_quantity != $stock->quantity) {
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
            DB::table('products')
                ->orderBy('id')
                ->chunk(500, function ($products) {
                    $skus = $products
                        ->where('sku', '!=', '0')
                        ->where('sku', '!=', null)
                        ->pluck('sku')
                        ->toArray();

                    $client = new Client();
                    $headers = [
                        'Authorization' => $this->token,
                        'Content-Type' => 'application/json'
                    ];
                    $body = json_encode(['skus' => $skus]);
                    $request = new Request('POST', "{$this->suppliers_endpoint}/api/v3/stocks/162167", $headers, $body);
                    $response = $client->sendAsync($request)->wait();

                    if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                        $stocks = json_decode($response->getBody()->getContents())?->stocks;
                        if ($stocks) {
                            foreach ($stocks as $stock) {
                                $product = Product::where('sku', $stock->sku)->first();
                                if ($product) {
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
                                    }

                                    $product_stocks->fill([
                                        'wb_fbs' => $stock->amount,
                                        'product_id' => $product->id
                                    ])->save();
                                }
                            }
                        }
                    }
                });
        }
	}
