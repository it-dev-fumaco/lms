@extends('layout', [
    'namePage' => 'Dashboard',
    'activePage' => 'dashboard',
    'user' => isset($user) ? $user : ''
])

@section('page-header')
<div class="content-header pb-2">
    <div class="container-fluid pl-2 pr-2">
        <div class="row">
            <div class="col-sm-6">
                <h3 class="m-0 text-uppercase">Order List</h3>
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
    <div class="container-fluid">
        <div class="p-2">
            <div class="row mb-2">
                <div class="col-6 col-md-3">
                    <select id="laz-statuses" class="form-control">
                        <option value="">- Select a Status -</option>
                        <option value="">Select All</option>
                        <option value="pending">Pending</option>
                        <option value="packed">Packed</option>
                        <option value="ready_to_ship">Ready to Ship</option>
                        <option value="shipped">Shipped</option>
                        <option value="delivered">Delivered</option>
                        <option value="canceled">Canceled</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <div class="input-group">
                        <input type="text" name="search_string" class="form-control" placeholder="Search Order Number...">
                        <div class="input-group-append">
                            <button id="search-order" class="btn btn-secondary" type="button"><i class="fas fa-search"></i></button>
                        </div>
                    </div>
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

        const loadLazOrders = (page = 1) => {
            const status = $('#laz-statuses option:selected').val()
            const order_number = $('input[name="search_string"]').val()
            $.ajax({
                type: 'GET',
                url: '/orders/lazada',
                data: {
                    page, status, order_number
                },
                success: function(response){
                    $('#orders').html(response)
                },
                error: (error, xhr, e) => {
                    console.log(error)
                    showNotification("danger", 'An error occured while loading lazada orders.', "fa fa-info")
                }
            });
        }

        @if (session()->has('error'))
            showNotification("danger", "{{ session()->get('error') }}", "fa fa-info")
        @endif

        loadLazOrders()

        $(document).on('click', '#orders-pagination a', function (e){
            e.preventDefault()
            if($(this).data('disabled')){
                return
            }

            const action = $(this).data('action')
            const current_page = $('#orders-pagination').data('current-page')
            const last_page = $('#orders-pagination').data('last-page')

            const actions = {
                first: 1,
                prev: current_page - 1,
                next: current_page + 1,
                last: last_page
            }

            loadLazOrders(actions[action])
        })

        $(document).on('change', '#laz-statuses', function (e){
            e.preventDefault()

            loadLazOrders()
        })

        $(document).on('click', '#search-order', function (e){
            e.preventDefault()

            loadLazOrders()
        })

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
                    showNotification("danger", 'An error occured while loading lazada orders.', "fa fa-info")
                }
            })
        })
    })
</script>
@endsection