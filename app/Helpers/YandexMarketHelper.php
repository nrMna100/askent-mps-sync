<?php

	namespace App\Helpers;

    use App\Models\Order;
    use Carbon\Carbon;
    use GuzzleHttp\Client;
    use GuzzleHttp\Psr7\Request;

    class YandexMarketHelper
	{
        private string $business_id;
        private string|null $campaign;
        private string $endpoint;
        private string $token;

        public function __construct(string $token, string $campaign = null)
        {
            $this->token        = $token;
            $this->business_id  = '695773';
            $this->campaign     = $campaign;
            $this->endpoint     = 'https://api.partner.market.yandex.ru';
        }

        /**
         * Get orders for period
         *
         * @param string|null $from_date
         * @return array|null
         */
        public function getOrders(string $from_date = null):?array
        {
            $from = $from_date ?? Carbon::now()->subMinutes(10)->format('d-m-Y');
            $client = new Client();
            $headers = [
                'Authorization' => $this->token,
            ];
            $request = new Request('GET', "{$this->endpoint}/campaigns/{$this->campaign}/orders?fromDate={$from}", $headers);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents())?->orders;
            }

            return null;
        }

        /**
         * Get products report
         *
         * @param array $skus
         * @return array|null
         */
        public function getProducts(array $skus):?array
        {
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

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents())?->result?->shopSkus;
            }

            return null;
        }

        /**
         * Get products report
         *
         * @param array $skus
         * @return array|null
         */
        public function getProductList(array $skus):?array
        {
            $client = new Client();
            $headers = [
                'Authorization' => $this->token,
                'Content-Type' => 'application/json'
            ];
            $body = json_encode([
                'offerIds' => $skus
            ]);
            $request = new Request('POST', "{$this->endpoint}/businesses/{$this->business_id}/offer-mappings", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents())?->result?->offerMappings;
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
            if (!Order::where('source', 'Яндекс.Маркет')->where('external_id', $order->id)->exists()) {
                $o = new Order();
                $o->fill([
                    'external_id'           => $order->id,
                    'status'                => $order->status,
                    'external_created_at'   => Carbon::parse($order->creationDate),
                    'total'                 => $order->buyerItemsTotal,
                    'product_barcode'       => $order->items[0]?->shopSku,
                    'source'                => 'Яндекс.Маркет',
                    'payload'               => json_encode($order)
                ]);
                $o->save();
            }
        }

        public function setCount(string $sku, int $count):bool
        {
            $client = new Client();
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
            $request = new Request('PUT', "{$this->endpoint}/campaigns/{$this->campaign}/offers/stocks", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return true;
            }

            return false;
        }

        /**
         * Update product price and discount
         *
         * @param array $offers
         * @return bool
         */
        public function setPrice(array $offers):bool
        {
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

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return true;
            }

            return false;
        }
	}
