<?php

	namespace App\Helpers;

	use App\Models\Product;

    class CommonHelper
	{
        public function __construct()
        {
        }

        public function formatPrice(Product $product):string
        {
            $price = null;

            if ($product->discount && $product->price) $price = "<span class='d-block text-muted text-decoration-line-through'>" . number_format((int)$product->price, 0, ' ', ' ') . '₽' . "</span>";
            $price .= "<span class='mb-0 text-capitalize'>" . (number_format((int)$product->min_price, 0, ' ', ' ') . '₽' ?? '0');
            if ($product->discount && $product->price) $price .= ' (-' . (int)$product->discount . '%)';
            $price .= "</span>";

            return $price;
        }
    }
