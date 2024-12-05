@php
    $is_production = Session::has('is_production') ? Session::get('is_production') : false;
    $erp_url = config('erp.base_url');
@endphp
<div class="delivery-note-container">
    <table class="table table-bordered table-striped font-size-10pt">
        <tr>
            <th class="p-2 text-center">Ref. No.</th>
            <th class="p-2 text-center">Date Created</th>
            <th class="p-2 text-center">SO Ref. No.</th>
            <th class="p-2 text-center">Picking Ref. No.</th>
            <th class="p-2 text-center">Customer</th>
            <th class="p-2 text-center">Action</th>
        </tr>
        @forelse ($delivery_notes->items() as $delivery_note)
            @php
                $status_badge = [
                    'To Bill' => 'warning',
                    'To Deliver' => 'warning',
                    'To Deliver and Bill' => 'warning',
                    'Completed' => 'success'
                ];

                $sales_order = $packing_slip = $packing_slip_items = [];
                $sales_order_id = $sales_order_status = '-';
                $sales_order_badge = 'secondary';
                if(isset($delivery_note->parent_sales_order->name)){
                    $sales_order = $delivery_note->parent_sales_order;
                    $sales_order_id = $sales_order->name;
                    $sales_order_status = $sales_order->status;

                    $sales_order_badge = isset($status_badge[$sales_order_status]) ? $status_badge[$sales_order_status] : $sales_order_badge;
                }

                $delivery_note_badge = isset($status_badge[$delivery_note->status]) ? $status_badge[$delivery_note->status] : 'secondary';

                if(isset($delivery_note->packing_slips[0])){
                    $packing_slip = $delivery_note->packing_slips[0];
                    $packing_slip_status = $packing_slip->item_status;
                }
            @endphp
            <tr>
                <td class="p-2 text-center">
                    <a href='{{ "$erp_url/app/delivery-note/$delivery_note->name" }}' target="_blank">
                        <i class="fa fa-external-link"></i>&nbsp;{{ $delivery_note->name }}
                    </a>
                    <br>
                    <span class="badge badge-{{ $delivery_note_badge }}">{{ $delivery_note->status }}</span>
                </td>
                <td class="p-2 text-center">
                    {{ Carbon\Carbon::parse($delivery_note->creation)->format('M. d, Y h:i A') }}
                </td>
                <td class="p-2 text-center">
                    @if ($sales_order)
                        <a href='{{ "$erp_url/app/sales-order/$sales_order->name" }}' target="_blank">
                            <i class="fa fa-external-link"></i>&nbsp;{{ $sales_order->name }}
                        </a>
                        <br/>
                        <span class="badge badge-{{ $sales_order_badge }}">{{ $sales_order->status }}</span>
                    @else
                        -
                    @endif
                </td>
                <td class="p-2 text-center">
                    @if ($packing_slip)
                        <a href='{{ "$erp_url/app/packing-slip/$packing_slip->name" }}' target="_blank">
                            <i class="fa fa-external-link"></i>&nbsp;{{ $packing_slip->name }}
                        </a>
                        <br/>
                        <span class="badge badge-{{ $packing_slip_status == 'For Checking' ? 'warning' : 'success' }}">{{ $packing_slip_status }}</span>
                    @else
                        -
                    @endif
                </td>
                <td class="p-2 text-center">{{ $delivery_note->customer }}</td>
                <td class="p-2 text-center">
                    <button class="btn btn-sm btn-primary" data-toggle="modal" data-target="#{{ $delivery_note->name }}-items-modal">View Items</button>

                    <!-- Modal -->
                    <div class="modal fade font-size-11pt" id="{{ $delivery_note->name }}-items-modal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                        <div class="modal-dialog modal-xl">
                            <div class="modal-content">
                                <div class="modal-header bg-olive">
                                    <h5 class="modal-title" id="exampleModalLabel">{{ $delivery_note->name }}</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body">
                                    <div class="row">
                                        <div class="col-8 border">
                                            <b>Item</b>
                                        </div>
                                        <div class="col-4 border">
                                            <b>Qty</b>
                                        </div>
                                    </div>
                                    @foreach ($delivery_note->items as $item)
                                    @php
                                        $image = isset($images[$item->item_code]) ? "img/".$images[$item->item_code] : 'icon/no_img.png';
                                    @endphp
                                        <div class="row">
                                            <div class="col-8 border">
                                                <div class="row">
                                                    <div class="col-2">
                                                        <img src='{{ "https://athena.fumaco.org/storage/$image" }}' alt="" class="img-thumbnail w-100">
                                                    </div>
                                                    <div class="col-10 d-flex justify-content-center align-items-center">
                                                        <div class="text-left">
                                                            <b>{{ $item->item_code }}</b> - {{ strip_tags($item->description) }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-4 d-flex justify-content-center align-items-center border">
                                                <div>
                                                    <b>{{ number_format($item->qty) }}</b> <br>
                                                    <span>{{ $item->stock_uom }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                </div>
                            </div>
                        </div>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan=6 class="p-2 text-center">
                    No record(s) found.
                </td>
            </tr>
        @endforelse
    </table>
</div>

<div class="row">
    <div id="tbl-pagination" class="float-right mt-4">
        {{ $delivery_notes->withQueryString()->links('pagination::bootstrap-4') }}
    </div>
</div>