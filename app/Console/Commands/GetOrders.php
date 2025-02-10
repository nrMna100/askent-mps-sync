<?php

namespace App\Console\Commands;

use App\Helpers\OzonHelper;
use App\Helpers\WildberriesHelper;
use App\Helpers\YandexMarketHelper;
use App\Models\OrderSource;
use Illuminate\Console\Command;

class GetOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:get-orders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Получение заказов с МП';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $sources = OrderSource::where('is_active', true)->get();

        foreach ($sources as $source) {
            if ($source->name === 'Ozon') {
                $helper = new OzonHelper($source->token, $source->login);
                $orders = $helper->getOrders();

                if ($orders) {
                    foreach ($orders as $order) {
                        $helper->processOrder($order);
                    }
                }
            }

            if ($source->name === 'WildBerries') {
                $helper = new WildberriesHelper($source->token);
                $orders = $helper->getOrders();

                if ($orders) {
                    foreach ($orders as $order) {
                        $helper->processOrder($order);
                    }
                }
            }

            if ($source->name === 'Яндекс.Маркет') {
                $helper = new YandexMarketHelper($source->token, $source->login);
                $orders = $helper->getOrders();

                if ($orders) {
                    foreach ($orders as $order) {
                        $helper->processOrder($order);
                    }
                }
            }
        }
    }
}
