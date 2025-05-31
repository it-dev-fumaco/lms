<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Models\SalesOrder;

use App\Traits\TKTrait;
use App\Traits\ERPTrait;

class TKReturnOrder extends Command
{
    use ERPTrait, TKTrait;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tk:auto-return';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically Create Delivery Return for Return Orders';

    public function __construct()
    {
        parent::__construct(); // Call the parent constructor
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            ini_set('max_execution_time', 3600);

            $returned_orders = $this->tiktokGetReturns(50);

            $order_numbers = collect($returned_orders)->pluck('order_id');

            $customer = 'TIKTOK SHOP PHILIPPINES';
            $sales_orders = SalesOrder::whereIn('po_no', $order_numbers)->where('customer', $customer)->with('delivery_note')->with('delivery_return')->get();
            $count = count($sales_orders);
            $sales_orders = collect($sales_orders)->groupBy('po_no');

            $response_array = [];
            if($count > 0){
                info("Tiktok Return Order initialized...");

                info("No of return orders: $count");
                foreach($returned_orders as $detail){
                    $order_number = $detail['order_id'];
                    $return_id = $detail['reverse_order_id'];
        
                    if(!isset($sales_orders[$order_number])){
                        continue;
                    }
        
                    $sales_order = $sales_orders[$order_number][0];
                    
                    if(isset($sales_order->delivery_return->name)){
                        continue;
                    }
        
                    $delivery_note = isset($sales_order->delivery_note) ? $sales_order->delivery_note : [];

                    if($delivery_note && $delivery_note->docstatus == 1){
                        $response = $this->erpCreateDeliveryReturn($delivery_note->name);
                        if(!isset($response['data'])){
                            $response = json_decode($response['data'], true);
                            $err = isset($response['exception']) ? $response['exception'] : 'An error occured while creating DR Return';
                            $response_array[$order_number]['Delivery Return Error'] = $err;
                        }
                    }
            
                    if($detail['reverse_status_value'] !== 100){
                        $response = $this->tiktokReturnOrder($return_id);
                        
                        if(!$response['success']){
                            $response_array[$order_number]['Return Order Error'] = $response['message'];
                        }
                    }else{
                        $response = 'Success';
                    }

                    $response_array[$order_number] = $response;
                }

                info($response_array);

                info('Tiktok Return Orders Complete...');
            }

            return 0;
        } catch (\Throwable $th) {
            info("Tiktok Return Order Error: ".$th->getMessage());
            info("End...");
        }
    }
}
