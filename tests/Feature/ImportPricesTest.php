<?php

namespace Tests\Feature;

use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use Tests\TestCase;

class ImportPricesTest extends TestCase
{
    /**
     * A basic feature test example.
     */
    public function test_import_prices(): void
    {
        foreach (OrderSource::all() as $source) {
            if ($source->name === 'WildBerries') {
                $helper = new WildberriesHelper($source->token);
                $this->assertSame(null, $helper->importPricesFromMps());
            }

            if ($source->name === 'Ozon') {
                $helper = new OzonHelper($source->token, $source->login);
                $this->assertSame(null, $helper->importPricesFromMps());
            }

            if ($source->name === 'Яндекс.Маркет') {
                $helper = new YandexMarketHelper($source->token, $source->login);
                $this->assertSame(null, $helper->importPricesFromMps());
            }
        }
    }
}
