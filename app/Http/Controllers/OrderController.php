<?php

namespace App\Http\Controllers;

use App\Traits\ERPTrait;
use App\Traits\LazadaTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    use LazadaTrait;
    use ERPTrait;

    public function confirmOrder(Request $request) {
        try {
            $orderId = $request->orderId;
            
            $lazResponse = $this->lazPack($orderId);
            if ($lazResponse->code == 0) {
                if ($lazResponse->result->success == false) {
                    throw new \Exception($lazResponse->result->error_msg);
                }
                
                info('erpCreateSalesOrder ' . $orderId);
                $this->erpCreateSalesOrder($orderId);
            } else {
                throw new \Exception($lazResponse->message);
            }

            info(json_encode($lazResponse));

            return response()->json([ 'message' => 'Order Confirmed.' ], 200);
        } catch (\Throwable $th) {
            return response()->json([ 'message' => 'An error occured while updating order.' ], 500);
        }
    }

    public function readyToShip(Request $request) {
        try {
            $salesOrderId = $request->salesOrderId;
            $orderId = $request->orderId;

            $lazResponse = $this->lazReadyToShip($orderId);
            if ($lazResponse->code == 0) {
                if ($lazResponse->result->success == false) {
                    throw new \Exception($lazResponse->result->error_msg);
                }
                info('erpCreateDeliveryNote ' . $salesOrderId);
                $this->erpCreateDeliveryNote($salesOrderId);
            } else {
                throw new \Exception($lazResponse->message);
            }

            info(json_encode($lazResponse));

            return response()->json([ 'message' => 'Ready to Ship.' ], 200);
        } catch (\Throwable $th) {
            return response()->json([ 'message' => 'An error occured while updating order.' ], 500);
        }
    }

    public function printAWB(Request $request) {
        try {
            $orderId = $request->orderId;
            
            $lazResponse = $this->lazPrintAWB($orderId);
            if ($lazResponse->code == 0) {
                if ($lazResponse->result->success == false) {
                    throw new \Exception($lazResponse->result->error_msg);
                }

                info('Print AWB');
            } else {
                throw new \Exception($lazResponse->message);
            }

            info(json_encode($lazResponse));

            return response()->json([ 'message' => 'Print AWB.', 'url' => $lazResponse->result->data->pdf_url], 200);
        } catch (\Throwable $th) {
            return response()->json([ 'message' => 'An error occured while print AWB.' ], 500);
        }
    }

    public function getLazadaOrders(Request $request){
        try {
            $page = $request->page ? $request->page : 1;
            $status = $request->status ? $request->status : null;
            $order_id = $request->order_number ? $request->order_number : null;
            $pageSize = 20;
            $parameters = [
                'sort_by' => 'created_at',
                'sort_direction' => 'DESC',
                'offset' => ($page - 1) * $pageSize,
                'limit' => $pageSize
            ];

            if($status){
                $parameters['status'] = $status;
            }

            $orders = [];
            if($order_id){
                $order_data = $this->lazGetOrder($order_id);
                $data = isset($order_data->data) ? $order_data->data : [];
                $order_data = collect($order_data)->put('countTotal', $data ? 1 : 0);

                if(isset($order_data['data'])){
                    $orders = collect($orders)->push($order_data['data']);
                }
                $total = $order_data['countTotal'];
            }else{
                $order_data = $this->lazGetOrders($parameters);
                $order_data = $order_data->data ? $order_data->data : [];
                $orders = $order_data->orders;
                $total = $order_data->countTotal;
            }

            if($orders){
                $orders = collect($orders)->map(function ($order) {
                    $order->total_amount = ($order->price - $order->voucher) + $order->shipping_fee;
                    $max_status = count($order->statuses) > 0 ? count($order->statuses) - 1 : 0;
                    $order->status = Str::replace('_', ' ', $order->statuses[$max_status]);
                    return $order;
                });
            }

            $order_data = collect($order_data)
                ->put('current_page', $page)
                ->put('last_page', ceil($total / $pageSize))
                ->forget('orders')
                ->all();

            return view('orders/list', compact('order_data', 'orders'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getLazadaOrder($order_id, Request $request){
        try {
            $data = $this->lazGetOrder($order_id);
            $data = $data->data ? $data->data : [];

            $sales_order = $delivery_note = [];
            $packing_slip_number = null;
            $so_filters = [
                ['po_no', '=', $order_id],
            ];
            
            $so_filters_json = json_encode($so_filters);
            $so_parameter = "?filters={$so_filters_json}";

            $sales_order_data = $this->erpOperation('get', 'Sales Order', [], $so_parameter);
            if(isset($sales_order_data['data']) && count($sales_order_data['data']) > 0){
                $sales_order_number = $sales_order_data['data'][0]['name'];

                $sales_order = $this->erpOperation('get', 'Sales Order', [], $sales_order_number);
                $sales_order = isset($sales_order['data']) ? $sales_order['data'] : [];

                $dr_filters = [
                    ['sales_order', '=', $sales_order_number],
                ];
                
                $dr_filters_json = json_encode($dr_filters);
                $dr_parameter = "?filters={$dr_filters_json}";

                $delivery_note_data = $this->erpOperation('get', 'Delivery Note', [], $dr_parameter);
                $delivery_note_number = isset($delivery_note_data['data']) && count($delivery_note_data['data']) > 0 ? $delivery_note_data['data'][0]['name'] : null;

                if($delivery_note_number){
                    $delivery_note = $this->erpOperation('get', 'Delivery Note', [], $delivery_note_number);
                    $delivery_note = isset($delivery_note['data']) && count($delivery_note['data']) > 0 ? $delivery_note['data'] : [];
                }

                $packing_slip_data = $this->erpOperation('get', 'Packing Slip', [], $dr_parameter);
                $packing_slip_number = isset($packing_slip_data['data']) && count($packing_slip_data['data']) > 0 ? $packing_slip_data['data'][0]['name'] : null;
            }

            $item_data = $this->lazGetOrderItems($order_id);
            $item_data = $item_data ? $item_data->data : [];

            $packing_slip_items = [];
            if($packing_slip_number){
                $packing_slip = $this->erpOperation('get', 'Packing Slip', [], $packing_slip_number);
                $packing_slip = isset($packing_slip['data']) ? $packing_slip['data'] : [];
                $packing_slip_items = $packing_slip ? collect($packing_slip['items'])->groupBy('item_code') : [];
            }
            
            $tempItems = [];
            foreach ($item_data as $item) {
                $sku = explode('-', $item->sku)[0];
            
                if (array_key_exists($sku, $tempItems)) {
                    $tempItems[$sku]['qty']++;
                } else {
                    $tempItems[$sku] = [
                        'qty' => 1,
                        'rate' => $item->item_price,
                        'sla_time_stamp' => $item->sla_time_stamp,
                        'sku' => $sku,
                        'name' => $item->name,
                        'status' => $item->status,
                        'image' => $item->product_main_image,
                        'item_price' => $item->item_price,
                        'product_detail_url' => $item->product_detail_url,
                        'variation' => $item->variation,
                        'fulfillment_sla' => $item->fulfillment_sla,
                        'paid_price' => $item->paid_price,
                        'warehouse_code' => $item->warehouse_code,
                    ];
                }
            }
            
            $items = array_map(function ($sku, $values) use ($packing_slip_items){
                $response = $this->erpOperation('get', 'Item', [], $sku);
                $exists_in_erp = isset($response['data']) ? 1 : 0;

                $item_code = $sku;
                if(!$exists_in_erp){ // check if lazada sku is assigned to an item
                    $parameters = [
                        ['customer', '=', 'LAZADA E-SERVICES PHILIPPINES, INC.'],
                        ['barcode', '=', $item_code]
                    ];
            
                    $parameters = json_encode($parameters);
                    $check_sku = $this->erpOperation('get', 'Item Barcode', [], '?parent=Item&fields=["parent", "customer"]&filters='.$parameters);

                    if($check_sku['data']){
                        $item_code = $check_sku['data'][0]['parent'];
                        $exists_in_erp = 1;
                    }
                }

                return [
                    'item_code' => $item_code,
                    'sku' => $sku,
                    'qty' => $values['qty'],
                    'delivery_date' => Carbon::now(),
                    'rate' => $values['rate'],
                    'sla_time_stamp' => $values['sla_time_stamp'],
                    'name' => $values['name'],
                    'status' => $values['status'],
                    'image' => $values['image'],
                    'product_detail_url' => $values['product_detail_url'],
                    'variation' => $values['variation'],
                    'fulfillment_sla' => $values['fulfillment_sla'],
                    'paid_price' => $values['paid_price'],
                    'warehouse_code' => $values['warehouse_code'],
                    'erp_status' => isset($packing_slip_items[$sku]) ? $packing_slip_items[$sku][0]['status'] : '-',
                    'exists_in_erp' => $exists_in_erp
                ];
            }, array_keys($tempItems), $tempItems);

            $logistics_logs = $this->lazGetOrderTrace($order_id);

            return view('orders/details', compact('data', 'sales_order', 'delivery_note', 'items', 'logistics_logs'));
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'An error occured. Please try again');
        }
    }
}
