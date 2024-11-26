@extends('layout', [
    'namePage' => 'Orders List',
    'activePage' => $platform.'_orders',
    'user' => isset($user) ? $user : ''
])

@section('style')
    <style nonce="{{ csp_nonce() }}">
        .margin-top--45px{
            margin-top: -45px;
        }

        .letter-spacing-1px{
            letter-spacing: 1px;
        }

        .custom-badge-success{
            background-color: #D1EEC4 !important;
            border: 1px solid #58C266 !important;
            color: #58C266 !important;
        }
    </style>
@endsection

@section('page-header')
<div class="content-header pb-1">
    <div class="container-fluid pl-2 pr-2">
        <div class="row">
            <div class="col-sm-6">
                <h3>{{ ucwords($platform) }} Order List</h3>
                @if (config("$platform.auto_confirm"))
                    <span class="text-muted text-italic">Reminder: <b>Pending</b> Orders will automatically be confirmed {{ config("$platform.confirmation_delay") }} hour(s) after placing the order.</span>
                @endif
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item active">Order List</li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection

@section('content')
@php
    $order_statuses = [
        'pending' => 'Pending',
        'packed' => 'Packed',
        'ready_to_ship' => 'Ready to Ship',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'canceled' => 'Canceled',
        'returns' => 'Returns'
    ];

    if($platform == 'lazada'){
        $desired_order = [
            'pending', 'packed', 'ready_to_ship', 'shipped', 'delivered', 'canceled', 'returns'
        ];

        $order_statuses = collect($order_statuses)->sortBy(function ($value, $key) use ($desired_order) {
            return array_search($key, $desired_order);
        });
    }
@endphp
    <div class="container-fluid">
        <div class="p-2">
            <div class="pt-0 pb-2 d-none d-md-block mt-1 mb-2">
                <input type="hidden" name="lazada_status" value="pending">
                <div class="row">
                    <div class="col-7">
                        <ul class="nav nav-pills" id="orders-tablist" role="tablist">
                            <li class="nav-item mr-2 ml-0 mb-2 mt-0" data-status="">
                                <a class="nav-link border font-weight-bold" id="all-tab" data-toggle="pill" href="#custom-all" role="tab" aria-controls="custom-content-below-profile" aria-selected="false">All</a>
                            </li>
                            @foreach ($order_statuses as $status => $statusName)
                            <li class="nav-item mr-2 ml-0 mb-2 mt-0" data-status="{{ $status }}">
                                <a class="nav-link border font-weight-bold {{ $loop->first ? 'active' : '' }} p-2" id="{{ $status }}-tab" data-toggle="pill" href="#custom-{{ $status }}" role="tab" aria-controls="custom-content-below-profile" aria-selected="false">{{ $statusName }} <span class="badge badge-warning d-none" id="count-orders-{{ $status }}">0</span></a>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="col-5">
                        <div class="row mb-2">
                            <div class="w-100">
                                <div class="d-flex flex-row">
                                    <div id="confirm-multiple-orders-container" class="col-3 text-center">
                                        <button class="btn btn-primary p-2 h-100 open-multiple-confirmation-modal font-size-10pt" data-toggle="modal" data-target="#confirm-multiple-orders-modal" disabled>
                                            <i class="fas fa-check-circle"></i> Confirm Orders&nbsp;
                                            <div class="d-none spinner-border spinner-border-sm confirm-multiple-orders-spinner"></div>
                                        </button>

                                        <div class="modal fade" id="confirm-multiple-orders-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                                            <div class="modal-dialog modal-lg" role="document">
                                                <div class="modal-content">
                                                    <div class="modal-header bg-olive">
                                                        <h5 class="modal-title" id="exampleModalLabel">Confirm Selected Orders</h5>
                                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                                            <span aria-hidden="true">&times;</span>
                                                        </button>
                                                    </div>
                                                    <div class="modal-body text-left">
                                                        <table class="table table-bordered">
                                                            <colgroup>
                                                                <col style="width: 30%">
                                                                <col style="width: 20%">
                                                                <col style="width: 50%">
                                                            </colgroup>
                                                            <thead>
                                                                <tr>
                                                                    <th>Order Number</th>
                                                                    <th>Sales Order</th>
                                                                    <th>Message</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody></tbody>
                                                        </table>
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                                        <button type="button" class="btn btn-primary confirm-selected-orders">
                                                            Confirm Orders&nbsp;
                                                            <div class="d-none confirm-multiple-orders-spinner spinner-border spinner-border-sm"></div>
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div id="search-container" class="col-5">
                                        <div class="input-group">
                                            <input type="text" name="search" class="form-control" placeholder="Search Order Number...">
                                            <div class="input-group-append">
                                                <button class="btn btn-info search-order-button" data-status="" type="button"><i class="fas fa-search"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-3">
                                        <select name="sort_dir" class="form-control">
                                            <option value="DESC">Newest</option>
                                            <option value="ASC">Oldest</option>
                                        </select>
                                    </div>
                                    <div class="col-1 p-0">
                                        <button class="btn btn-secondary refresh-order-button" data-status="" type="button"><i class="fas fa-sync-alt"></i></button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="tab-content">
                    @foreach ($order_statuses as $status => $statusName)
                    <div class="tab-pane fade {{ $loop->first ? ' show active' : '' }}" id="custom-{{ $status }}" role="tabpanel" aria-labelledby="{{ $status }}-tab">
                        <div class="card pt-2 pb-2 d-none d-md-block mt-1 mb-2 card-info card-outline">
                            <div class="d-flex flex-row text-uppercase font-weight-bold">
                                <div class="col-4 text-center">Product Description</div>
                                <div class="col-2 text-center">Qty & Rate</div>
                                <div class="col-1 text-center">Total Amount</div>
                                <div class="col-2 text-center">Delivery</div>
                                <div class="col-2 text-center">Status</div>
                                <div class="col-1 text-center">Actions</div>
                            </div>
                        </div>
                        <div class="m-3 p-3" id="custom-preloader{{ $status }}">
                            <div class="loader16"></div>
                            <p class="d-block text-center text-muted text-uppercase letter-spacing-1px">Loading...</p>
                        </div>
                        <div class="d-none" id="orders-{{ $status }}"></div>
                    </div>
                    @endforeach
                    <div class="tab-pane fade" id="custom-all" role="tabpanel" aria-labelledby="all-tab">
                        <div class="card pt-2 pb-2 d-none d-md-block mt-1 mb-2 card-info card-outline">
                            <div class="d-flex flex-row text-uppercase font-weight-bold">
                                <div class="col-4 text-center">Product Description</div>
                                <div class="col-2 text-center">Qty & Rate</div>
                                <div class="col-1 text-center">Total Amount</div>
                                <div class="col-2 text-center">Delivery</div>
                                <div class="col-2 text-center">Status</div>
                                <div class="col-1 text-center">Actions</div>
                            </div>
                        </div>
                        <div class="m-3 p-3" id="custom-preloader">
                            <div class="loader16"></div>
                            <p class="d-block text-center text-muted text-uppercase letter-spacing-1px">Loading...</p>
                        </div>
                        <div id="orders"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
