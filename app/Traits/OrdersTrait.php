<?php

namespace App\Traits;

use Mail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use App\Traits\ERPTrait;
use App\Traits\TKTrait;

use App\Models\SalesOrder;
use App\Models\SalesInvoice;

trait OrdersTrait
{
    use ERPTrait, TKTrait;
    public function confirmLazOrder($orderId, $system_generated = false) {
        try {
            $lazResponse = $this->lazPack($orderId);
            if ($lazResponse->code == 0) {
                if ($lazResponse->result->success == false) {
                    throw new \Exception($lazResponse->result->error_msg);
                }
                info('erpCreateSalesOrder ' . $orderId);
                $ordered_items = $this->lazGetOrderItems($orderId);
                $ordered_items = $ordered_items->data;

                $erpResponse = $this->erpCreateSalesOrder('lazada', $orderId, $system_generated);

                $sales_order_data = $erpResponse['data'];
                $salesOrderNo = $sales_order_data['name'];

                $this->custom_format_so_per_tracking_code($sales_order_data, $ordered_items);

                $drRes = $this->erpCreateDeliveryNote($salesOrderNo, $system_generated);

                info(json_encode($erpResponse));
                info(json_encode($drRes));
                info($salesOrderNo);
            } else {
                throw new \Exception($lazResponse->message);
            }

            info(json_encode($lazResponse));

            return [
                'success' => 1,
                'message' => 'Order Confirmed!'
            ];
        } catch (\Throwable $th) {
            return [
                'success' => 0,
                'message' => $th->getMessage()
            ];
        }
    }

    public function confirmTiktokOrder($orderId, $system_generated = false){
        try {
            info('erpCreateSalesOrder ' . $orderId);
            $order_details = $this->tiktokGetOrderDetails([(string) $orderId]);         

            $ordered_items = $order_details[0]['item_list'];
            $ordered_items = collect($ordered_items)->map(function ($order){
                $order['sku'] = $order['seller_sku'];
                $order['tracking_code'] = isset($order['tracking_code']) ? $order['tracking_code'] : '-';
                
                $item_code = $this->getItemCode($order['sku_id'], 'tiktok');
                $order['exists_in_erp'] = $item_code ? 1 : 0;

                return $order;
            });

            $all_items_exists_in_erp = collect($ordered_items)->pluck('exists_in_erp')->min();

            if(!$all_items_exists_in_erp){
                throw new \ErrorException("There are SKU's not assigned to any item in ERP");
            }

            $erpResponse = $this->erpCreateSalesOrder('tiktok', $orderId, $system_generated);

            $sales_order_data = $erpResponse['data'];
            $salesOrderNo = $sales_order_data['name'];

            $this->custom_format_so_per_tracking_code($sales_order_data, $ordered_items);

            $drRes = $this->erpCreateDeliveryNote($salesOrderNo, $system_generated);

            info(json_encode($erpResponse));
            info(json_encode($drRes));
            info($salesOrderNo);

            return [
                'success' => 1,
                'message' => 'Order Confirmed!',
                'sales_order_number' => $salesOrderNo
            ];
        } catch (\Throwable $th) {
            return [
                'success' => 0,
                'message' => $th->getMessage()
            ];
        }
    }

    public function cancelERPDocuments($orderId, $customer){
        try {
            $sales_order = SalesOrder::where('po_no', $orderId)->where('customer', $customer)->with('delivery_note')->with('delivery_return')->first();

            $delivery_note = $sales_order ? $sales_order->delivery_note : [];
            $delivery_return = $sales_order ? $sales_order->delivery_return : [];

            if($delivery_return || $sales_order->docstatus == 2){
                return [
                    'success' => 1,
                    'message' => "Document(s) canceled"
                ];
            }

            if($delivery_note){
                if($delivery_note->docstatus == 1){ // Create DR Return
                    $response = $this->erpCreateDeliveryReturn($delivery_note->name);
                    if(!isset($response['data'])){
                        $response = json_decode($response['data'], true);
                        $err = isset($response['exception']) ? $response['exception'] : 'An error occured while creating DR Returns';
                        throw new \Exception($err);
                    }
                }else{ 
                    $response = $this->erpOperation('put', 'Sales Order', ['docstatus' => 2], $sales_order->name);
                    if(!isset($response['data'])){
                        $err = isset($response['exception']) ? $response['exception'] : 'An error occured while canceling sales order';
                        throw new \Exception($err);
                    }
                }
            }else{
                $response = $this->erpOperation('put', 'Sales Order', ['docstatus' => 2], $sales_order->name);
                if(!isset($response['data'])){
                    $err = isset($response['exception']) ? $response['exception'] : 'An error occured while canceling sales order';
                    throw new \Exception($err);
                }
            }

            return [
                'success' => 1,
                'message' => "Document(s) canceled"
            ];
        } catch (\Throwable $th) {
            //throw $th;
            return [
                'success' => 0,
                'message' => $th->getMessage()
            ];
        }
    }
}

