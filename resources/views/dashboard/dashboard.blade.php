@extends('layout', [
'namePage' => 'Dashboard',
'activePage' => 'dashboard',
'user' => isset($user) ? $user : ''
])

@php
    $months = ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    $years = [2023, 2024];
@endphp

@section('style')
<style nonce="{{ csp_nonce() }}">
    .margin-top--45px {
        margin-top: -45px;
    }

    .letter-spacing-1px {
        letter-spacing: 1px;
    }

    .custom-badge-success {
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
                <h3>Dashboard</h3>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="/">Home</a></li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection

@section('content')
<section class="content">
    <div class="container-fluid">
        <div class="row">
            <div class="col">
                <div class="small-box badge-orange">
                    <div class="row p-2">
                        <div class="col-9">
                            <h3 id="lazada-order-count">0</h3>

                            <p>New Lazada Order(s)</p>
                        </div>
                        <div class="col-3 d-flex justify-content-center align-items-center">
                            <img src='{{ asset("images/Lazada-Logo 2.png") }}' alt="" class="w-75">
                        </div>
                    </div>
                    <a href="/orders/lazada" class="small-box-footer text-white">More info <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col">
                <div class="small-box bg-white">
                    <div class="row p-2">
                        <div class="col-9">
                            <h3 id="tiktok-order-count">0</h3>

                            <p>New Tiktok Order(s)</p>
                        </div>
                        <div class="col-3 d-flex justify-content-center align-items-center">
                            <img src='{{ asset("images/tiktok-logo-3.png") }}' alt="" class="w-75">
                        </div>
                    </div>
                    <a href="/orders/tiktok" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col">
                <div class="small-box bg-warning">
                    <div class="row p-2">
                        <div class="col-9">
                            <h3 id="unpaid-order-count">0</h3>

                            <p>Unpaid Order(s)</p>
                        </div>
                        <div class="col-3 d-flex justify-content-center align-items-center">
                            <i class="fas fa-file-invoice font-size-28pt"></i>
                        </div>
                    </div>
                    <a href="/orders/unpaid" class="small-box-footer">More info <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col">
                <div class="small-box bg-purple height-88">
                    <div class="row p-2">
                        <div class="col-9">
                            <h3 id="pending-dr-count">0</h3>

                            <p>Pending DR's</p>
                        </div>
                        <div class="col-3 d-flex justify-content-center align-items-center">
                            {{-- <i class="fas fa-chart-line font-size-28pt"></i> --}}
                            <i class="fas fa-truck font-size-28pt"></i>
                        </div>
                    </div>
                    <a href="/pending_delivery_notes" class="small-box-footer text-white">More info <i class="fas fa-arrow-circle-right"></i></a>
                </div>
            </div>
            <div class="col">
                <div class="small-box bg-erp-blue height-88">
                    <div class="row p-2">
                        <div class="col-9">
                            <h3 id="sales-today">0</h3>

                            <p>Total Sales (Today)</p>
                        </div>
                        <div class="col-3 d-flex justify-content-center align-items-center">
                            <i class="fas fa-chart-line font-size-28pt"></i>
                        </div>
                    </div>
                    {{-- <a href="/orders/lazada" class="small-box-footer text-white">More info <i class="fas fa-arrow-circle-right"></i></a> --}}
                </div>
            </div>
        </div>
        <div class="row">
            <section class="col-lg-8 connectedSortable">
                <div class="card direct-chat direct-chat-primary">
                    <div class="card-header">
                        <div class="row">
                            <div class="col-8 d-flex justify-content-start align-items-center">
                                <h3 class="card-title">
                                    <b>Trending Products</b>
                                </h3>
                            </div>
                            <div class="col-2">
                                <select name="trending_month" class="form-control trending-filter">
                                    @foreach ($months as $month)
                                        <option value="{{ $month }}" {{ $month == Carbon\Carbon::now()->format('F') ? 'selected' : null }}>{{ $month }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-2">
                                <select name="trending_year" class="form-control trending-filter">
                                    @foreach ($years as $year)
                                        <option value="{{ $year }}" {{ $year == Carbon\Carbon::now()->format('Y') ? 'selected' : null }}>{{ $year }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="container" id="trending-items"></div>
                    </div>
                </div>
            </section>
            <section class="col-4 connectedSortable">
                <div class="card">
                    <div class="card-header">
                        <div class="row">
                            <div class="col-3 d-flex justify-content-start align-items-center">
                                <h3 class="card-title">
                                    <b>Sales</b>
                                </h3>
                            </div>
                            <div class="col-5">
                                <select name="month" class="form-control graph-filter">
                                    @foreach ($months as $month)
                                        <option value="{{ $month }}" {{ $month == Carbon\Carbon::now()->format('F') ? 'selected' : null }}>{{ $month }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-4">
                                <select name="year" class="form-control graph-filter">
                                    @foreach ($years as $year)
                                        <option value="{{ $year }}" {{ $year == Carbon\Carbon::now()->format('Y') ? 'selected' : null }}>{{ $year }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="container">
                            <div class="col-8 mx-auto">
                                <span id="no-data" class='d-none'>No data available for the selected month</span>
                                <canvas id="myChart"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <span>Total Sales: <span id="total-sales">0</span></span>
                    </div>
                </div>
            </section>
        </div>
    </div>
</section>
@endsection

@section('script')
<script nonce="{{ csp_nonce() }}">
    $(document).ready(function (){
        var ctx = document.getElementById('myChart').getContext('2d');
        var myChart;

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

        const count_orders = (platform = '') => {
            $.ajax({
                type: 'get',
                url: `/count_orders/pending`,
                data: {platform},
                success: (count) => {
                    $('#' + platform + '-order-count').text(count)
                    // console.log(count)
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        }

        const get_sales_today = () => {
            $.ajax({
                type: 'get',
                url: `/orders/get_total_sales`,
                data: {
                    sales_today: 1
                },
                success: (response) => {
                    $('#sales-today').text(response.sales)
                    // console.log(count)
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        }
        
        const load_chart = () => {
            const month = $('select[name="month"]').val()
            const year = $('select[name="year"]').val()
            $.ajax({
                type: 'get',
                url: `/orders/get_total_sales`,
                data: {
                    month, year
                },
                success: (data) => {
                    if (myChart) {
                        myChart.destroy()
                    }

                    if (data.sales.every(value => value === 0)) {
                        $('#no-data').removeClass('d-none')
                        $('#total-sales').text('₱ 0.00')
                        return false
                    }
                    $('#no-data').addClass('d-none');

                    myChart = new Chart(ctx, {
                        type: 'pie',
                        data: {
                            labels: data.labels,
                            datasets: [{
                                label: 'Total Sales',
                                data: data.sales,
                                backgroundColor: [
                                    '#0E078F',
                                    '#F13363',
                                ],
                                borderColor: [
                                    '#0E078F',
                                    '#F13363',
                                ],
                                borderWidth: 1
                            }]
                        },
                    });

                    $('#total-sales').text(data.total_sales)
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        }

        const load_trending_tbl = () => {
            const month = $('select[name="trending_month"]').val()
            const year = $('select[name="trending_year"]').val()
            $.ajax({
                type: 'get',
                url: `/orders/get_trending_products`,
                data: {
                    month, year
                },
                success: (response) => {
                    $('#trending-items').html(response)
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        }

        $(document).on('change', '.graph-filter', function (e){
            e.preventDefault()
            load_chart()
        })

        const count_unpaid = () => {
            $.ajax({
                type: 'get',
                url: `/orders/unpaid`,
                data: {get_count: 1},
                success: (response) => {
                    $('#unpaid-order-count').text(response.count)
                    // console.log(count)
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        }

        const count_pening_dr = () => {
            $.ajax({
                type: 'get',
                url: `/pending_delivery_note/count`,
                success: (response) => {
                    $('#pending-dr-count').text(response.count)
                },
                error: (error, xhr, e) => {
                    showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                }
            })
        }
        
        $(document).on('change', '.trending-filter', function (e){
            e.preventDefault()
            load_trending_tbl()
        })

        count_orders('lazada')
        count_orders('tiktok')
        get_sales_today()
        load_chart()
        load_trending_tbl()
        count_unpaid()
        count_pening_dr()
    })
</script>
@endsection