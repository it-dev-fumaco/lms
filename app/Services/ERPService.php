<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Item;
use App\Models\ItemBarcode;
use App\Models\SalesOrder;
use Carbon\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Session;

class ERPService
{
    protected $ecom_customers = [
        'lazada' => 'LAZADA E-SERVICES PHILIPPINES, INC.',
        'tiktok' => 'TIKTOK SHOP PHILIPPINES',
        'shopee' => 'SHOPEE PHILIPPINES',
    ];

    protected $branch = 'Plant 2';

    public function erpOperation($method, $doctype, $body = [], $params = null)
    {
        if (! env('ERP_API_URL')) {
            throw new \Exception('ERP API not configured.');
        }

        $headers = [
            'Authorization' => 'token '.env('ERP_API_KEY').':'.env('ERP_API_SECRET'),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Accept-Language' => 'en',
        ];

        $url = env('ERP_API_URL')."/api/resource/{$doctype}/{$params}";
        $url = rtrim($url, '/');

        if (isset($body) && $body) {
            $response = Http::withHeaders($headers)->timeout(300)->$method($url, $body);
        } else {
            $response = Http::withHeaders($headers)->timeout(300)->$method($url);
        }

        if ($response->successful()) {
            return $response->json();
        } elseif ($response->status() === 404) {
            return [];
        } else {
            dd($response->body());

            return json_decode($response, true);
            throw new \Exception($response->getMessage(), 500);
        }
    }

    public function getItemCode($sku, $platform = 'lazada')
    {
        $item_exists = Item::find($sku);

        if ($item_exists) {
            return $sku;
        }

        $customers = $this->ecom_customers;
        $customer = $customers[$platform];

        $item_code = ItemBarcode::where('barcode', $sku)->where('customer', $customer)->pluck('parent')->first();

        return $item_code;
    }

    public function erpCreateSalesInvoice($salesOrderId, $platform = 'shopee', $system_generated = false)
    {
        try {
            $current_user = $system_generated ? 'lms@fumaco.com' : Session::get('logged_user')['username'];

            $soData = SalesOrder::with(['items', 'delivery_note'])->find($salesOrderId);

            if (! $soData) {
                throw new \Exception("Sales Order {$salesOrderId} not found");
            }

            $reference = $soData->delivery_note?->name;

            $items = [];
            foreach ($soData->items as $soItem) {
                $items[] = [
                    'item_code' => $soItem->item_code,
                    'qty' => (float) $soItem->qty,
                    'rate' => (float) $soItem->rate,
                    'sales_order' => $soData->name,
                    'so_detail' => $soItem->name,
                    'income_account' => 'Sales - ON DR - FI',
                ];
            }

            $body = [
                'customer' => $soData->customer,
                'reference' => $soData->name,
                'sales_type' => $soData->sales_type,
                'order_type_1' => $soData->order_type_1,
                'sales_person' => $soData->sales_person,
                'company' => $soData->company,
                'po_no' => $soData->po_no,
                'po_date' => $soData->po_date,
                'items' => $items,
                'docstatus' => 1,
                'owner' => $current_user,
                'sales_invoice_reference_no' => $reference,
                'branch' => $this->branch,
                'customer_tin_no' => config("{$platform}.tin_name"),
                'tin_no' => config("{$platform}.tin_no"),
            ];

            return $this->erpOperation('POST', 'Sales Invoice', $body);
        } catch (\Throwable $th) {
            Log::error('[ERP] Sales Invoice creation failed', [
                'salesOrderId' => $salesOrderId,
                'error' => $th->getMessage(),
            ]);
            throw $th;
        }
    }

    // Sales Order

