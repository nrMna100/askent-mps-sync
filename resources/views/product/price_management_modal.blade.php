<fieldset>
    <div class="table-responsive">
        <table class="mb-0 table">
            <thead>
            <tr>
                <th class="text-start">
                    <div class="d-inline-flex align-items-center">

                    </div>
                </th>
                <th class="text-start">
                    <div class="d-inline-flex align-items-center">
                        Старая цена ₽
                    </div>
                </th>
                <th class="text-start">
                    <div class="d-inline-flex align-items-center">
                        Скидка %
                    </div>
                </th>
                <th class="text-start">
                    <div class="d-inline-flex align-items-center">
                        Цена ₽
                    </div>
                </th>
            </tr>
            </thead>
            <tbody>
            <tr>
                <td class="bg-danger bg-opacity-25 text-start">
                    <div>
                        Wildberries
                    </div>
                </td>
                <td class="bg-danger bg-opacity-25 text-start">
                    <div>
                        <div class="form-group">
                            <div>
                                <input class="form-control old-price"
                                       name="product[wb_old_price]"
                                       title="Старая цена"
                                       type="number"
                                       min="0"
                                       max="999999"
                                       step="1"
                                       value="{{$product['wb_old_price'] ?? null}}"
                                       onchange="update(this)" onkeyup="update(this)">
                            </div>
                        </div>
                    </div>
                </td>
                <td class="bg-danger bg-opacity-25 text-start">
                    <div>
                        <div class="form-group">
                            <div>
                                <input class="form-control discount"
                                       name="product[wb_discount]"
                                       title="Скидка"
                                       type="number"
                                       min="0"
                                       max="100"
                                       step="1"
                                       value="{{$product['wb_discount'] ?? null}}"
                                       onchange="update(this)" onkeyup="update(this)">
                            </div>
                        </div>
                    </div>
                </td>
                <td class="bg-danger bg-opacity-25 text-start">
                    <div>
                        <div class="form-group">
                            <div>
                                <input class="form-control price"
                                       name="product[wb_price]"
                                       title="Цена"
                                       type="number"
                                       min="0"
                                       max="999999"
                                       step="1"
                                       value="{{$product['wb_price'] ?? null}}" disabled>
                                <input
                                    class="price"
                                    name="product[wb_price]"
                                    type="hidden"
                                    min="0"
                                    max="999999"
                                    step="1"
                                    value="{{$product['wb_price'] ?? null}}">
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="bg-info bg-opacity-25 text-start">
                    <div>
                        Ozon
                    </div>
                </td>
                <td class="bg-info bg-opacity-25 text-start">
                    <div>
                        <div class="form-group">
                            <div>
                                <input class="form-control old-price"
                                       name="product[ozon_old_price]"
                                       title="Старая цена"
                                       type="number"
                                       min="0"
                                       max="999999"
                                       step="1"
                                       value="{{$product['ozon_old_price'] ?? null}}"
                                       onchange="update(this)" onkeyup="update(this)">
                            </div>
                        </div>
                    </div>
                </td>
                <td class="bg-info bg-opacity-25 text-start">
                    <div>
                        <div class="form-group">
                            <div>
                                <input class="form-control discount"
                                       name="product[ozon_discount]"
                                       title="Скидка"
                                       type="number"
                                       min="0"
                                       max="100"
                                       step="1"
                                       value="{{$product['ozon_discount'] ?? null}}"
                                       onchange="update(this)" onkeyup="update(this)">
                            </div>
                        </div>
                    </div>
                </td>
                <td class="bg-info bg-opacity-25 text-start">
                    <div>
                        <div class="form-group">
                            <div>
                                <input class="form-control price"
                                       name="product[ozon_price]"
                                       title="Цена"
                                       type="number"
                                       min="0"
                                       max="999999"
                                       step="1"
                                       value="{{$product['ozon_price'] ?? null}}" disabled>
                                <input
                                    class="price"
                                    name="product[ozon_price]"
                                    type="hidden"
                                    min="0"
                                    max="999999"
                                    step="1"
                                    value="{{$product['ozon_price'] ?? null}}">
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
            <tr>
                <td class="bg-warning bg-opacity-25 text-start">
                    <div>
                        Яндекс.Маркет
                    </div>
                </td>
                <td class="bg-warning bg-opacity-25 text-start">
                    <div>
                        <div class="form-group">
                            <div>
                                <input class="form-control old-price"
                                       name="product[ya_market_old_price]"
                                       title="Старая цена"
                                       type="number"
                                       min="0"
                                       max="999999"
                                       step="1"
                                       value="{{$product['ya_market_old_price'] ?? null}}"
                                       onchange="update(this)" onkeyup="update(this)">
                            </div>
                        </div>
                    </div>
                </td>
                <td class="bg-warning bg-opacity-25 text-start">
                    <div>
                        <div class="form-group">
                            <div>
                                <input class="form-control discount"
                                       name="product[ya_market_discount]"
                                       title="Скидка"
                                       type="number"
                                       min="0"
                                       max="100"
                                       step="1"
                                       value="{{$product['ya_market_discount'] ?? null}}"
                                       onchange="update(this)" onkeyup="update(this)">
                            </div>
                        </div>
                    </div>
                </td>
                <td class="bg-warning bg-opacity-25 text-start">
                    <div>
                        <div class="form-group">
                            <div>
                                <input class="form-control price"
                                       name="product[ya_market_price]"
                                       title="Цена"
                                       type="number"
                                       min="0"
                                       max="999999"
                                       step="1"
                                       value="{{$product['ya_market_price'] ?? null}}" disabled>
                                <input
                                    class="price"
                                    name="product[ya_market_price]"
                                    type="hidden"
                                    min="0"
                                    max="999999"
                                    step="1"
                                    value="{{$product['ya_market_price'] ?? null}}">
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
            </tbody>
        </table>
        <div class="px-4 p-4">
            <div class="form-group">
                <label for="field-product-sync-prices" class="form-label">
                    Вкл/выкл синхронизацию цен
                </label>
                <input hidden="" name="product[sync_stocks]" value="0">
                <div class="form-check form-switch">
                    <input id="field-product-sync-prices"
                           value="{{$product['sync_prices'] ?? null}}"
                           type="checkbox"
                           class="form-check-input"
                           novalue="0"
                           yesvalue="1"
                           name="product[sync_stocks]"
                           title="Вкл/выкл синхронизацию цен"
                           checked>
                </div>
            </div>
        </div>
    </div>
</fieldset>
<script>
    const setPrice = (oldPrice, discountPrice) => Number(oldPrice.value) - Math.ceil(Number(oldPrice.value) / 100 * Number(discountPrice.value));

    function update(element) {
        const row = element.closest('tr');
        const currentOldPriceInput = row.querySelector('input.old-price');
        const currentDiscountInput = row.querySelector('input.discount');

        if (document.querySelector('#field-product-sync-prices').checked) {
            const table = element.closest('table');

            table.querySelectorAll('input.price').forEach((input) => {
                input.value = setPrice(currentOldPriceInput, currentDiscountInput);
            });
            table.querySelectorAll('input.discount').forEach((input) => {
                input.value = Number(currentDiscountInput.value)
            });
            table.querySelectorAll('input.old-price').forEach((input) => {
                input.value = Number(currentOldPriceInput.value)
            });
        } else {
            row.querySelectorAll('input.price').forEach((input) => {
                input.value = setPrice(currentOldPriceInput, currentDiscountInput);
            });
        }
    }
</script>
