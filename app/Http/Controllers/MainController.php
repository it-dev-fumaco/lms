<?php

namespace App\Http\Controllers;

use App\Traits\LazadaTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Session;
use Carbon\Carbon;

class MainController extends Controller
{
    use LazadaTrait;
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
            $data = json_decode($data, true)['data'];

            // return $data;
            return view('orders/details', compact('data'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getLazadaOrderItems($order_id){
        try {
            $data = $this->lazGetOrderItems($order_id);
            $data = json_decode($data, true)['data'];

            $tempItems = [];
            foreach ($data as $item) {
                $sku = explode('-', $item['sku'])[0];
            
                if (array_key_exists($sku, $tempItems)) {
                    $tempItems[$sku]['qty']++;
                } else {
                    $tempItems[$sku] = [
                        'qty' => 1,
                        'rate' => $item['item_price'],
                        'sla_time_stamp' => $item['sla_time_stamp'],
                        'sku' => $sku,
                        'name' => $item['name'],
                        'status' => $item['status'],
                        'image' => $item['product_main_image'],
                        'item_price' => $item['item_price'],
                        'product_detail_url' => $item['product_detail_url'],
                        'variation' => $item['variation'],
                        'fulfillment_sla' => $item['fulfillment_sla'],
                        'paid_price' => $item['paid_price'],
                        'warehouse_code' => $item['warehouse_code'],
                    ];
                }
            }
            
            $items = array_map(function ($sku, $values) {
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
                    'erp_status' => ''
                ];
            }, array_keys($tempItems), $tempItems);

            return response()->json($items);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function envCrud($key, $value){
        $envFile = base_path('.env');

        $currentContent = file_get_contents($envFile);

        $value = str_replace(' ', null, $value);
        $key = str_replace(' ', null, $key);

        $keyPattern = "/^{$key}=.*/m";
        if (preg_match($keyPattern, $currentContent)) {
            $currentContent = preg_replace($keyPattern, "{$key}={$value}", $currentContent);
        } else {
            $currentContent .= "\n{$key}={$value}";
        }

        file_put_contents($envFile, $currentContent);
    }
}