    public function erpCreateSalesOrder($platform, $orderId, $orderData, $orderItems, $system_generated = false)
    {
        $currentDate = Carbon::now();
        try {
            Log::info('[ERP] Starting Sales Order creation', [
                'orderId' => $orderId,
                'platform' => $platform,
                'itemCount' => count($orderItems),
            ]);

            $current_user = $system_generated ? 'lms@fumaco.com' : Session::get('logged_user')['username'];
            Log::info('[ERP] Current user identified', ['user' => $current_user]);

            // Check if sales order already exists
            $parameters = [
                ['po_no', '=', $orderId],
                ['docstatus', '=', 1],
            ];

            $parameters = json_encode($parameters);
            Log::debug('[ERP] Checking for existing sales order', ['orderId' => $orderId]);
            $checker = $this->erpOperation('get', 'Sales Order', [], '?filters='.$parameters);

            if (isset($checker['data']) && count($checker['data']) > 0) {
                $existing_so = $checker['data'][0]['name'];
                $url = config('erp.base_url')."/app/sales-order/{$existing_so}";
                Log::warning('[ERP] Sales Order already exists', ['orderId' => $orderId, 'existingSO' => $existing_so]);
                throw new \Exception("Sales Order for Order Number {$orderId} already exists. <br/> See <a href='{$url}' target='_blank'>{$existing_so}</a> for your reference.");
            }
            Log::info('[ERP] Duplicate check passed - no existing sales order found', ['orderId' => $orderId]);

            $customer_information = json_encode($orderData['customer_information']);

            // Process and validate items
            $items = [];
            Log::debug('[ERP] Starting item processing', ['totalItems' => count($orderItems)]);
            foreach ($orderItems as $index => $item) {
                $sku = $item['sku'];
                Log::debug('[ERP] Processing item', ['index' => $index, 'sku' => $sku, 'qty' => $item['qty'], 'price' => $item['price']]);

                $item_code = $this->getItemCode($sku, $platform);
                $rate = $item['price'];
                $qty = $item['qty'];

                if (! $item_code) {
                    Log::error('[ERP] Item code not found', ['sku' => $sku, 'platform' => $platform]);
                    throw new \ErrorException("Item SKU {$sku} is not assigned to any Item in ERP");
                }

                Log::debug('[ERP] Item code resolved', ['sku' => $sku, 'itemCode' => $item_code]);

                if (array_key_exists($sku, $items)) {
                    $items[$sku]['qty'] += $qty;
                    Log::debug('[ERP] Item quantity consolidated', ['sku' => $sku, 'newQty' => $items[$sku]['qty']]);
                } else {
                    $items[$sku] = [
                        'qty' => $qty,
                        'rate' => $rate,
                        'item_code' => $item_code,
                        'delivery_date' => $currentDate->format('Y-m-d'),
                        'owner' => $current_user,
                    ];
                    Log::debug('[ERP] Item added to order', ['sku' => $sku, 'itemCode' => $item_code, 'qty' => $qty]);
                }
            }

            Log::info('[ERP] All items processed successfully', ['totalUniqueItems' => count($items)]);

            // Validate customer/platform
            $customers = $this->ecom_customers;
            if (! isset($customers[$platform])) {
                Log::error('[ERP] Platform/customer not found', ['platform' => $platform, 'availablePlatforms' => array_keys($customers)]);
                throw new \ErrorException('Customer not found!');
            }

            $customer = $customers[$platform];
            Log::info('[ERP] Customer validated', ['platform' => $platform, 'customer' => $customer]);

            // Build sales order body
            $body = [
                'docstatus' => 1,
                'owner' => $current_user,
                'customer' => $customer,
                'order_type' => 'Shopping Cart',
                'sales_type' => 'Sales DR',
                'sales_person' => $this->branch,
                'company' => 'FUMACO Inc.',
                'status' => 'To Deliver and Bill',
                'transaction_date' => $currentDate->format('Y-m-d'),
                'delivery_date' => $currentDate->format('Y-m-d'),
                'po_no' => $orderId,
                'order_type_1' => 'DR Only',
                'po_date' => $orderData['created_at'],
                'tc_name' => 'Cash',
                'payment_terms_template' => 'CASH',
                'items' => array_values($items),
                'additional_notes' => $customer_information,
            ];
            Log::debug('[ERP] Sales order body constructed', [
                'customer' => $customer,
                'itemCount' => count($items),
                'totalAmount' => array_sum(array_map(function ($i) {
                    return $i['qty'] * $i['rate'];
                }, $items)),
            ]);

            // Submit sales order to ERP
            Log::info('[ERP] Submitting sales order to ERP', ['orderId' => $orderId, 'customer' => $customer]);
            $response = $this->erpOperation('POST', 'Sales Order', $body);

            if (! isset($response['data'])) {
                Log::error('[ERP] Sales order creation failed - no data in response', [
                    'orderId' => $orderId,
                    'response' => $response,
                ]);
                throw new \Exception('An error occured while generating sales order.');
            }

            Log::info('[ERP] Sales order created successfully', [
                'orderId' => $orderId,
                'erpSalesOrderId' => $response['data']['name'] ?? 'unknown',
            ]);

            return $response;
        } catch (\Throwable $th) {
            Log::error('[ERP] Sales order creation failed with exception', [
                'orderId' => $orderId,
                'platform' => $platform,
                'error' => $th->getMessage(),
                'trace' => $th->getTraceAsString(),
            ]);
            throw $th;
        }
    }

