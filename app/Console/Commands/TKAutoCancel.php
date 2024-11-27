<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Models\SalesOrder;

use App\Traits\LazadaTrait;
use App\Traits\OrdersTrait;

class TKAutoCancel extends Command
{
    use LazadaTrait, OrdersTrait;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tk:auto-cancel';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    public function __construct()
    {
        parent::__construct(); // Call the parent constructor
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        ini_set('max_execution_time', 3600);
        try {
            if(!config('tiktok.auto_cancel')){
                return null;
            }

            $parameters = [
                'page_size' => 100,
                'sort_by' => 'CREATE_TIME',
                'sort_type' => 1,
                'order_status' => 140
            ];

            $canceled_orders = $this->tiktokGetOrders($parameters);
    
            if(!isset($canceled_orders['data']['order_list'])){
                return 0;
            }

            $canceled_orders = $canceled_orders['data']['order_list'];
            
            $order_numbers = collect($canceled_orders)->pluck('order_id');
            $pending_to_cancel = SalesOrder::whereIn('po_no', $order_numbers)->where('customer', 'TIKTOK SHOP PHILIPPINES')->where('docstatus', 1)->pluck('po_no');
            $count = count($pending_to_cancel);

            if($count > 0){
                info("Tiktok Auto-cancel Initialized...");

                info("No. of orders to cancel: $count");
                foreach($pending_to_cancel as $order_number){
                    $cancellation_array[$order_number] = $this->cancelERPDocuments($order_number, 'TIKTOK SHOP PHILIPPINES');
                }

                info($cancellation_array);

                info("Tiktok Auto-cancel Complete...");
            }
        } catch (\Throwable $th) {
            info($th);
            throw $th;
        }
    }
}
