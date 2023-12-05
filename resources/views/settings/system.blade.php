@extends('layout', [
    'namePage' => 'System Settings',
    'activePage' => 'system',
    'user' => isset($user) ? $user : ''
])

@section('page-header')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">System Settings</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item active text-capitalize">System Settings</li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection
@section('content')
<!-- Main content -->
<section class="content">
    <div class="row">
        <div class="col-6">
            <div class="container">
                <div class="card card-outline card-success">
                    <div class="card-header">
                        <label>Login Logs</label>
                    </div>
                    <div class="card-body p-0">
                        <div id="login-logs" class="container-fluid"></div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6">
            <div class="container">
                <div class="card card-outline card-primary">
                    <div class="card-header">
                        <label>Locked Users</label>
                    </div>
                    <div class="card-body p-0">
                        <div id="locked-users" class="container-fluid"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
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

            const getLockedUsers = (page = 1) => {
                $.ajax({
                    type: 'get',
                    url: `/settings/system/locked-users?page=${page}`,
                    success: (response) => {
                        $('#locked-users').html(response)
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                    }
                })
            }

            const getLoginLogs = (page = 1) => {
                $.ajax({
                    type: 'get',
                    url: `/settings/system/login-logs?page=${page}`,
                    success: (response) => {
                        $('#login-logs').html(response)
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                    }
                })
            }

            getLoginLogs()
            getLockedUsers()

            $(document).on('click', '#login-logs-pagination a', function(e){
				e.preventDefault();
				const page = $(this).attr('href').split('page=')[1];
				getLoginLogs(page);
			});

            $(document).on('click', '#locked-users-pagination a', function(e){
				e.preventDefault();
				const page = $(this).attr('href').split('page=')[1];
				getLockedUsers(page);
			});

            $(document).on('submit', '.lockout-form', function (e){
                e.preventDefault()
                const form = $(this)
                $.ajax({
                    type: 'post',
                    url: `/settings/system/unlock-account`,
                    data: form.serialize(),
                    success: (response) => {
                        getLockedUsers()
                        $('.modal').modal('hide')
                        showNotification("success", response.message, "fa fa-info")
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                    }
                })
            })
        })
    </script>
@endsection