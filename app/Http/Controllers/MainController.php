<?php

namespace App\Http\Controllers;

use App\Traits\ERPTrait;
use Illuminate\Http\Request;
use Session;

class MainController extends Controller
{
    use ERPTrait;

    public function index(){
        $user = $group = null;
        $ldap_groups = env('LDAP_GROUPS', '');
        $allowed_groups = $ldap_groups ? explode(',', $ldap_groups) : [];
        if(Session::has('logged_user')){
            $user_data = Session::get("logged_user");
            $username = isset($user_data['username']) ? ucwords(str_replace('.', ' ', $user_data['username'])) : null;
            $user = isset($user_data['name']) ? $user_data['name'] : $username;
            $group = $user_data['user_group'];
        }

        return view('dashboard/dashboard', compact('user', 'group', 'allowed_groups', 'username'));
    }

    public function getItems(Request $request){
        $search_string = $request->q;
        $parameters = [
            ['disabled', '=', 0],
            ['has_variants', '=', 0],
            ['is_stock_item', '=', 1]
        ];

        if($search_string){
            $parameters = collect($parameters)->push(['item_code', 'like', "%${search_string}%"]);
        }

        $parameters = json_encode($parameters);

        $response = $this->erpOperation('get', 'Item', [], '?fields=["name", "item_code", "item_name", "description", "item_image_path", "item_classification"]&filters='.$parameters);
        $items = [];

        if(isset($response['data'])){
            $items = collect($response['data'])->map(function ($item){
                $item['id'] = $item['item_code'];
                $item['text'] = $item['item_code'].' - '.strip_tags($item['description']);
                return $item;
            });
        }
        
        return response()->json(compact('items'));
    }

    public function saveBarcodes(Request $request){
        try {
            $barcodes = $request->barcodes;
            $item = $request->item;

            foreach($barcodes as $key => $barcode){
                if(isset($item[$key])){
                    $item_code = $item[$key];

                    $item_data = $this->erpOperation('get', 'Item', [], $item_code);
                    $item_data = isset($item_data['data']) ? $item_data['data'] : [];

                    $item_data['barcodes'] = collect($item_data['barcodes'])->push([
                        'barcode' => $barcode,
                        'customer' => 'LAZADA E-SERVICES PHILIPPINES, INC.'
                    ]);

                    $response = $this->erpOperation('put', 'Item', $item_data, $item_code);

                    if (!isset($response['data'])) {
                        $error = 'An error occurred. Please try again';
                        $serverMessages = json_decode($response['_server_messages'], true);
                    
                        if (!empty($serverMessages) && isset($serverMessages[0]['message'])) {
                            $error = $serverMessages[0]['message'];
                        }
                    
                        throw new \ErrorException($error);
                    }
                }
            }

            return redirect()->back()->with('success', 'Barcodes Updated!');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', $th->getMessage());
        }
    }

    public function createSalesOrder(Request $request){
        try {
            $platform = $request->platform;
            $orderId = $request->order_number;
            $response = $this->erpCreateSalesOrder($request->platform, $orderId);

            if (!isset($response['data']) || !$response['data']) {
                throw new \ErrorException('An error occured. Please try again.');
            }

            $ordered_items = [];
            switch ($platform) {
                case 'tiktok':
                    $order_details = $this->tiktokGetOrderDetails([$orderId]);
                    $tracking_code = isset($order_details[0]['tracking_number']) ? $order_details[0]['tracking_number'] : 'not_set';

                    if(isset($order_details[0]['item_list'])){
                        $ordered_items = collect($order_details[0]['item_list'])->map(function ($item) use ($tracking_code){
                            $item = (object) $item;
                            $item->sku = $item->seller_sku;
                            $item->description = $item->product_name;
                            $item->uom = null;
                            $item->qty = $item->quantity;
                            $item->tracking_code = $tracking_code;
    
                            return $item;
                        });
                    }

                    break;
                default:
                    $ordered_items = $this->lazGetOrderItems($orderId);
                    $ordered_items = $ordered_items->data;

                    break;
            }

            $sales_order_data = $response['data'];
            $salesOrderNo = $sales_order_data['name'];

            $this->custom_format_so_per_tracking_code($sales_order_data, $ordered_items);

            $this->erpCreateDeliveryNote($salesOrderNo);

            return redirect()->back()->with('success', 'Sales Order Created!');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', $th->getMessage());
        }
    }
}