<script nonce="{{ csp_nonce() }}">
    $(document).ready(function (){
        const showNotification = (color, message, icon) => {
            $.notify({
                icon: icon,
                message: message
            },{
                type: color,
                timer: 500,
                z_index: 1060,
                placement: {
                    from: 'top',
                    align: 'center'
                }
            })
        }

        const get_selected_pending_orders = () => {
            var orders_to_confirm = [];
            $('input[name="orders_to_confirm"]:checked').each(function() {
                orders_to_confirm.push($(this).val())
            })

            return orders_to_confirm
        }

        const check_selected_orders = () => {
            var orders_to_confirm = get_selected_pending_orders()

            var disabled = orders_to_confirm.length > 0 ? false : true
            $('.open-multiple-confirmation-modal').prop('disabled', disabled)
        }

        const loadOrders = (status = null, page = 1, tk_next = null) => {
            const $preloader = $("#custom-preloader" + status)

            $preloader.fadeIn();
            const order_number = $('input[name="search"]').val()
            const sort_dir = $('select[name="sort_dir"]').val()
            const platform = $('select[name="platform"]').val()
            $.ajax({
                type: 'GET',
                url: '/orders/{{ $platform }}',
                data: {
                    page, status, order_number, sort_dir, platform, tk_next
                },
                success: function(response){
                    $preloader.fadeOut();
                    if (status) {
                        $('#orders-' + status).html(response)
                        $('#orders-' + status).removeClass("d-none").fadeIn("slow")
                    } else {
                        $('#orders').html(response)
                        $('#orders').removeClass("d-none").fadeIn("slow")
                    }
                },
                error: (error, xhr, e) => {
                    if (error.status != 401) {
                        showNotification("danger", 'An error occured while loading orders.', "fa fa-info")
                    }
                },
                complete: () => {
                    check_selected_orders()
                }
            });
        }

        @if (session()->has('error'))
            showNotification("danger", "{{ session()->get('error') }}", "fa fa-info")
        @endif

        loadOrders('pending')

        $(document).on('click', '.orders-pagination li a', function (e){
            e.preventDefault()
            if($(this).data('disabled')){
                return
            }

            var status = $(this).closest('ul').data('status')

            const action = $(this).data('action')
            const current_page = $(this).closest('ul').data('current-page')
            const last_page = $(this).closest('ul').data('last-page')
            const tk_next = $(this).closest('ul').data('tk-next')

            const actions = {
                first: 1,
                prev: current_page - 1,
                next: current_page + 1,
                last: last_page
            }

            loadOrders(status, actions[action], tk_next)
        })

        $(document).on('click', '#orders-tablist li', function (e){
            e.preventDefault()
            const status = $(this).data('status')

            $('input[name="lazada_status"]').val(status)

            if(status != 'pending'){
                $('#confirm-multiple-orders-container').addClass('d-none')
                $('#search-container').removeClass('col-5').addClass('col-8')
            }else{
                $('#confirm-multiple-orders-container').removeClass('d-none')
                $('#search-container').addClass('col-5').removeClass('col-8')
            }

            loadOrders(status)
        })

        $(document).on('click', '.search-order-button', function (e){
            e.preventDefault()
            const status = $('input[name="lazada_status"]').val()

            loadOrders(status)
        })

        const countOrders = (status = '') => {
            const platform = '{{ $platform }}';
            $.ajax({
                type: 'GET',
                url: '/count_orders/' + status,
                data: { platform },
                success: (response) => {
                   if (status) {
                        $('#count-orders-' + status).text(response)
                        if (parseInt(response) <= 0) {
                            $('#count-orders-' + status).addClass('d-none')
                        } else {
                            $('#count-orders-' + status).removeClass('d-none')
                        }
                    }
                },
                error: (event, xhr, settings) => {
                    if (event.status != 401) {
                        showNotification("danger", 'An error occured while counting orders.', "fa fa-info")
                    }
                }
            });
        }

        $(document).on('click', '.refresh-order-button', function(e) {
            e.preventDefault()

            const status = $('input[name="lazada_status"]').val()
            countOrders(status)
            loadOrders(status)
        })

        $(document).on('change', 'select[name="sort_dir"]', function (e){
            e.preventDefault()

            const status = $('input[name="lazada_status"]').val()
            countOrders(status)
            loadOrders(status)
        })

        $(document).on('change', 'select[name="platform"]', function (e){
            e.preventDefault()

            const status = $('input[name="lazada_status"]').val()
            countOrders(status)
            loadOrders(status)
        })

        countOrders('pending')
        countOrders('packed')
        countOrders('ready_to_ship')
        countOrders('shipped')
        countOrders('delivered')
        countOrders('canceled')
        countOrders('returns')

        $(document).on('submit', '.print-form', function (e){
            e.preventDefault()
            const form = $(this)
            $.ajax({
                type: 'POST',
                url: form.attr('action'),
                data: form.serialize(),
                success: (response) => {
                    window.open(response.url, "_blank")
                    $('.modal').modal('hide')
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured while loading orders.', "fa fa-info")
                }
            })
        })

        $(document).on('click', 'input[name="orders_to_confirm"]', function (){
            check_selected_orders()
        })

        $(document).on('click', '.open-multiple-confirmation-modal', function (e){
            e.preventDefault()
            $('#confirm-multiple-orders-modal table tbody').empty()

            var orders_to_confirm = get_selected_pending_orders()

            if(orders_to_confirm.length <= 0){
                $('.confirm-selected-orders').prop('disabled')
            }

            orders_to_confirm.forEach((order_number) => {
                $('#confirm-multiple-orders-modal table tbody').append(
                    '<tr>' +
                        `<td>${order_number}</td>` +
                        `<td class="order-${order_number} soid"></td>` +
                        `<td class="order-${order_number} err"></td>` +
                    '</tr>'
                )
            })
        })
        
        $(document).on('click', '.confirm-selected-orders', function (e){
            e.preventDefault()

            var btn = $(this)
            
            var orders_to_confirm = get_selected_pending_orders()

            btn.prop('disabled', true)
            $('.confirm-multiple-orders-spinner').removeClass('d-none')

            if(orders_to_confirm.length <= 0){
                showNotification('info', 'Nothing to confirm.', 'fa fa-info')
                return false
            }

            $.ajax({
                type: 'post',
                url: '/orders/{{ $platform }}/confirm_multiple',
                data: { 
                    _token: "{{ csrf_token() }}",
                    orders_to_confirm
                },
                success: (response) => {
                    countOrders('pending')
                    loadOrders('pending')

                    const { data } = response

                    data.forEach((arr) => {
                        var { order_number, message, sales_order_id } = arr

                        if(sales_order_id != '-'){
                            $(`.order-${order_number}.soid`).append(`<a target="_blank" href="{{ config('erp.base_url').'/app/sales-order/' }}${sales_order_id}">${sales_order_id}&nbsp;<i class="fa fa-external-link font-size-9pt"></i></a>`)
                        }
                        $(`.order-${order_number}.err`).append(message)
                    })
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured while confirming orders.', "fa fa-info")
                },
                complete: () => {
                    btn.prop('disabled', false)
                    $('.confirm-multiple-orders-spinner').addClass('d-none')
                }
            });
        })
    })
</script>
@endsection