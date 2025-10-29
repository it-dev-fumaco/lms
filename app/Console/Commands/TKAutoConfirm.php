<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\SalesOrder;
use App\Traits\OrdersTrait;
use App\Traits\TKTrait;
use Carbon\Carbon;
use Illuminate\Console\Command;

class TKAutoConfirm extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    use OrdersTrait, TKTrait;

    protected $app_key;

    protected $shop_id;

    protected $secret_key;

    protected $shop_cipher;

    protected $access_token;

    protected $auto_confirm;

    protected $confirmation_delay;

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
        $this->auto_confirm = config('tiktok.auto_confirm');
        $this->confirmation_delay = config('tiktok.confirmation_delay');
    }

    public function handle()
    {
        try {
            ini_set('max_execution_time', 3600);

            $auto_confirm = $this->auto_confirm;

            if (! $auto_confirm) {
                return 0;
            }

            $confirmation_delay = $this->confirmation_delay;

            $now = Carbon::now();
            $start_of_month = $now->copy()->startOfMonth();
            $confirmation_time = $now->copy()->subHours($confirmation_delay);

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
                'create_time_from' => $start_of_month->timestamp,
                'create_time_to' => $confirmation_time->timestamp,
            ];
            $unpaid = $this->tiktokGetOrders($params);
            $unpaid = isset($unpaid['data']['order_list']) ? $unpaid['data']['order_list'] : [];

            $params['order_status'] = 111;

            $awaiting_shipment = $this->tiktokGetOrders($params);
            $awaiting_shipment = isset($awaiting_shipment['data']['order_list']) ? $awaiting_shipment['data']['order_list'] : [];

            $orders = collect($unpaid)->merge($awaiting_shipment);

            $confirmation_array = [];
            if (count($orders) > 0) {
                info('Tiktok: Auto-confirm initialized...');

                $order_numbers = collect($orders)->pluck('order_id')->unique()->values()->all();

                $confirmed_orders = SalesOrder::where('customer', 'TIKTOK SHOP PHILIPPINES')->whereIn('po_no', $order_numbers)->pluck('po_no');

                $order_numbers = collect($order_numbers)->diff($confirmed_orders);

                info('No. of orders to confirm: '.count($order_numbers));
                foreach ($order_numbers as $order_number) {
                    $response = $this->confirmTiktokOrder($order_number, true);

                    $confirmation_array[] = [
                        'order_number' => $order_number,
                        'success' => $response['success'],
                        'message' => $response['message'],
                    ];
                }
                info(json_encode($confirmation_array, true));

                info('Tiktok Auto Confirm Complete');
            }

            return $confirmation_array;
        } catch (\Throwable $th) {
            info('Tiktok Auto Confirm Error: '.$th->getMessage());

            return 0;
        }
    }
}
