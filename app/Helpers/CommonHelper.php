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
}
