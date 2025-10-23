<?php

namespace App\Services;

use App\Models\Item;
use App\Models\ItemBarcode;
use Carbon\Carbon;
use DB;
use Illuminate\Support\Facades\Http;
use Session;

class ERPService
{
    protected $ecom_customers = [
        'lazada' => 'LAZADA E-SERVICES PHILIPPINES, INC.',
        'tiktok' => 'TIKTOK SHOP PHILIPPINES',
        'shopee' => 'SHOPEE E-SERVICES PHILIPPINES, INC.',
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

        $url = env('ERP_API_URL')."/api/resource/$doctype/$params";
        $url = rtrim($url, '/');

        if (isset($body) && $body) {
            $response = Http::withHeaders($headers)->$method($url, $body);
        } else {
            $response = Http::withHeaders($headers)->$method($url);
        }

        if ($response->successful()) {
            return $response->json();
        } elseif ($response->status() === 404) {
            return [];
        } else {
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

    public function erpCreateSalesOrder($platform, $orderId, $orderData, $orderItems, $system_generated = false)
    {
        $currentDate = Carbon::now();
        try {
            $current_user = $system_generated ? 'lms@fumaco.com' : Session::get('logged_user')['username'];

            $parameters = [
                ['po_no', '=', $orderId],
                ['docstatus', '=', 1],
            ];

            $parameters = json_encode($parameters);
            $checker = $this->erpOperation('get', 'Sales Order', [], '?filters='.$parameters);

            if (isset($checker['data']) && count($checker['data']) > 0) {
                $existing_so = $checker['data'][0]['name'];
                $url = config('erp.base_url')."/app/sales-order/$existing_so";
                throw new \Exception("Sales Order for Order Number $orderId already exists. <br/> See <a href='$url' target='_blank'>$existing_so</a> for your reference.");
            }

            $customer_information = json_encode($orderData['customer_information']);

            $items = [];
            foreach ($orderItems as $item) {
                $sku = $item['sku'];
                $item_code = $this->getItemCode($sku, $platform);
                $rate = $item['price'];
                $qty = $item['qty'];

                if (! $item_code) {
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
            if (! isset($customers[$platform])) {
                throw new \ErrorException('Customer not found!');
            }
            $customer = $customers[$platform];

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

            $response = $this->erpOperation('POST', 'Sales Order', $body);
            if (! isset($response['data'])) {
                info($response);
                throw new \Exception('An error occured while generating sales order.');
            }

            return $response;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function erpCreateDeliveryNote($salesOrderId, $system_generated = false)
    {
        try {
            $current_user = $system_generated ? 'lms@fumaco.com' : Session::get('logged_user')['username'];

            $body = [
                'docstatus' => 1,
                'owner' => $current_user,
                'sales_order' => $salesOrderId,
                'company' => 'FUMACO Inc.',
                'payment_terms_template' => 'CASH',
            ];

            $response = $this->erpOperation('POST', 'Delivery Note', $body);

            if (! isset($response['data'])) {
                throw new \Exception('An error occured while generating delivery note.');
            }

            return $response;
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
