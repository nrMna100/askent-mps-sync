<?php

	namespace App\Helpers;

	use App\Models\Order;
    use App\Models\Product;
    use App\Models\ProductCode;
    use Carbon\Carbon;
    use GuzzleHttp\Client;
    use GuzzleHttp\Psr7\Request;

    class OzonHelper
	{
        private string $client_id;
        private string $endpoint;
        private string $token;

        public function __construct(string $token, string $client_id)
        {
            $this->client_id = $client_id;
            $this->token = $token;
            $this->endpoint = 'https://api-seller.ozon.ru';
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
                'Api-Key'       => $this->token,
                'Client-Id'     => $this->client_id,
                'Content-Type'  => 'application/json'
            ];
            $from = $date_from ?? Carbon::now()->subMinutes(10)->toIso8601String();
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

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {

                return json_decode($response->getBody()->getContents())?->result?->postings;
            }

            return null;
        }

        /**
         * Get products ids
         *
         * @return object|null
         */
        public function getProducts():?array
        {
            $client = new Client();
            $headers = [
                'Client-Id' => $this->client_id,
                'Api-Key' => $this->token
            ];
            $body= json_encode([
                'limit' => 1000
            ]);

            $request = new Request('POST', "{$this->endpoint}/v2/product/list", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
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

        public function productExists(ProductCode $productCode):bool
        {
            return $productCode->ozon_article && $productCode->ozon_id;
        }

        public function importCodesFromMps(?array $product_code_ids):void
        {
            $limit = 1000;
            $total = $limit;
            $lastId = null;

            while ($limit <= $total) {
                $apiData = $this->getProductAttributes($limit, $lastId);

                if (is_null($apiData)) break;

                $total = $apiData->total;
                $lastId = $apiData->last_id;

                foreach ($apiData->result as $apiCard) {
                    if ($product_code_ids) {
                        foreach ($product_code_ids as $product_code_id) {
                            $product = Product::where('id', $product_code_id)->where('barcode', $apiCard->barcode)->first();

                            if (is_null($product)) continue;

                            $product->codes()->fill([
                                'ozon_article' => $apiCard->offer_id,
                                'ozon_barcode' => $apiCard->barcode,
                                'ozon_id' => $apiCard->id,
                            ])->save();
                        }
                    } else {
                        $product = Product::where('barcode', $apiCard->barcode)->first();

                        if (is_null($product)) continue;

                        $product->codes()->fill([
                            'ozon_article' => $apiCard->offer_id,
                            'ozon_barcode' => $apiCard->barcode,
                            'ozon_id' => $apiCard->id,
                        ])->save();
                    }
                }
            }
        }

        /**
         * Get products info
         *
         * @param array $products_ids
         * @return array|null
         */
        public function getProductsInfo(array $products_ids):?array
        {
            $client = new Client();
            $headers = [
                'Client-Id' => $this->client_id,
                'Api-Key' => $this->token
            ];
            $body= json_encode([
                'product_id' => $products_ids
            ]);

            $request = new Request('POST', "{$this->endpoint}/v2/product/info/list", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents())?->result?->items;
            }

            return null;
        }

        public function getProductAttributes(int $limit, ?string $lastId = null):?object
        {
            /* https://docs.ozon.ru/api/seller/#operation/ProductAPI_GetProductAttributesV3 */
            /* Из документации: Количество значений на странице. Минимум — 1, максимум — 1000. */
            $client = new Client();
            $headers = [
                'Client-Id' => $this->client_id,
                'Api-Key' => $this->token
            ];
            $body= json_encode([
                'filter' => [
                    'visibility' => 'All'
                ],
                'limit' => $limit,
                'last_id' => $lastId
            ]);

            $request = new Request('POST', "{$this->endpoint}/v3/products/info/attributes", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents());
            }

            return null;
        }

        public function getProductAttribute(string $ozon_id):?object
        {
            $client = new Client();
            $headers = [
                'Client-Id' => $this->client_id,
                'Api-Key' => $this->token
            ];
            $body= json_encode([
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

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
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
        public function processOrder(object $order):void
        {
            if (!Order::where('source', 'Ozon')->where('external_id', $order->order_id)->exists()) {
                $o = new Order();
                $o->fill([
                    'external_id'           => $order->order_id,
                    'status'                => $order->status,
                    'external_created_at'   => Carbon::parse($order->in_process_at),
                    'total'                 => $order->products[0]?->price,
                    'product_barcode'       => $order->products[0]?->offer_id,
                    'source'                => 'Ozon',
                    'payload'               => json_encode($order)
                ]);
                $o->save();
            }
        }

        public function setCount(string $ozon_barcode, int $ozon_id, int $stock):bool
        {
            $client = new Client();
            $headers = [
                'Client-Id' => $this->client_id,
                'Api-Key' => $this->token
            ];
            $body= json_encode([
                'stocks' => [
                    [
                        'offer_id'      => $ozon_barcode,
                        'product_id'    => $ozon_id,
                        'stock'         => $stock
                    ]
                ]
            ]);

            $request = new Request('POST', "{$this->endpoint}/v1/product/import/stocks", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return true;
            }

            return false;
        }

        /**
         * Set product price
         *
         * @param int $ozon_sku
         * @param string $price
         * @param string $old_price
         * @return bool
         */
        public function setPrice(int $ozon_sku, string $price, string $old_price = '0'):bool
        {
            $client = new Client();
            $headers = [
                'Client-Id' => $this->client_id,
                'Api-Key' => $this->token
            ];
            $body= json_encode([
                'prices' => [
                    [
                        'product_id'    => $ozon_sku,
                        'price'         => $price,
                        'old_price'     => $old_price
                    ]
                ]
            ]);

            $request = new Request('POST', "{$this->endpoint}/v1/product/import/prices", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return true;
            }

            return false;
        }
	}
