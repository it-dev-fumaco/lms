<?php

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

use App\Traits\LazadaTrait;
trait ERPTrait
{
    use LazadaTrait;

    protected $lazCustomer = "LAZADA E-SERVICES PHILIPPINES, INC.";
    protected $branch =  "Plant 2";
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
            throw new \Exception('Request failed with status code: ' . $response->status(), 500);
        }
    }

    public function erpCreateSalesOrder($orderId) {
        $currentDate = Carbon::now();
        try {
            $orderDetails = $this->lazGetOrder($orderId);
            
            if ($orderDetails->code > 0) {
                return response()->json([ 'message' => 'Order ID not found.'], 400);
            }

            $orderItems = $this->lazGetOrderItems($orderId);

            $items = [];
            foreach ($orderItems->data as $item) {
                $sku = preg_replace('/[^A-Za-z0-9 ]/', '', $item->sku);
                if (array_key_exists($sku, $items)) {
                    $items[$sku]['qty']++;
                } else {
                    $items[$sku] = [
                        'qty' => 1,
                        'rate' => $item->item_price,
                        'item_code' => $sku,
                        'delivery_date' => $currentDate
                    ];
                }
            }

            $body = [
                'docstatus' => 1,
                'customer' => $this->lazCustomer,
                'order_type' => "Shopping Cart",
                'sales_type' => "Sales DR",
                'sales_person' => $this->branch,
                'company' => "FUMACO Inc.",
                'transaction_date' => $currentDate,
                'delivery_date' => $currentDate,
                'po_no' => $orderDetails->data->order_number,
                'order_type_1' => "DR Only",
                'po_date' => $orderDetails->data->created_at,
                'tc_name' => "Cash",
                'items' => array_values($items),
            ];

            return $this->erpOperation('POST', 'Sales Order', $body);
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while creating Sales Order. Please contact your system administrator.', 500);
        }
    }

    public function erpCreateDeliveryNote($salesOrderId) {
        try {
            $soData = $this->erpOperation('GET', 'Sales Order', [], $salesOrderId);

            $drItems = [];
            foreach ($soData['data']['items'] as $soItem) {
                $drItems[] = [
                    'item_code' => $soItem['item_code'],
                    'qty' => $soItem['qty'],
                    'rate' => $soItem['rate'],
                    'against_sales_order' => $soItem['parent'],
                    'so_detail' => $soItem['name'],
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
            ];

            return $this->erpOperation('POST', 'Packing Slip', $psBody);
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while creating Delivery Receipt. Please contact your system administrator.', 500);
        }
    }
}