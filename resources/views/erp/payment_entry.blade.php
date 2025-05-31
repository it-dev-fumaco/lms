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
                    <div class="col">
                        <div class="dropdown">
                            <button class="btn btn-primary bg-olive border-none dropdown-toggle" type="button" data-toggle="dropdown" aria-expanded="false">
                                Actions
                            </button>
                            <div class="dropdown-menu">
                                <a class="dropdown-item" href="#" data-toggle="modal" data-target="#paymentEntryModal"><i class="fa fa-plus"></i>&nbsp;&nbsp;Payment Entry</a>
                                <a class="dropdown-item" id="export-btn" href="#"><i class="fas fa-file-export"></i>&nbsp;&nbsp;Export Data (.xls)</a>
                            </div>
                        </div>

                        <div class="modal fade" id="paymentEntryModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
                            <div class="modal-dialog modal-xl">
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
                                                <input type="text" class="form-control" name="statement_number">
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
                    <div class="col-3">
                        <input type="text" class="search-filter form-control date-range" name="posting_date">
                    </div>
                    {{-- <div class="col">
                        <input type="text" class="search-filter form-control" placeholder="Statement No." name="statement_no">
                    </div> --}}
                    <div class="col">
                        <input type="text" class="search-filter form-control" placeholder="Payment ID" name="payment_entry_id">
                    </div>
                    <div class="col-2">
                        <button class="btn btn-primary w-100 bg-olive border-none search-btn">
                            <i class="fa fa-search"></i>&nbsp;&nbsp;Search
                        </button>
                    </div>
                </div>
                <div id="payment-entries" style="font-size: 9pt"></div>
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

            const get_search_filters = (page = 1, isExport = 0) => {
                let filterValues = {};

                $('.search-filter').each(function() {
                    let name = $(this).attr('name');
                    let value = $(this).val();
                    filterValues[name] = value;
                });

                filterValues['page'] = page;

                if (isExport == 1) {
                    filterValues['export'] = 1;
                }

                return filterValues;
            }
            
            const load = (page = 1) => {
                // const customer = $('select[name="platform"]').val() // placeholder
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
                    data: get_search_filters(page),
                    success: (response) => {
                        $('#payment-entries').html(response)
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", error, "fa fa-info")
                    }
                })
            }

            load()

            $(document).on('click', '#export-btn', (e) => {
                e.preventDefault()

                let data = get_search_filters(1, 1)
                let exportUrl = '{{ url()->current() }}' + '?' + $.param(data)

                window.open(exportUrl, '_blank');
            });


            $(document).on('click', '.search-btn', function (e){
                e.preventDefault()

                load()
            })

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
                        showNotification("danger", error.responseJSON.message, "fa fa-info")
                    }
                })
            })

            $(document).on('click', '.submit-payment-entry', function (e) {
                e.preventDefault();

                const payment_entry = $('input[name="payment_entry_id"]').val();

                $.ajax({
                    type: 'POST',
                    url: '/submit_payment_entry/' + payment_entry,
                    data: {
                        _token: $('input[name="_token"]').val(),
                        posting_date: $('input[name="posting_date"]').val(),
                        reference_no: $('input[name="reference_no"]').val(),
                        reference_date: $('input[name="reference_date"]').val()
                    },
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: (response) => {
                        load(1)
                        $('.modal').modal('hide')
                        showNotification("success", "Payment entry submitted successfully!", "fa fa-check");
                    },
                    error: (xhr, status, error) => {
                        console.error('Error:', error);
                        showNotification("danger", "An error occured while submitting Payment Entry", "fa fa-info");
                    }
                });
            });

            $('input[name="posting_date"]').daterangepicker({
                opens: 'left',
                placeholder: 'Select Date Range',
                ranges: {
                    'Today': [moment(), moment()],
                    'Yesterday': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                    'Last 7 Days': [moment().subtract(6, 'days'), moment()],
                    'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                    'This Month': [moment().startOf('month'), moment().endOf('month')],
                    'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                    'Last Year (Jan - Dec)': [moment().subtract(1, 'year').startOf('year'), moment().subtract(1, 'year').endOf('year')]
                },
                locale: {
                    format: 'YYYY-MMM-DD',
                    separator: " to "
                },
                startDate: moment().subtract(30, 'days'), endDate: moment(),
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