    public function getSalesOrderByPONumber($poNumber)
    {
        return SalesOrder::where('po_no', $poNumber)
            ->where('docstatus', 1)
            ->first();
    }

    public function updateSalesOrderWithCustomFormatting($sales_order_data, $ordered_items)
    {
        info('updateSalesOrderWithCustomFormatting');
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
            foreach ($grouped_by_tn as $tracking_number => $items) {
                $no = 0;
                $order_no = $sales_order_data['po_no'];
                $delivery_date = $sales_order_data['reschedule_delivery'] ? $sales_order_data['rescheduled_delivery_date'] : $sales_order_data['delivery_date'];
                $customer = $sales_order_data['customer'];
                $now = Carbon::now()->format('d-F-Y');

                $custom_remarks .= "<hr style='border-top: 1px solid #000; width: 100%;'>
                <table style='width:100%;' class='tbl2'>
                    <tr>
                        <td style='width:25%;'>Sales Order No.:</td>
                        <td style='width:40%;'><b>{$salesOrderNo}</b></td>
                        <td style='width:15%;'>Date:</td>
                        <td style='width:20%;'>{$now}</td>
                    </tr>
                    <tr>
                        <td>Customer:</td>
                        <td><b>{$customer}</b></td>
                        <td>Delivery Date:</td>
                        <td>{$now}</td>
                    </tr>
                    <tr>
                        <td>Order Number:</td>
                        <td><b>{$order_no}</b></td>
                    </tr>
                    <tr>
                        <td>Tracking Number:</td>
                        <td><b>{$tracking_number}</b></td>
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
                    if (isset($item_details[$item_code])) {
                        $description = $item_details[$item_code][0]['description'];
                        $description = strip_tags($description);

                        $uom = $item_details[$item_code][0]['uom'];
                    }
                    $qty = $item['qty'];
                    $custom_remarks .= "<tr>
                            <td style='text-align: center'>{$no}</td>
                            <td style='text-align: justify'><b>{$item_code}</b> - {$description}</td>
                            <td style='text-align: center'>{$qty}</td>
                            <td style='text-align: center'>{$uom}</td>
                        </tr>";
                }
                $custom_remarks .= '</tbody></table>';
            }

            info('PUT Sales Order');

            return $this->erpOperation('put', 'Sales Order', compact('custom_remarks'), $salesOrderNo);

            return 1;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    // Delivery Note

    public function erpCreateDeliveryNote($salesOrderId, $system_generated = false)
    {
        info('creating delivery note');
        try {
            $current_user = $system_generated ? 'lms@fumaco.com' : Session::get('logged_user')['username'];

            $soData = SalesOrder::with('items')->find($salesOrderId);

            $drItems = [];
            foreach ($soData->items as $item) {
                $item_code = $item->item_code;
                $drItems[] = [
                    'item_code' => $item_code,
                    'description' => $item->description,
                    'qty' => (float) $item->qty,
                    'rate' => (float) $item->rate,
                    'against_sales_order' => $soData->name,
                    'so_detail' => $item->name,
                    'warehouse' => 'R Warehouse P2 - FI',
                ];
            }

            $drBody = [
                'naming_series' => 'DRO-',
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

            info('POST Delivery Note');
            $drData = $this->erpOperation('POST', 'Delivery Note', $drBody);

            $psItems = [];

            foreach ($drData['data']['items'] as $psItem) {
                $psItems[] = [
                    'item_code' => $psItem['item_code'],
                    'description' => $psItem['description'],
                    'qty' => $psItem['qty'],
                    'dn_detail' => $psItem['name'],
                    'docstatus' => 0,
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
                'item_status' => 'For Checking',
            ];

            info('POST Packing Slip');

            return $this->erpOperation('POST', 'Packing Slip', $psBody);
        } catch (\Throwable $th) {
            info('Error creating Delivery Receipt');
            throw new \Exception('An error occured while creating Delivery Receipt. Please contact your system administrator.', 500);
        }
    }

    public function erpSubmitDeliveryNote($drNoteId, $system_generated = false)
    {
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
}
