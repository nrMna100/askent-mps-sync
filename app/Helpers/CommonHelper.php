<?php
	namespace App\Helpers;

    class CommonHelper
	{
        public static function formatPrice ($price, $discount, $old_price):string
        {
            $result_price = null;

            if ($discount && $old_price) $result_price = "<span class='d-block text-muted text-decoration-line-through'>" . number_format((int)$old_price, 0, ' ', ' ') . ' ₽' . "</span>";
            $result_price .= "<span class='mb-0 text-capitalize'>" . (number_format((int)$price, 0, ' ', ' ') . ' ₽' ?? '0');
            if ($discount && $old_price) $result_price .= ' (-' . (int)$discount . '%)';
            $result_price .= "</span>";

            return $result_price;
        }
    }
