<div>
    <div>
        <fieldset class="mb-3" data-async>
            <div class="bg-white rounded shadow-sm p-4 py-4 d-flex flex-row">
                <div style="width: 25%" class="form-group p-2 rounded">
                    <label for="field-product-count" class="form-label">
                        Количество
                        <sup class="text-danger">*</sup>
                    </label>
                    <div data-controller="input">
                        <input id="field-product-count"
                               class="form-control"
                               name="product[count]"
                               title="Кол-во"
                               required="required"
                               type="number"
                               min="0"
                               max="999999"
                               step="1"
                               value="{{$product['count'] ?? null}}"
                               onchange="syncStock(this.value)"
                               onkeyup="syncStock(this.value)">
                    </div>
                </div>
                <div style="width: 25%" class="form-group p-2 rounded bg-danger bg-opacity-25">
                    <label for="field-product-ozon-fbs" class="form-label">
                        Ozon (FBS)
                        <sup class="text-danger">*</sup>
                    </label>
                    <div data-controller="input">
                        <input id="field-product-ozon-fbs"
                               class="form-control count-input"
                               name="product[ozon_fbs]"
                               title="Ozon (FBS)"
                               required="required"
                               type="number"
                               min="0"
                               max="999999"
                               step="1"
                               value="{{$product['ozon_fbs'] ?? null}}">
                    </div>
                </div>
                <div style="width: 25%" class="form-group p-2 rounded bg-info bg-opacity-25">
                    <label for="field-product-wb-fbs" class="form-label">
                        Wildberries (FBS)
                        <sup class="text-danger">*</sup>
                    </label>
                    <div data-controller="input">
                        <input id="field-product-wb-fbs"
                               class="form-control count-input"
                               name="product[wb_fbs]"
                               title="Wildberries (FBS)"
                               required="required"
                               type="number"
                               min="0"
                               max="999999"
                               step="1"
                               value="{{$product['wb_fbs'] ?? null}}">
                    </div>
                </div>
                <div style="width: 25%" class="form-group mb-3 p-2 rounded bg-warning bg-opacity-25">
                    <label for="field-product-yandex-market-fbs" class="form-label">
                        Yandex.Market (FBS)
                        <sup class="text-danger">*</sup>
                    </label>
                    <div data-controller="input">
                        <input id="field-product-yandex-market-fbs"
                               class="form-control count-input"
                               name="product[yandex_market_fbs]"
                               title="Yandex.Market (FBS)"
                               required="required"
                               type="number"
                               min="0"
                               max="999999"
                               step="1"
                               value="{{$product['yandex_market_fbs'] ?? null}}">
                    </div>
                </div>
            </div>
            <div class="px-4">
                <div class="form-group">
                    <label for="field-product-sync-stocks" class="form-label">
                        Вкл/выкл синхронизацию общего кол-ва
                    </label>
                    <input hidden="" name="product[sync_stocks]" value="0">
                    <div class="form-check form-switch">
                        <input id="field-product-sync-stocks"
                               value="{{$product['sync_stocks'] ?? null}}"
                               type="checkbox"
                               class="form-check-input"
                               novalue="0"
                               yesvalue="1"
                               name="product[sync_stocks]"
                               title="Вкл/выкл синхронизацию общего кол-ва"
                               checked>
                    </div>
                </div>
            </div>
        </fieldset>
    </div>
</div>
<script>
    function syncStock(count)
    {
        if (document.querySelector('#field-product-sync-stocks').checked) {
            document.querySelectorAll('.count-input').forEach(input => input.value = count)
        }
    }
</script>
