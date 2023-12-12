<?php

namespace App\Http\Controllers;

use App\Traits\ERPTrait;
use App\Traits\LazadaTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Session;

class OrderController extends Controller
{
    use LazadaTrait;
    use ERPTrait;

    public function confirmOrder(Request $request) {
        try {
            $orderId = $request->orderId;

            $parameters = [
                ['po_no', '=', $orderId],
                ['docstatus', '=', 1]
            ];
    
            $parameters = json_encode($parameters);
            $checker = $this->erpOperation('get', 'Sales Order', [], '?fields=["name", "po_no", "docstatus"]&filters='.$parameters);
    
            if(isset($checker['data']) && count($checker['data']) > 0){
                $existing_so = $checker['data'][0]['name'];
                $url = config('erp.base_url')."/app/sales-order/$existing_so";
                throw new \Exception("Sales Order for Order Number $orderId already exists. <br/> See <a href='$url' target='_blank'>$existing_so</a> for your reference.");
             }
            
            $lazResponse = $this->lazPack($orderId);
            if ($lazResponse->code == 0) {
                if ($lazResponse->result->success == false) {
                    throw new \Exception($lazResponse->result->error_msg);
                }
                info('erpCreateSalesOrder ' . $orderId);
                $ordered_items = $this->lazGetOrderItems($orderId);
                $ordered_items = $ordered_items->data;

                $erpResponse = $this->erpCreateSalesOrder($orderId);

                $sales_order_data = $erpResponse['data'];
                $salesOrderNo = $sales_order_data['name'];

                $this->custom_format_so_per_tracking_code($sales_order_data, $ordered_items);

                $drRes = $this->erpCreateDeliveryNote($salesOrderNo);

                info(json_encode($erpResponse));
                info(json_encode($drRes));
                info($salesOrderNo);
            } else {
                throw new \Exception($lazResponse->message);
            }

            info(json_encode($lazResponse));

            return redirect()->back()->with('success', 'Order Confirmed!');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'An error occured while updating order.');
        }
    }

    public function readyToShip(Request $request) {
        try {
            $drNoteId = $request->drNoteId;
            $orderId = $request->orderId;

            $lazResponse = $this->lazReadyToShip($orderId);
            if ($lazResponse->code == 0) {
                if ($lazResponse->result->success == false) {
                    throw new \Exception($lazResponse->result->error_msg);
                }
                info('erpSubmitDeliveryNote ' . $drNoteId);
                $this->erpSubmitDeliveryNote($drNoteId);
            } else {
                throw new \Exception($lazResponse->message);
            }

            info(json_encode($lazResponse));

            return redirect()->back()->with('success', 'Ready to Ship.');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'An error occured while updating order.');
        }
    }

    public function printAWB(Request $request) {
        try {
            $orderId = $request->orderId;
            $trackingNumber = $request->trackingNumber;

            if (isset($trackingNumber) && $trackingNumber != '') {
                $lazResponse = $this->lazPrintAWB($orderId, $trackingNumber);
            } else {
                $lazResponse = $this->lazPrintAWB($orderId);
            }
            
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

    public function printManifest($orderId){ // This will be used for printing receiving copy once the data has been unmasked
        try {
            $lazResponse = $this->lazaPrintAll($orderId, 'carrierManifest');
            
            $message = 'Print Receiving Copy';
            if ($lazResponse->code == 0) {
                info($message);
            } else {
                throw new \Exception($lazResponse->message);
            }

            info(json_encode($lazResponse));

            $html = isset($lazResponse->data->document->file) ? base64_decode($lazResponse->data->document->file) : null;

            return response()->json(compact('message', 'html'), 200);
        } catch (\Throwable $th) {
            return response()->json([ 'message' => 'An error occured while printing the receiving copy.' ], 500);
        }
    }

    public function printManifestManual($order_number, $tracking_number){
        $item_data = $this->lazGetOrderItems($order_number);
        $item_data = $item_data ? $item_data->data : [];

        $items = [];
        foreach ($item_data as $item) {
            $sku = $item->sku;

            $tracking_code = $item->tracking_code ? $item->tracking_code : 'not_set';

            if($tracking_code != $tracking_number){
                continue;
            }

            if (isset($items[$tracking_code][$sku])) {
                $items[$tracking_code][$sku]['qty']++;
                $items[$tracking_code][$sku]['amount'] += $item->item_price;
            } else {
                $items[$tracking_code][$sku] = [
                    'qty' => 1,
                    'sku' => $sku,
                    'name' => $item->name,
                    'status' => $item->status,
                    'image' => $item->product_main_image,
                    'item_price' => $item->item_price,
                    'product_detail_url' => $item->product_detail_url,
                    'variation' => $item->variation,
                    'fulfillment_sla' => $item->fulfillment_sla,
                    'warehouse_code' => $item->warehouse_code,
                    'shipment_provider' => $item->shipment_provider,
                    'tracking_code' => $item->tracking_code,
                    'shipping_provider_type' => $item->shipping_provider_type,
                    'amount' => $item->item_price,
                ];
            }
        }

        return view('orders.print-formats.manifest', compact('items', 'order_number'));
    }

    public function printSalesOrder($id){
        $sales_order = $this->erpOperation('get', 'Sales Order', [], $id);
        $sales_order = isset($sales_order['data']) ? $sales_order['data'] : [];

        $user = null;
        if(Session::has('logged_user')){
            $user_data = Session::get("logged_user");
            $user = str_replace('@fumaco.local', null, $user_data['username']);
            $user = str_replace('.', ' ', $user);
        }

        return view('orders.print-formats.sales_order', compact('sales_order', 'user'));
    }

    public function getLazadaOrders(Request $request){
        try {
            $page = $request->page ? $request->page : 1;
            $status = $request->status ? $request->status : null;
            $sort_dir = $request->sort_dir ? $request->sort_dir : 'DESC';
            $order_id = $request->order_number ? $request->order_number : null;
            $pageSize = 20;

            $parameters = [
                'sort_by' => 'created_at',
                'sort_direction' => $sort_dir,
                'offset' => ($page - 1) * $pageSize,
                'limit' => $pageSize
            ];

            if($status){
                $parameters['status'] = $status;
            }

            $orders = $orderList = $order_paginate = [];
            $total = 0;
            if($order_id){
                $order_data = $this->lazGetOrder($order_id);
                $data = isset($order_data->data) ? $order_data->data : [];
                $order_data = collect($order_data)->put('countTotal', $data ? 1 : 0);

                if(isset($order_data['data'])){
                    $orders = collect($orders)->push($order_data['data']);
                }
                $total = $order_data['countTotal'];

                $code = $order_data['code'];
            }else{
                $order_data = $this->lazGetOrders($parameters);
                if (isset($order_data->data)) {
                    $orders = $order_data->data->orders;
                    $total = $order_data->data->countTotal;
                }

                $code = $order_data->code;
            }

            if ($code == 0) {
                $orderIds = collect($orders)->pluck('order_id')->toArray();
                $ordersItems = $this->lazGetMultipleOrderItems($orderIds);
                $orderItems = isset($ordersItems->data) ? $ordersItems->data : [];

                if($orders){
                    $orders = collect($orders)->map(function ($order) {
                        $order->total_amount = ($order->price - $order->voucher) + $order->shipping_fee;
                        $max_status = count($order->statuses) > 0 ? count($order->statuses) - 1 : 0;
                        $order->status = Str::replace('_', ' ', $order->statuses[$max_status]);
                        return $order;
                    });
                }

                $order_paginate = collect($order_data)
                    ->put('current_page', $page)
                    ->put('last_page', ceil($total / $pageSize) > 0 ? ceil($total / $pageSize) : 1)
                    ->forget('orders')->all();

                $orderItems = collect($orderItems)->groupBy('order_id');

                $itemsPerOrder = [];
                foreach ($orderItems as $order_id => $items) {
                    $tempItems = [];
                    foreach ($items[0]->order_items as $item) {
                        $sku = $item->sku;
                        $tracking_code = $item->tracking_code ? $item->tracking_code : 'not_set';

                        $sla_timestamp = Carbon::parse($item->sla_time_stamp);
                        $sla_diff = 0;
                        if($sla_timestamp > Carbon::now()){
                            $sla_diff = $sla_timestamp->diffInHours(Carbon::now());
                        }
                    
                        if (isset($tempItems[$tracking_code][$sku])) {
                            $tempItems[$tracking_code][$sku]['qty']++;
                            $tempItems[$tracking_code][$sku]['amount'] += $item->item_price;
                        } else {
                            $tempItems[$tracking_code][$sku] = [
                                'qty' => 1,
                                'sla_time_stamp' => $sla_timestamp->format('M. d, Y - h:i A'),
                                'sla_diff' => $sla_diff,
                                'sku' => $sku,
                                'name' => $item->name,
                                'status' => $item->status,
                                'image' => $item->product_main_image,
                                'item_price' => $item->item_price,
                                'product_detail_url' => $item->product_detail_url,
                                'variation' => $item->variation,
                                'fulfillment_sla' => $item->fulfillment_sla,
                                'warehouse_code' => $item->warehouse_code,
                                'shipment_provider' => $item->shipment_provider,
                                'tracking_code' => $item->tracking_code,
                                'shipping_provider_type' => $item->shipping_provider_type,
                                'amount' => $item->item_price,
                            ];
                        }
                    }

                    $itemsPerOrder[$order_id] = $tempItems;
                }

                foreach ($orders as $order) {
                    $max_status = count($order->statuses) > 0 ? count($order->statuses) - 1 : 0;
                    $order_status = $order->statuses[$max_status];
                    $order_status = str_replace('_', ' ', $order_status);

                    if($status == 'delivered'){
                        $parameters = [
                            ['po_no', '=', $order->order_id]
                        ];

                        $parameters = json_encode($parameters);
                        $sales_invoice_data = $this->erpOperation('get', 'Sales Invoice', [], "?filters={$parameters}");
                        $order_status = isset($sales_invoice_data['data'][0]['name']) ? 'Completed' : $order_status;
                    }

                    $order_items = array_key_exists($order->order_id, $itemsPerOrder) ? $itemsPerOrder[$order->order_id] : [];
                    $orderList[] = [
                        'order_id' => $order->order_id,
                        'order_items' => collect($order_items),
                        'customer_name' => $order->customer_first_name . ' ' . $order->customer_last_name,
                        'items_count' => $order->items_count,
                        'order_status' => $order_status,
                        'created_at' => Carbon::parse($order->created_at)->format('M. d, Y - h:i A')
                    ];
                }
            }

            $errorMessage = null;
            if ($code) {
                $errorMessage = $code == 'IllegalAccessToken' ? 'The Lazada access token is invalid or expired. Please contact your System Administrator.' : 'An error occured. Please contact your system administrator.';
            } 

            return view('orders/list', compact('order_paginate', 'orderList', 'errorMessage'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getLazadaOrder($order_id, Request $request){
        try {
            $data = $this->lazGetOrder($order_id);
            $data = $data->data ? $data->data : [];

            $sales_order = $delivery_note = $sales_invoice = [];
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
                    ['sales_order', '=', $sales_order_number]
                ];
                
                $dr_filters_json = json_encode($dr_filters);
                $dr_parameter = "?fields=[\"name\", \"creation\", \"owner\", \"status\"]&filters={$dr_filters_json}";

                $delivery_note_data = $this->erpOperation('get', 'Delivery Note', [], $dr_parameter);
                $delivery_note = isset($delivery_note_data['data'][0]) ? $delivery_note_data['data'][0] : [];

                $ps_parameter = "?fields=[\"name\", \"creation\", \"owner\"]&filters={$dr_filters_json}";

                $packing_slip_data = $this->erpOperation('get', 'Packing Slip', [], $ps_parameter);
                $packing_slip_number = isset($packing_slip_data['data']) && count($packing_slip_data['data']) > 0 ? $packing_slip_data['data'][0]['name'] : null;

                $si_filters = [
                    ['po_no', '=', $order_id]
                ];
                
                $si_filters_json = json_encode($si_filters);
                $si_parameter = "?fields=[\"name\", \"creation\", \"owner\", \"status\"]&filters={$si_filters_json}";

                $sales_invoice_data = $this->erpOperation('get', 'Sales Invoice', [], $si_parameter);
                $sales_invoice = isset($sales_invoice_data['data'][0]) ? $sales_invoice_data['data'][0] : [];
            }

            $item_data = $this->lazGetOrderItems($order_id);
            $item_data = $item_data ? $item_data->data : [];

            $isPickingSlipSubmitted = false;
            $packing_slip_items = [];
            if($packing_slip_number){
                $packing_slip = $this->erpOperation('get', 'Packing Slip', [], $packing_slip_number);
                $packing_slip = isset($packing_slip['data']) ? $packing_slip['data'] : [];
                $packing_slip_items = $packing_slip ? collect($packing_slip['items'])->groupBy('item_code') : [];
                $isPickingSlipSubmitted = $packing_slip['docstatus'] == 1 ? true : false;
            }
            
            $tempItems = $exists_in_erp = [];
            foreach ($item_data as $item) {
                $sku = $item->sku;
                $item_code = $this->getItemCode($sku);
                $exists_in_erp[$sku] = $item_code ? 1 : 0;
            
                if (!array_key_exists($sku, $tempItems)) {
                    $tempItems[$sku] = [
                        'name' => $item->name,
                        'status' => $item->status,
                        'image' => $item->product_main_image,
                        'item_code' => $item_code,
                        'variation' => $item->variation
                    ];
                }
            }

            $items = [];
            foreach ($item_data as $item) {
                $sku = $item->sku;

                $item_code = $tempItems[$sku]['item_code'];

                $tracking_code = $item->tracking_code ? $item->tracking_code : 'not_set';

                $sla_timestamp = Carbon::parse($item->sla_time_stamp);
                $sla_diff = $sla_timestamp->diffInHours(Carbon::now());
            
                if (isset($items[$tracking_code][$sku])) {
                    $items[$tracking_code][$sku]['qty']++;
                    $items[$tracking_code][$sku]['amount'] += $item->item_price;
                } else {
                    $items[$tracking_code][$sku] = [
                        'qty' => 1,
                        'sla_time_stamp' => Carbon::parse($item->sla_time_stamp)->format('M. d, Y - h:i A'),
                        'sla_diff' => $sla_diff,
                        'sku' => $sku,
                        'name' => $item->name,
                        'status' => $item->status,
                        'image' => $item->product_main_image,
                        'item_price' => $item->item_price,
                        'product_detail_url' => $item->product_detail_url,
                        'variation' => $item->variation,
                        'fulfillment_sla' => $item->fulfillment_sla,
                        'warehouse_code' => $item->warehouse_code,
                        'shipment_provider' => $item->shipment_provider,
                        'tracking_code' => $item->tracking_code,
                        'shipping_provider_type' => $item->shipping_provider_type,
                        'amount' => $item->item_price,
                        'erp_status' => isset($packing_slip_items[$item_code]) ? $packing_slip_items[$item_code][0]['status'] : '-',
                    ];
                }
            }

            return view('orders/details', compact('data', 'sales_order', 'sales_invoice', 'delivery_note', 'items', 'tempItems', 'exists_in_erp', 'isPickingSlipSubmitted'));
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'An error occured. Please try again');
        }
    }

    public function trackOrder($order_id){
        $logistics_logs = $this->lazGetOrderTrace($order_id);

        return view('orders/laz_tracker', compact('logistics_logs'));
    }

    public function countOrders($status = null) {
        try {
            $parameters = [
                'sort_by' => 'created_at',
                'sort_direction' => 'DESC',
                'offset' => 1,
                'limit' => 20,
            ];
    
            if($status){
                $parameters['status'] = $status;
            }
             
            $order_data = $this->lazGetOrders($parameters);

            return isset($order_data->data) ? number_format($order_data->data->countTotal) : 0;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function setOrderAsCompleted(Request $request) {
        try {
            $salesOrderId = $request->salesOrderId;

            $this->erpCreateSalesInvoice($salesOrderId);

            return redirect()->back()->with(['success' => 'Order Completed']);
        } catch (\Throwable $th) {
            // throw $th;
            return redirect()->back()->with(['error' => 'An error occured while updating order.']);
        }
    }
}
