<?php

namespace App\Traits;

use App\Models\DeliveryNote;
use App\Models\Item;
use App\Models\ItemBarcode;
use Carbon\Carbon;
use DB;
use Illuminate\Support\Facades\Http;
use Session;

use App\Traits\LazadaTrait;
use App\Traits\TKTrait;

use App\Models\SalesOrder;
trait ERPTrait
{
    use LazadaTrait, TKTrait;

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
            return json_decode($response, true);
            throw new \Exception($response->getMessage(), 500);
        }
    }

    public function getItemCode($sku, $platform = 'lazada'){
        $item_exists = Item::find($sku);

        if($item_exists){
            return $sku;
        }

        $customers = $this->ecom_customers;
        $customer = $customers[$platform];

        $item_code = ItemBarcode::where('barcode', $sku)->where('customer', $customer)->pluck('parent')->first();

        return $item_code;
    }

    public function getItemData($item_code, $warehouse = null){
        try {
            $item_data = DB::table('tabItem')->where('name', $item_code)->first();

            if(!$item_data){
                return 0;
            }
            $warehouse = $warehouse ?? 'B Warehouse P2 - FI';

            $barcodes = DB::table('tabItem Barcode')->where('parent', $item_code)->get();

            $bin_data = DB::table('tabBin')->where('item_code', $item_code)->where('warehouse', $warehouse)->first();
            $bin_actual_qty = $bin_reserved_qty = $bin_consigned_qty = $bin_consignment_price = 0;

            if($bin_data){
                $bin_actual_qty = $bin_data->actual_qty;
                $bin_reserved_qty = $bin_data->reserved_qty;
                $bin_consigned_qty = $bin_data->consigned_qty;
                $bin_consignment_price = $bin_data->consignment_price;
            }

            $item_data = (array) $item_data;

            $item_data['barcodes'] = $barcodes;
            $item_data['warehouse'] = $warehouse;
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
            throw $th;
        }
    }

    public function erpCreateSalesOrder($platform, $orderId, $system_generated = false) {
        $currentDate = Carbon::now();
        try {
            $current_user = $system_generated ? 'lms@fumaco.com' : Session::get('logged_user')['username'];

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
                        $item_code = $this->getItemCode($sku, 'tiktok');
                        $rate = $item['sku_original_price'];
                        $status = $item['sku_display_status'];
                        $qty = $item['quantity'];
                        break;
                    default:
                        $sku = $item->sku;
                        $item_code = $this->getItemCode($sku);
                        $rate = $item->item_price;
                        $status = $item->status;
                        $qty = 1;
                        break;
                }

                // if($status == 'canceled'){
                //     continue;
                // }
                
                if(!$item_code){
                    throw new \ErrorException("Item SKU $sku is not assigned to any Item in ERP");
                }

                if (array_key_exists($sku, $items)) {
                    $items[$sku]['qty'] += $qty;
                } else {
                    $items[$sku] = [
                        'qty' => $qty,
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
                'payment_terms_template' => "CASH",
                'items' => array_values($items),
                'additional_notes' => $customer_information,
                'payment_terms_template' => 'CASH'
            ];

            $response = $this->erpOperation('POST', 'Sales Order', $body);
            if(!isset($response['data'])){
                info($response);
                throw new \Exception("An error occured while generating sales order.");
            }

            return $response;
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

    public function erpCreateDeliveryNote($salesOrderId, $system_generated = false) {
        try {
            $current_user = $system_generated ? 'lms@fumaco.com' : Session::get('logged_user')['username'];

            $soData = SalesOrder::with('items')->find($salesOrderId);

            $drItems = [];
            foreach($soData->items as $item){
                $item_code = $item->item_code;
                $drItems[] = [
                    'item_code' => $item_code,
                    'description' => $item->description,
                    'qty' => (float) $item->qty,
                    'rate' => (float) $item->rate,
                    'against_sales_order' => $soData->name,
                    'so_detail' => $item->name,
                    'warehouse' => 'R Warehouse P2 - FI'
                ];
            }

            $drBody = [
                'naming_series' => "DRO-",
                'customer' => $soData->customer,
                'sales_order' => $soData->name,
                'sales_type' => $soData->sales_type,
                'sales_person' => $soData->sales_person,
                'company' => $soData->company,
                'po_no' => $soData->po_no,
                'po_date' => $soData->po_date,
                'items' => $drItems,
                'docstatus' => 0,
                'owner' => $current_user,
            ];

            $drData = $this->erpOperation('POST', 'Delivery Note', $drBody);

            $psItems = [];
            foreach ($drData['data']['items'] as $psItem) {
                $psItems[] = [
                    'item_code' => $psItem['item_code'],
                    'description' => $psItem['description'],
                    'qty' => $psItem['qty'],
                    'dn_detail' => $psItem['name'],
                    'docstatus' => 0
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
                'item_status' => 'For Checking'
            ];

            return $this->erpOperation('POST', 'Packing Slip', $psBody);
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while creating Delivery Receipt. Please contact your system administrator.', 500);
        }
    }

    public function erpCreateDeliveryReturn($delivery_note_id){
        try {
            $delivery_note = DeliveryNote::with('items')->find($delivery_note_id);
            if(!$delivery_note){
                throw new \Exception("DR $delivery_note_id not found!");
            }

            $data = [
                'naming_series' => "DR-RET-",
                'customer' => $delivery_note->customer,
                'sales_order' => $delivery_note->sales_order,
                'reference' => $delivery_note->sales_order,
                'sales_type' => $delivery_note->sales_type,
                'sales_person' => $delivery_note->sales_person,
                'company' => $delivery_note->company,
                'po_no' => $delivery_note->po_no,
                'po_date' => $delivery_note->po_date,
                'return_against' => $delivery_note->name,
                'is_return' => 1,
                'return_status' => 'For Return',
                'taxes_and_charges' => 'Output tax - FI',
                'docstatus' => 1,
                'dr_ref_no' => str_replace("DRO-", null, $delivery_note_id)
            ];

            foreach($delivery_note->items as $item){
                $item_code = $item->item_code;
                $data['items'][] = [
                    'item_code' => $item_code,
                    'qty' => abs((float) $item->qty) * -1,
                    'rate' => (float)$item->rate,
                    'against_sales_order' => $item->against_sales_order,
                    'so_detail' => $item->so_detail,
                    'warehouse' => 'QA Warehouse - FI',
                    'item_status' => 'For Return'
                ];
            }

            return $response = $this->erpOperation('POST', 'Delivery Note', $data);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function erpSubmitDeliveryNote($drNoteId, $system_generated = false) {
        try {
            $current_user = $system_generated ? 'lms@fumaco.com' : Session::get('logged_user')['username'];

            $drBody = [
                'docstatus' => 1,
                'modified_by' => $current_user,
            ];

            return $this->erpOperation('PUT', 'Delivery Note', $drBody, $drNoteId);
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while submitting Delivery Receipt. Please contact your system administrator.', 500);
        }
    }

    public function erpGetTotalSales($date, $grouped = 1){
        try {
            $total_sales = DB::table('tabSales Order')
                ->where('docstatus', 1)->where('company', 'FUMACO Inc.')->whereIn('customer', collect($this->ecom_customers)->values()->all())
                ->when($grouped, function ($q) use ($date){
                    return $q->whereBetween('creation', [Carbon::parse($date)->startOfMonth(), Carbon::parse($date)->endOfMonth()])
                    ->select('customer', DB::raw('sum(base_grand_total) as grand_total'))
                    ->groupBy('customer')
                    ->get();
                })->when(!$grouped, function ($q){
                    return $q->whereDate('creation', Carbon::now()->toDateString())->sum('base_grand_total');
                });

            return $total_sales;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function erpGetTrendingItems($start, $end){
        try {
            $customers = collect($this->ecom_customers)->values()->all();

            $items = DB::table('tabSales Order as so')
                ->join('tabSales Order Item as soi', 'soi.parent', 'so.name')
                ->join('tabItem as i', 'i.item_code', 'soi.item_code')
                ->where('so.docstatus', 1)->where('so.company', 'FUMACO Inc.')
                ->whereIn('so.customer', $customers)
                ->whereBetween('so.creation', [$start, $end])
                ->select('soi.item_code', 'soi.description', 'soi.stock_uom as uom', 'i.item_image_path', DB::raw('SUM(soi.qty) as qty'))
                ->groupBy('soi.item_code', 'soi.description', 'soi.stock_uom', 'i.item_image_path')
                ->orderByDesc('qty')
                ->limit(5)
                ->get();
            
            return $items;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function erpCreateSalesInvoice($salesOrderId) {
        try {
            $current_user = Session::get('logged_user')['username'];

            $soData = $this->erpOperation('GET', 'Sales Order', [], $salesOrderId);
            
            $filters = [
                ['sales_order', '=', $salesOrderId],
            ];
    
            $filters_json = json_encode($filters);
            $drData = $this->erpOperation('get', 'Delivery Note', [], "?fields=[\"name\", \"customer\"]&filters={$filters_json}");

            $reference = isset($drData['data']) ? $drData['data'][0]['name'] : null;

            $items = [];
            foreach ($soData['data']['items'] as $soItem) {
                $items[] = [
                    'item_code' => $soItem['item_code'],
                    'qty' => $soItem['qty'],
                    'rate' => $soItem['rate'],
                    'sales_order' => $soItem['parent'],
                    'so_detail' => $soItem['name'],
                    'income_account' => 'Sales - ON DR - FI'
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
                'sales_invoice_reference_no' => $reference,
                'branch' => $this->branch,
                'customer_tin_no' => $this->lazTinName,
                'tin_no' => $this->lazTinNo,
            ];

            $data = $this->erpOperation('POST', 'Sales Invoice', $body);
            $si_data = json_decode($data, true);

            // if(isset($si_data['data'])){
            //     $si_data = $si_data['data'];
            //     $payment_ledger_entry_data = $this->erpOperation('POST', 'Payment Ledger Entry', [
            //         'posting_date' => $si_data['posting_date'],
            //         'amount' => $si_data['grand_total'],
            //         'party_type' => 'Customer',
            //         'party' => $si_data['customer'],
            //         'account' => $si_data['debit_to'],
            //         'voucher_type' => 'Sales Invoice',
            //         'voucher_no' => $si_data['name'],
            //         'against_voucher' => $si_data['name'],
            //         'docstatus' => 1,
            //         "company" => $si_data['company'],
            //         "account_type" => 'Receivable',
            //         "due_date" => $si_data['due_date'],
            //         "against_voucher_type" => 'Sales Invoice',
            //         "against_voucher_no" => $si_data['name'],
            //         "account_currency" => 'PHP',
            //         "amount_in_account_currency" => $si_data['base_grand_total'],
            //         "delinked" => 0,
            //         "remarks" => $si_data['remarks']
            //     ]);

            //     return $payment_ledger_entry_data;
            // }

            return $data;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function erpCreatePaymentEntry($settlement_id){
        try {
            
            $date = $date ?? Carbon::now()->format('Y-m-d');
            return $statement_data = $this->laz_get_statement($date); // OK

            $statement_data = collect($statement_data)->filter(function ($item){
                return Carbon::parse($item->transaction_date)->gte(Carbon::parse('02 Oct 2024')) && 
                Carbon::parse($item->transaction_date)->lte(Carbon::parse('02 Oct 2024'));
            });

            // "Commission"                         => Commission Expense - FI
            // "Payment Fee"                        => Service  Fee - FI
            // "Campaign Fee"                       => Service  Fee - FI
            // All Other expenses/fees              => Marketing Expense - FI
            $feeMappings = [
                'Commission' => 'Commission Expense - FI',
                'Payment Fee' => 'Service  Fee - FI',
                'Campaign Fee' => 'Service  Fee - FI',
                // 'Item Price Credit' => 'Paid Amount'
            ];

            $deductions = [
                [
                    'account' => 'Commission Expense - FI',
                    'cost_center' => 'Main - FI',
                    'amount' => 0,
                ],
                [
                    'account' => 'Service  Fee - FI',
                    'cost_center' => 'Main - FI',
                    'amount' => 0,
                ],
                [
                    'account' => 'Sales Discount - FI',
                    'cost_center' => 'Main - FI',
                    'amount' => 0,
                ],
                [
                    'account' => 'Marketing Expenses - FI',
                    'cost_center' => 'Main - FI',
                    'amount' => 0,
                ],
                [
                    'account' => 'Paid Amount',
                    'cost_center' => 'Main - FI',
                    'amount' => 0,
                ]
            ];

            // return $deductions[2]['amount'];

            $total_received = 0; // 1904.28; // Difference amount
            foreach ($statement_data as $statement) {
                $data = [];
                $settlement_data = $this->laz_get_settlement($statement->transaction_date);

                // return collect($settlement_data)->sum('amount'); // 7230

                // $settlement_array = collect($settlement_array)->merge($settlement_data);
                $posting_date = Carbon::parse($statement->transaction_date)->format('Y-m-d');
                
                foreach($settlement_data as $settlement){
                    if($settlement->fee_name !== 'Item Price Credit'){
                        $account = $feeMappings[$settlement->fee_name] ?? 'Marketing Expenses - FI';

                        foreach ($deductions as &$deduction) {
                            if ($deduction['account'] === $account) {
                                $deduction['amount'] += ($settlement->amount < 0 ? ($settlement->amount * -1) : $settlement->amount);
                                break;
                            }
                        }
                    }else{
                        $total_received += $settlement->amount;
                    }
                }

                $order_numbers = collect($settlement_data)->pluck('order_no');
                $sales_invoices = SalesInvoice::whereIn('po_no', $order_numbers)->get();

                // Data of October 1, 2024
                // return $sales_invoice_total = collect($sales_invoices)->sum('total') - collect($settlement_data)->sum('amount');
                // Sales Invoice Total amount - Settlement Data total amount (including deductions) = difference amount
                // 1904.28 = The total of sales invoice deducted by the total amount of settlement data
                // Need to know where to allocate this

                $sales_invoice_total = collect($sales_invoices)->sum('total');
                $deductions[2]['amount'] = $total_received != $sales_invoice_total ? $sales_invoice_total - $total_received : 0;

                // return $deductions;

                $total_amount = collect($settlement_data)->sum('amount');
                // return $deductions;
                $references = [];
                foreach($sales_invoices as $sales_invoice){
                    $references[] = [
                        'reference_doctype' => 'Sales Invoice',
                        'reference_name' => $sales_invoice->name,
                        'due_date' => $sales_invoice->due_date,
                        'total_amount' => (float) $sales_invoice->total,
                        'allocated_amount' => (float) $sales_invoice->total,
                    ];
                }

                return $data = [
                    'docstatus' => 0, // DOCSTATUS
                    'naming_series' => 'PE-.YYYY.-',
                    'payment_type' => "Receive",
                    'payment_order_status' => "Initiated",
                    'posting_date' => $posting_date,
                    'company' => "FUMACO Inc.",
                    'mode_of_payment' => "CHECK DEPOSIT",
                    'party_type' => "Customer",
                    'party' => "LAZADA E-SERVICES PHILIPPINES, INC.",
                    'party_name' => "LAZADA E-SERVICES PHILIPPINES, INC.",
                    'sales_type' => "DR Only",
                    'order_type' => "DR Only",
                    'paid_from' => "ACCOUNTS RECEIVABLE - DR - FI",
                    'paid_from_account_type' => "Receivable",
                    'paid_from_account_currency' => "PHP",
                    'paid_to' => "Cash In bank - MBTC - FI",
                    'paid_to_account_type' => "Bank",
                    'paid_to_account_currency' => "PHP",
                    'reference_no' => "CHECK DEPOSIT",
                    'reference_date' => $posting_date,
                    'paid_amount' => $total_amount,
                    'received_amount' => $total_amount,
                    'letter_head' => "FUMACO Plant 2",
                    'title' => "LAZADA E-SERVICES PHILIPPINES, INC.",
                    'doctype' => "Payment Entry",
                    'references' => $references,
                    'deductions' => $deductions,
                ];

                // return $data;

                $response = $this->erpOperation('post', 'Payment Entry', $data);

                return $response;
            }
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}