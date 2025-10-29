<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\SalesInvoice;
use App\Models\SalesOrder;
use App\Traits\ERPTrait;
use App\Traits\LazadaTrait;
use App\Traits\OrdersTrait;
use App\Traits\TKTrait;
use Carbon\Carbon;
use DB;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Session;

class OrderController extends Controller
{
    use ERPTrait, LazadaTrait, OrdersTrait, TKTrait;

    protected $ecom_customers = [
        'lazada' => 'LAZADA E-SERVICES PHILIPPINES, INC.',
        'tiktok' => 'TIKTOK SHOP PHILIPPINES',
    ];

    public function confirmOrder(Request $request)
    {
        try {
            switch ($request->platform) {
                case 'tiktok':
                    $fn = 'confirmTiktokOrder';
                    break;
                default:
                    $fn = 'confirmLazOrder';
                    break;
            }

            $response = $this->$fn($request->orderId);

            if (! $response['success']) {
                throw new \ErrorException('An error occured while updating order.');
            }

            return redirect()->back()->with('success', 'Order Confirmed!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'An error occured while updating order.');
        }
    }

    public function confirmMultipleOrders(Request $request, $platform)
    {
        try {
            $order_numbers = $request->orders_to_confirm ? $request->orders_to_confirm : [];
            switch ($platform) {
                case 'tiktok':
                    $fn = 'confirmTiktokOrder';
                    break;
                default:
                    $fn = 'confirmLazOrder';
                    break;
            }

            $data = [];
            foreach ($order_numbers as $order_number) {
                $response = $this->$fn($order_number);

                $sales_order_id = DB::table('tabSales Order')->where('po_no', $order_number)->pluck('name')->first();

                $message = str_replace('-', null, $sales_order_id) ? 'Order Confirmed!' : $response['message'];

                $data[] = compact('order_number', 'sales_order_id', 'message');
            }

            return response()->json(['success' => 1, 'message' => 'Orders Confirmed', 'data' => $data]);
        } catch (\Throwable $th) {
            return response()->json(['success' => 0, 'message' => 'An error occured while confirming orders.'], 400);
        }
    }

    public function readyToShip(Request $request)
    {
        try {
            $platform = $request->platform;
            $drNoteId = $request->drNoteId;
            $salesOrderId = $request->salesOrderId;

            switch ($platform) {
                case 'tiktok':
                    $fn = 'readyToShip_tiktok';
                    break;
                default:
                    $fn = 'readyToShip_lazada';
                    break;
            }

            $this->$fn($request);

            info('erpSubmitDeliveryNote '.$drNoteId);
            $this->erpSubmitDeliveryNote($drNoteId);
            $this->erpCreateSalesInvoice($salesOrderId);

            return redirect()->back()->with('success', 'Ready to Ship.');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'An error occured while updating order.');
        }
    }

