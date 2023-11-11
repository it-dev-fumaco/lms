@extends('layout', [
    'namePage' => 'Order Details',
    'activePage' => 'dashboard',
    'user' => isset($user) ? $user : ''
])

@section('page-header')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Order Details</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item"><a href="/">Order List</a></li>
                    <li class="breadcrumb-item active">{{ $data->order_number }}</li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-9 pl-3 pr-3">
            <div class="card">
                <div class="row p-3">
                    @php
                        $shipping_address = $data->address_shipping;
                    @endphp
                    <div class="col-4">
                        <h5 class="font-weight-bold">Buyer Information</h5>
                        <small class="text-muted d-block">Customer Name</small>
                        <span class="d-block">{{ $data->customer_first_name }} {{ $data->customer_last_name }}</span>
                        <small class="text-muted d-block">Payment Method</small>
                        <span class="d-block">{{ $data->payment_method }}</span>
                        <small class="text-muted d-block">Customer Phone</small>
                        <span class="d-block">+{{ $shipping_address->phone }}</span>
                    </div>
    
                    <div class="col-8">
                        <h4><b>Shipping Information</b></h4>
                        <small class="text-muted">Detailed Address</small> <br>
                        <span>{{ $shipping_address->address1 }}, {{ $shipping_address->address2 }}, {{ $shipping_address->address3 }}, {{ $shipping_address->address4 }}, {{ $shipping_address->address5 }}, {{ $shipping_address->city }}, {{ $shipping_address->country }}</span>
                        <br>
                        <small class="text-muted">Receiver Name</small> <br>
                        <span>{{ $shipping_address->first_name }} {{ $shipping_address->last_name }}</span>
                        <br>
                        <small class="text-muted">Receiver Phone</small> <br>
                        <span>+{{ $shipping_address->phone }}</span>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="row p-3">
                    <div class="col-12">
                        <div class="row">
                            @php
                                $max_status = count($data->statuses) > 0 ? count($data->statuses) - 1 : 0;
                                $status = $data->statuses[$max_status];
                                $status = str_replace('_', ' ', $status);

                                switch ($data->statuses[$max_status]) {
                                    case 'confirmed':
                                        $badge = 'primary';
                                        break;
                                    case 'ready_to_ship':
                                    case 'packed':
                                        $badge = 'warning';
                                        break;
                                    case 'shipped_back_success':
                                    case 'delivered':
                                        $badge = 'success';
                                        break;
                                    case 'shipped':
                                        $badge = 'info';
                                        break;
                                    default:
                                        $badge = 'secondary';
                                        break;
                                }
                            @endphp
                            <div class="col-6">
                                <h4><b>Order Number: {{ $data->order_number }}</b> <span class="badge badge-{{ $badge }}" style="text-transform: capitalize; font-size: 9pt;">{{ $status }}</span></h4>
                                
                            </div>
                            <div class="col-6 text-right">
                                <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#confirm-modal"><i class="fas fa-check-circle"></i> Confirm Order</button>
                                <button class="btn btn-sm btn-info" data-toggle="modal" data-target="#arrange-modal"><i class="fas fa-dolly-flatbed"></i> Ready to Ship</button>
                                <button class="btn btn-sm btn-warning" data-toggle="modal" data-target="#print-modal"><i class="fas fa-print"></i> Print AWB</button>
                            
                                <div class="modal fade" id="confirm-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <form action="/confirm_order" method="POST">
                                        @csrf
                                        <div class="modal-dialog" role="document">
                                                <div class="modal-content">
                                                    
                                                    <div class="modal-header bg-primary">
                                                        <h5 class="modal-title" id="exampleModalLabel">Confirm Order</h5>
                                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                        <span aria-hidden="true">&times;</span>
                                                        </button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p class="text-center">Confirm Order <b>{{ $data->order_id }}</b> ?</p>
                                                        <input type="hidden" name="orderId" required value="{{ $data->order_id }}">
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                        <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Confirm</button>
                                                    </div>
                                                
                                                </div>
                                            </div>
                                        </form>
                                </div>
                            

                                <div class="modal fade" id="arrange-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <div class="modal-dialog" role="document">
                                        <form action="/ready_to_ship" method="POST">
                                            @csrf
                                            <div class="modal-content">
                                                <div class="modal-header bg-info">
                                                    <h5 class="modal-title">Ready to Ship</h5>
                                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                    <span aria-hidden="true">&times;</span>
                                                    </button>
                                                </div>
                                                <div class="modal-body">
                                                    ...
                                                    <input type="text" name="salesOrderId" required value="SO-15888">
                                                </div>
                                                <div class="modal-footer">
                                                    <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                    <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Submit</button>
                                                </div>
                                            </div>
                                        </form>
                                    </div>
                                </div>

                                <div class="modal fade" id="print-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                    <div class="modal-dialog" role="document">
                                        <div class="modal-content">
                                            <div class="modal-header bg-warning">
                                                <h5 class="modal-title font-weight-bold">Print AWB</h5>
                                                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                <span aria-hidden="true">&times;</span>
                                                </button>
                                            </div>
                                            <div class="modal-body">
                                                <p class="text-center">Print AWB for Order <b>{{ $data->order_id }}</b> ?</p>
                                                <input type="hidden" name="orderId" required value="{{ $data->order_id }}">
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-secondary" data-dismiss="modal"><i class="fas fa-times"></i> Close</button>
                                                <button type="submit" class="btn btn-primary"><i class="fas fa-check"></i> Print</button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-12">
                                <h6 class="d-block text-muted">Created At: {{ Carbon\Carbon::parse($data->created_at)->format('M. d, Y - h:i A') }}</h6>
                    <table id="items" class="table table-bordered w-100">
                        <colgroup>
                            <col style="width: 40%"><!-- Item -->
                            <col style="width: 6%"><!-- Qty -->
                            <col style="width: 10%"><!-- Rate -->
                            <col style="width: 10%"><!-- Paid Price -->
                            <col style="width: 12%"><!-- SLA Expiry -->
                            <col style="width: 10%"><!-- Warehouse Type -->
                            <col style="width: 10%"><!-- Status -->
                            <col style="width: 12%"><!-- Picking Status -->
                        </colgroup>
                        <thead>
                            <th class="text-center">Item</th>
                            <th class="text-center">Qty</th>
                            <th class="text-center">Rate</th>
                            <th class="text-center">Paid Price</th>
                            <th class="text-center">SLA Expiry</th>
                            <th class="text-center">Warehouse Type</th>
                            <th class="text-center">Status</th>
                            <th class="text-center">Picking Status</th>
                        </thead>
                        <tbody>
                            @foreach ($items as $item)
                            <tr>
                                <td>
                                    <div class="row">
                                        <div class="col-3">
                                            <img src="{{ $item['image'] }}" alt="" class="w-100 rounded">
                                        </div>
                                        <div class="col-9">
                                            <b>{{ $item['item_code'] }}</b> <br>
                                            <span class="text-justify">{{ $item['name'] }}</span> <br>
                                            <small class="text-muted">{{ $item['variation'] }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    {{ $item['qty'] }}
                                </td>
                                <td class="text-center">
                                    ₱ {{ $item['rate'] }}
                                </td>
                                <td class="text-center">
                                    ₱ {{ $item['paid_price'] }}
                                </td>
                                <td class="text-center">
                                    {{ Carbon\Carbon::parse($item['sla_time_stamp'])->format('M. d, Y - h:i A') }}
                                </td>
                                <td class="text-center">
                                    {{ $item['warehouse_code'] }}
                                </td>
                                <td class="text-center">
                                    @php
                                        switch ($item['status']) {
                                            case 'confirmed':
                                                $status = 'primary';
                                                break;
                                            case 'ready_to_ship':
                                            case 'packed':
                                                $status = 'warning';
                                                break;
                                            case 'delivered':
                                            case 'shipped_back_success':
                                                $status = 'success';
                                                break;
                                            case 'shipped':
                                                $status = 'success';
                                                break;
                                            default:
                                                $status = 'secondary';
                                                break;
                                        }
                                    @endphp
                                    <span class="badge badge-{{ $status }}" style="text-transform: capitalize">{{ $item['status'] }}</span>
                                </td>
                                <td class="text-center">
                                    @php
                                        switch ($item['erp_status']) {
                                            case 'For Checking':
                                                $erp_status = 'warning';
                                                break;
                                            case 'Issued':
                                                $erp_status = 'primary';
                                                break;
                                            case 'Pending':
                                                $erp_status = 'secondary';
                                                break;
                                            default:
                                                $erp_status = 'secondary';
                                                break;
                                        }
                                    @endphp
                                    <span class="badge badge-{{ $erp_status }}" style="text-transform: capitalize">{{ $item['erp_status'] }}</span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                            </div>


                        </div>
                        
                    </div>
                </div>

            </div>
        </div>


        <div class="col-3">
            <div class="card">

                <div class="row p-3">
                    <div class="col-12">
                        <h4><b>ERP Information</b></h4>
                        @if ($sales_order)
                            @php
                                switch ($sales_order['status']) {
                                    case 'Completed':
                                        $so_badge = 'success';
                                        break;
                                    case 'To Bill':
                                    case 'To Deliver':
                                    case 'To Deliver and Bill':
                                        $so_badge = 'warning';
                                        break;
                                    case 'Draft':
                                        $so_badge = 'primary';
                                        break;
                                    default:
                                        $so_badge = 'secondary';
                                        break;
                                }
    
                                $owner = explode('@', $sales_order['owner']);
                                $owner = str_replace('.', ' ', $owner[0]);
                            @endphp
                            <small class="text-muted">Sales Order</small><br>
                            <span class="font-weight-bold">
                                <span id="sales-order">{{ $sales_order['name'] }}</span>
                                <span class="badge badge-{{ $so_badge }}">{{ $sales_order['status'] }}</span>
                            </span>
                            <br>
                            <small class="text-muted">Created by</small> <br>
                            <span style="text-transform: capitalize;">{{ $owner }}</span>
                            <br>
                            <small class="text-muted">Created at</small> <br>
                            <span>{{ Carbon\Carbon::parse($sales_order['creation'])->format('M. d, Y - h:i A') }}</span>
                        @else
                            <small class="text-muted text-center">No Sales Order found.</small>
                        @endif
                        <hr>
                        @if ($delivery_note)
                            @php
                                switch ($delivery_note['status']) {
                                    case 'Approved':
                                        $dr_badge = 'success';
                                        break;
                                    case 'Draft':
                                        $dr_badge = 'primary';
                                        break;
                                    default:
                                        $dr_badge = 'secondary';
                                        break;
                                }
    
                                $owner = explode('@', $delivery_note['owner']);
                                $owner = str_replace('.', ' ', $owner[0]);
                            @endphp
                            <small class="text-muted">Sales Order</small><br>
                            <span class="font-weight-bold">
                                <span id="sales-order">{{ $delivery_note['name'] }}</span>
                                <span class="badge badge-{{ $dr_badge }}">{{ $delivery_note['status'] }}</span>
                            </span>
                            <br>
                            <small class="text-muted">Created by</small> <br>
                            <span style="text-transform: capitalize;">{{ $owner }}</span>
                            <br>
                            <small class="text-muted">Created at</small> <br>
                            <span>{{ Carbon\Carbon::parse($delivery_note['creation'])->format('M. d, Y - h:i A') }}</span>
                        @else
                            <small class="text-muted text-center">No Delivery Note found.</small>
                        @endif
                    </div>
                </div>
            </div>
            <div class="card">

                <div class="row p-3">
    
                    <div class="col-12">
                        <h4><b>Payment Information</b></h4>
            
                        <div class="row pt-3">
                            <div class="col-6">Payment Method </div>
                            <div class="col-6 text-right mb-3">{{ $data->payment_method }}</div>
            
                            <div class="col-6">Subtotal </div>
                            <div class="col-6 text-right mb-3">₱ {{ $data->price }}</div>
            
                            <div class="col-6">Discount Total </div>
                            <div class="col-6 text-right mb-3">- ₱ {{ $data->voucher }}</div>
            
                            <div class="col-6">Shipping Fee </div>
                            <div class="col-6 text-right mb-3">₱ {{ $data->shipping_fee }}</div>
            
                            <div class="col-6" style="font-size: 14pt;"><b>Grand Total </b></div>
                            <div class="col-6 text-right mb-3" style="font-size: 14pt;"><b>₱ {{ ($data->price - $data->voucher) + $data->shipping_fee }}</b>
                            </div>
                        </div>
                    </div>
                    
                </div>
            </div>
        </div>

      
    </div>

</div>
@endsection

@section('style')
    <style>
        #items td, #items thead th{
            text-align: center;
        }
    </style>
@endsection