<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Session;

use App\Traits\LazadaTrait;
use App\Traits\TikTokTrait;
trait ERPTrait
{
    use LazadaTrait;
    use TikTokTrait;

    // protected $lazCustomer = "LAZADA E-SERVICES PHILIPPINES, INC.";
    protected $ecom_customers = [
        'lazada' => "LAZADA E-SERVICES PHILIPPINES, INC.",
        'tiktok' => "TIKTOK SHOP PHILIPPINES"
    ];
    protected $branch =  "Plant 2";
    protected $lazTinName = "LAZADA ONLINE STORE-Main";
    protected $lazTinNo = "008-220-457-000";
    public function erpOperation($method, $doctype, $body = [], $params = null)
    {
        if (!env('ERP_API_URL')) {
            throw new \Exception('ERP API not configured.');
        }

        $headers = [
            'Authorization' => 'token ' . env('ERP_API_KEY') . ':' . env('ERP_API_SECRET'),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Accept-Language' => 'en',
        ];
        
        $url = env('ERP_API_URL') . "/api/resource/$doctype/$params";
        $url = rtrim($url, "/");
      
        if (isset($body) && $body) {
            $response = Http::withHeaders($headers)->$method($url, $body);
        } else {
            $response = Http::withHeaders($headers)->$method($url);
        }

        if ($response->successful()) {
            return $response->json();
        }else if($response->status() === 404){
            return [];
        } else {
            return $response;
            throw new \Exception($response->getMessage(), 500);
        }
    }

    public function getItemCode($sku){
        $checker = $this->erpOperation('get', 'Item', [], $sku);
        $exists_in_erp = isset($checker['data']) ? 1 : 0;

        if($exists_in_erp){
            return $sku;
        }

        $parameters = [
            // ['customer', '=', 'LAZADA E-SERVICES PHILIPPINES, INC.'],
            ['barcode', '=', $sku]
        ];

        $parameters = json_encode($parameters);
        $check_sku = $this->erpOperation('get', 'Item Barcode', [], '?parent=Item&fields=["parent", "customer"]&filters='.$parameters);

        $item_code = null;
        if(isset($check_sku['data'][0])){
            $item_code = $check_sku['data'][0]['parent'];
        }

        return $item_code;
    }

