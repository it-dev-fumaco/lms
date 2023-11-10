<?php

namespace App\Http\Controllers;

use App\Traits\LazadaTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Session;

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
}
