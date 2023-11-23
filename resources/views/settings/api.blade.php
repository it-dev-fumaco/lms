@extends('layout', [
    'namePage' => ucwords($platform) . ' API',
    'activePage' => $platform .'_api',
    'user' => isset($user) ? $user : ''
])

@section('page-header')
<div class="content-header">
    <div class="container-fluid">
        <div class="row mb-2">
            <div class="col-sm-6">
                <h1 class="m-0">API Configuration</h1>
            </div><!-- /.col -->
            <div class="col-sm-6">
                <ol class="breadcrumb float-sm-right">
                    <li class="breadcrumb-item"><a href="#">Home</a></li>
                    <li class="breadcrumb-item"><a href="#">API Configuration</a></li>
                    <li class="breadcrumb-item active text-capitalize">{{ $platform }}</li>
                </ol>
            </div><!-- /.col -->
        </div><!-- /.row -->
    </div><!-- /.container-fluid -->
</div>
@endsection
@section('content')
<!-- Main content -->
<section class="content">
    @if(session()->has('success'))
        <div class="row">
            <div class="col">
                <div class="alert alert-success alert-dismissible fade show text-center" role="alert">
                    {!! session()->get('success') !!}
                </div>
            </div>
        </div>
    @endif
    @if(session()->has('error'))
        <div class="row">
            <div class="col">
                <div class="alert alert-danger alert-dismissible fade show text-center" role="alert">
                    {!! session()->get('error') !!}
                </div>
            </div>
        </div>
    @endif
    <div class="row">
        <div class="col-md-6">
            <form action="/settings/api/{{ $platform }}" method="post">
                @csrf
                <div class="card card-info">
                    <div class="card-header">
                        <h3 class="card-title"><span class="text-capitalize">{{ $platform }}</span> API</h3>
                    </div>
                    <div class="card-body">
                        <div class="form-group">
                            <label for="inputClientCompany">Base URL</label>
                            <input type="text" name="BASE_URL" class="form-control" value="{{ config($platform.'.base_url') }}">
                        </div>
                        <div class="form-group">
                            <label for="inputProjectLeader">Callback URL</label>
                            <input type="text" name="CALLBACK_URL" class="form-control" value="{{ config($platform.'.callback_url') }}">
                        </div>
                        <div class="form-group">
                            <label for="inputProjectLeader">API Key</label>
                            <input type="text" name="API_KEY" class="form-control" value="{{ config($platform.'.app_key') }}">
                        </div>
                        <div class="form-group">
                            <label for="inputProjectLeader">Secret Key</label>
                            <input type="password" name="CLIENT_ID" class="form-control" value="{{ config($platform.'.secret_key') }}">
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> SAVE</button>
                    </div>
                </div>
            </form>
        </div>
    
        @if ($platform === 'lazada')
            <div class="col-6">
                <form action="/settings/generate_access_token/lazada" id="generate-token-form" method="post">
                    @csrf
                    <div class="card card-info">
                        <div class="card-header">
                            <h3 class="card-title">Generate Lazada Access Token</h3>
                        </div>
                        <div class="card-body">
                            <label>Authentication Code</label>
                            <input type="text" name="auth_code" class="form-control" value="" required>
                            <small>
                                To generate an authentication code, click this <a href="https://auth.lazada.com/oauth/authorize?response_type=code&force_auth=true&redirect_uri={{ config($platform.'.callback_url') }}/&client_id={{ config($platform.'.app_key') }}" target="_blank">link</a>.
                            </small>
                        </div>
                        <div class="card-footer">
                            <button type="submit" class="btn btn-primary">Generate Access Token</button>
                        </div>
                    </div>
                </form>
            </div>
        @endif

        @if ($platform === 'movider')
            <div class="col-6">
                <form action="/settings/generate_access_token/lazada" id="generate-token-form" method="post">
                    @csrf
                    <div class="card card-info">
                        <div class="card-header">
                            <h3 class="card-title">Movider Balance</h3>
                        </div>
                        <div class="card-body">
                            <span>Current Movider Balance: $ <span id="movider-balance"></span></span> <br>
                            <small>
                                <a href="#" id="get-movider-balance"><i class="fa fa-refresh"></i> Refresh</a>
                            </small>
                        </div>
                    </div>
                </form>
            </div>
        @endif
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

        $(document).on('submit', '#generate-token-form', function (e){
            e.preventDefault()

            const form = $(this)

            $.ajax({
                type: 'post',
                url: form.attr('action'),
                data: form.serialize(),
                success: function(response){
                    showNotification("success", response.message, "fa fa-info")
                },
                error: (error, xhr, e) => {
                    showNotification("danger", error.responseJSON.message, "fa fa-info")
                }
            });
        })

        @if ($platform === 'movider')
            const getMoviderBalance = () => {
                $.ajax({
                    type: 'get',
                    url: '/settings/api/movider/balance',
                    success: (response) => {
                        $('#movider-balance').text(response.amount)
                        $('#movider-balance-last-check').text(response.date)
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", error.responseJSON.message, "fa fa-info")
                    }
                });
            }

            getMoviderBalance()
            $(document).on('click', '#get-movider-balance', function (e) {
                e.preventDefault()
                getMoviderBalance()
            })
        @endif
    })
</script>
    
@endsection