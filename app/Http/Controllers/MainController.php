<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DeliveryNote;
use App\Models\Item;
use App\Models\ItemImages;
use App\Models\SalesInvoice;
use App\Traits\ERPTrait;
use Carbon\Carbon;
use DB;
use ErrorException;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Session;

class MainController extends Controller
{
    use ERPTrait;

    public function index()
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

        return view('dashboard/dashboard', compact('user', 'group', 'allowed_groups', 'username'));
    }

    public function item_list(Request $request)
    {
        try {
            if ($request->ajax()) {
                $search_string = $request->search ?? null;
                $item_list = $this->lazGetItems();
                $page = $request->page ?? 1;

                if ($search_string) {
                    $item_list = collect($item_list)->filter(function ($item) use ($search_string) {
                        return Str::contains($item['name'], $search_string) || Str::contains($item['sku_id'], $search_string);
                    })->values()->all();
                }

                $item_list = $this->paginateCollection(collect($item_list));
                $items = $item_list->items();

                $sku_array = collect($items)->pluck('sku_id');
                $barcode_data = $this->getItemCodes($sku_array);

                $items = collect($items)->map(function ($item) use ($barcode_data) {
                    $item['item_code'] = isset($barcode_data[$item['sku_id']]) ? $barcode_data[$item['sku_id']][0]['parent'] : null;

                    return $item;
                });

                $bin_data = [];
                foreach (collect($items)->pluck('item_code')->filter() as $item_code) {
                    $data = $this->getItemData($item_code);
                    if ($data) {
                        $bin_data[$item_code] = $data;
                    }
                }

                return view('tbl_item_list', compact('item_list', 'items', 'bin_data', 'page'));
            }

            return view('item_list');
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function item_details_modal($sku)
    {
        try {
            $item_code = $this->getItemCode($sku);

            $product_details = $this->lazGetItems([$sku]);
            $product_details = $product_details ? collect($product_details)->where('sku_id', $sku)->first() : [];

            $item_image = $product_details['image'] ?? 'https://athena.fumaco.org/storage/icon/no_img.png';
            $item_data = $barcodes = [];
            if ($item_code) {
                $item_data = $this->erpOperation('get', 'Item', [], $item_code);
                $item_data = $item_data['data'] ?? [];

                $parameters = [
                    ['item_code', '=', $item_code],
                ];
                $parameters = json_encode($parameters);

                $image_data = $this->erpOperation('get', 'Item', [], '?fields=["name", "item_code", "item_image_path"]&filters='.$parameters);
                $image_data = collect($image_data['data'])->first();
                $item_image = isset($image_data['item_image_path']) ? 'https://athena.fumaco.org/storage/img/'.$image_data['item_image_path'] : $item_image;
                $item_data['item_image_path'] = $item_image;

                $barcodes = collect($item_data['barcodes'])->groupBy('customer');
                $barcodes = $barcodes['LAZADA E-SERVICES PHILIPPINES, INC.'] ?? [];
            }

            return view('modal_item_list', compact('product_details', 'item_data', 'barcodes', 'item_image', 'item_code'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function allow_sync(Request $request)
    {
        try {
            $item_code = $request->item_code;
            $sync = $request->sync;

            $update = DB::table('tabItem')->where('name', $item_code)->update(['sync_inventory' => $sync]);

            if (! $update) {
                throw new \ErrorException('An error occured. Please try again');
            }

            return response()->json(['success' => 1, 'message' => 'Item Updated!']);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getItems(Request $request)
    {
        $search_string = $request->q;

        $items = DB::table('tabItem')->where('disabled', 0)->where('has_variants', 0)
            ->when($search_string, function ($q) use ($search_string) {
                return $q->where('name', 'LIKE', "%{$search_string}%");
            })->select('name', 'item_code', 'description', 'item_image_path', 'item_classification')->get();

        $items = collect($items)->map(function ($item) {
            $item->id = $item->item_code;
            $item->text = $item->item_code.' - '.strip_tags($item->description);

            return $item;
        });

        return response()->json(compact('items'));
    }

    public function saveBarcodes(Request $request)
    {
        try {
            $barcodes = $request->barcodes;
            $item = $request->item;

            $ecom_customers = [
                'lazada' => 'LAZADA E-SERVICES PHILIPPINES, INC.',
                'tiktok' => 'TIKTOK SHOP PHILIPPINES',
            ];

            $customer = $ecom_customers[$request->platform];

            $items = Item::whereIn('item_code', $item)->get()->groupBy('item_code');

            foreach ($barcodes as $key => $barcode) {
                if (isset($item[$key])) {
                    $item_code = $item[$key];

                    if (! isset($items[$item_code])) {
                        continue;
                    }

                    $item_data = $items[$item_code][0];
                    $item_data->barcodes = [compact('customer', 'barcode')];

                    $response = $this->erpOperation('put', 'Item', $item_data, $item_code);

                    if (! isset($response['data'])) {
                        if (isset($response['exc_type']) && $response['exc_type'] === 'TimestampMismatchError') {
                            $item_details = $this->erpOperation('get', 'Item', [], $item_code);
                            if (! isset($item_details['data'])) {
                                $error = isset($response['exception']) ? $response['exception'] : 'An error occurred. Please try again';
                                throw new \ErrorException($error);
                            }

                            $item_data = $item_details['data'];
                            $item_data['barcodes'] = collect($item_data['barcodes'])->merge([compact('customer', 'barcode')]);

                            $item_data['item_defaults'] = collect($item_data['item_defaults'])->map(function ($item) {
                                if (! isset($item['default_warehouse']) || ! $item['default_warehouse']) {
                                    $item['default_warehouse'] = $item['company'] === 'FUMACO Inc.' ? 'Finished Goods - FI' : 'Finished Goods - FU';
                                }

                                return $item;
                            });

                            $response = $this->erpOperation('put', 'Item', $item_data, $item_code);

                            if (! isset($response['data'])) {
                                $error = isset($response['exception']) ? $response['exception'] : 'An error occurred. Please try again';
                                throw new \ErrorException($error);
                            }
                        }
                        $error = isset($response['exception']) ? $response['exception'] : 'An error occurred. Please try again';

                        throw new \ErrorException($error);
                    }
                }
            }

            return redirect()->back()->with('success', 'Item SKU has been updated!');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', $th->getMessage());
        }
    }

    private function clearSKU($item_code, $customer)
    {
        $item_data = $this->erpOperation('get', 'Item', [], $item_code);
        $item_data = $item_data['data'] ?? [];

        $item_barcodes = collect($item_data['barcodes'])->where('customer', '!=', $customer);

        // Clear current barcodes for selected customer
        $item_data['barcodes'] = $item_barcodes;
        $response = $this->erpOperation('put', 'Item', $item_data, $item_code);

        return 1;
    }

    public function saveSKU(Request $request)
    {
        try {
            $item_code = $request->item_code;
            $customer = $request->customer;

            // Clear current barcodes for selected customer
            $this->clearSKU($item_code, $customer);
            $barcodes = collect($request->barcode)->filter()->values()->all();

            $item_data = $this->getItemData($item_code);

            if (! $item_data) {
                return response()->json([
                    'success' => 0,
                    'message' => 'Item not found!',
                ]);
            }

            $item_barcodes = collect($item_data['barcodes'])->where('customer', '!=', $customer);

            foreach ($barcodes as $barcode) {
                $item_barcodes[] = [
                    'barcode' => $barcode,
                    'customer' => $customer,
                ];
            }

            $item_data['barcodes'] = $item_barcodes;

            $response = $this->erpOperation('put', 'Item', $item_data, $item_code);

            if (! isset($response['data'])) {
                $err = isset($response['exception']) ? $response['exception'] : 'An error occured. Please try again.';
                throw new \ErrorException($err);
            }

            return response()->json([
                'success' => 1,
                'message' => 'Item SKU has been updated',
            ]);
        } catch (\Throwable $th) {
            return response()->json([
                'success' => 0,
                'message' => $th->getMessage(),
            ]);
        }
    }

    public function syncItems(Request $request)
    {
        try {
            $sku = $request->sku ?? null;
            $this->lazSyncItems($sku);

            return response()->json(['success' => 1, 'message' => 'Items Synced!']);
        } catch (\Throwable $th) {
            return response()->json(['success' => 0, 'message' => 'An error occured. Please try again.']);
        }
    }

    public function createSalesOrder(Request $request)
    {
        try {
            $platform = $request->platform;
            $orderId = $request->order_number;
            $response = $this->erpCreateSalesOrder($request->platform, $orderId);

            if (! isset($response['data']) || ! $response['data']) {
                throw new \ErrorException('An error occured. Please try again.');
            }

            $ordered_items = [];
            switch ($platform) {
                case 'tiktok':
                    $order_details = $this->tiktokGetOrderDetails([$orderId]);
                    $tracking_code = isset($order_details[0]['tracking_number']) ? $order_details[0]['tracking_number'] : 'not_set';

                    if (isset($order_details[0]['item_list'])) {
                        $ordered_items = collect($order_details[0]['item_list'])->map(function ($item) use ($tracking_code) {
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

            $ordered_items = collect($ordered_items)->filter(function ($q) {
                return $q->status !== 'canceled';
            })->values()->all();

            $sales_order_data = $response['data'];
            $salesOrderNo = $sales_order_data['name'];

            $this->custom_format_so_per_tracking_code($sales_order_data, $ordered_items);

            $this->erpCreateDeliveryNote($salesOrderNo);

            return redirect()->back()->with('success', 'Sales Order Created!');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', $th->getMessage());
        }
    }

    public function createDeliveryNote(Request $request)
    {
        try {
            $sales_order = $request->sales_order;
            if (! isset($sales_order)) {
                return redirect()->back()->with('error', 'Sales Order is required!');
            }

            $this->erpCreateDeliveryNote($sales_order);

            return redirect()->back()->with('success', 'Delivery Receipt Created!');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', $th->getMessage());
        }
    }

    public function pendingDRCount()
    {
        try {
            $customers = [
                'LAZADA E-SERVICES PHILIPPINES, INC.',
                'TIKTOK SHOP PHILIPPINES',
                'SHOPEE PHILIPPINES',
            ];

            $count = DeliveryNote::whereIn('customer', $customers)->where('docstatus', 0)->where('status', 'Draft')->count();

            return response()->json(compact('count'));
        } catch (\Throwable $th) {
            return redirect()->json(['message' => 'An error occured while fetching Pending DR'], 500);
        }
    }

    public function getPendingDR(Request $request)
    {
        try {
            if ($request->ajax()) {
                $customers = [
                    'LAZADA E-SERVICES PHILIPPINES, INC.',
                    'TIKTOK SHOP PHILIPPINES',
                    'SHOPEE PHILIPPINES',
                ];

                if ($request->customer) {
                    $customers = [$request->customer];
                }

                $delivery_notes = DeliveryNote::where('docstatus', 0)
                    ->whereIn('customer', $customers)
                    ->when($request->search, function ($q) use ($request) {
                        return $q->where('name', 'LIKE', "%{$request->search}%");
                    })
                    ->whereHas('parent_sales_order', function ($query) {
                        $query->where('docstatus', '<', 2);
                    })
                    ->with(['items', 'parent_sales_order'])
                    ->with('packing_slips', function ($packing_slip) {
                        return $packing_slip->with('items');
                    })
                    ->orderByDesc('creation')
                    ->paginate(20);

                $item_codes = collect($delivery_notes->items())->flatMap(function ($delivery_note) {
                    return $delivery_note->items->pluck('item_code');
                })->unique()->values();

                $images = ItemImages::whereIn('parent', $item_codes)->pluck('image_path', 'parent');

                return view('erp.tbl_pending_delivery_note', compact('delivery_notes', 'images'));
            }

            return view('erp.pending_delivery_note');
        } catch (\Throwable $th) {
            throw $th;

            return response()->json(['success' => 0, 'message' => $th->getMessage()]);
        }
    }

    public function view_payment_entry(Request $request)
    {
        try {
            if ($request->ajax() || $request->export) {
                $now = Carbon::now();
                $posting_date_exploded = explode(' to ', $request->posting_date);
                $posting_start_date = $now->subMonth();
                $posting_end_date = $now;
                if ($posting_date_exploded) {
                    $posting_start_date = isset($posting_date_exploded[0]) ? Carbon::parse($posting_date_exploded[0]) : $posting_start_date;
                    $posting_end_date = isset($posting_date_exploded[1]) ? Carbon::parse($posting_date_exploded[1]) : $posting_end_date;
                }

                $posting_start_date = $posting_start_date->startOfDay()->toDateTimeString();
                $posting_end_date = $posting_end_date->endOfDay()->toDateTimeString();

                $export = $request->export;

                $payment_entries = DB::table('tabPayment Entry')
                    ->where('party', 'LAZADA E-SERVICES PHILIPPINES, INC.')// ->where('docstatus', 1)
                    ->whereBetween('posting_date', [$posting_start_date, $posting_end_date])
                    ->when($request->payment_entry_id, function ($payment_entry) use ($request) {
                        return $payment_entry->where('name', $request->payment_entry_id);
                    })
                    ->select('name', 'docstatus', 'party', 'payment_type', 'posting_date', 'mode_of_payment', 'paid_amount')
                    ->orderByDesc('creation'); // ->get();

                if (! $request->export) {
                    $payment_entries = $payment_entries->paginate(10);
                } else {
                    $payment_entries = $payment_entries->get();
                }

                return view('erp.payment_entry_tbl', compact('payment_entries', 'export'));
            }

            return view('erp.payment_entry');
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function add_payment_entry(Request $request)
    {
        try {
            $statement_number = $request->statement_number;
            $statement_details = $this->laz_get_statement($statement_number);

            $settlement_details = $this->laz_get_settlement($statement_details->transaction_date);

            // return $settlement_details;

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
                    'account' => 'WITHHOLDING TAX PAYABLE - EXPANDED - FI',
                    'cost_center' => 'Main - FI',
                    'amount' => 0,
                ],
            ];

            $total_received = 0;
            $posting_date = Carbon::parse($statement_details->transaction_date)->format('Y-m-d');

            foreach ($settlement_details as $settlement) {
                if ($settlement->fee_name !== 'Item Price Credit') {
                    if (stripos($settlement->fee_name, 'Withholding Tax') !== false) {
                        foreach ($deductions as &$deduction) {
                            if ($deduction['account'] === 'WITHHOLDING TAX PAYABLE - EXPANDED - FI') {
                                $deduction['amount'] += abs($settlement->amount);
                                break;
                            }
                        }
                    } else {
                        $account = $feeMappings[$settlement->fee_name] ?? 'Marketing Expenses - FI';

                        foreach ($deductions as &$deduction) {
                            if ($deduction['account'] === $account) {
                                $deduction['amount'] += abs($settlement->amount);
                                break;
                            }
                        }
                    }
                } else {
                    $total_received += $settlement->amount;
                }
            }

            $order_numbers = collect($settlement_details)->pluck('order_no');
            $sales_invoices = SalesInvoice::whereIn('po_no', $order_numbers)->where('customer', 'LAZADA E-SERVICES PHILIPPINES, INC.')->get();

            $payment_terms = DB::table('tabPayment Schedule')->whereIn('parent', collect($sales_invoices)->pluck('name'))->pluck('payment_term', 'parent');

            $sales_invoice_total = collect($sales_invoices)->sum('total');
            $deductions[2]['amount'] = $total_received !== $sales_invoice_total ? $sales_invoice_total - $total_received : 0;

            $total_amount = collect($settlement_details)->sum('amount');
            $references = [];
            foreach ($sales_invoices as $sales_invoice) {
                $references[] = [
                    'reference_doctype' => 'Sales Invoice',
                    'reference_name' => $sales_invoice->name,
                    'due_date' => $sales_invoice->due_date,
                    'total_amount' => (float) $sales_invoice->total,
                    'allocated_amount' => (float) $sales_invoice->total,
                    'payment_term' => isset($payment_terms[$sales_invoice->name]) ? $payment_terms[$sales_invoice->name] : null,
                ];
            }

            $data = [
                'docstatus' => 0,
                'naming_series' => 'PE-.YYYY.-',
                'payment_type' => 'Receive',
                'payment_order_status' => 'Initiated',
                'posting_date' => $posting_date,
                'company' => 'FUMACO Inc.',
                'mode_of_payment' => 'CHECK DEPOSIT',
                'party_type' => 'Customer',
                'party' => 'LAZADA E-SERVICES PHILIPPINES, INC.',
                'party_name' => 'LAZADA E-SERVICES PHILIPPINES, INC.',
                'sales_type' => 'DR Only',
                'order_type' => 'DR Only',
                'paid_from' => 'ACCOUNTS RECEIVABLE - DR - FI',
                'paid_from_account_type' => 'Receivable',
                'paid_from_account_currency' => 'PHP',
                'paid_to' => 'Cash In bank - MBTC - FI',
                'paid_to_account_type' => 'Bank',
                'paid_to_account_currency' => 'PHP',
                'reference_no' => 'CHECK DEPOSIT',
                'reference_date' => $posting_date,
                'paid_amount' => $total_amount,
                'received_amount' => $total_amount,
                'letter_head' => 'FUMACO Plant 2',
                'title' => 'LAZADA E-SERVICES PHILIPPINES, INC.',
                'doctype' => 'Payment Entry',
                'references' => $references,
                'deductions' => $deductions,
            ];

            // return $data;

            $response = $this->erpOperation('post', 'Payment Entry', $data);
            // $response = $this->erpOperation('get', 'Payment Entry', [], 'PE-2024-02379');
            // $response = $this->erpOperation('get', 'Payment Entry', [], 'PE-2025-00478');

            if (! isset($response['data'])) {
                throw new ErrorException('An error occured while creating Payment Entry');
            }

            $data = $response['data'];

            return view('erp.payment_entry_form', compact('data'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function submit_payment_entry(Request $request, $payment_entry_id)
    {
        try {
            $data = [
                'docstatus' => 1,
                'posting_date' => $request->posting_date,
                'reference_date' => $request->reference_date,
                'reference_no' => $request->reference_no,
            ];
            $response = $this->erpOperation('put', 'Payment Entry', $data, $payment_entry_id);

            if (! isset($response['data'])) {
                throw new ErrorException('An error occured while submitting Payment Entry');
            }

            return $response;
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
