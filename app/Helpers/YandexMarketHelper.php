<?php

	namespace App\Helpers;

	use App\Models\YandexMarketProduct;
    use Illuminate\Support\Facades\Http;
    use JetBrains\PhpStorm\NoReturn;

    class YandexMarketHelper
	{
        private string $endpoint;
        private string $token;

        public function __construct()
        {
            $this->token    = 'OAuth oauth_token="AQAAAAANhnYzAAgCUpD6kH4zJkVZvqThEGXr-wE", oauth_client_id="76d32f3c49d7434c9d32ba17cb379e3a"';
            $this->endpoint = 'https://api.partner.market.yandex.ru';
        }

        #[NoReturn] public function refresh():void
        {

            // https://yandex.ru/dev/market/partner-marketplace-cd/doc/dg/reference/post-campaigns-id-offer-mapping-entries-suggestions.html
            $data = Http::withHeaders([
                'accept: application/json',
                'Content-Type: application/json',
                'Authorization: OAuth oauth_token="AQAAAAANhnYzAAgCUpD6kH4zJkVZvqThEGXr-wE", oauth_client_id="76d32f3c49d7434c9d32ba17cb379e3a"'
            ])->get($this->endpoint . '/campaigns/22921692/offer-mapping-entries/suggestions');
            dd($data->json());

            /*

            $last_update = strtotime($mysql->select_one("SELECT `time` FROM `ask_time_update` WHERE `key`='yandex_price';")['time']);
            if ( time()-$last_update > 60*30 )
                self::refreshPrice();

            $last_update = strtotime($mysql->select_one("SELECT `time` FROM `ask_time_update` WHERE `key`='yandex_count';")['time']);
            if ( time()-$last_update > 60*30 )
                self::refreshCount();

            $last_update = strtotime($mysql->select_one("SELECT `time` FROM `ask_time_update` WHERE `key`='yandex_info';")['time']);
            if ( time()-$last_update > 60*60*3 )
                self::refreshInfo();

            self::refreshID();
            */
        }

        public function setCount($product_id, $count):bool
        {
            $product = YandexMarketProduct::find($product_id);

            if ($product) {
                $product->update(['count' => $count]);
                return true;
            }

            return false;
        }
        function setPrice($item_id, $price, $price_old)
        {
            global $mysql;

            $item = $mysql->select_one("SELECT * FROM `ask_yandex` WHERE `_item`=".intval($item_id).";");
            if ( empty($item) )
                return false;

            $aAdd = [];
            $aAdd[] = ['price', $price, 'f'];
            $aAdd[] = ['price_old', $price_old, 'f'];
            $aAddWhere = [];
            $aAddWhere[] = ['sku', $item['shopSku'], ''];
            $mysql->update('ask_yandex_export', $aAdd, $aAddWhere);

            return 'ok';
        }

        function refreshCount()
        {
            global $mysql;

            $TMP = [];

            $aItem = $mysql->select("SELECT `shopSku` FROM `ask_yandex` WHERE `_item`>0;");
            $aItem = array_chunk($aItem, 400);
            foreach($aItem as $one)
            {
                $aData = self::getApi('/v2/campaigns/22921692/stats/skus.json', [
                    'shopSkus' => array_column($one, 'shopSku')
                ]);
                //!!!!!!!!!!!!!!!!!! ЛОГИРУЕМ
                // file_put_contents('/rf/www/askent.biz/www/log/ym_'.date('Y_m_d_H_i').'_'.rand().'.txt', print_r($aData, true) );
                //!!!!!!!!!!!!!!!!!! ЛОГИРУЕМ
                if ( !empty($aData['result']['shopSkus']) and is_array($aData['result']['shopSkus']) )
                    foreach($aData['result']['shopSkus'] as $item)
                    {
                        $count = 0;
                        $freeze = 0;
                        if ( !empty($item['warehouses']) and is_array($item['warehouses']) )
                        {
                            foreach($item['warehouses'] as $warehouse)
                            {
                                if ( !empty($warehouse['stocks']) and is_array($warehouse['stocks']) )
                                {
                                    foreach($warehouse['stocks'] as $stock)
                                    {
                                        /*
                                        AVAILABLE (соответствует типу «Доступный к заказу») — товар, доступный для продажи.
                                        DEFECT (соответствует типу «Брак») — товар с браком.
                                        EXPIRED (соответствует типу «Просрочен») — товар с истекшим сроком годности.
                                        FIT (соответствует типу «Годный») — товар, который доступен для продажи или уже зарезервирован.
                                        FREEZE — товар, который зарезервирован для заказов.
                                        QUARANTINE (соответсвует типу «Карантин») — товар, временно недоступный для продажи (например, товар перемещают из одного помещения склада в другое).
                                        SUGGEST — товар, который рекомендуется поставить на склад (могут заказать в ближайшие две недели).
                                        TRANSIT (соответствует типу «Продан») — проданный товар.
                                        */
                                        if ( $stock['type'] == 'AVAILABLE') $count += $stock['count'];
                                        if ( $stock['type'] == 'FREEZE') $freeze += $stock['count'];
                                    }
                                }
                            }
                        }

                        $from = $mysql->select_one("SELECT * FROM `ask_yandex` WHERE `shopSku`='".addslashes(trim($item['shopSku']))."' LIMIT 1;");

                        $aAdd = [];
                        $aAdd[] = ['count', $count, 'i'];
                        $aAdd[] = ['freeze', $freeze, 'i'];
                        $aAddWhere = [];
                        $aAddWhere[] = ['shopSku', $item['shopSku'], ''];
                        $mysql->update('ask_yandex', $aAdd, $aAddWhere);

                        $to = $mysql->select_one("SELECT * FROM `ask_yandex` WHERE `shopSku`='".addslashes(trim($item['shopSku']))."' LIMIT 1;");
                        if ( !empty($from) AND intval($from['count'])!=intval($to['count']) )
                        {
                            $aAdd = [];
                            $aAdd[] = ['time', 'NOW()', 'n'];
                            $aAdd[] = ['shopSku', $item['shopSku'], ''];
                            $aAdd[] = ['field', 'count', ''];
                            $aAdd[] = ['from', $from['count'], 'i'];
                            $aAdd[] = ['to', $to['count'], 'i'];
                            $mysql->insert('ask_yandex_change', $aAdd);
                            if ( $to['_item']>0 )
                            {
                                $my_item = $mysql->select_one("SELECT * FROM `ask_item` WHERE `id`=".intval($to['_item']).";");
                                if ( $item['count'] != $to['count'] && !empty($item['warehouses']) ) //!!!!! защита от пустого warehouses
                                {
                                    $aAdd = [];
                                    $aAdd[] = ['item_id', $my_item['id'], 'i'];
                                    $aAdd[] = ['field', 'count', ''];
                                    $aAdd[] = ['status', $to['count']>$my_item['count']?'up_wait':'down', ''];
                                    $aAdd[] = ['add_user', '0', 'i'];
                                    $aAdd[] = ['add_time', 'NOW() + INTERVAL 1 SECOND', 'n'];
                                    $aAdd[] = ['wildberries_value', $to['count'], 'i'];
                                    $aAdd[] = ['ozon_value', $to['count'], 'i'];
                                    $aAdd[] = ['yandex_value', $to['count'], 'i'];
                                    $mysql->insert('ask_change', $aAdd);

                                    $aAdd = [];
                                    $aAdd[] = ['count', $to['count'], 'i'];
                                    $aAddWhere = [];
                                    $aAddWhere[] = ['id', $my_item['id'], 'i'];
                                    $mysql->update('ask_item', $aAdd, $aAddWhere);
                                }
                            }
                        }

                    }
            }


            $aAdd = [];
            $aAdd[] = ['key', 'yandex_count', ''];
            $aAdd[] = ['info', '', ''];
            $aAdd[] = ['time', 'NOW()', 'n'];
            $mysql->replace('ask_time_update', $aAdd);

            return true;
        }
        function refreshPrice()
        {
// https://yandex.ru/dev/market/partner-marketplace-cd/doc/dg/reference/post-campaigns-id-offer-mapping-entries-suggestions.html
// получить ид для ссылки на товар

// https://yandex.ru/dev/market/partner-marketplace-cd/doc/dg/reference/get-campaigns-id-offer-prices.html
            global $mysql;

            $aData = self::getApi('/v2/campaigns/22921692/offer-prices.json');
// dd($aData);
            /*
            [id] => 2023316068005
            [price] => Array
                (
                [value] => 8830
                [discountBase] => 9811
                [currencyId] => RUR
                [vat] => 6
                )
            [updatedAt] => 2022-07-05T11:52:08+03:00
            */
            if ( is_array($aData['result']['offers']) )
                foreach($aData['result']['offers'] as $one)
                {
                    $from = $mysql->select_one("SELECT * FROM `ask_yandex` WHERE `shopSku`='".addslashes(trim($one['id']))."' LIMIT 1;");
                    $one['updatedAt'] = date('Y-m-d H:i:s',strtotime($one['updatedAt']));

                    $discount = 0;
                    if ( $one['price']['discountBase']>0 )
                    {
                        $discount = round((1-($one['price']['value']/$one['price']['discountBase']))*100,0);
                    }

                    $aAdd = [];
                    $aAdd[] = ['price', $one['price']['value'], 'f'];
                    $aAdd[] = ['price_old', $one['price']['discountBase'], 'f'];
                    $aAdd[] = ['discount', $discount, 'i'];
                    $aAdd[] = ['marketSku', $one['marketSku'], 'i'];
                    $aAdd[] = ['time_price', $one['updatedAt'], ''];
                    $aAdd[] = ['time_price_update', 'NOW()', 'n'];
                    if ( empty($from) )
                    {
                        $aAdd[] = ['shopSku', $one['id'], ''];
                        $aAdd[] = ['vendor', 'НЕТ', ''];
                        $aAdd[] = ['name', 'НЕ НАЙДЕН', ''];
                        $mysql->insert('ask_yandex', $aAdd);
                    } else {
                        $aAddWhere = [];
                        $aAddWhere[] = ['shopSku', $one['id'], ''];
                        $mysql->update('ask_yandex', $aAdd, $aAddWhere);
                    }

                    $to = $mysql->select_one("SELECT * FROM `ask_yandex` WHERE `shopSku`='".addslashes(trim($one['id']))."' LIMIT 1;");
                    if ( !empty($from) AND intval($from['price'])!=intval($to['price']) )
                    {
                        $aAdd = [];
                        $aAdd[] = ['time', 'NOW()', 'n'];
                        $aAdd[] = ['shopSku', $one['id'], ''];
                        $aAdd[] = ['field', 'price', ''];
                        $aAdd[] = ['from', $from['price'], 'f'];
                        $aAdd[] = ['to', $to['price'], 'f'];
                        $mysql->insert('ask_yandex_change', $aAdd);
                    }
                    if ( !empty($from) AND intval($from['price_old'])!=intval($to['price_old']) )
                    {
                        $aAdd = [];
                        $aAdd[] = ['time', 'NOW()', 'n'];
                        $aAdd[] = ['shopSku', $one['id'], ''];
                        $aAdd[] = ['field', 'price_old', ''];
                        $aAdd[] = ['from', $from['price_old'], 'f'];
                        $aAdd[] = ['to', $to['price_old'], 'f'];
                        $mysql->insert('ask_yandex_change', $aAdd);
                    }
                }


            $aAdd = [];
            $aAdd[] = ['key', 'yandex_price', ''];
            $aAdd[] = ['info', '', ''];
            $aAdd[] = ['time', 'NOW()', 'n'];
            $mysql->replace('ask_time_update', $aAdd);

            return true;
        }
        function refreshInfo($page='')
        {
// https://yandex.ru/dev/market/partner-marketplace-cd/doc/dg/reference/get-campaigns-id-offer-mapping-entries.html
            global $mysql;

            if ( !empty($page) )
            {
                $page = '?page_token='.$page;
            }
            $aData = self::getApi('/v2/campaigns/22921692/offer-mapping-entries.json'.$page);
            /*
            [offer] => Array
                (
                [name] => Ключница ASKENT KL.4.bs.AL
                [shopSku] => 2017053690513
                [category] => Ключницы
                [vendor] => ASKENT
                [vendorCode] => KL.4.bs.AL.коричневый
                [description] => Мужская ключница из натуральной гладкой кожи с оригинальным дизайном. Внутри отделения, закрывающегося на молнию, кольцо для ключей на кожаном ремешке. Теперь найти ключи от дома, офиса и автомобиля станет намного проще. Размер: 125x080x030
                [barcodes] => Array
                    (
                    [0] => 2017053690513
                    )
                [pictures] => Array
                    (
                    [0] => https://askent.ru/upload/iblock/d7b/d7be77789b9f999f6ad3236993972225.jpg
                    [1] => https://askent.ru/upload/iblock/6bf/6bfcd16b9a0506bc705a2f76517533b7.jpg
                    [2] => https://askent.ru/upload/iblock/895/895fc24a4766fc3549d980995a6bb66a.jpg
                    [3] => https://askent.ru/upload/iblock/23c/23ca141181ea9ddd216d3de476c47758.jpg
                    )
                [manufacturerCountries] => Array
                    (
                    [0] => Россия
                    )
                [weightDimensions] => Array
                    (
                    [length] => 15
                    [width] => 10
                    [height] => 4
                    [weight] => 0.1
                    )
                [processingState] => Array
                    (
                    [status] => CONTENT_PROCESSING
                    )
                [availability] => ACTIVE
                )
            [mapping] => Array
                (
                [marketSku] => 101583536739
                [categoryId] => 7812196
                )
            */
            if ( is_array($aData['result']['offerMappingEntries']) )
                foreach($aData['result']['offerMappingEntries'] as $one)
                {
                    $temp = $mysql->select("SELECT `shopSku` FROM `ask_yandex` WHERE `shopSku`='".addslashes(trim($one['offer']['shopSku']))."' LIMIT 1;");
                    if ( is_array($one['offer']['barcodes']) )
                        $one['offer']['barcodes'] = $one['offer']['barcodes'][0];

                    $aAdd = [];
                    $aAdd[] = ['name', $one['offer']['name'], ''];
                    $aAdd[] = ['category', $one['offer']['category'], ''];
                    $aAdd[] = ['vendor', $one['offer']['vendor'], ''];
                    $aAdd[] = ['code', $one['offer']['vendorCode'], ''];
                    $aAdd[] = ['description', $one['offer']['description'], ''];
                    $aAdd[] = ['barcode', $one['offer']['barcodes'], ''];
                    $aAdd[] = ['time_info_update', 'NOW()', 'n'];
                    if ( empty($temp) )
                    {
                        $aAdd[] = ['shopSku', $one['offer']['shopSku'], ''];
                        $aAdd[] = ['marketSku', $one['mapping']['marketSku'], 'i'];
                        $aAdd[] = ['price', 0, 'f'];
                        $aAdd[] = ['time_price', 'NOW()', 'n'];
                        $aAdd[] = ['time_price_update', 'NOW()', 'n'];
                        $mysql->insert('ask_yandex', $aAdd);
                    } else {
                        $aAddWhere = [];
                        $aAddWhere[] = ['shopSku', $one['offer']['shopSku'], ''];
                        $mysql->update('ask_yandex', $aAdd, $aAddWhere);
                    }

                }


            $aAdd = [];
            $aAdd[] = ['key', 'yandex_info', ''];
            $aAdd[] = ['info', '', ''];
            $aAdd[] = ['time', 'NOW()', 'n'];
            $mysql->replace('ask_time_update', $aAdd);

            if ( !empty($aData['result']['paging']['nextPageToken']) )
            {
                self::refreshInfo($aData['result']['paging']['nextPageToken']);
            }

            return true;
        }
        function refreshID()
        {
            global $mysql;

            $aData = $mysql->select("SELECT `shopSku`,`barcode` FROM `ask_yandex` WHERE `barcode` IS NOT NULL;");
            foreach($aData as $one)
            {
                $item = 0;
                $item = $mysql->select_one("SELECT `_item` FROM `ask_wildberries` WHERE `barcode`='".addslashes($one['barcode'])."' LIMIT 1;")['_item'];
                $aAdd = [];
                $aAdd[] = ['_item', $item, 'i'];
                $aAddWhere = [];
                $aAddWhere[] = ['shopSku', $one['shopSku'], ''];
                $mysql->update('ask_yandex', $aAdd, $aAddWhere);
            }



            $aData = $mysql->select("SELECT * FROM `ask_yandex` WHERE `_item`>0;");
            foreach($aData as $one)
            {
                $count = $mysql->select_one("SELECT `count` FROM `ask_wildberries` WHERE `_item`=".intval($one['_item']).";")['count'];
                $export = $mysql->select_one("SELECT * FROM `ask_yandex_export` WHERE `sku`='".addslashes($one['shopSku'])."';");
                if ( empty($export) )
                {
                    $aAdd = [];
                    $aAdd[] = ['sku', $one['shopSku'], ''];
                    $aAdd[] = ['count', $count, 'i'];
                    $aAdd[] = ['price', $one['price'], 'f'];
                    $aAdd[] = ['price_old', $one['price_old'], 'f'];
                    $aAdd[] = ['discount', $one['discount'], 'f'];
                    $aAdd[] = ['time', 'NOW()', 'n'];
                    $mysql->insert('ask_yandex_export', $aAdd);
                }
            }


        }

        function getApi($url = '/campaigns/22921692/offer-mapping-entries/suggestions', $post=[])
        {
            $ch = curl_init();
            curl_setopt($ch, CURLOPT_URL, 'https://api.partner.market.yandex.ru'.$url );
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 20);
            curl_setopt($ch, CURLOPT_HEADER, 0);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'accept: application/json',
                'Content-Type: application/json',
                'Authorization: OAuth oauth_token="AQAAAAANhnYzAAgCUpD6kH4zJkVZvqThEGXr-wE", oauth_client_id="76d32f3c49d7434c9d32ba17cb379e3a"'
            ]);
            if ( !empty($post) )
            {
                curl_setopt($ch, CURLOPT_POST, 1);
                curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($post, JSON_UNESCAPED_UNICODE));
            }

            $str = curl_exec($ch);
            curl_close($ch);

            $str = json_decode($str, true);
            if ( empty($str) or !is_array($str) )
            {
                $str = [];
            }

            return $str;
        }
	}
