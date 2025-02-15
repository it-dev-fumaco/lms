@extends('layout', [
    'namePage' => 'Payment Entries',
    'activePage' => 'payment_entry'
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
                <h3 class="m-0 text-uppercase">Payment Entry</h3>
            </div><!-- /.col -->
            <div class="col-sm-6 font-responsive">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item active"><a href="/">Payment Entry</a></li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection
@section('content')
@php
    $customers = [
        'Lazada' => "LAZADA E-SERVICES PHILIPPINES, INC.",
        'Tiktok' => "TIKTOK SHOP PHILIPPINES",
        'Shopee' => "SHOPEE PHILIPPINES"
    ];
@endphp
<div class="tab-content p-3">
    <div class="tab-pane active show" id="custom-all" role="tabpanel" aria-labelledby="all-tab">
        <button type="button" id="reload-tbl" class="btn btn-primary mb-2">Reload Table</button>
        <div class="card">
            <div class="card-body">
                <div class="row my-2">
                    <div class="col-4">
                        <input type="text" class="form-control" name="daterange">
                    </div>
                </div>
                <div id="payment-entries"></div>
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
            
            const load = (page = 1) => {
                const customer = $('select[name="platform"]').val()
                const search = $('input[name="search_string"]').val()
                $('#payment-entries').html(`
                    <div class="container text-center align-middle mt-3">
                        <div class="spinner-border" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
                `)

                $.ajax({
                    type: 'get',
                    url: '/payment_entry',
                    success: (response) => {
                        $('#payment-entries').html(response)
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", error, "fa fa-info")
                    }
                })
            }

            load()

            $(document).on('click', '#reload-tbl', function (e){
                e.preventDefault();
                load()
            })

            $('input[name="daterange"]').daterangepicker({
                startDate: moment().subtract(7, 'days'),
                endDate: moment(),
                ranges: {
                    'Today': [moment(), moment()],
                    'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                    'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')]
                }
            })

            // $(document).on('click', '#tbl-pagination a', function(e){
            //     e.preventDefault();
            //     const page = $(this).attr('href').split('page=')[1];
            //     load(page);
            // })

            // $(document).on('change', 'select[name="platform"]', function (e){
            //     e.preventDefault()
            //     load(1);
            // })

            // $(document).on('click', '.search', function (e){
            //     e.preventDefault()
            //     load(1);
            // })
        })
    </script>
@endsection