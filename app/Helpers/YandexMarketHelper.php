<?php

	namespace App\Helpers;

    use App\Models\Order;
    use App\Models\Product;
    use App\Models\ProductCode;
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
        public function getProductReports(array $skus):?array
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

        public function getProducts(int $limit, ?string $page_token = null):?object
        {
            /* https://yandex.ru/dev/market/partner-api/doc/ru/reference/business-assortment/getOfferMappings */
            /* Из документации: Лимит: 600 запросов в минуту, не более 200 товаров в одном запросе */
            $client = new Client();
            $headers = [
                'Authorization' => $this->token,
                'Content-Type' => 'application/json'
            ];

            $request = new Request('POST', "{$this->endpoint}/businesses/{$this->business_id}/offer-mappings?limit={$limit}&page_token={$page_token}", $headers);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents());
            }

            return null;
        }
        public function getProduct(string $offerId):?object
        {
            $client = new Client();
            $headers = [
                'Authorization' => $this->token,
                'Content-Type' => 'application/json'
            ];

            $body = json_encode([
                'offerIds' => [
                    $offerId
                ]
            ]);

            $request = new Request('POST', "{$this->endpoint}/businesses/{$this->business_id}/offer-mappings", $headers, $body);
            $response = $client->sendAsync($request)->wait();

            if ($response->getStatusCode() >= 200 &&  $response->getStatusCode() <= 299) {
                return json_decode($response->getBody()->getContents());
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

        public function productExists(ProductCode $productCode):bool
        {
            return $productCode->yandex_barcode && $productCode->yandex_sku;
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

        public function importCodesFromMps(?array $product_code_ids):void
        {
            $page_token = null;
            do {
                $apiData = $this->getProducts(200, $page_token);

                if (is_null($apiData)) break;

                $page_token = property_exists($apiData->result->paging, 'nextPageToken') ? $apiData->result->paging->nextPageToken : null;

                foreach ($apiData->result->offerMappings as $apiCard) {
                    if ($product_code_ids) {
                        foreach ($product_code_ids as $product_code_id) {
                            $product = Product::where('id', $product_code_id)->where('barcode', $apiCard->offer->barcodes[0] ?? null)->first();

                            if (is_null($product)) continue;

                            $product->codes()->fill([
                                'yandex_article' => property_exists($apiCard->offer, 'vendorCode') ? $apiCard->offer->vendorCode : null,
                                'yandex_barcode' => $apiCard->offer->barcodes[0] ?? null,
                                'yandex_sku' => $apiCard->offer->offerId,
                            ])->save();
                        }
                    } else {
                        $product = Product::where('barcode', $apiCard->offer->barcodes[0] ?? null)->first();

                        if (is_null($product)) continue;

                        $product->codes()->fill([
                            'yandex_article' => property_exists($apiCard->offer, 'vendorCode') ? $apiCard->offer->vendorCode : null,
                            'yandex_barcode' => $apiCard->offer->barcodes[0] ?? null,
                            'yandex_sku' => $apiCard->offer->offerId,
                        ])->save();
                    }
                }
            } while (!is_null($page_token));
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
