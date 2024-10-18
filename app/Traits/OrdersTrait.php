<?php

namespace App\Traits;

use Mail;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use App\Traits\ERPTrait;
use App\Traits\TKTrait;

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
                $order['sku'] = $order['sku_id'];
                $order['tracking_code'] = isset($order['tracking_code']) && $order['tracking_code'] != "" ? $order['tracking_code'] : '-';
                
                $item_code = $this->getItemCode($order['sku'], 'tiktok');
                $order['exists_in_erp'] = $item_code ? 1 : 0;

                return $order;
            });

            $all_items_exists_in_erp = collect($ordered_items)->pluck('exists_in_erp')->min();

            if(!$all_items_exists_in_erp){
                throw new \ErrorException("There are SKU's not assigned to any item in ERP");
            }

            $ship_order = $this->tiktokShipPackage($orderId);
            if($ship_order['code']){
                throw new \ErrorException('An error occured while confirming order');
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
}

