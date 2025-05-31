<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LMS | {{ $namePage }}</title>

    <link rel="stylesheet" href="{{asset('/styles.css')}}"> {{-- ✔ CSP --}}
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback"> {{-- ✔ CSP --}}
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('/plugins/fontawesome-free/css/all.min.css')}}"> {{-- ✔ CSP --}}
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css"> {{-- ✔ CSP --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css"> {{-- ✔ CSP --}}
    <link rel="stylesheet" href="{{asset('/dist/css/adminlte.min.css')}}">

    <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" /> {{-- ✔ CSP --}}
    <link rel="stylesheet" type="text/css" href="{{ asset('/dist/css/dynamic.css.php') }}">
    @include('includes.gtag')
    <style nonce="{{ csp_nonce() }}">
        .modal{
            background-color: rgba(0,0,0,0.4)
        }

        .modal-xl {
            max-width: 80% !important;
        }

        .modal-xxl {
            max-width: 90% !important;
        }

        .select2-container{
            width: 100% !important;
        }

        .height-auto{
            height: auto;
        }

        .custom-badge-success{
            background-color: #D1EEC4 !important;
            border: 1px solid #58C266 !important;
            color: #58C266 !important;
        }

        .custom-badge-danger{
            background-color: #e6afb4 !important;
            border: 1px solid #DC3545 !important;
            color: #DC3545 !important;
        }

        .cursor-pointer{
            cursor: pointer;
        }

        .badge-orange{
            background-color: #FE662A;
            color: #fff;
        }

        .badge-blue{
            background-color: #092EC8;
            color: #fff;
        }

        .bg-erp-blue{
            background-color: #0089FF;
            color: #fff
        }

        .bg-purple{
            background-color: #A020F0;
            color: #fff;
        }

        .text-italic{
            font-style: italic
        }

        #tracker{
            max-height: 80vh;
            overflow: auto;
        }

        #loginModal .login-box{
            margin: auto;
        }

        .delivery-note-container{
            max-height: 60vh !important;
            overflow-y: auto;
        }
    </style>
    @yield('style')
</head>

