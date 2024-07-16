<?php

	namespace App\Helpers;

	use App\Models\Order;
    use Carbon\Carbon;
    use GuzzleHttp\Client;
    use GuzzleHttp\Psr7\Request;
    use http\Message\Body;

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
                    'product_sku'           => $order->products[0]?->sku,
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
