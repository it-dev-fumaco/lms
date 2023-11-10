<?php

namespace App\Http\Controllers;

use App\Traits\ERPTrait;
use App\Traits\LazadaTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Session;

class MainController extends Controller
{
    use ERPTrait;
    use LazadaTrait;
    use ERPTrait;

    public function test() {
        return $this->erpCreateSalesOrder('736499938609901');
        return $this->erpCreateDeliveryNote('SO-15887');
    }
    public function index(){
        $user = Session::get("logged_user");
        $user = $user['username'];

        return view('index', compact('user'));
    }

    public function getLazadaOrders(Request $request){
        try {
            $page = $request->page ? $request->page : 1;
            $status = $request->status ? $request->status : null;
            $pageSize = 10;
            $parameters = [
                'sort_by' => 'created_at',
                'sort_direction' => 'DESC',
                'offset' => ($page - 1) * $pageSize,
                'limit' => $pageSize
            ];

            if($status){
                $parameters['status'] = $status;
            }
    
            $order_data = $this->lazGetOrders($parameters);
            $order_data = json_decode($order_data, true)['data'];

            $orders = $order_data['orders'];

            unset($order_data['orders']);

            $orders = collect($orders)->map(function ($order) {
                $order['total_amount'] = ($order['price'] - $order['voucher']) + $order['shipping_fee'];
                $max_status = count($order['statuses']) > 0 ? count($order['statuses']) - 1 : 0;
                $order['status'] = Str::replace('_', ' ', $order['statuses'][$max_status]);
                return $order;
            });

            $order_data['current_page'] = $page;
            $order_data['last_page'] = ceil($order_data['countTotal'] / $pageSize);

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
            if($sales_order_data['data']){
                $sales_order_number = $sales_order_data['data'][0]['name'];

                $sales_order = $this->erpOperation('get', 'Sales Order', [], $sales_order_number);
                $sales_order = isset($sales_order['data']) ? $sales_order['data'] : [];

                $dr_filters = [
                    ['sales_order', '=', $sales_order_number],
                ];
                
                $dr_filters_json = json_encode($dr_filters);
                $dr_parameter = "?filters={$dr_filters_json}";

                $delivery_note_data = $this->erpOperation('get', 'Delivery Note', [], $dr_parameter);
                $delivery_note_number = isset($delivery_note_data['data']) ? $delivery_note_data['data'][0]['name'] : null;

                $delivery_note = $this->erpOperation('get', 'Delivery Note', [], $delivery_note_number);
                $delivery_note = isset($delivery_note['data']) ? $delivery_note['data'] : [];

                $packing_slip_data = $this->erpOperation('get', 'Packing Slip', [], $dr_parameter);
                $packing_slip_number = isset($packing_slip_data['data']) ? $packing_slip_data['data'][0]['name'] : null;
            }

            return view('orders/details', compact('data', 'sales_order', 'delivery_note', 'packing_slip_number'));
        } catch (\Throwable $th) {
            // throw $th;
            return redirect()->back()->with('error', 'An error occured. Please try again');
        }
    }

    public function getLazadaOrderItems($order_id, Request $request){
        try {
            $packing_slip_number = $request->packing_slip_number;
            $data = $this->lazGetOrderItems($order_id);
            $data = $data ? $data->data : [];

            $packing_slip_items = [];
            if($packing_slip_number){
                $packing_slip = $this->erpOperation('get', 'Packing Slip', [], $packing_slip_number);
                $packing_slip = isset($packing_slip['data']) ? $packing_slip['data'] : [];
                $packing_slip_items = $packing_slip ? collect($packing_slip['items'])->groupBy('item_code') : [];
            }
            
            $tempItems = [];
            foreach ($data as $item) {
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
                return [
                    'item_code' => $sku,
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
                    'erp_status' => isset($packing_slip_items[$sku]) ? $packing_slip_items[$sku][0]['status'] : '-'
                ];
            }, array_keys($tempItems), $tempItems);

            return response()->json($items);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function envCrud($key, $value){
}
