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
<div class="content-header pb-2">
    <div class="container-fluid pl-2 pr-2">
        <div class="row">
            <div class="col-sm-6">
                <h3>{{ ucwords($platform) }} Order List</h3>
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
        'ready_to_ship' => 'Ready to Ship',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'canceled' => 'Canceled',
    ];

    if($platform == 'lazada'){
        $order_statuses['packed'] = 'Packed';
        $desired_order = [
            'pending', 'packed', 'ready_to_ship', 'shipped', 'delivered', 'canceled'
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
                    <div class="col-8 col-lg-7">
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
                    <div class="col-4 col-lg-5">
                        <div class="row mb-2">
                            <div class="w-100">
                                <div class="d-flex flex-row">
                                    <div class="col-6 offset-3">
                                        <div class="input-group">
                                            <input type="text" name="search" class="form-control" placeholder="Search Order Number...">
                                            <div class="input-group-append">
                                                <button class="btn btn-info search-order-button" data-status="" type="button"><i class="fas fa-search"></i></button>
                                            </div>
                                        </div>
                                    </div>
                                    {{-- <div class="col-2">
                                        @php
                                            $platforms = ['Lazada', 'Tiktok', 'Shopee']
                                        @endphp
                                        <select name="platform" class="form-control text-center">
                                            <option value="0">Platform</option>
                                            @foreach ($platforms as $platform)
                                                <option value="{{ $platform }}">{{ $platform }}</option>
                                            @endforeach
                                        </select>
                                    </div> --}}
                                    <div class="col-2">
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
                    showNotification("danger", 'An error occured while loading orders.', "fa fa-info")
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
                success: function(response){
                   if (status) {
                        $('#count-orders-' + status).text(response)
                        if (parseInt(response) <= 0) {
                            $('#count-orders-' + status).addClass('d-none')
                        } else {
                            $('#count-orders-' + status).removeClass('d-none')
                        }
                    }
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured while counting orders.', "fa fa-info")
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
    })
</script>
@endsection