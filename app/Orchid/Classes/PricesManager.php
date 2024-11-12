<?php

declare(strict_types=1);

namespace App\Orchid\Classes;

use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use App\Models\Product;
use App\Models\ProductChange;
use App\Models\ProductPrice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Orchid\Platform\Models\User;
use Orchid\Support\Color;
use Orchid\Support\Facades\Alert;

class PricesManager
{
    private const WB_ACCESS_PREFIX = "wb";
    private const OZON_ACCESS_PREFIX = "ozon";
    private const YM_ACCESS_PREFIX = "ya_market";
    private static PricesManager|null $instance = null;
    private array $updates = [];
    private object $current_price;
    private Product $product;
    private ProductPrice $price;
    private Request $request;

    private function __construct(Request $request)
    {
        $this->request = $request;
        $this->product = Product::find($request->id);
        $this->price = ProductPrice::where('product_id', $request->id)->first();
        $this->current_price = (object)[
            'wb_old_price' => $this->price->wb_old_price,
            'wb_price' => $this->price->wb_price,
            'wb_discount' => $this->price->wb_discount,
            'ozon_old_price' => $this->price->ozon_old_price,
            'ozon_price' => $this->price->ozon_price,
            'ozon_discount' => $this->price->ozon_discount,
            'ya_market_old_price' => $this->price->ya_market_old_price,
            'ya_market_price' => $this->price->ya_market_price,
            'ya_market_discount' => $this->price->ya_market_discount,
        ];

        $this->manageMpPrices(self::WB_ACCESS_PREFIX, "WB");
        $this->manageMpPrices(self::OZON_ACCESS_PREFIX, "OZON");
        $this->manageMpPrices(self::YM_ACCESS_PREFIX, "YM");

        if (!empty($this->updates)) {
//            $this->showMessages();
        };
    }

    private function manageMpPrices(string $mp_access_prefix, string $displayed_mp_name): void
    {
        $mp_old_price_name = "{$mp_access_prefix}_old_price";
        $mp_price_name = "{$mp_access_prefix}_price";
        $mp_discount_name = "{$mp_access_prefix}_discount";

        if ($this->current_price->$mp_old_price_name !== (int)$this->request->product[$mp_old_price_name] || $this->current_price->$mp_discount_name !== (int)$this->request->product[$mp_discount_name]) {
            /* Если мы поменяли старую цену или скидку это значит, что цена изменилась. */

            $update_price_condition_is_satisfied = null;
            switch ($mp_access_prefix) {
                case self::WB_ACCESS_PREFIX:
                    $update_price_condition_is_satisfied = $this->product->codes()?->wb_id;
                    break;
                case self::OZON_ACCESS_PREFIX:
                    $update_price_condition_is_satisfied = $this->product->codes()?->ozon_id;
                    break;
                case self::YM_ACCESS_PREFIX:
                    $update_price_condition_is_satisfied = $this->product->codes()?->yandex_sku;
                    break;
            }

            if (!$update_price_condition_is_satisfied) {
                $this->updates[] = [
                    'is_updated' => false,
                    'message' => "Не удалось обновить цену для {$displayed_mp_name}. Отсутствуют обязательные коды"
                ];
            } elseif (is_null($this->request->product[$mp_price_name])) {
                $this->updates[] = [
                    'is_updated' => false,
                    'message' => "Не удалось обновить цену для {$displayed_mp_name}. Цена не может быть пустой"
                ];
            } else {
                switch ($mp_access_prefix) {
                    case self::WB_ACCESS_PREFIX:
                        /*
                        Set price requirement:
                        - price
                        - discount
                        */
                        $wb = OrderSource::where('name', 'WildBerries')->first();
                        $wb_helper = new WildberriesHelper($wb->token);

                        $price_is_updated_on_mp = $wb_helper->setPrice(
                            (int)$this->product->codes()->wb_id,
                            (int)$this->request->product['wb_old_price'],
                            (int)$this->request->product['wb_discount']
                        );

                        if ($price_is_updated_on_mp) {
                            $this->updates[] = [
                                'is_updated' => true,
                                'message' => "Цена для {$displayed_mp_name} успешно обновлена"
                            ];

                            $this->updatePrices($mp_old_price_name, $mp_price_name, $mp_discount_name);
//                            $this->createProductChange($mp_old_price_name, $mp_price_name, $mp_discount_name, $displayed_mp_name);
                        } else {
                            $this->updates[] = [
                                'is_updated' => false,
                                'message' => "Не удалось обновить цену для {$displayed_mp_name}"
                            ];
                        }

                        break;
                    case self::OZON_ACCESS_PREFIX:
                        /*
                        Set price requirement:
                        - old price
                        - price
                        We use discount for price calculation
                        */
                        $ozon = OrderSource::where('name', 'Ozon')->first();
                        $ozon_helper = new OzonHelper($ozon->token, $ozon->login);

                        $price_is_updated_on_mp = $ozon_helper->setPrice(
                            (int)$this->product->codes()->ozon_id,
                            $this->request->product['ozon_price'],
                            $this->request->product['ozon_old_price']
                        );

                        if ($price_is_updated_on_mp) {
                            $this->updates[] = [
                                'is_updated' => true,
                                'message' => "Цена для {$displayed_mp_name} успешно обновлена"
                            ];

                            $this->updatePrices($mp_old_price_name, $mp_price_name, $mp_discount_name);
//                            $this->createProductChange($mp_old_price_name, $mp_price_name, $mp_discount_name, $displayed_mp_name);
                        } else {
                            $this->updates[] = [
                                'is_updated' => false,
                                'message' => "Не удалось обновить цену для {$displayed_mp_name}"
                            ];
                        }
                        break;
                    case self::YM_ACCESS_PREFIX:
                        /*
                        Set price requirement:
                        - old price
                        - price
                        We use discount for price calculation
                        */
                        $yandex = OrderSource::where('name', 'Яндекс.Маркет')->first();
                        $yandex_helper = new YandexMarketHelper($yandex->token, $yandex->login);

                        $api_body = [
                            'offerId' => $this->product->codes()?->yandex_sku,
                            'price' => [
                                'value' => (int)$this->request->product[$mp_price_name],
                                'currencyId' => 'RUR'
                            ]
                        ];
                        if ($this->request->product[$mp_old_price_name] && $this->request->product[$mp_old_price_name] > $this->request->product[$mp_price_name]) {
                            $api_body['price']['discountBase'] = (int)$this->request->product[$mp_old_price_name];
                        }

                        $price_is_updated_on_mp_cabinet = $yandex_helper->setPriceInCabinet($api_body);
                        if ($price_is_updated_on_mp_cabinet) {
                            $this->updates[] = [
                                'is_updated' => true,
                                'message' => "Цена для {$displayed_mp_name} (кабинет) успешно обновлена"
                            ];
                        } else {
                            $this->updates[] = [
                                'is_updated' => false,
                                'message' => "Не удалось обновить цену для {$displayed_mp_name} (кабинет)"
                            ];
                        }

                        $price_is_updated_on_mp_store = $yandex_helper->setPriceInStore($api_body);
                        if ($price_is_updated_on_mp_store) {
                            $this->updates[] = [
                                'is_updated' => true,
                                'message' => "Цена для {$displayed_mp_name} (магазин) успешно обновлена"
                            ];
                        } else {
                            $this->updates[] = [
                                'is_updated' => false,
                                'message' => "Не удалось обновить цену для {$displayed_mp_name} (магазин)"
                            ];
                        }

                        if ($price_is_updated_on_mp_cabinet || $price_is_updated_on_mp_store) {
                            $this->updatePrices($mp_old_price_name, $mp_price_name, $mp_discount_name);
//                            $this->createProductChange($mp_old_price_name, $mp_price_name, $mp_discount_name, $displayed_mp_name);
                        }
                        break;
                }
            }
        }
    }

