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
            
            $lazResponse = $this->lazPack($orderId);
            if ($lazResponse->code == 0) {
                if ($lazResponse->result->success == false) {
                    throw new \Exception($lazResponse->result->error_msg);
                }
                
                info('erpCreateSalesOrder ' . $orderId);
                $erpResponse = $this->erpCreateSalesOrder(747015264087376);

                $sales_order_data = $erpResponse['data'];
                $salesOrderNo = $sales_order_data['name'];

                $items_arr = collect($erpResponse['data']['items'])->groupBy('item_note');

                $custom_remarks = null;
                foreach($items_arr as $tracking_number => $items){
                    $no = 0;
                    $delivery_date = $sales_order_data['reschedule_delivery'] ? $sales_order_data['rescheduled_delivery_date'] : $sales_order_data['delivery_date'];
                    $customer = $sales_order_data['customer'];
                    $now = Carbon::now()->format('d-F-Y');
        
                    $custom_remarks .= "<hr style='border-top: 1px solid #000; width: 100%;'>
                    <table style='width:100%;' class='tbl2'>
                        <tr>
                            <td style='width:25%;'>Sales Order No.:</td>
                            <td style='width:40%;'><b>$salesOrderNo</b></td>
                            <td style='width:15%;'>Date:</td>
                            <td style='width:20%;'>$now</td>
                        </tr>
                        <tr>
                            <td>Customer:</td>
                            <td><b>$customer</b></td>
                            <td>Delivery Date:</td>
                            <td>$now</td>
                        </tr>
                        <tr>
                            <td>Tracking Number:</td>
                            <td><b>$tracking_number</b></td>
                        </tr>
                    </table>
                    <table class='table table-bordered w-100'>
                        <thead class='text-dark text-uppercase text-dark'>
                            <tr>
                                <th style='text-align: center'>No</th>
                                <th style='text-align: center'>Product Description</th>
                                <th style='text-align: center'>Qty</th>
                                <th style='text-align: center'>Unit</th>
                                <th style='text-align: center'>Delivery Date</th>
                            </tr>
                        </thead>
                        <tbody class='text-dark text-uppercase text-dark'>";
                        foreach ($items as $item) {
                            $no++;
                            $item_code = strip_tags($item['item_code']);
                            $description = strip_tags($item['description']);
                            $qty = $item['qty'];
                            $uom = $item['uom'];
                            $custom_remarks .= "<tr>
                                <td style='text-align: center'>$no</td>
                                <td style='text-align: justify'><b>$item_code</b> - $description</td>
                                <td style='text-align: center'>$qty</td>
                                <td style='text-align: center'>$uom</td>
                                <td style='text-align: center'>$delivery_date</td>
                            </tr>";
                        }
                    $custom_remarks .= '</tbody></table>';
                }

                $this->erpOperation('put', 'Sales Order', compact('custom_remarks'), $salesOrderNo);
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
            throw $th;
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
                        $sla_diff = $sla_timestamp->diffInHours(Carbon::now());
                    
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
            if ($code == 'IllegalAccessToken') {
                $errorMessage = 'The Lazada access token is invalid or expired. Please contact your System Administrator.';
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
                    ['sales_order', '=', $sales_order_number],
                ];
                
                $dr_filters_json = json_encode($dr_filters);
                $dr_parameter = "?fields=[\"name\", \"creation\", \"owner\", \"status\"]&filters={$dr_filters_json}";

                $delivery_note_data = $this->erpOperation('get', 'Delivery Note', [], $dr_parameter);
                $delivery_note = isset($delivery_note_data['data'][0]) ? $delivery_note_data['data'][0] : [];

                $ps_parameter = "?fields=[\"name\", \"creation\", \"owner\"]&filters={$dr_filters_json}";

                $packing_slip_data = $this->erpOperation('get', 'Packing Slip', [], $ps_parameter);
                $packing_slip_number = isset($packing_slip_data['data']) && count($packing_slip_data['data']) > 0 ? $packing_slip_data['data'][0]['name'] : null;

                $si_filters = [
                    ['sales_invoice_reference_no', '=', $sales_order_number],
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
                        'item_code' => $item_code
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
