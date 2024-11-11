<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;

use App\Traits\TKTrait;
use App\Traits\OrdersTrait;

class TKAutoConfirm extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */

    use TKTrait, OrdersTrait;
    protected $app_key;
    protected $shop_id;
    protected $secret_key;
    protected $shop_cipher;
    protected $access_token;
    protected $current_refresh_token;

    protected $signature = 'tk:auto-confirm';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically confirm orders 3 hours after placing';

    /**
     * Execute the console command.
     */

    public function __construct()
    {
        parent::__construct();
        $this->app_key = config('tiktok.app_key');
        $this->shop_id = config('tiktok.client_id');
        $this->secret_key = config('tiktok.secret_key');
        $this->shop_cipher = config('tiktok.shop_cipher');
        $this->access_token = config('tiktok.access_token');
        $this->current_refresh_token = config('tiktok.refresh_token');
    }

    public function handle()
    {
        try {
            ini_set('max_execution_time', 3600);

            $now = Carbon::now();
            $start = (clone $now)->startOfMonth();
            $before_time = (clone $now)->addMinutes(3); //->subHours(3);

            $params = [
                'access_token' => $this->access_token,
                'app_key' => $this->app_key,
                'shop_cipher' => '',
                'timestamp' => $now->timestamp,
                'version' => '202212',
                'page_size' => 100,
                'sort_by' => 'CREATE_TIME',
                'sort_type' => 1,
                'order_status' => 100,
                'create_time_from' => $start->timestamp,
                'create_time_to' => $before_time->subHours(3)->timestamp
            ];
            $unpaid = $this->tiktokGetOrders($params);
            $unpaid = isset($unpaid['data']['order_list']) ? $unpaid['data']['order_list'] : [];

            $params['order_status'] = 111;

            $awaiting_shipment = $this->tiktokGetOrders($params);
            $awaiting_shipment = isset($awaiting_shipment['data']['order_list']) ? $awaiting_shipment['data']['order_list'] : [];

            $orders = collect($unpaid)->merge($awaiting_shipment);

            $confirmation_array = [];
            if(count($orders) > 0){
                info("Auto-confirm initialized...");

                $order_numbers = collect($orders)->pluck('order_id')->unique()->values()->all();

                info("No. of orders to confirm: ".count($orders));
                foreach ($order_numbers as $order_number) {
                    $response = $this->confirmTiktokOrder($order_number, true);

                    $confirmation_array[] = [
                        'order_number' => $order_number,
                        'success' => $response['success'],
                        'message' => $response['message']
                    ];
                }
                info(json_encode($confirmation_array, true));

                info("Tiktok Auto Confirm Complete");
            }

            return $confirmation_array;
        } catch (\Throwable $th) {
            info("Tiktok Auto Confirm Error: ".$th->getMessage());
            return 0;
        }
    }
}