    public function readyToShip_lazada($request)
    {
        try {
            $orderId = $request->orderId;

            $lazResponse = $this->lazReadyToShip($orderId);
            if ($lazResponse->code) {
                throw new \Exception($lazResponse->message);
            }

            if ($lazResponse->result->success === false) {
                throw new \Exception($lazResponse->result->error_msg);
            }

            $ordered_items = $this->lazGetOrderItems($orderId);
            if ($ordered_items->code) {
                throw new \Exception('An error occured while updating order.');
            }

            $ordered_items = collect($ordered_items->data)->groupBy('status');
            $incomplete_update = isset($ordered_items['pending']) ? 1 : 0;
            if ($incomplete_update) {
                $lazResponse = $this->lazReadyToShip($orderId);
            }
            info(json_encode($lazResponse));

            return $lazResponse;
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'An error occured while updating order.');
        }
    }

    public function readyToShip_tiktok($request)
    {
        try {
            $orderId = $request->orderId;

            $ship_order = $this->tiktokShipPackage($orderId);
            if ($ship_order['code']) {
                throw new \ErrorException('An error occured while updating order');
            }

            info(json_encode($ship_order));

            return $ship_order;
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'An error occured while updating order.');
        }
    }

    public function cancelOrder(Request $request)
    {
        try {
            $platform = $request->platform;
            $orderId = $request->orderId;
            $reason = $request->reason;

            $customer = $this->ecom_customers[$platform];
            $erp_response = $this->cancelERPDocuments($orderId, $customer);
            if (! $erp_response['success']) {
                throw new \ErrorException($erp_response['message']);
            }

            return redirect()->back()->with('success', 'Order Canceled!');
        } catch (\Throwable $th) {
            // throw $th;
            return response()->json([
                'success' => 0,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function returnOrder(Request $request)
    {
        try {
            $platform = $request->platform;
            $orderId = $request->orderId;
            $return_id = $request->return_id;

            $customer = $this->ecom_customers[$platform];
            $sales_order = SalesOrder::where('po_no', $orderId)->where('customer', $customer)->with('delivery_note')->with('delivery_return')->first();

            $delivery_note = $sales_order ? $sales_order->delivery_note : [];
            $delivery_return = $sales_order ? $sales_order->delivery_return : [];

            if (! $delivery_return) {
                if ($delivery_note && $delivery_note->docstatus === 1) {
                    $response = $this->erpCreateDeliveryReturn($delivery_note->name);
                    if (! isset($response['data'])) {
                        $response = json_decode($response['data'], true);
                        $err = isset($response['exception']) ? $response['exception'] : 'An error occured while creating DR Returns';
                        throw new \Exception($err);
                    }
                }

                if ($sales_order && (! $delivery_note || ! $delivery_note->docstatus)) {
                    $response = $this->erpOperation('put', 'Sales Order', ['docstatus' => 2], $sales_order->name);
                    if (! isset($response['data'])) {
                        $err = isset($response['exception']) ? $response['exception'] : 'An error occured while canceling sales order';
                        throw new \Exception($err);
                    }
                }
            }

            if ($platform === 'tiktok') {
                $functions = [
                    // 'lazada' => 'lazReturnOrder',
                    'tiktok' => 'tiktokReturnOrder',
                ];

                $fn = $functions[$platform];

                $response = $this->$fn($return_id);

                if (! $response['success']) {
                    throw new \ErrorException('An error occured while cancelling order.');
                }
            }

            return redirect()->back()->with('success', 'Order Returned!');
        } catch (\Throwable $th) {
            throw $th;

            return response()->json([
                'success' => 0,
                'message' => $th->getMessage(),
            ], 500);
        }
    }

    public function printTiktokAWB(Request $request)
    {
        try {
            $order_id = $request->orderId;

            $response = $this->tiktokGetDocument($order_id);

            $url = $response['data']['doc_url'];

            return response()->json(['message' => 'Print AWB.', 'url' => $url], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'An error occured while printing AWB.'], 500);
        }
    }

    public function printTiktokManifestManual($order_id)
    {
        try {
            $response = $this->tiktokGetDocument($order_id, 'PICK_LIST');

            $url = $response['data']['doc_url'];

            return redirect($url);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function printAWB(Request $request)
    {
        try {
            $orderId = $request->orderId;
            $trackingNumber = $request->trackingNumber;

            if (isset($trackingNumber) && $trackingNumber !== '') {
                $lazResponse = $this->lazPrintAWB($orderId, $trackingNumber);
            } else {
                $lazResponse = $this->lazPrintAWB($orderId);
            }

            if ($lazResponse->code === 0) {
                if ($lazResponse->result->success === false) {
                    throw new \Exception($lazResponse->result->error_msg);
                }

                info('Print AWB');
            } else {
                throw new \Exception($lazResponse->message);
            }

            info(json_encode($lazResponse));

            return response()->json(['message' => 'Print AWB.', 'url' => $lazResponse->result->data->pdf_url], 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'An error occured while print AWB.'], 500);
        }
    }

    public function printManifest($orderId) // This will be used for printing receiving copy once the data has been unmasked
    {
        try {
            $lazResponse = $this->lazaPrintAll($orderId, 'carrierManifest');

            $message = 'Print Receiving Copy';
            if ($lazResponse->code === 0) {
                info($message);
            } else {
                throw new \Exception($lazResponse->message);
            }

            info(json_encode($lazResponse));

            $html = isset($lazResponse->data->document->file) ? base64_decode($lazResponse->data->document->file) : null;

            return response()->json(compact('message', 'html'), 200);
        } catch (\Throwable $th) {
            return response()->json(['message' => 'An error occured while printing the receiving copy.'], 500);
        }
    }

    public function printManifestManual($order_number, $tracking_number)
    {
        $item_data = $this->lazGetOrderItems($order_number);
        $item_data = $item_data ? $item_data->data : [];

        $items = [];
        foreach ($item_data as $item) {
            $sku = $item->sku;

            $tracking_code = $item->tracking_code ? $item->tracking_code : 'not_set';

            if ($tracking_code !== $tracking_number) {
                continue;
            }

            if (isset($items[$tracking_code][$sku])) {
                $items[$tracking_code][$sku]['qty']++;
                $items[$tracking_code][$sku]['amount'] += $item->item_price;
            } else {
                $items[$tracking_code][$sku] = [
                    'qty' => 1,
                    'sku' => $sku,
                    'name' => $item->name,
                    'status' => $item->status,
                    'image' => $item->product_main_image,
                    'item_price' => $item->item_price,
                    'product_detail_url' => $item->product_detail_url,
                    'variation' => $item->variation,
                    'fulfillment_sla' => $item->fulfillment_sla,
                    'warehouse_code' => $item->warehouse_code,
                    'shipment_provider' => $item->shipment_provider,
                    'tracking_code' => $item->tracking_code,
                    'shipping_provider_type' => $item->shipping_provider_type,
                    'amount' => $item->item_price,
                ];
            }
        }

        return view('orders.print-formats.manifest', compact('items', 'order_number'));
    }

    public function printSalesOrder($id)
    {
        $sales_order = $this->erpOperation('get', 'Sales Order', [], $id);
        $sales_order = $sales_order['data'] ?? [];

        $user = null;
        if (Session::has('logged_user')) {
            $user_data = Session::get('logged_user');
            $user = str_replace('@fumaco.local', null, $user_data['username']);
            $user = str_replace('.', ' ', $user);
        }

        return view('orders.print-formats.sales_order', compact('sales_order', 'user'));
    }

    public function ordersIndex()
    {
        $user = $group = null;
        $ldap_groups = env('LDAP_GROUPS', '');
        $allowed_groups = $ldap_groups ? explode(',', $ldap_groups) : [];
        if (Session::has('logged_user')) {
            $user_data = Session::get('logged_user');
            $username = isset($user_data['username']) ? ucwords(str_replace('.', ' ', $user_data['username'])) : null;
            $user = $user_data['name'] ?? $username;
            $group = $user_data['user_group'];
        }

        return view('index', compact('user', 'group', 'allowed_groups', 'username'));
    }

    public function getOrder($platform, $id)
    {
        try {
            switch ($platform) {
                case 'lazada':
                    $fn = 'getLazadaOrder';
                    break;
                default:
                    $fn = 'getTiktokOrder';
                    break;
            }

            $details = $this->$fn($id);
            if (! $details) {
                return redirect("/orders/{$platform}")->with('error', 'Order Number not found!');
            }

            $data = $details['data'] ?? [];
            $items = $details['items'] ?? [];
            $tempItems = $details['tempItems'] ?? [];
            $sales_order = $details['sales_order'] ?? [];
            $delivery_return = $details['delivery_return'] ?? [];
            $sales_invoice = $details['sales_invoice'] ?? [];
            $delivery_note = $details['delivery_note'] ?? [];
            $exists_in_erp = $details['exists_in_erp'] ?? [];
            $isPickingSlipSubmitted = $details['isPickingSlipSubmitted'] ?? false;

            return view('orders/details', compact('data', 'sales_order', 'sales_invoice', 'delivery_note', 'items', 'tempItems', 'exists_in_erp', 'isPickingSlipSubmitted', 'platform', 'delivery_return'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getTiktokOrders(Request $request)
    {
        try {
            if (! $request->ajax()) {
                $platform = 'tiktok';
                $user = $group = null;
                $ldap_groups = env('LDAP_GROUPS', '');
                $allowed_groups = $ldap_groups ? explode(',', $ldap_groups) : [];
                if (Session::has('logged_user')) {
                    $user_data = Session::get('logged_user');
                    $username = isset($user_data['username']) ? ucwords(str_replace('.', ' ', $user_data['username'])) : null;
                    $user = $user_data['name'] ?? $username;
                    $group = $user_data['user_group'];
                }

                return view('index', compact('user', 'group', 'allowed_groups', 'username', 'platform'));
            }

            $search_order_id = $request->order_number ?? null;
            $status = $request->status ?? null;
            $sort = $request->sort_dir === 'DESC' ? 1 : 2;
            $tiktok_params = [
                'page_size' => 20,
                'sort_by' => 'CREATE_TIME',
                'sort_type' => $sort,
            ];

            $tiktok_status2 = 0;
            if ($status) {
                switch ($request->status) {
                    case 'pending':
                    case 'packed':
                        $tiktok_status = 100; // Unpaid
                        $tiktok_status2 = 111; // Awaiting Shipment
                        break;
                    case 'ready_to_ship':
                        $tiktok_status = 112; // Awaiting Collection
                        break;
                    case 'shipped':
                        $tiktok_status = 114; // Partially Shipping
                        $tiktok_status2 = 121; // In Transit
                        break;
                    case 'delivered':
                        $tiktok_status = 122; // Delivered
                        $tiktok_status2 = 130; // Completed
                        break;
                    default:
                        $tiktok_status = 140; // Canceled
                        break;
                }

                $tiktok_params['order_status'] = $tiktok_status;
            }

            $orderList = [];
            $next_page = null;
            $total = 0;

            if ($search_order_id) {
                /*
                    This is used for searching an order number
                    Tiktok does not provide a filter or parameter for searching order numbers
                */
                $result = $this->tiktokGetOrderDetails([$search_order_id]);

                if (isset($result[0]['order_id'])) {
                    $details = $result[0];
                    $total = 1;

                    switch ($details['order_status']) {
                        case 100: // Unpaid
                        case 105: // On Hold
                        case 111: // Awaiting Shipment
                            $order_status = 'pending';
                            break;
                        case 112: // Awaiting Collection
                            $order_status = 'ready_to_ship';
                            break;
                        case 114: // Partially Shipping
                        case 121: // In Transit
                            $order_status = 'shipped';
                            break;
                        case 122: // Delivered
                        case 130: // Completed
                            $order_status = 'delivered';
                            break;
                        default: // Canceled
                            $order_status = 'canceled';
                            break;
                    }

                    if ($request->status === $order_status) {
                        foreach ($details['item_list'] as $item) {
                            $sku = $item['sku_id'];
                            $tracking_code = $details['tracking_number'] ?? 'not_set';

                            if (isset($tempItems[$tracking_code][$sku])) {
                                $tempItems[$tracking_code][$sku]['qty']++;
                                $tempItems[$tracking_code][$sku]['amount'] += $item['sku_original_price'];
                            } else {
                                $sla_timestamp = Carbon::parse($details['sla_time_stamp']);
                                $sla_diff = Carbon::parse(Carbon::now())->lt($sla_timestamp) ? $sla_timestamp->diffInHours(Carbon::now()) : 0;

                                $tempItems[$tracking_code][$sku] = [
                                    'qty' => $item['quantity'],
                                    'sla_time_stamp' => Carbon::parse($details['sla_time_stamp'])->format('M. d, Y - h:i A'),
                                    'sla_diff' => $sla_diff,
                                    'sku' => $sku,
                                    'item_code' => $item['seller_sku'],
                                    'name' => $item['product_name'],
                                    'status' => $item['sku_display_status'],
                                    'image' => $item['sku_image'],
                                    'item_price' => $item['sku_original_price'],
                                    'product_detail_url' => null,
                                    'variation' => $item['sku_name'],
                                    'fulfillment_sla' => null,
                                    'warehouse_code' => $details['warehouse_id'],
                                    'shipment_provider' => $details['shipping_provider'] ?? null,
                                    'tracking_code' => $tracking_code,
                                    'shipping_provider_type' => $details['shipping_provider_id'] ?? null,
                                    'amount' => $item['sku_original_price'],
                                ];
                            }

                            $items_per_order[$details['order_id']] = $tempItems;
                        }

                        $order_items = $items_per_order[$search_order_id] ?? [];
                        $customer_name = isset($details['recipient_address']) ? $details['recipient_address']['name'] : null;

                        $orderList[] = [
                            'order_id' => $details['order_id'],
                            'order_items' => collect($order_items),
                            'customer_name' => $customer_name,
                            'items_count' => count($order_items),
                            'order_status' => $order_status,
                            'created_at' => $details['created_at'],
                            'platform' => 'Tiktok',
                        ];
                    }
                }
            } else {
                $orders = $return_details = [];
                $total = 0;
                if ($request->status === 'returns') {
                    $orders = $this->tiktokGetReturns(20, $sort === 2 ? 0 : 1); // returns
                    $return_details = collect($orders)->groupBy('order_id');
                    $all_returns = $this->tiktokGetReturns(100); // count

                    $total = $all_returns ? count($all_returns) : 0;
                } else {
                    $order_data = $this->tiktokGetOrders($tiktok_params);
                    $orders1_list = $order_data['data']['order_list'] ?? [];
                    if ($tiktok_status2) {
                        $tiktok_params['order_status'] = $tiktok_status2;
                        $order2_data = $this->tiktokGetOrders($tiktok_params);
                        $order2_list = $order2_data['data']['order_list'] ?? [];

                        $order_data['data']['order_list'] = $orders1_list ? collect($orders1_list)->merge($order2_list) : $order2_list;
                        $order_data['data']['total'] += $order2_data['data']['total'];
                    }

                    $total = $order_data['data']['total'];

                    $orders = $order_data['data']['order_list'] ?? [];

                    $next_page = $order_data['data']['more'] ? $order_data['data']['next_cursor'] : null;
                }

                if ($orders) {
                    $order_ids = collect($orders)->pluck('order_id');
                    $sales_orders = SalesOrder::whereIn('po_no', $order_ids)->pluck('name', 'po_no');

                    if (in_array($request->status, ['pending', 'packed'])) {
                        $orders = collect($orders)->filter(function ($order) use ($request, $sales_orders) {
                            if ($request->status === 'pending') {
                                return ! isset($sales_orders[$order['order_id']]);
                            } else {
                                return isset($sales_orders[$order['order_id']]);
                            }
                        });
                    }

                    $order_list_details = count($order_ids) > 0 ? $this->tiktokGetOrderDetails($order_ids) : [];

                    $order_data = collect($order_list_details)->groupBy('order_id');

                    $items_per_order = $orderList = $canceled = [];
                    foreach ($order_list_details as $i => $detail) {
                        $tempItems = [];

                        $detail['order_status'] = isset($detail['cancel_reason']) ? 140 : $detail['order_status'];

                        if ($status !== 'canceled' && $detail['order_status'] === 140) {
                            $canceled[] = $detail['order_id'];

                            continue;
                        }

                        if ($detail['order_status'] === 111 && isset($sales_orders[$detail['order_id']])) {
                            $detail['order_status'] = 101;
                        }

                        // Handle Returns
                        if ($request->status === 'returns' && isset($return_details[$detail['order_id']])) {
                            $return_detail = $return_details[$detail['order_id']][0];
                            $detail['order_status'] = $return_detail['reverse_status_value'] === 100 ? 203 : 201;
                        }

                        foreach ($detail['item_list'] as $item) {
                            $sku = $item['sku_id'];
                            $tracking_code = $detail['tracking_number'] ?? 'not_set';

                            if (isset($tempItems[$tracking_code][$sku])) {
                                $tempItems[$tracking_code][$sku]['qty']++;
                                $tempItems[$tracking_code][$sku]['amount'] += $item['sku_original_price'];
                            } else {
                                $sla_timestamp = isset($detail['sla_time_stamp']) ? Carbon::parse($detail['sla_time_stamp']) : null;
                                $sla_diff = 0;
                                if ($sla_timestamp) {
                                    $sla_diff = Carbon::parse(Carbon::now())->lt($sla_timestamp) ? $sla_timestamp->diffInHours(Carbon::now()) : 0;
                                }

                                $tempItems[$tracking_code][$sku] = [
                                    'qty' => $item['quantity'],
                                    'sla_time_stamp' => $sla_timestamp ? $sla_timestamp->format('M. d, Y - h:i A') : null,
                                    'sla_diff' => $sla_diff,
                                    'sku' => $sku,
                                    'item_code' => $item['seller_sku'],
                                    'name' => $item['product_name'],
                                    'status' => $detail['order_status'],
                                    'image' => $item['sku_image'],
                                    'item_price' => $item['sku_original_price'],
                                    'product_detail_url' => null,
                                    'variation' => $item['sku_name'],
                                    'fulfillment_sla' => null,
                                    'warehouse_code' => $detail['warehouse_id'],
                                    'shipment_provider' => $detail['shipping_provider'] ?? null,
                                    'tracking_code' => $tracking_code,
                                    'shipping_provider_type' => $detail['shipping_provider_id'] ?? null,
                                    'amount' => $item['sku_original_price'],
                                ];
                            }

                            $items_per_order[$detail['order_id']] = $tempItems;
                        }
                    }

                    foreach ($orders as $order) {
                        $order_id = $order['order_id'];

                        if (in_array($order_id, $canceled) && $status !== 'canceled') {
                            continue;
                        }

                        if (isset($sales_orders[$order_id])) {
                            $order['order_status'] = 101;
                        }

                        switch ($order['order_status']) {
                            case 100: // Unpaid
                            case 105: // On Hold
                            case 111: // Awaiting Shipment
                                $order_status = 'pending';
                                break;
                            case 101: // Custom Status "Packed"
                                $order_status = 'packed';
                                break;
                            case 112: // Awaiting Collection
                                $order_status = 'ready_to_ship';
                                break;
                            case 114: // Partially Shipping
                            case 121: // In Transit
                                $order_status = 'shipped';
                                break;
                            case 122: // Delivered
                            case 130: // Completed
                                $order_status = 'delivered';
                                break;
                            default: // Canceled
                                $order_status = 'canceled';
                                break;
                        }

                        $details = isset($order_data[$order_id]) ? collect($order_data[$order_id])->first() : [];

                        $customer_name = isset($details['recipient_address']) ? $details['recipient_address']['name'] : null;
                        $created_at = isset($details['create_time']) ? Carbon::createFromTimestamp($details['create_time'] / 1000)->format('F d, Y - h:i A') : null;

                        $order_items = $items_per_order[$order_id] ?? [];
                        $orderList[] = [
                            'order_id' => $order_id,
                            'order_items' => collect($order_items),
                            'customer_name' => ucwords($customer_name),
                            'items_count' => 1,
                            'order_status' => $order_status,
                            'created_at' => $created_at,
                            'platform' => 'Tiktok',
                        ];
                    }
                }
            }

            $success = 1;
            $errorMessage = null;
            $platform = 'Tiktok';

            $order_paginate = [
                'current_page' => $request->page ?? 1,
                'last_page' => ceil($total / 20) > 0 ? ceil($total / 20) : 1,
            ];

            return view('orders/list', compact('order_paginate', 'orderList', 'errorMessage'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getTiktokOrder($order_id)
    {
        try {
            $order_data = $this->tiktokGetOrderDetails([$order_id]);

            $erp = $this->getERPInformation('tiktok', $order_id);

            $return_id = null;

            $sales_order = isset($erp['sales_order']) ? $erp['sales_order'] : [];
            $sales_invoice = isset($erp['sales_invoice']) ? $erp['sales_invoice'] : [];
            $delivery_note = isset($erp['delivery_note']) ? $erp['delivery_note'] : [];
            $delivery_return = isset($erp['delivery_return']) ? $erp['delivery_return'] : [];
            $packing_slip = isset($erp['packing_slip'][0]) ? $erp['packing_slip'][0] : [];

            if (isset($order_data[0])) {
                $order_details = $order_data[0];

                $return_details = $this->tiktokGetReturns(1, 1, $order_id);
                if (count($return_details) > 0) {
                    $return_detail = $return_details[0];
                    $return_id = $return_detail['reverse_order_id'];

                    $order_details['order_status'] = $return_detail['reverse_status_value'] === 100 ? 203 : 201;
                    $order_details['cancel_reason'] = $return_detail['return_reason'];
                }

                $order_details['order_status'] = isset($order_details['cancel_reason']) ? 140 : $order_details['order_status'];

                $address_details = $order_details['recipient_address'];

                $address = [
                    'full_name' => ucwords($address_details['name']),
                    'address1' => $address_details['address_line_list'][0] ?? null,
                    'address2' => $address_details['address_line_list'][1] ?? null,
                    'address3' => $address_details['address_line_list'][2] ?? null,
                    'address4' => $address_details['address_line_list'][3] ?? null,
                    'address5' => null,
                    'phone' => $address_details['phone'],
                    'phone2' => null,
                    'city' => $address_details['city'],
                    'country' => $address_details['region'],
                    'post_code' => $address_details['zipcode'],
                ];

                $address = (object) $address;

                $created_at = $order_details['created_at'];

                switch ($order_details['order_status']) {
                    case 100: // Unpaid
                    case 105: // On Hold
                    case 111: // Awaiting Shipment
                        $order_status = 'pending';
                        break;
                    case 101: // Custom Status "Packed"
                        $order_status = 'packed';
                        break;
                    case 112: // Awaiting Collection
                        $order_status = 'ready_to_ship';
                        break;
                    case 114: // Partially Shipping
                    case 121: // In Transit
                        $order_status = 'shipped';
                        break;
                    case 122: // Delivered
                    case 130: // Completed
                        $order_status = 'delivered';
                        break;
                    case 201: // Custom Status "Refund Pending"
                        $order_status = 'refund_pending';
                        break;
                    case 203: // Custom Status "Refund Completed"
                        $order_status = 'refund_completed';
                        break;
                    default: // Canceled
                        $order_status = 'canceled';
                        break;
                }

                $data = [
                    'voucher' => null,
                    'warehouse_code' => $order_details['warehouse_id'] ?? null,
                    'order_number' => $order_details['order_id'] ?? null,
                    'created_at' => $created_at,
                    'voucher_code' => null,
                    'gift_option' => null,
                    'shipping_fee_discount_platform' => $order_details['payment_info']['platform_discount'] ?? null,
                    'customer_last_name' => null,
                    'updated_at' => $order_details['update_time'] ?? Carbon::now()->toDateTimeString(),
                    'promised_shipping_times' => null,
                    'price' => $order_details['payment_info']['sub_total'] ?? 0,
                    'national_registration_number' => null,
                    'shipping_fee_original' => $order_details['payment_info']['original_shipping_fee'] ?? 0,
                    'payment_method' => $order_details['payment_method'] ?? null,
                    'buyer_note' => null,
                    'customer_first_name' => $order_details['recipient_address']['name'] ?? null,
                    'customer_name' => $order_details['recipient_address']['name'] ? ucwords($order_details['recipient_address']['name']) : null,
                    'shipping_fee_discount_seller' => $order_details['payment_info']['shipping_fee_seller_discount'] ?? null,
                    'shipping_fee' => $order_details['payment_info']['shipping_fee'] ?? null,
                    'branch_number' => null,
                    'tax_code' => null,
                    'items_count' => count($order_details['item_list']),
                    'delivery_info' => $order_details['delivery_option'] ?? null,
                    'statuses' => [$order_status],
                    'status' => $order_status,
                    'address_billing' => $address,
                    'address_shipping' => $address,
                    'extra_attributes' => null,
                    'order_id' => $order_details['order_id'] ?? null,
                    'gift_message' => null,
                    'return_id' => $return_id,
                    'remarks' => null,
                ];

                if (in_array($order_status, ['canceled', 'refund_pending', 'refund_completed'])) {
                    $data['cancel_reason'] = $order_details['cancel_reason'];
                }

                $isPickingSlipSubmitted = false;
                if ($packing_slip) {
                    $packing_slip_items = collect($packing_slip['items'])->groupBy('item_code');
                    $isPickingSlipSubmitted = $packing_slip['docstatus'] === 1 ? true : false;
                }

                foreach ($order_details['item_list'] as $item) {
                    $sku = $item['sku_id'];
                    $tracking_code = $order_details['tracking_number'] ?? 'not_set';
                    $item_code = $this->getItemCode($sku, 'tiktok');
                    $exists_in_erp[$sku] = $item_code ? 1 : 0;

                    $tempItems[$sku] = [
                        'name' => $item['product_name'],
                        'status' => $order_status,
                        'image' => $item['sku_image'],
                        'item_code' => $item_code,
                        'variation' => $item['sku_name'],
                    ];

                    $sla_timestamp = Carbon::parse($order_details['sla_time_stamp']);
                    $sla_diff = Carbon::parse(Carbon::now())->lt($sla_timestamp) ? $sla_timestamp->diffInHours(Carbon::now()) : 0;

                    if (isset($items[$tracking_code][$sku])) {
                        $items[$tracking_code][$sku]['qty']++;
                        $items[$tracking_code][$sku]['amount'] += $item['sku_original_price'];
                    } else {
                        $items[$tracking_code][$sku] = [
                            'qty' => $item['quantity'],
                            'sla_time_stamp' => Carbon::parse($order_details['sla_time_stamp'])->format('M. d, Y - h:i A'),
                            'sla_diff' => $sla_diff,
                            'sku' => $sku,
                            'item_code' => $item_code,
                            'name' => $item['product_name'],
                            'status' => $order_status,
                            'image' => $item['sku_image'],
                            'item_price' => $item['sku_original_price'],
                            'product_detail_url' => null,
                            'variation' => $item['sku_name'],
                            'fulfillment_sla' => null,
                            'warehouse_code' => $order_details['warehouse_id'],
                            'shipment_provider' => $order_details['shipping_provider'] ?? null,
                            'tracking_code' => $tracking_code,
                            'shipping_provider_type' => $order_details['shipping_provider_id'] ?? null,
                            'amount' => $item['sku_original_price'],
                            'erp_status' => isset($packing_slip_items[$item_code]) ? $packing_slip_items[$item_code][0]['status'] : '-',
                        ];
                    }
                }

                $data = (object) $data;

                return compact('data', 'sales_order', 'sales_invoice', 'delivery_note', 'delivery_return', 'items', 'tempItems', 'exists_in_erp', 'isPickingSlipSubmitted');
            }
        } catch (\Throwable $th) {
            throw $th;
            // return redirect()->back()->with('error', 'An error occured while fetching data. Please try again.');
        }
    }

    public function getLazadaOrders(Request $request)
    {
        try {
            if (! $request->ajax()) {
                $platform = 'lazada';
                $user = $group = null;
                $ldap_groups = env('LDAP_GROUPS', '');
                $allowed_groups = $ldap_groups ? explode(',', $ldap_groups) : [];
                if (Session::has('logged_user')) {
                    $user_data = Session::get('logged_user');
                    $username = isset($user_data['username']) ? ucwords(str_replace('.', ' ', $user_data['username'])) : null;
                    $user = $user_data['name'] ?? $username;
                    $group = $user_data['user_group'];
                }

                return view('index', compact('user', 'group', 'allowed_groups', 'username', 'platform'));
            }

            $pageSize = 20;
            $next_page = null;
            $status = $request->status === 'returns' ? 'returned' : $request->status;
            $page = $request->page ?? 1;
            $order_id = $request->order_number;
            $sort_dir = $request->sort_dir ?? 'DESC';

            $parameters = [
                'sort_by' => 'created_at',
                'sort_direction' => $sort_dir,
                'offset' => ($page - 1) * $pageSize,
                'limit' => $pageSize,
            ];

            if ($status) {
                $parameters['status'] = $status;
            }
            $orders = $orderList = $order_paginate = [];
            $total = 0;
            if ($order_id) {
                $order_data = $this->lazGetOrder($order_id);
                $data = $order_data->data ?? [];
                $order_data = collect($order_data)->put('countTotal', $data ? 1 : 0);

                if (isset($order_data['data'])) {
                    $orders = collect($orders)->push($order_data['data']);
                }
                $total = $order_data['countTotal'];

                $code = $order_data['code'];
            } else {
                $order_data = $this->lazGetOrders($parameters);
                if (isset($order_data->data)) {
                    $orders = $order_data->data->orders;
                    $total = $order_data->data->countTotal;
                }

                $code = $order_data->code;
            }

            if ($code === 0) {
                $orderIds = collect($orders)->pluck('order_id')->toArray();
                $ordersItems = $this->lazGetMultipleOrderItems($orderIds);
                $orderItems = $ordersItems->data ?? [];

                if ($orders) {
                    $orders = collect($orders)->map(function ($order) {
                        $order->total_amount = ($order->price - $order->voucher) + $order->shipping_fee;
                        $max_status = count($order->statuses) > 0 ? count($order->statuses) - 1 : 0;
                        $order->status = Str::replace('_', ' ', $order->statuses[$max_status]);

                        return $order;
                    });
                }

                $last_page = ceil($total / $pageSize) > 0 ? ceil($total / $pageSize) : 1;

                $order_paginate = collect($order_data)
                    ->put('current_page', $page)
                    ->put('last_page', $last_page)
                    ->forget('orders')->all();

                $orderItems = collect($orderItems)->groupBy('order_id');

                $itemsPerOrder = [];
                foreach ($orderItems as $order_id => $items) {
                    $tempItems = [];
                    foreach ($items[0]->order_items as $item) {
                        if ($status === 'returned' && $item->status !== 'returned') {
                            continue; // for orders that went thru with some returned items i.e., skip the items that went thru
                        }
                        $sku = $item->sku;
                        $tracking_code = $item->tracking_code ? $item->tracking_code : 'not_set';

                        $sla_timestamp = Carbon::parse($item->sla_time_stamp);
                        $sla_diff = Carbon::parse(Carbon::now())->lt($sla_timestamp) ? $sla_timestamp->diffInHours(Carbon::now()) : 0;

                        if (isset($tempItems[$tracking_code][$sku])) {
                            $tempItems[$tracking_code][$sku]['qty']++;
                            $tempItems[$tracking_code][$sku]['amount'] += $item->item_price;
                        } else {
                            $tempItems[$tracking_code][$sku] = [
                                'qty' => 1,
                                'sla_time_stamp' => $sla_timestamp->format('M. d, Y - h:i A'),
                                'sla_diff' => $sla_diff,
                                'sku' => $sku,
                                'name' => $item->name,
                                'status' => $item->status,
                                'image' => $item->product_main_image,
                                'item_price' => $item->item_price,
                                'product_detail_url' => $item->product_detail_url,
                                'variation' => $item->variation,
                                'fulfillment_sla' => $item->fulfillment_sla,
                                'warehouse_code' => $item->warehouse_code,
                                'shipment_provider' => $item->shipment_provider,
                                'tracking_code' => $item->tracking_code,
                                'shipping_provider_type' => $item->shipping_provider_type,
                                'amount' => $item->item_price,
                            ];
                        }
                    }

                    $itemsPerOrder[$order_id] = $tempItems;
                }

                foreach ($orders as $order) {
                    $max_status = count($order->statuses) > 0 ? count($order->statuses) - 1 : 0;
                    $order_status = $order->statuses[$max_status];
                    $order_status = str_replace('_', ' ', $order_status);

                    if ($status === 'delivered') {
                        $parameters = [
                            ['po_no', '=', $order->order_id],
                        ];

                        $parameters = json_encode($parameters);
                        $sales_invoice_data = $this->erpOperation('get', 'Sales Invoice', [], "?filters={$parameters}");
                        $order_status = isset($sales_invoice_data['data'][0]['name']) ? 'Completed' : $order_status;
                    }

                    $order_items = array_key_exists($order->order_id, $itemsPerOrder) ? $itemsPerOrder[$order->order_id] : [];
                    $orderList[] = [
                        'order_id' => $order->order_id,
                        'order_items' => collect($order_items),
                        'customer_name' => "{$order->customer_first_name} {$order->customer_last_name}",
                        'items_count' => $order->items_count,
                        'order_status' => $order_status,
                        'created_at' => Carbon::parse($order->created_at)->format('F d, Y - h:i A'),
                        'platform' => 'Lazada',
                    ];
                }
            }

            $errorMessage = null;
            $success = 1;
            $platform = 'Lazada';
            if ($code) {
                $errorMessage = $code === 'IllegalAccessToken' ? 'The Lazada access token is invalid or expired. Please contact your System Administrator.' : 'An error occured while getting lazada orders. Please contact your system administrator.';

                throw new \ErrorException($errorMessage);
            }

            // return compact('platform', 'success', 'errorMessage', 'orderList', 'next_page', 'total');
            return view('orders/list', compact('order_paginate', 'orderList', 'errorMessage'));
        } catch (\Throwable $th) {
            return $th->getMessage();
            throw $th;
        }
    }

    public function getLazadaOrder($order_id)
    {
        try {
            $data = $this->lazGetOrder($order_id);
            $data = isset($data->data) && $data->data ? $data->data : [];

            if ($data) {
                $data->customer_name = trim($data->customer_first_name.' '.$data->customer_last_name);
                $data->address_billing->full_name = trim($data->address_billing->first_name.' '.$data->address_billing->last_name);
                $data->address_shipping->full_name = trim($data->address_shipping->first_name.' '.$data->address_shipping->last_name);
            } else {
                return [];
            }

            $erp = $this->getERPInformation('lazada', $order_id);
            $sales_order = $erp['sales_order'] ?? [];
            $sales_invoice = $erp['sales_invoice'] ?? [];
            $delivery_note = $erp['delivery_note'] ?? [];
            $delivery_return = $erp['delivery_return'] ?? [];
            $packing_slip = isset($erp['packing_slip'][0]) ? $erp['packing_slip'][0] : [];

            $status = $data->statuses[0] ?? null;

            $data->status = $status;
            $data->return_id = null;
            if ($status === 'returned') {
                $return_details = $this->lazGetReturns(1, $order_id);
                $return_details = $return_details->result->items[0] ?? [];

                $return_reason = $return_details->reverse_order_lines[0]->reason_text;
                $data->cancel_reason = $return_reason;
                $data->return_id = $return_details->reverse_order_id;
            }

            $item_data = $this->lazGetOrderItems($order_id);
            $item_data = $item_data ? $item_data->data : [];

            $isPickingSlipSubmitted = false;
            $packing_slip_items = [];
            if ($packing_slip) {
                $packing_slip_items = $packing_slip ? collect($packing_slip['items'])->groupBy('item_code') : [];
                $isPickingSlipSubmitted = $packing_slip['docstatus'] === 1 ? true : false;
            }

            $tempItems = $exists_in_erp = [];
            foreach ($item_data as $item) {
                $sku = $item->sku;
                $item_code = $this->getItemCode($sku);
                $exists_in_erp[$sku] = $item_code ? 1 : 0;

                if (! array_key_exists($sku, $tempItems)) {
                    $tempItems[$sku] = [
                        'name' => $item->name,
                        'status' => $item->status,
                        'image' => $item->product_main_image,
                        'item_code' => $item_code,
                        'variation' => $item->variation,
                    ];
                }
            }

            $items = [];
            foreach ($item_data as $item) {
                $sku = $item->sku;

                $item_code = $tempItems[$sku]['item_code'];

                $tracking_code = $item->tracking_code ?? 'not_set';

                $sla_timestamp = Carbon::parse($item->sla_time_stamp);
                $sla_diff = Carbon::parse(Carbon::now())->lt($sla_timestamp) ? $sla_timestamp->diffInHours(Carbon::now()) : 0;

                if (isset($items[$tracking_code][$sku])) {
                    $items[$tracking_code][$sku]['qty']++;
                    $items[$tracking_code][$sku]['amount'] += $item->item_price;
                } else {
                    $items[$tracking_code][$sku] = [
                        'qty' => 1,
                        'sla_time_stamp' => Carbon::parse($item->sla_time_stamp)->format('M. d, Y - h:i A'),
                        'sla_diff' => $sla_diff,
                        'sku' => $sku,
                        'name' => $item->name,
                        'status' => $item->status,
                        'image' => $item->product_main_image,
                        'item_price' => $item->item_price,
                        'product_detail_url' => $item->product_detail_url,
                        'variation' => $item->variation,
                        'fulfillment_sla' => $item->fulfillment_sla,
                        'warehouse_code' => $item->warehouse_code,
                        'shipment_provider' => $item->shipment_provider,
                        'tracking_code' => $item->tracking_code,
                        'shipping_provider_type' => $item->shipping_provider_type,
                        'amount' => $item->item_price,
                        'erp_status' => isset($packing_slip_items[$item_code]) ? $packing_slip_items[$item_code][0]['status'] : '-',
                    ];
                }
            }

            return compact('data', 'sales_order', 'sales_invoice', 'delivery_note', 'delivery_return', 'items', 'tempItems', 'exists_in_erp', 'isPickingSlipSubmitted');
            // return view('orders/details', compact('data', 'sales_order', 'sales_invoice', 'delivery_note', 'items', 'tempItems', 'exists_in_erp', 'isPickingSlipSubmitted'));
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'An error occured. Please try again');
        }
    }

    public function getERPInformation($platform, $order_id)
    {
        try {
            $ecom_customers = [
                'lazada' => 'LAZADA E-SERVICES PHILIPPINES, INC.',
                'tiktok' => 'TIKTOK SHOP PHILIPPINES',
            ];

            $customer = $ecom_customers[$platform];

            $sales_order = $delivery_note = $sales_invoice = $packing_slip = $delivery_return = [];
            $packing_slip_number = null;

            $sales_order = SalesOrder::with(['delivery_note' => function ($delivery_note) {
                return $delivery_note->with(['packing_slips' => function ($packing_slip) {
                    return $packing_slip->with('items');
                }]);
            }])->with('delivery_return')
                ->where('customer', $customer)
                ->where('po_no', $order_id)
                ->first();

            $delivery_note = isset($sales_order->delivery_note) ? $sales_order->delivery_note : [];
            $delivery_return = isset($sales_order->delivery_return) ? $sales_order->delivery_return : [];
            $packing_slip = isset($delivery_note->packing_slips) ? $delivery_note->packing_slips : [];

            $sales_invoice = SalesInvoice::where('customer', $customer)->where('po_no', $order_id)->first();

            return compact('sales_order', 'sales_invoice', 'delivery_note', 'packing_slip', 'delivery_return');
        } catch (\Throwable $th) {
            // throw $th;
            return $th->getMessage();
        }
    }

    public function getUnpaidOrders(Request $request)
    {
        try {
            if ($request->ajax()) {
                $customers = ['LAZADA E-SERVICES PHILIPPINES, INC.', 'TIKTOK SHOP PHILIPPINES'];

                $get_count = $request->get_count ?? 0;

                if ($get_count) {
                    $sales_order_data = DB::table('tabSales Order as so')
                        ->where('so.docstatus', 1)->where('so.per_billed', '<', 100)
                        ->whereNotIn('so.status', ['Completed', 'Closed', 'Canceled'])->whereIn('so.customer', $customers)
                        ->count();

                    return response()->json(['count' => $sales_order_data]);
                }

                $sales_order_data = DB::table('tabSales Order')
                    ->where('docstatus', 1)->where('per_billed', '<', 100)
                    ->whereNotIn('status', ['Completed', 'Closed', 'Canceled'])->whereIn('customer', $customers)
                    ->select('name as sales_order_id', 'creation', 'customer', 'status', 'owner', 'po_no')
                    ->orderByDesc('creation')
                    ->paginate(20);
                $sales_order_ids = collect($sales_order_data->items())->pluck('sales_order_id');

                $delivery_note_data = DB::table('tabDelivery Note')->whereIn('sales_order', $sales_order_ids)->get(['name', 'creation', 'owner', 'status', 'sales_order'])->groupBy('sales_order');

                $sales_order = collect($sales_order_data->items())->map(function ($q) use ($delivery_note_data) {
                    $delivery_note_id = $dr_creation = $dr_owner = $dr_status = null;
                    if (isset($delivery_note_data[$q->sales_order_id])) {
                        $dr = $delivery_note_data[$q->sales_order_id][0];
                        $delivery_note_id = $dr->name;
                        $dr_creation = $dr->creation;
                        $dr_owner = $dr->owner;
                        $dr_status = $dr->status;
                    }
                    $q->delivery_note_id = $delivery_note_id;
                    $q->dr_creation = $dr_creation;
                    $q->dr_owner = $dr_owner;
                    $q->dr_status = $dr_status;

                    return $q;
                });

                $sales_order_item = DB::table('tabSales Order Item')->whereIn('parent', $sales_order_ids)
                    ->select('name', 'creation', 'parent', 'item_code', 'delivery_date', 'description', 'qty', 'uom', 'rate', 'amount')
                    ->get()->groupBy('parent');

                return view('erp.tbl_pending_sales_invoice', compact('sales_order_data', 'sales_order', 'sales_order_item'));
            }

            return view('erp.pending_sales_invoice');
        } catch (\Throwable $th) {
            // throw $th;
            return redirect()->back()->with(['error' => $th->getMessage()]);
        }
    }

    public function trackOrder($platform, $order_id)
    {
        switch ($platform) {
            case 'tiktok':
                $fn = 'tiktokGetOrderTrace';
                break;
            default:
                $fn = 'lazGetOrderTrace';
                break;
        }
        $logistics_logs = $this->$fn($order_id);

        return view('orders/laz_tracker', compact('logistics_logs'));
    }

    public function countOrders(Request $request, $status = null)
    {
        try {
            $platform = $request->platform;

            if ($status === 'returns') {
                if ($platform === 'tiktok') {
                    $returns = $this->tiktokGetReturns(100);
                    $returns = count($returns);
                } else {
                    $returns = $this->lazGetReturns();
                    $returns = $returns->result->total ?? 0;
                }

                return number_format($returns);
            }

            $lazada_parameters = [
                'sort_by' => 'created_at',
                'sort_direction' => 'DESC',
                'offset' => 1,
                'limit' => 20,
            ];

            $tiktok_params = [
                'page_size' => 10,
            ];

            $tiktok_status = $tiktok_status2 = $lazada_count = $tiktok_count = 0;
            if ($status) {
                $lazada_parameters['status'] = $status;

                switch ($status) {
                    case 'pending':
                    case 'packed':
                        $tiktok_status = 100; // Unpaid
                        $tiktok_status2 = 111; // Awaiting Shipment
                        break;
                    case 'ready_to_ship':
                    case 'ready to ship':
                        $tiktok_status = 112; // Partial
                        break;
                    case 'shipped':
                        $tiktok_status = 114; // Partial
                        $tiktok_status2 = 121; // In Transit
                        break;
                    case 'delivered':
                        $tiktok_status = 122; // Delivered
                        $tiktok_status2 = 130; // Completed
                        break;
                    default:
                        $tiktok_status = 140; // Canceled
                        break;
                }

                $tiktok_params['order_status'] = $tiktok_status;
            }

            if (! $platform || $platform === 'lazada') {
                $lazada_order_data = $this->lazGetOrders($lazada_parameters);
                $lazada_count = isset($lazada_order_data->data) ? $lazada_order_data->data->countTotal : 0;
            }

            if (! $platform || $platform === 'tiktok') {
                $tiktok_order_data = $this->tiktokGetOrders($tiktok_params);
                $tiktok_params['order_status'] = $tiktok_status2;
                $tiktok2 = $this->tiktokGetOrders($tiktok_params);

                if (in_array($status, ['pending', 'packed'])) {
                    $tiktok_order_data = isset($tiktok_order_data['data']['order_list']) ? $tiktok_order_data['data']['order_list'] : [];
                    $tiktok2 = isset($tiktok2['data']['order_list']) ? $tiktok2['data']['order_list'] : [];

                    $tiktok_data = collect($tiktok_order_data)->merge($tiktok2);

                    $order_ids = collect($tiktok_data)->pluck('order_id');
                    $sales_orders = SalesOrder::whereIn('po_no', $order_ids)->pluck('name', 'po_no');

                    $tiktok_count = collect($order_ids)->filter(function ($id) use ($status, $sales_orders) {
                        $order_data = $this->tiktokGetOrderDetails([$id]);
                        if (isset($order_data[0])) {
                            $order_details = $order_data[0];
                            if ($status !== 'canceled' && isset($order_details['cancel_reason'])) {
                                return false;
                            }
                        }

                        if ($status === 'pending') {
                            return ! isset($sales_orders[$id]);
                        } else {
                            return isset($sales_orders[$id]);
                        }
                    })->count();
                } else {
                    $tiktok_count = $tiktok_order_data['data']['total'] ?? 0;

                    if (! in_array($status, ['canceled'])) {
                        $tiktok_params['order_status'] = $tiktok_status2;
                        $tiktok2 = $this->tiktokGetOrders($tiktok_params);

                        $tiktok2_count = $tiktok2['data']['total'] ?? 0;

                        $tiktok_count += $tiktok2_count;
                    }
                }
            }

            $count = $lazada_count + $tiktok_count;

            return number_format($count);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getTotalSales(Request $request)
    {
        try {
            $year = $request->year ?? Carbon::now()->format('Y');
            $month = $request->month ?? Carbon::now()->format('F');
            $date = Carbon::parse("{$month} 1, {$year}");

            if ($request->sales_today) {
                $sales = $this->erpGetTotalSales($date, 0);
                $sales = '₱ '.number_format($sales, 2);

                return response()->json(compact('sales'));
            }

            $customers = [
                'Lazada' => 'LAZADA E-SERVICES PHILIPPINES, INC.',
                'Tiktok' => 'TIKTOK SHOP PHILIPPINES',
            ];

            $sales_data = $this->erpGetTotalSales($date);
            $sales_data = collect($sales_data)->groupBy('customer');

            $labels = $data = [];
            foreach ($customers as $label => $customer) {
                $labels[] = $label;
                $sales[] = isset($sales_data[$customer]) ? $sales_data[$customer][0]->grand_total : 0;
            }

            $total_sales = '₱ '.number_format(collect($sales)->sum(), 2);

            return response()->json(compact('labels', 'sales', 'total_sales'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getTrendingProducts(Request $request)
    {
        try {
            $year = $request->year ?? Carbon::now()->format('Y');
            $month = $request->month ?? Carbon::now()->format('F');
            $start = Carbon::parse("{$month} 1, {$year}")->startOfMonth();
            $end = Carbon::parse("{$month} 1, {$year}")->endOfMonth();

            $items = $this->erpGetTrendingItems($start, $end);

            return view('dashboard.tbl_trending_items', compact('items'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function setOrderAsCompleted(Request $request)
    {
        try {
            $salesOrderId = $request->salesOrderId;

            $response = $this->erpCreateSalesInvoice($salesOrderId);

            if (! isset($response['data'])) {
                throw new \ErrorException('Error Processing Request', 1);
            }

            return redirect()->back()->with(['success' => 'Order Completed!']);
        } catch (\Throwable $th) {
            return redirect()->back()->with(['error' => 'An error occured while updating order.']);
        }
    }
}
