<?php

namespace App\Http\Controllers;

use Session;
use App\Traits\ERPTrait;
use Illuminate\Http\Request;

class MainController extends Controller
{
    use ERPTrait;

    public function index(){
        $user = Session::get("logged_user");
        $user = $user['username'];
        $user = str_replace('.', ' ', $user);

        return view('index', compact('user'));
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
            $response = $this->erpCreateSalesOrder($request->order_number);

            if (!isset($response['data']) || !$response['data']) {
                throw new \ErrorException('An error occured. Please try again.');
            }

            return redirect()->back()->with('success', 'Sales Order Created!');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', $th->getMessage());
        }
    }
}
