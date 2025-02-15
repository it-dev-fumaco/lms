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
        <div class="card">
            <div class="card-body">
                <div class="row my-2">
                    <div class="col-4 ">
                        <button class="btn btn-primary bg-olive border-none" data-toggle="modal" data-target="#paymentEntryModal">
                            <i class="fa fa-plus"></i>&nbsp;&nbsp;Payment Entry
                        </button>

                        <div class="modal fade" id="paymentEntryModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-lg">
                                <div class="modal-content">
                                    <div class="modal-header bg-olive">
                                        <h5 class="modal-title" id="exampleModalLabel">Payment Entry</h5>
                                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                            <span aria-hidden="true">&times;</span>
                                        </button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row align-items-center my-2">
                                            <div class="col-auto">
                                                <label class="mb-0">Settlement ID</label>
                                            </div>
                                            <div class="col-auto">
                                                <input type="text" class="form-control" name="statement_number" value="PH10X4R-2025-0214">
                                            </div>
                                            <div class="col-auto">
                                                <button type="button" class="btn btn-primary bg-olive border-none save-payment-entry">Save</button>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div id="payment-entry-form" class="col-12"></div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-primary bg-olive border-none submit-payment-entry">Submit</button>
                                    </div>
                                </div>
                            </div>
                        </div>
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
                    data: {
                        page
                    },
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

            $(document).on('click', '#pe-pagination a', function(event){
				event.preventDefault();
				var page = $(this).attr('href').split('page=')[1];
                load(page)
			});

            $(document).on('click', '.save-payment-entry', function (e){
                e.preventDefault()

                $('#payment-entry-form').html(`
                    <div class="container text-center align-middle mt-3">
                        <div class="spinner-border" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
                `)

                const statement_number = $('input[name="statement_number"]').val()

                $.ajax({
                    type: 'get',
                    url: '/add_payment_entry',
                    data: {
                        statement_number
                    },
                    success: (response) => {
                        $('#payment-entry-form').html(response)
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", error, "fa fa-info")
                    }
                })
            })

            $(document).on('click', '.submit-payment-entry', function (e){
                e.preventDefault()

                const payment_entry = $('input[name="payment_entry_id"]').val()

                $.ajax({
                    type: 'get',
                    url: '/submit_payment_entry/' + payment_entry,
                    success: (response) => {
                        $('#payment-entry-form').html(response)
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", error, "fa fa-info")
                    }
                })
            })
        })
    </script>
@endsection

@section('style')
    <style>
        #payment-entries, #payment-entry-form{
            max-height: 70vh;
            overflow: auto
        }
        
        .payment-reference-table{
            max-height: 30vh;
            overflow: auto
        }

        .border-none{
            border: none !important
        }
    </style>
@endsection