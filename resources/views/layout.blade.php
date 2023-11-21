<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LMS | {{ $namePage }}</title>

    <link rel="stylesheet" href="{{asset('/styles.css')}}">
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('/plugins/fontawesome-free/css/all.min.css')}}">
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link rel="stylesheet" href="{{asset('/dist/css/adminlte.min.css')}}">

    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    @yield('style')
</head>

<body class="sidebar-mini layout-fixed accent-olive" style="height: auto;">
    <div class="wrapper">
        @php
            $user = $group = null;
            $ldap_groups = env('LDAP_GROUPS', '');
            $allowed_groups = $ldap_groups ? explode(',', $ldap_groups) : [];
            if(Session::has('logged_user')){
                $user_data = Session::get("logged_user");
                $user = str_replace('@fumaco.local', null, $user_data['username']);
                $user = str_replace('.', ' ', $user);
                $group = $user_data['user_group'];
            }
        @endphp
        <!-- Preloader -->
        <div class="preloader flex-column justify-content-center align-items-center">
            <img class="animation__shake" src="{{asset('/images/fumaco_logo.png')}}" width="10%">
        </div>
        <nav class="main-header navbar navbar-expand navbar-white navbar-light">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link" data-widget="pushmenu" href="#" role="button"><i class="fas fa-bars"></i></a>
                </li>
            </ul>

            <ul class="navbar-nav ml-auto">
        
                <li class="nav-item">
                    <a class="nav-link" data-widget="fullscreen" href="#" role="button">
                        <i class="fas fa-expand-arrows-alt"></i>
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
                <h3 class="text-white" style="font-size: 3rem">LMS</h3>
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
                            <a href="#" class="d-block" style="text-transform: capitalize">{{ $user.' - '.$group }}</a>
                        </div>
                    </div>
                    <li class="nav-item {{ in_array($activePage, ['dashboard']) ? 'menu-open' : '' }}">
                        <a href="#" class="nav-link {{ in_array($activePage, ['dashboard']) ? 'active' : '' }}">
                            <i class="nav-icon fas fa-tachometer-alt"></i>
                            <p>
                                Dashboard
                                <i class="right fas fa-angle-left"></i>
                            </p>
                        </a>
                        <ul class="nav nav-treeview">
                            <li class="nav-item">
                                <a href="/" class="nav-link {{ in_array($activePage, ['dashboard']) ? 'active' : '' }}">
                                    <i class="far fa-circle nav-icon"></i>
                                    <p>Order List</p>
                                </a>
                            </li>
                        </ul>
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
                                    'name' => 'movider_api',
                                    'title' => 'Movider'
                                ]
                            ];
                        @endphp
                        <li class="nav-header">SETTINGS</li>
                        <li class="nav-item {{ in_array($activePage, collect($apis)->pluck('name')->toArray()) ? 'menu-open' : '' }}">
                            <a href="#" class="nav-link {{ in_array($activePage, collect($apis)->pluck('name')->toArray()) ? 'active' : '' }}">
                                <i class="nav-icon fas fa-tachometer-alt"></i>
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
                                            <p>{{ $api['title'] == 'Movider' ? 'Movider (SMS)' : $api['title'] }}</p>
                                        </a>
                                    </li>
                                @endforeach
                                {{-- <li class="nav-item">
                                    <a href="/settings/api/erp" class="nav-link {{ $activePage == 'erp_api' ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>ERP</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="/settings/api/lazada" class="nav-link {{ $activePage == 'lazada_api' ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Lazada</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="/settings/api/movider" class="nav-link {{ $activePage == 'movider_api' ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Movider</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="/settings/api/shopee" class="nav-link {{ $activePage == 'shopee_api' ? 'active' : '' }}">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Shopee</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="/settings/api/tiktok" class="nav-link {{ $activePage == 'tiktok_api' ? 'active' : '' }}"">
                                        <i class="far fa-circle nav-icon"></i>
                                        <p>Tiktok</p>
                                    </a>
                                </li> --}}
                            </ul>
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
                <div class="callout callout-success font-responsive text-center pr-1 pl-1 pb-3 pt-3 m-2" style="font-size: 10pt;">
                    {{ session()->get('success') }}
                </div>
            @endif
            @if(session()->has('error'))
                <div class="callout callout-danger font-responsive text-center pr-1 pl-1 pb-3 pt-3 m-2" style="font-size: 10pt;">
                    {{ session()->get('error') }}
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

    <!-- jQuery -->
    <script src="{{asset('/plugins/jquery/jquery.min.js')}}"></script>
    <!-- jQuery UI 1.11.4 -->
    <script src="{{asset('/plugins/jquery-ui/jquery-ui.min.js')}}"></script>
    <!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->
    <script>
        $.widget.bridge('uibutton', $.ui.button)
    </script>
    <!-- Bootstrap 4 -->


    <script src="{{asset('/plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script>
    <script src="{{asset('/plugins/bootstrap-notify.js')}}"></script>
    <script src="{{asset('/dist/js/adminlte.js')}}"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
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

            $(document).on('click', '.track-order', function(e){
                e.preventDefault()
                const id = $(this).data('id')
                $.ajax({
                    type: 'get',
                    url: `/orders/track/${id}`,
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