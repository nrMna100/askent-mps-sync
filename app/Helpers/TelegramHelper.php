<?php

namespace App\Helpers;
use Illuminate\Support\Facades\Http;

class TelegramHelper
{

    /**
     * Валидация сообщения на спецсимволы
     *
     * @see https://core.telegram.org/bots/api#markdownv2-style
     *
     * @param string $string
     *
     * @return string
     */
    public function escapeMarkdownV2(string $string): string
    {
        return str_replace(
            ['\\', '_', '*', '[', ']', '(', ')', '~', '`', '>', '#', '+', '-', '=', '|', '{', '}', '.', '!'],
            ['\\\\', '\_', '\*', '\[', '\]', '\(', '\)', '\~', '\`', '\>', '\#', '\+', '\-', '\=', '\|', '\{', '\}', '\.', '\!'],
            $string
        );
    }

    /**
     * Send telegram message
     *
     * @param string $message
     * @param string $channel
     *
     * @return array|null
     */
    public function sendMessage(string $message, string $channel): ?array
    {
        return Http::post('https://api.telegram.org/bot'. config('services.telegram.bot.token') . '/sendMessage', [
            'chat_id' => $channel,
            'text' => $this->escapeMarkdownV2($message),
            'parse_mode' => "MarkdownV2",
            'disable_web_page_preview' => true
        ])->json();
    }
}