<body class="sidebar-mini layout-fixed accent-olive height-auto">
    <div class="wrapper">
        @php
            $user = $group = null;
            $ldap_groups = env('LDAP_GROUPS', '');
            $allowed_groups = $ldap_groups ? explode(',', $ldap_groups) : [];
            if(Session::has('logged_user')){
                $user_data = Session::get("logged_user");
                $username = isset($user_data['username']) ? ucwords(str_replace('.', ' ', $user_data['username'])) : null;
                $user = isset($user_data['name']) ? $user_data['name'] : $username;
                $group = $user_data['user_group'];
            }
        @endphp
        <!-- Preloader -->
        <div class="preloader flex-column justify-content-center align-items-center">
            <img class="animation__shake" src="{{ asset('/images/fumaco_logo.png') }}" width="10%">
        </div>
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
                </li>
            </ul>

            <ul class="navbar-nav ml-auto">
                <li class="nav-item">
                    <a class="nav-link" href="{{ asset('/storage/LMS - User Manual.pdf') }}" target="_blank">
                        <i class="fas fa-question"></i>
                    </a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="\logout">
                        <i class="fa fa-sign-out"></i>
                    </a>
                </li>
            </ul>
        </nav>

        <!-- Main Sidebar Container -->
        <aside class="main-sidebar elevation-4 sidebar-dark-olive">
            <!-- Brand Logo -->
            <div class="container text-center">
                <h3 class="text-white font-size-3rem">LMS</h3>
            </div>

            <!-- Sidebar -->
            <div class="sidebar">
                <ul class="nav nav-pills nav-sidebar flex-column" data-widget="treeview" role="menu"
                    data-accordion="false">
                    <div class="user-panel mt-3 pb-3 mb-3 d-flex">
                        <div class="image">
                            <img src="/dist/img/avatar5.png" class="img-circle elevation-2" alt="User Image"> 
                        </div>
                        <div class="info">
                            <a href="#" class="d-block text-capitalize">{{ $user }}</a>
                        </div>
                    </div>
                    @php
                        $dashboard_pages = ['lazada_orders', 'tiktok_orders', 'orders_list'];
                    @endphp
                    <li class="nav-item {{ in_array($activePage, ['dashboard']) ? 'menu-open' : '' }}">
                        <a href="/" class="nav-link {{ in_array($activePage, ['dashboard']) ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>Dashboard</p>
                        </a>
                    </li>
                    <li class="nav-item menu-open">
                        <a href="#" class="nav-link {{ in_array($activePage, $dashboard_pages) ? 'active' : '' }}">
                            <i class="nav-icon fas fa-shopping-cart"></i>
                            <p>
                                Orders &nbsp; 
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="/orders/lazada" class="nav-link {{ in_array($activePage, ['lazada_orders']) ? 'active' : '' }}">
                                    <div class="row">
                                        <div class="col-2 p-0 pl-2 d-flex justify-content-center align-items-center">
                                            <img src='{{ asset("images/Lazada-Logo 2.png") }}' alt="" class="width-80">
                                        </div>
                                        <div class="col-10 p-0 pl-1 d-flex justify-content-start align-items-center">
                                            Lazada
                                        </div>
                                    </div>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="/orders/tiktok" class="nav-link {{ in_array($activePage, ['tiktok_orders']) ? 'active' : '' }}">
                                    <div class="row">
                                        <div class="col-2 p-0 pl-2 d-flex justify-content-center align-items-center">
                                            <img src='{{ asset("images/tiktok-logo-3.png") }}' alt="" class="width-80">
                                        </div>
                                        <div class="col-10 p-0 pl-1 d-flex justify-content-start align-items-center">
                                            Tiktok
                                        </div>
                                    </div>
                                </a>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item {{ in_array($activePage, ['pending_sales_invoice', 'pending_delivery_note', 'payment_entry']) ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ in_array($activePage, ['pending_sales_invoice', 'pending_delivery_note', 'payment_entry']) ? 'active' : '' }}">
                                <i class="nav-icon fas fa-project-diagram"></i>
                            <p>
                                ERP &nbsp; 
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="/orders/unpaid" class="nav-link {{ in_array($activePage, ['pending_sales_invoice']) ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-receipt"></i>
                                    <p>Unpaid Orders</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="/payment_entry" class="nav-link {{ in_array($activePage, ['payment_entry']) ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-wallet"></i>
                                    <p>Payment Entry</p>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="/pending_delivery_notes" class="nav-link {{ in_array($activePage, ['pending_delivery_note']) ? 'active' : '' }}">
                                    <i class="nav-icon fas fa-truck"></i>
                                    <p>Pending DR's</p>
                                </a>
                            </li>
                        </ul>
                    </li>
                    {{-- <li class="nav-item">
                        <a href="/orders/unpaid" class="nav-link {{ in_array($activePage, ['pending_sales_invoice']) ? 'active' : '' }}">
                            <i class="nav-icon fas fa-file-invoice"></i>
                            <p>Unpaid Orders</p>
                        </a>
                    </li> --}}
                    <li class="nav-item {{ in_array($activePage, ['item_list']) ? 'menu-open' : '' }}">
                        <a href="/items/list" class="nav-link {{ in_array($activePage, ['item_list']) ? 'active' : '' }}">
                            <i class="fas fa-tag nav-icon"></i>
                            <p>Products</p>
                        </a>
                    </li>
                    @if (in_array($group, $allowed_groups))
                        @php
                            $apis = [
                                [
                                    'name' => 'erp_api',
                                    'title' => 'ERP'
                                ], 
                                [
                                    'name' => 'lazada_api',
                                    'title' => 'Lazada'
                                ],
                                [
                                    'name' => 'shopee_api',
                                    'title' => 'Shopee'
                                ],
                                [
                                    'name' => 'tiktok_api',
                                    'title' => 'Tiktok'
                                ] 
                            ];
                        @endphp
                        <li class="nav-header">SETTINGS</li>
                        <li class="nav-item {{ in_array($activePage, collect($apis)->pluck('name')->toArray()) ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ in_array($activePage, collect($apis)->pluck('name')->toArray()) ? 'active' : '' }}">
                                <i class="nav-icon fas fa-cogs"></i>
                                <p>
                                    API Configuration
                                    <i class="right fas fa-angle-left"></i>
                                </p>
                            </a>
                            <ul class="nav nav-treeview">
                                @foreach ($apis as $api)
                                    <li class="nav-item">
                                        <a href="/settings/api/{{ strtolower($api['title']) }}" class="nav-link {{ $activePage == $api['name'] ? 'active' : '' }}">
                                            <i class="far fa-circle nav-icon"></i>
                                            <p>{{ $api['title'] }}</p>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                        <li class="nav-item {{ in_array($activePage, ['email']) ? 'menu-open' : null }}">
                            <a href="/settings/email/setup" class="nav-link {{ $activePage == 'email' ? 'active' : null }}">
                                <i class="fas fa-envelope nav-icon"></i>
                                <p>Email Settings</p>
                            </a>
                        </li>
                        <li class="nav-item {{ in_array($activePage, ['system']) ? 'menu-open' : null }}">
                            <a href="/settings/system" class="nav-link {{ $activePage == 'system' ? 'active' : null }}">
                                <i class="fas fa-laptop nav-icon"></i>
                                <p>System Settings</p>
                            </a>
                        </li>
                    @endif
                </ul>
                <!-- /.sidebar-menu -->
            </div>
            <!-- /.sidebar -->
        </aside>
        <!-- Content Wrapper. Contains page content -->
        <div class="content-wrapper">
            @yield('page-header')

            @if(session()->has('success'))
                <div class="callout callout-success font-responsive text-center pr-1 pl-1 pb-3 pt-3 m-2 font-size-10pt">
                    <h6 class="m-0 p-0 text-muted font-weight-bold">{{ session()->get('success') }}</h6>
                </div>
            @endif
            @if(session()->has('error'))
                <div class="callout callout-danger font-responsive text-center pr-1 pl-1 pb-3 pt-3 m-2 font-size-10pt">
                    <h6 class="m-0 p-0 text-muted font-weight-bold">{{ session()->get('error') }}</h6>
                </div>
            @endif

            @yield('content')

            <div class="modal fade" id="track-order-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
                <div class="modal-dialog" role="document">
                    <div class="modal-content text-left">
                        <div class="modal-header bg-secondary">
                            <h5 class="modal-title font-weight-bold">Track Order</h5>
                            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                            </button>
                        </div>
                        <div class="modal-body">
                            <div id="tracker"></div>
                        </div>
                    </div>
                </div>
            </div>
            <!-- /.content -->
        </div>

        <footer class="main-footer font-responsive">
            <strong>Copyright &copy; 2014-2021 <a href="https://adminlte.io">AdminLTE.io</a>.</strong>
            All rights reserved.
            <div class="float-right d-none d-sm-inline-block">
                <b>Version</b> 3.1.0
            </div>
        </footer>
        <!-- Control Sidebar -->
        <aside class="control-sidebar control-sidebar-dark">
            <!-- Control sidebar content goes here -->
        </aside>
        <!-- /.control-sidebar -->
    </div>
    <!-- ./wrapper -->

    <div class="modal fade" id="loginModal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-erp-blue">
                    <h5 class="modal-title" id="exampleModalLabel">Session Expired. Please login to continue</h5>
                </div>
                <div class="modal-body">
                    <div id="login-container" class="mx-auto text-center">
                        <div class="text-center">
                            <div class="spinner-border" role="status">
                                <span class="sr-only">Loading...</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
      

    <!-- jQuery -->
    <script src="{{asset('/plugins/jquery/jquery.min.js')}}"></script> {{-- ✔ CSP --}}
    <!-- jQuery UI 1.11.4 -->
    <script src="{{asset('/plugins/jquery-ui/jquery-ui.min.js')}}"></script> {{-- ✔ CSP --}}
    <!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->
    <script nonce="{{ csp_nonce() }}">
        $.widget.bridge('uibutton', $.ui.button)
    </script>
    <!-- Bootstrap 4 -->

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="{{asset('/plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script> {{-- ✔ CSP --}}
    <script src="{{asset('/plugins/bootstrap-notify.js')}}"></script> {{-- ✔ CSP --}}
    <script src="{{asset('/dist/js/adminlte.js')}}"></script> {{-- ✔ CSP --}}
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script> {{-- ✔ CSP --}}
    <script type="text/javascript" src="https://cdn.jsdelivr.net/momentjs/latest/moment.min.js"></script>
    <script type="text/javascript" src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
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

            @if (session()->has('error'))
                showNotification('danger', '{{ session()->get("error") }}', 'fa fa-info')
            @endif

            let is503ErrorHandled = isErrorHandled = false;
            $(document).on('ajaxError', function(event, xhr, settings, thrownError) {
				if(xhr.status == 401){
                    $('#loginModal').modal({
                        backdrop: 'static',
                        keyboard: false
                    });
                    $.ajax({
                        type: 'get',
                        url: `/login`,
                        success: (response) => {
                            $('.preloader').addClass('d-none')
                            $("#loginModal").modal('show')
                            $('#login-container').html(response)
                        },
                        error: (error, xhr, e) => {
                            if (!isErrorHandled) {
                                isErrorHandled = true;
                                showNotification("danger", 'An error occured. Please try again.', "fa fa-info")

                                setTimeout(() => {
                                    isErrorHandled = false;
                                }, 10000);
                            }
                        }
                    })
				}else if (xhr.status == 503){
                    if (!is503ErrorHandled) {
                        is503ErrorHandled = true;
                        showNotification('danger', xhr.responseJSON.message || 'Service Unavailable. Please try again later.', 'fa fa-info');

                        setTimeout(() => {
                            is503ErrorHandled = false;
                        }, 10000);
                    }
                }
			})

            $(document).on('click', '.track-order', function(e){
                e.preventDefault()
                const id = $(this).data('id')
                const platform = $(this).data('platform')
                $.ajax({
                    type: 'get',
                    url: `/orders/track/${platform}/${id}`,
                    success: (response) => {
                        $('#track-order-modal').modal('show')
                        $('#tracker').html(response)
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                    }
                })
            })
        })
    </script>
    @yield('script')
</body>

</html>