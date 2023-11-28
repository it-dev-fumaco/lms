@extends('layout', [
    'namePage' => 'Email Setup',
    'activePage' => 'email',
    'user' => isset($user) ? $user : ''
])

@section('page-header')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">Email Settings</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item"><a href="#">Email Settings</a></li>
                    <li class="breadcrumb-item active text-capitalize">Email Setup</li>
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
        <div class="col-8">
            <form action="/settings/email/setup" method="post">
                @csrf
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title">Email Setup</h3>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="inputClientCompany">Mailer</label>
                                    <input type="text" name="MAIL_MAILER" class="form-control" value="{{ config('mail.mailers.smtp.transport') }}">
                                </div>
                                <div class="form-group">
                                    <label for="inputProjectLeader">Host</label>
                                    <input type="text" name="MAIL_HOST" class="form-control" value="{{ config('mail.mailers.smtp.host') }}">
                                </div>
                                <div class="form-group">
                                    <label for="inputProjectLeader">Port</label>
                                    <input type="text" name="MAIL_PORT" class="form-control" value="{{ config('mail.mailers.smtp.port') }}">
                                </div>
                                <div class="form-group">
                                    <label for="inputProjectLeader">Encryption</label>
                                    <input type="text" name="MAIL_ENCRYPTION" class="form-control" value="{{ config('mail.mailers.smtp.encryption') }}">
                                </div>
                            </div>
                            <div class="col-6">
                                <div class="form-group">
                                    <label for="inputProjectLeader">Username</label>
                                    <input type="text" name="MAIL_USERNAME" class="form-control" value="{{ config('mail.mailers.smtp.username') }}">
                                </div>
                                <div class="form-group">
                                    <label for="inputClientCompany">Password</label>
                                    <input type="password" name="MAIL_PASSWORD" class="form-control" value="{{ config('mail.mailers.smtp.password') }}">
                                </div>
                                <div class="form-group">
                                    <label for="inputProjectLeader">Sender Address</label>
                                    <input type="text" name="MAIL_FROM_ADDRESS" class="form-control" value="{{ config('mail.mailers.smtp.from.address') }}">
                                </div>
                                <div class="form-group">
                                    <label for="inputProjectLeader">Sender Name</label>
                                    <input type="text" name="MAIL_FROM_NAME" class="form-control" value="{{ config('mail.mailers.smtp.from.name') }}">
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <div class="d-flex flex-row justify-content-between">
                            <button type="submit" class="btn btn-primary mr-auto"><i class="fas fa-save"></i> SAVE</button>
                        </div>
                    </div>
                </div>
            </form>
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
    })
</script>
    
@endsection