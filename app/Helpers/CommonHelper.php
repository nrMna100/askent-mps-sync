<?php

namespace App\Helpers;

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
        return $mp_product_count === 0 && $new_product_count > 0;
    }

    public static function notify_about_zero_product_stock_became_greater(string $mp_name, string $product_article, ?int $update_product_count = 0): void
    {
        $tg = new TelegramHelper();
        $tg->sendMessage("Остаток товара «{$product_article}» на {$mp_name} стал больше 0! Текущие значение остатка равно {$update_product_count}.", config('services.telegram.groups.info.id'));
    }
}
