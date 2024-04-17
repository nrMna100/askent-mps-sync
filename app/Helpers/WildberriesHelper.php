<?php

	namespace App\Helpers;

    use App\Models\Order;
    use Carbon\Carbon;
    use GuzzleHttp\Client;
    use GuzzleHttp\Psr7\Request;

    class WildberriesHelper
	{

        private string $discounts_prices_endpoint;
        private string $suppliers_endpoint;
        private string $statistics_endpoint;
        private string $token;

        public function __construct(string $token)
        {
            $this->token = $token;
            $this->discounts_prices_endpoint = 'https://discounts-prices-api.wb.ru';
            $this->suppliers_endpoint = 'https://suppliers-api.wildberries.ru';
            $this->statistics_endpoint = 'https://statistics-api.wildberries.ru';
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
            if (!Order::where('source', 'WildBerries')->where('external_id', $order->nmId)->exists()) {
                $o = new Order();
                $o->fill([
                    'external_id'           => $order->nmId,
                    'external_created_at'   => Carbon::parse($order->date),
                    'total'                 => $order->finishedPrice,
                    'product_barcode'       => $order->supplierArticle,
                    'product_sku'           => $order->nmId,
                    'source'                => 'WildBerries',
                    'payload'               => json_encode($order)
                ]);
                $o->save();
            }
        }

        /**
         * Update product price and discount
         *
         * @param string $wb_sku
         * @param int $price
         * @param int $discount
         * @return bool
         */
        public function setProductPrice(int $wb_sku, int $price, int $discount = 0):bool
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
	}
