@extends('layout', [
    'namePage' => 'Pending Delivery Notes',
    'activePage' => 'pending_delivery_note'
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
                <h3 class="m-0 text-uppercase">Pending Delivery Notes</h3>
            </div><!-- /.col -->
            <div class="col-sm-6 font-responsive">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item active"><a href="/">Pending Delivery Notes</a></li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection
@section('content')
<div class="tab-content p-3">
    <div class="tab-pane active show" id="custom-all" role="tabpanel" aria-labelledby="all-tab">
        {{-- <div class="card pt-2 pb-2 mt-1 mb-2 card-info card-outline">
            <div class="d-flex flex-row text-uppercase font-weight-bold">
                <div class="col text-center">Reference No.</div>
                <div class="col text-center">SO Reference No.</div>
                <div class="col text-center">Customer</div>
                <div class="col text-center">Actions</div>
            </div>
        </div> --}}
        <div class="card">
            <div class="card-body">
                <div id="delivery-notes">
                    <div class="container text-center align-middle mt-3">
                        <div class="spinner-border" role="status">
                            <span class="sr-only">Loading...</span>
                        </div>
                    </div>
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

            const load = (page = 1) => {
                $.ajax({
                    type: 'get',
                    url: '/pending_delivery_notes',
                    data: {
                        page
                    },
                    success: (response) => {
                        $('#delivery-notes').html(response)
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", error, "fa fa-info")
                    }
                })
            }

            load()

            $(document).on('click', '#tbl-pagination a', function(e){
                e.preventDefault();
                const page = $(this).attr('href').split('page=')[1];
                load(page);
            })
        })
    </script>
@endsection