<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Carbon\Carbon;
use Session;

use App\Traits\LazadaTrait;
use App\Traits\OrdersTrait;

class LazAutoConfirm extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    use LazadaTrait, OrdersTrait;

    protected $signature = 'laz:auto-confirm';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically confirm orders 3 hours after it has been placed.';

    /**
     * Execute the console command.
     */

    public function __construct()
    {
        parent::__construct();
    }
    public function handle()
    {
        try {
            ini_set('max_execution_time', 3600);

            $auto_confirm = config("lazada.auto_confirm");

            if (!$auto_confirm) {
                return 0;
            }

            $confirmation_delay = config("lazada.confirmation_delay");

            $parameters = [
                'sort_by' => 'created_at',
                'sort_direction' => 'DESC',
                'offset' => 0,
                'limit' => 100,
                'status' => 'pending',
                'created_before' => Carbon::now()->subHours($confirmation_delay)->toIso8601String()
            ];
            $order_data = $this->lazGetOrders($parameters);

            $orders = isset($order_data->data) ? $order_data->data->orders : [];
            $order_numbers = collect($orders)->pluck('order_number')->unique()->values()->all();
            
            $confirmation_array = [];
            info("Lazada: Auto-confirm initialized...");
            info("No. of orders to confirm: ".count($order_numbers));
            if(count($order_numbers) > 0){

                foreach ($order_numbers as $order_number) {
                    $response = $this->confirmLazOrder($order_number, true);
    
                    $confirmation_array[] = [
                        'order_number' => $order_number,
                        'success' => $response['success'],
                        'message' => $response['message']
                    ];
                }

                info(json_encode($confirmation_array, true));

                info("Lazada Auto Confirm Complete");
            }
            

            return $confirmation_array;
        } catch (\Throwable $th) {
            info("Auto-confirm Lazada Error: ".$th->getMessage());
            return 0;
        }
    }
}
