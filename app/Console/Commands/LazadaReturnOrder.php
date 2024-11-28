<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Models\SalesOrder;

use App\Traits\LazadaTrait;
use App\Traits\ERPTrait;

class LazadaReturnOrder extends Command
{
    use ERPTrait, LazadaTrait;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'laz:auto-return';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically Create Delivery Return for Return Orders';

    /**
     * Execute the console command.
     */

    public function __construct()
    {
        parent::__construct(); // Call the parent constructor
    }
    public function handle()
    {
        try {
            ini_set('max_execution_time', 3600);

            $parameters = [
                'sort_by' => 'created_at',
                'sort_direction' => 'DESC',
                'offset' => 0,
                'limit' => 100,
                'status' => 'returned'
            ];

            $returned_orders = $this->lazGetOrders($parameters);

            if(!isset($returned_orders->data->orders)){
                return 0;
            }

            $returned_orders = $returned_orders->data->orders;

            $order_numbers = collect($returned_orders)->pluck('order_number');

            $customer = 'LAZADA E-SERVICES PHILIPPINES, INC.';
            $sales_orders = SalesOrder::whereIn('po_no', $order_numbers)->where('customer', $customer)->with('delivery_note')->with('delivery_return')->get();
            $count = count($sales_orders);
            $sales_orders = collect($sales_orders)->groupBy('po_no');

            $response_array = [];
            if($count > 0){
                info("Lazada Return Order initialized...");

                info("No of return orders: $count");
                foreach($returned_orders as $detail){
                    $order_number = $detail->order_number;
        
                    if(!isset($sales_orders[$order_number])){
                        continue;
                    }
        
                    $sales_order = $sales_orders[$order_number][0];
                    
                    if(isset($sales_order->delivery_return->name)){
                        continue;
                    }
        
                    $delivery_note = isset($sales_order->delivery_note) ? $sales_order->delivery_note : [];
                    $delivery_return = isset($sales_order->delivery_return) ? $sales_order->delivery_return : [];

                    if(!$delivery_return){
                        if($delivery_note->docstatus == 1){
                            $response = $this->erpCreateDeliveryReturn($delivery_note->name);
                            if(!isset($response['data'])){
                                $response = json_decode($response['data'], true);
                                $err = isset($response['exception']) ? $response['exception'] : 'An error occured while creating DR Return';
                                $response_array[$order_number]['Delivery Return Error'] = $err;
                            }
                        }else if($sales_order && $sales_order->docstatus == 1 && (!$delivery_note || !$delivery_note->docstatus)){
                            $response = $this->erpOperation('put', 'Sales Order', ['docstatus' => 2], $sales_order->name);
                            if(!isset($response['data'])){
                                $err = isset($response['exception']) ? $response['exception'] : 'An error occured while canceling sales order';
                                throw new \Exception($err);
                            }
                        }
                    }
            
                    if(!isset($response)){
                        $response = 'Success';
                    }

                    $response_array[$order_number] = $response;
                }

                info($response_array);

                info('Lazada Return Orders Complete...');
            }

            return 0;
        } catch (\Throwable $th) {
            // throw $th;
            info("Lazada Return Order Error: ".$th->getMessage());
            info("End...");
        }
        
    }
}
