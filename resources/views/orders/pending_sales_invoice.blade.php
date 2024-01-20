@extends('layout', [
    'namePage' => 'Unpaid Orders',
    'activePage' => 'pending_sales_invoice'
])
@php
    $user = $group = null;
    if(Session::has('logged_user')){
        $user_data = Session::get("logged_user");
        $username = isset($user_data['username']) ? ucwords(str_replace('.', ' ', $user_data['username'])) : null;
        $user = isset($user_data['name']) ? $user_data['name'] : $username;
        $group = $user_data['user_group'];
    }

    $is_production = Session::has('is_production') ? Session::get('is_production') : false;

    $erp_url = config('erp.base_url');
@endphp
@section('page-header')
<div class="content-header pb-2">
    <div class="container-fluid pl-2 pr-2">
        <div class="row">
            <div class="col-sm-6">
                <h3 class="m-0 text-uppercase">Unpaid Orders</h3>
            </div><!-- /.col -->
            <div class="col-sm-6 font-responsive">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item active"><a href="/">Unpaid Orders</a></li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection
@section('content')
<div class="tab-content p-3">
    <div class="tab-pane active show" id="custom-all" role="tabpanel" aria-labelledby="all-tab">
        <div class="card pt-2 pb-2 mt-1 mb-2 card-info card-outline">
            <div class="d-flex flex-row text-uppercase font-weight-bold">
                <div class="col-5 text-center">Product Description</div>
                <div class="col-1 text-center">Qty & Rate</div>
                <div class="col-1 text-center">Total Amount</div>
                <div class="col-2 text-center">Sales Order</div>
                <div class="col-2 text-center">Delivery Receipt</div>
                <div class="col-1 text-center">Actions</div>
            </div>
        </div>
        <div id="orders"></div>
    </div>
</div>
@endsection

@section('script')
    <script>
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

            const load = (page = 1) => {
                $.ajax({
                    type: 'get',
                    url: '/orders/unpaid',
                    data: {
                        page
                    },
                    success: (response) => {
                        $('#orders').html(response)
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", error, "fa fa-info")
                    }
                })
            }

            load()

            $(document).on('click', '.orders-pagination li a', function (e){
                e.preventDefault()
                if($(this).data('disabled')){
                    return
                }

                var status = $(this).closest('ul').data('status')

                const action = $(this).data('action')
                const current_page = $(this).closest('ul').data('current-page')

                const actions = {
                    prev: current_page - 1,
                    next: current_page + 1,
                }

                load(actions[action])
            })
            
            
        })
    </script>
@endsection