    private function updatePrices($mp_old_price_name, $mp_price_name, $mp_discount_name)
    {
        $this->price->update([
            $mp_price_name => (int)$this->request->product[$mp_price_name],
            $mp_old_price_name => (int)$this->request->product[$mp_old_price_name],
            $mp_discount_name => (int)$this->request->product[$mp_discount_name]
        ]);
    }

    public static function getInstance(Request $request)
    {
        if (is_null(self::$instance))
            self::$instance = new self($request);

        return self::$instance;
    }

    private function showMessages()
    {
        $color = Color::WARNING();

        if (!in_array(false, array_values(array_column($this->updates, 'is_updated')))) {
            $color = Color::SUCCESS();
        } else if (!in_array(true, array_values(array_column($this->updates, 'is_updated')))) {
            $color = Color::ERROR();
        }

        Alert::view('alerts.linebreak', $color, [
            'messages' => array_values(array_column($this->updates, 'message'))
        ]);
    }

    private function createProductChange($mp_old_price_name, $mp_price_name, $mp_discount_name, $displayed_mp_name)
    {
        $changed_values = [];
        if ($this->current_price->$mp_old_price_name != (int)$this->request->product[$mp_old_price_name]) {
            $changed_values[] = "Цена ({$displayed_mp_name}): {$this->current_price->$mp_old_price_name} ₽ ➞ " . (int)$this->request->product[$mp_old_price_name] . " ₽";
        }
        if ($this->current_price->$mp_discount_name != (int)$this->request->product[$mp_discount_name]) {
            $changed_values[] = "Скидка ({$displayed_mp_name}): {$this->current_price->$mp_discount_name} ₽ ➞ " . (int)$this->request->product[$mp_discount_name] . " ₽";
        }
        if ($this->current_price->$mp_price_name != (int)$this->request->product[$mp_price_name]) {
            $changed_values[] = "Старая цена ({$displayed_mp_name}): {$this->current_price->$mp_price_name} ₽ ➞ " . (int)$this->request->product[$mp_price_name] . " ₽";
        }

        ProductChange::create([
            'source' => 'user',
            'source_detailed' => User::find(Auth::id())->name,
            'product_id' => $this->product->id,
            'description' => 'Управление ценами',
            'context' => implode("<br>", $changed_values),
        ]);
    }
}
