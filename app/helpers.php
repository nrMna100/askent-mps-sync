<?php
function priceFormat(string|int|null $price):?string
{
    if ($price) return number_format($price, 0, '', ' ') . ' ₽';
    return null;
}