    public function getItemData($item_code, $warehouse = null){
        try {
            $item_data = $this->erpOperation('get', 'Item', [], $item_code);
            $item_data = isset($item_data['data']) ? $item_data['data'] : [];

            $website_warehouse = isset($item_data['website_warehouse']) ? $item_data['website_warehouse'] : null;
            $warehouse = $warehouse ?? $website_warehouse;

            $bin_warehouse = null;
            $bin_actual_qty = $bin_reserved_qty = $bin_consigned_qty = $bin_consignment_price = 0;
            if($warehouse){
                $filters = [
                    ['item_code', '=', $item_code],
                    ['warehouse', '=', $warehouse]
                ];
        
                $filters_json = json_encode($filters);
    
                $bin_data = $this->erpOperation('get', 'Bin', [], "?filters={$filters_json}&fields=[\"name\", \"item_code\", \"warehouse\", \"reserved_qty\", \"actual_qty\", \"consigned_qty\", \"consignment_price\"]");

                if(isset($bin_data['data'][0])){
                    $bin_data = $bin_data['data'][0];
    
                    $bin_warehouse = $bin_data['warehouse'];
                    $bin_actual_qty = $bin_data['actual_qty'];
                    $bin_reserved_qty = $bin_data['reserved_qty'];
                    $bin_consigned_qty = $bin_data['consigned_qty'];
                    $bin_consignment_price = $bin_data['consignment_price'];
                }
            }
            $item_data['warehouse'] = $bin_warehouse;
            $item_data['actual_qty'] = $bin_actual_qty;
            $item_data['reserved_qty'] = $bin_reserved_qty;
            $item_data['consigned_qty'] = $bin_consigned_qty;
            $item_data['consignment_price'] = $bin_consignment_price;

            return $item_data;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getItemCodes($sku_array){
        try {
            $parameters = [
                ['barcode', 'in', $sku_array]
            ];
    
            $parameters = json_encode($parameters);
            $item_codes = $this->erpOperation('get', 'Item Barcode', [], '?parent=Item&fields=["parent", "customer", "barcode"]&filters='.$parameters);
            $item_codes = collect($item_codes['data'])->groupBy('barcode');
    
            return $item_codes;
        } catch (\Throwable $th) {
            //throw $th;
        }
    }

    public function getBinData($item_codes){
        try {
            $filters = [
                ['item_code', 'in', $item_codes]
            ];
    
            $filters_json = json_encode($filters);

            $item_data = $this->erpOperation('get', 'Item', [], "?filters={$filters_json}&fields=[\"name\", \"item_code\", \"website_warehouse\", \"item_name\", \"description\", \"item_image_path\", \"stock_uom\"]");
            $item_data = isset($item_data['data']) ? $item_data['data'] : [];

            $warehouses = collect($item_data)->pluck('website_warehouse');

            $filters = [
                ['item_code', 'in', $item_codes],
                ['warehouse', 'in', $warehouses]
            ];
    
            $filters_json = json_encode($filters);

            $bin_data = $this->erpOperation('get', 'Bin', [], "?filters={$filters_json}&fields=[\"name\", \"item_code\", \"warehouse\", \"reserved_qty\", \"actual_qty\", \"consigned_qty\", \"consignment_price\"]");

            $bin = [];
            if(isset($bin_data['data'][0])){
                $bin_data = $bin_data['data'][0];

                $bin = [
                    'warehouse' => $bin_data['warehouse'],
                    'actual_qty' => $bin_data['actual_qty'],
                    'reserved_qty' => $bin_data['reserved_qty'],
                    'consigned_qty' => $bin_data['consigned_qty'],
                    'consignment_price' => $bin_data['consignment_price']
                ];
            }

            $item_data = collect($item_data)->map(function ($item) use ($bin) {
                $item['actual_qty'] = isset($bin['actual_qty']) ? $bin['actual_qty'] : 0;
                $item['warehouse'] = isset($bin['warehouse']) ? $bin['warehouse'] : null;
                $item['item_image_path'] = $item['item_image_path'] ?? '/icon/no_img.png';
                return $item;
            });

            return $item_data;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function erpCreateSalesOrder($platform, $orderId) {
        $currentDate = Carbon::now();
        try {
            $current_user = Session::get('logged_user')['username'];

            $parameters = [
                ['po_no', '=', $orderId],
                ['docstatus', '=', 1]
            ];
    
            $parameters = json_encode($parameters);
            $checker = $this->erpOperation('get', 'Sales Order', [], '?filters='.$parameters);
    
            if(isset($checker['data']) && count($checker['data']) > 0){
                $existing_so = $checker['data'][0]['name'];
                $url = config('erp.base_url')."/app/sales-order/$existing_so";
                throw new \Exception("Sales Order for Order Number $orderId already exists. <br/> See <a href='$url' target='_blank'>$existing_so</a> for your reference.");
            }

            switch ($platform) {
                case 'tiktok':
                    $order_fn = 'tiktokGetOrderDetails';

                    $id = [(string) $orderId];
                    break;
                default:
                    $order_fn = 'lazGetOrder';

                    $id = $orderId;
                    break;
            }

            $orderDetails = $this->$order_fn($id);
            
            if (!$orderDetails || isset($orderDetails->code) && $orderDetails->code) {
                return response()->json([ 'message' => 'Order ID not found.'], 400);
            }

            switch ($platform) {
                case 'tiktok':
                    $order_data = isset($orderDetails[0]) ? (object) $orderDetails[0] : [];
                    $order_number = $order_data->order_id;

                    $address_details = (object) $order_data->recipient_address;
                    $customer_information = [
                        'full_name' => ucwords($address_details->name),
                        'shipping_information' => $address_details,
                        'billing_information' => $address_details
                    ];

                    $orderItems = $order_data->item_list;
                    break;
                default:
                    $order_data = $orderDetails->data ?? [];

                    $order_number = $order_data->order_number;

                    $customer_information = [
                        'first_name' => $order_data->customer_first_name,
                        'last_name' => $order_data->customer_last_name,
                        'shipping_information' => $order_data->address_shipping,
                        'billing_information' => $order_data->address_billing
                    ];

                    $orderItems = $this->lazGetOrderItems($orderId);
                    $orderItems = $orderItems->data;
                    break;
            }

            $customer_information = json_encode($customer_information);

            $items = [];
            foreach ($orderItems as $item) {
                switch ($platform) {
                    case 'tiktok':
                        $sku = $item['sku_id'];
                        $item_code = $item['seller_sku'];
                        $rate = $item['sku_original_price'];
                        break;
                    default:
                        $sku = $item->sku;
                        $item_code = $this->getItemCode($sku);
                        $rate = $item->item_price;
                        break;
                }
                
                if(!$item_code){
                    throw new \ErrorException("Item SKU $sku is not to any Item in ERP");
                }

                if (array_key_exists($sku, $items)) {
                    $items[$sku]['qty']++;
                } else {
                    $items[$sku] = [
                        'qty' => 1,
                        'rate' => $rate,
                        'item_code' => $item_code,
                        'delivery_date' => $currentDate->format('Y-m-d'),
                        'owner' => $current_user,
                    ];
                }
            }

            $customers = $this->ecom_customers;
            if(!isset($customers[$platform])){
                throw new \ErrorException("Customer not found!");
            }
            $customer = $customers[$platform];

            $body = [
                'docstatus' => 1,
                'owner' => $current_user,
                'customer' => $customer,
                'order_type' => "Shopping Cart",
                'sales_type' => "Sales DR",
                'sales_person' => $this->branch,
                'company' => "FUMACO Inc.",
                'status' => "To Deliver and Bill",
                'transaction_date' => $currentDate->format('Y-m-d'),
                'delivery_date' => $currentDate->format('Y-m-d'),
                'po_no' => $order_number,
                'order_type_1' => "DR Only",
                'po_date' => Carbon::parse($order_data->created_at)->format('Y-m-d'),
                'tc_name' => "Cash",
                'items' => array_values($items),
                'additional_notes' => $customer_information
            ];

            return $this->erpOperation('POST', 'Sales Order', $body);
        } catch (\Throwable $th) {
            throw $th;
            throw new \Exception($th->getMessage(), 500);
        }
    }

    public function custom_format_so_per_tracking_code($sales_order_data, $ordered_items){
        try {
            $salesOrderNo = $sales_order_data['name'];

            $item_details = collect($sales_order_data['items'])->groupBy('item_code');

            $grouped_by_tn = collect($ordered_items)->groupBy('tracking_code');

            $grouped_by_tn = $grouped_by_tn->map(function ($group) {
                return $group->groupBy('sku')->map(function ($skuGroup) {
                    $firstItem = (object) $skuGroup->first();
            
                    return [
                        'sku' => $firstItem->sku,
                        'qty' => $skuGroup->count(),
                    ];
                });
            });

            $custom_remarks = null;
            foreach($grouped_by_tn as $tracking_number => $items){
                $no = 0;
                $order_no = $sales_order_data['po_no'];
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
                        <td>Order Number:</td>
                        <td><b>$order_no</b></td>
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
                        </tr>
                    </thead>
                    <tbody class='text-dark text-dark'>";
                    foreach ($items as $item) {
                        $no++;
                        $item_code = $this->getItemCode($item['sku']);
                        $description = $uom = null;
                        if(isset($item_details[$item_code])){
                            $description = $item_details[$item_code][0]['description'];
                            $description = strip_tags($description);

                            $uom = $item_details[$item_code][0]['uom'];
                        }
                        $qty = $item['qty'];
                        $custom_remarks .= "<tr>
                            <td style='text-align: center'>$no</td>
                            <td style='text-align: justify'><b>$item_code</b> - $description</td>
                            <td style='text-align: center'>$qty</td>
                            <td style='text-align: center'>$uom</td>
                        </tr>";
                    }
                $custom_remarks .= '</tbody></table>';
            }

            return $this->erpOperation('put', 'Sales Order', compact('custom_remarks'), $salesOrderNo);

            return 1;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function erpCreateDeliveryNote($salesOrderId) {
        try {
            $current_user = Session::get('logged_user')['username'];

            $soData = $this->erpOperation('GET', 'Sales Order', [], $salesOrderId);

            $drItems = [];
            foreach ($soData['data']['items'] as $soItem) {
                $drItems[] = [
                    'item_code' => $soItem['item_code'],
                    'qty' => $soItem['qty'],
                    'rate' => $soItem['rate'],
                    'against_sales_order' => $soItem['parent'],
                    'so_detail' => $soItem['name'],
                    'warehouse' => 'R Warehouse P2 - FI'
                ];
            }

            $drBody = [
                'naming_series' => "DRO-",
                'customer' => $soData['data']['customer'],
                'sales_order' => $soData['data']['name'],
                'sales_type' => $soData['data']['sales_type'],
                'sales_person' => $soData['data']['sales_person'],
                'company' => $soData['data']['company'],
                'po_no' => $soData['data']['po_no'],
                'po_date' => $soData['data']['po_date'],
                'items' => $drItems,
                'docstatus' => 0,
                'owner' => $current_user,
            ];

            $drData = $this->erpOperation('POST', 'Delivery Note', $drBody);

            $psItems = [];
            foreach ($drData['data']['items'] as $psItem) {
                $psItems[] = [
                    'item_code' => $psItem['item_code'],
                    'qty' => $psItem['qty']
                ];
            }

            $psBody = [
                'delivery_note' => $drData['data']['name'],
                'sales_order' => $drData['data']['sales_order'],
                'from_case_no' => 1,
                'to_case_no' => 1,
                'items' => $psItems,
                'docstatus' => 0,
                'owner' => $current_user,
            ];

            return $this->erpOperation('POST', 'Packing Slip', $psBody);
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while creating Delivery Receipt. Please contact your system administrator.', 500);
        }
    }

    public function erpSubmitDeliveryNote($drNoteId) {
        try {
            $current_user = Session::get('logged_user')['username'];

            $drBody = [
                'docstatus' => 1,
                'modified_by' => $current_user,
            ];

            return $this->erpOperation('PUT', 'Delivery Note', $drBody, $drNoteId);
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while submitting Delivery Receipt. Please contact your system administrator.', 500);
        }
    }

    public function erpGetTotalSales($customer, $params = []){
        try {
            $filters = [
                ['customer', '=', $customer],
            ];

            if($params){
                $filters = collect($filters)->merge($params);
            }

            $filters_json = json_encode($filters);
    
            $data = $this->erpOperation('get', 'Sales Order', [], "?filters={$filters_json}&fields=[\"sum(base_grand_total) as total_sales\"]");
            $total_sales = isset($data['data'][0]['total_sales']) ? $data['data'][0]['total_sales'] : 0;

            return $total_sales;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function erpGetTrendingItems($params = []){
        try {
            $customers = collect($this->ecom_customers)->values()->all();
            $filters = [
                ['customer', 'in', $customers],
            ];
            if($params){
                $filters = collect($filters)->merge($params);
            }
            $filters_json = json_encode($filters);
    
            $sales_order_data = $this->erpOperation('get', 'Sales Order', [], "?fields=[\"name\", \"customer\"]&filters={$filters_json}&limit_page_length=500");

            $sales_order_ids = $items = [];
            if(isset($sales_order_data['data'])){
                $sales_order_ids = collect($sales_order_data['data'])->pluck('name');
    
                $filters = [
                    ['parent', 'in', $sales_order_ids]
                ];
                $filters_json = json_encode($filters);
                $sales_order_items = $this->erpOperation('get', 'Sales Order Item', [], "?parent=Sales%20Order&filters={$filters_json}&fields=[\"item_code\", \"description\", \"stock_uom\", \"parent\", \"qty\"]&order_by=qty%20desc&limit_page_length=500");
                $sales_order_items = $sales_order_items['data'];
    
                foreach($sales_order_items as $item){
                    $item_code = $item['item_code'];
    
                    if(isset($items[$item_code])){
                        $items[$item_code]['qty'] += $item['qty'];
                    }else{
                        $items[$item_code] = [
                            'item_code' => $item_code,
                            'qty' => $item['qty'],
                            'uom' => $item['stock_uom'],
                            'description' => $item['description'],
                        ];
                    }
                }
            }
            
            return collect($items)->sortByDesc('qty')->take(5)->values()->all();
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function erpCreateSalesInvoice($salesOrderId) {
        try {
            $current_user = Session::get('logged_user')['username'];

            $soData = $this->erpOperation('GET', 'Sales Order', [], $salesOrderId);

            $items = [];
            foreach ($soData['data']['items'] as $soItem) {
                $items[] = [
                    'item_code' => $soItem['item_code'],
                    'qty' => $soItem['qty'],
                    'rate' => $soItem['rate'],
                    'sales_order' => $soItem['parent'],
                    'so_detail' => $soItem['name'],
                ];
            }

            $body = [
                'customer' => $soData['data']['customer'],
                'reference' => $soData['data']['name'],
                'sales_type' => $soData['data']['sales_type'],
                'order_type_1' => $soData['data']['order_type_1'],
                'sales_person' => $soData['data']['sales_person'],
                'company' => $soData['data']['company'],
                'po_no' => $soData['data']['po_no'],
                'po_date' => $soData['data']['po_date'],
                'items' => $items,
                'docstatus' => 1,
                'owner' => $current_user,
                'sales_invoice_reference_no' => $soData['data']['name'],
                'branch' => $this->branch,
                'customer_tin_no' => $this->lazTinName,
                'tin_no' => $this->lazTinNo,
            ];

            return $this->erpOperation('POST', 'Sales Invoice', $body);
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while creating Sales Invoice. Please contact your system administrator.', 500);
        }
    }
}