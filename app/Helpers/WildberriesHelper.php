<?php

	namespace App\Helpers;

    use App\Models\Order;
    use Carbon\Carbon;
    use GuzzleHttp\Client;
    use GuzzleHttp\Psr7\Request;

    class WildberriesHelper
	{

        private string $suppliers_endpoint;
        private string $statistics_endpoint;
        private string $token;

        public function __construct(string $token)
        {
            $this->token = $token;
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
                    'product_barcode'       => $order->barcode,
                    'source'                => 'WildBerries',
                    'payload'               => json_encode($order)
                ]);
                $o->save();
            }
        }

        public function refreshItem():bool
        {
            $client = new Client();
            $headers = [
                'Authorization' => $this->token,
                'Content-Type' => 'application/json'
            ];
            $body = json_encode([
                'sort' => [
                    'cursor' => [
                        'limit' => 1000
                    ],
                    'filter' => [
                        'withPhoto' => -1
                    ]
                ]
            ]);

            $request = new Request('POST', "{$this->suppliers_endpoint}/content/v1/cards/cursor/list", $headers, $body);
            $res = $client->sendAsync($request)->wait();
            $data = json_decode($res->getBody());
            dd($data->data->cards[0]);

            if ( empty($response['data']['cards']) ) return false;

            foreach($response['data']['cards'] as $card) {
                $sku = $card['sizes'][0]['skus'][0];
                if ( count($card['sizes']) > 1 ) {
                    foreach($card['sizes'] as $size) {
                        if ( str_starts_with($size['skus'][0], '2') ) $sku = $size['skus'][0];
                    }
                }
                if ( empty($sku) || empty($card['nmID']) ) continue;

                $item = WbItem::where('unique_id', $card['nmID'])->firstOrCreate();
                $item_data = [
                    'unique_id' => $card['nmID'],
                    'name' => isset($card['brand']) && isset($card['vendorCode']) ? $card['brand'].' '.$card['vendorCode'] : null,
                    'brand' => $card['brand'] ?? null,
                    'code' => $card['vendorCode'] ?? null,
                    'category' => $card['object'] ?? null,
                    'barcode' => $sku,
                    'img' => isset($card['mediaFiles'][0]) ? str_replace('/big/','/tm/', $card['mediaFiles'][0]) : null,
                ];
                $item->fill($item_data)->save();
            }

            return true;
        }
	}
