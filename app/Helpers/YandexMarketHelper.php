<?php

	namespace App\Helpers;

    use App\Models\Order;
    use Carbon\Carbon;
    use GuzzleHttp\Client;
    use GuzzleHttp\Psr7\Request;

    class YandexMarketHelper
	{
        private string $campaign;
        private string $endpoint;
        private string $token;

        public function __construct(string $token, string $campaign = null)
        {
            $this->token    = $token;
            $this->campaign = $campaign;
            $this->endpoint = 'https://api.partner.market.yandex.ru';
        }

        /**
         * Get orders for period
         *
         * @param string|null $from_date
         * @return array|null
         */
        public function getOrders(string $from_date = null):?array
        {
            $from = $from_date ?? Carbon::now()->subMinutes(5)->format('d-m-Y');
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

        public function getProducts():?array
        {
            $client = new Client();
            $headers = [
                'Authorization' => $this->token,
            ];
            $request = new Request('GET', "{$this->endpoint}/v2/campaigns/{$this->campaign}/offer-prices.json", $headers);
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
	}
