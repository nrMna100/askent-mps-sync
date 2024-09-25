<?php

namespace App\Helpers;

use App\Models\Product;
use App\Models\ProductChange;
use App\Models\ProductChangeGroup;
use App\Models\ProductChangeGroupTemp;
use GuzzleHttp\Client;
use Throwable;

class CommonHelper
{
    public static function formatPrice($price, $discount, $old_price): string
    {
        $result_price = null;

        if ($discount && $old_price) $result_price = "<span class='d-block text-muted text-decoration-line-through'>" . number_format((int)$old_price, 0, ' ', ' ') . ' ₽' . "</span>";
        $result_price .= "<span class='mb-0 text-capitalize'>" . (number_format((int)$price, 0, ' ', ' ') . ' ₽' ?? '0');
        if ($discount && $old_price) $result_price .= ' (-' . (int)$discount . '%)';
        $result_price .= "</span>";

        return $result_price;
    }

    public static function write_error(Throwable $e): string
    {
        return "Code: {$e->getCode()}" . PHP_EOL . 'Message: ' . trim($e->getMessage()) . PHP_EOL . "File: {$e->getFile()}";
    }

    public static function response_is_ok(int $response): bool
    {
        return $response >= 200 && $response <= 299;
    }

    public static function get_json_decoded_response($request): array
    {
        $client = new Client();
        $response = $client->sendAsync($request)->wait();
        return [
            "status_code" => $response->getStatusCode(),
            "response" => json_decode($response->getBody()->getContents())
        ];
    }

    public static function zero_product_stock_became_greater(?int $mp_product_count = 0, ?int $new_product_count = 0): bool
    {
        return ($mp_product_count === 0 || is_null($mp_product_count)) && $new_product_count > 0;
    }

    public static function notify_about_zero_product_stock_became_greater(string $mp_name, string $product_article, ?int $update_product_count = 0): void
    {
        $tg = new TelegramHelper();
        $tg->sendMessage("Остаток товара «{$product_article}» на {$mp_name} стал больше 0! Текущие значение остатка равно {$update_product_count}.", config('services.telegram.groups.info.id'));
    }

    public static function update_change_group_time_for_fbs(ProductChange $change, int $product_id): void
    {
        $change_group = ProductChangeGroup::find(self::get_change_group_id_for_fbs($product_id, false));
        $change_group?->update(['updated_at' => $change->updated_at]);
    }

    public static function get_change_group_id_for_fbs(int $product_id, bool $create_if_not_exists = true): ?int
    {
        $change_group_id = null;
        $change_group_with_current_product_exists = false;

        foreach (ProductChangeGroupTemp::all() as $change_group_temp) {
            if ($product_id === (int)$change_group_temp->change_group->product_id) {
                $change_group_id = (int)$change_group_temp->change_group_id;
                $change_group_with_current_product_exists = true;
                break;
            }
        }

        if (!$change_group_with_current_product_exists && $create_if_not_exists) {
            $change_group = ProductChangeGroup::create([
                'product_id' => $product_id,
                'description' => 'Автоматическое изменение остатков FBS',
            ]);

            ProductChangeGroupTemp::create([
                'change_group_id' => $change_group->id,
            ]);
            $change_group_id = $change_group->id;
        }

        return $change_group_id;
    }

    public static function get_product_mps_availability(Product $product): string
    {
        return json_encode([
            "wb" => $product->availability()->wb,
            "ozon" => $product->availability()->ozon,
            "yandex" => $product->availability()->yandex,
        ]);
    }
}
