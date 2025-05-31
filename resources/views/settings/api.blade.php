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
    <div class="container-fluid">
        <form action="/settings/api/{{ $platform }}" method="post">
            @csrf
            <div class="card card-info">
                <div class="card-header">
                    <h3 class="card-title"><span class="text-capitalize">{{ $platform }}</span> API</h3>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-6">
                            <label>API Settings</label>
                            <hr>
                            <div class="form-group">
                                <label for="inputClientCompany">Base URL</label>
                                <input type="text" name="BASE_URL" class="form-control" value="{{ config($platform.'.base_url') }}">
                            </div>
                            <div class="form-group">
                                <label for="inputProjectLeader">Callback URL</label>
                                <input type="text" name="CALLBACK_URL" class="form-control" value="{{ config($platform.'.callback_url') }}">
                            </div>
                            <div class="form-group">
                                <label for="inputProjectLeader">Client ID</label>
                                <input type="text" name="CLIENT_ID" class="form-control" value="{{ config($platform.'.client_id') }}">
                            </div>
                            <div class="form-group">
                                <label for="inputProjectLeader">API Key</label>
                                <input type="text" name="API_KEY" class="form-control" value="{{ config($platform.'.app_key') }}">
                            </div>
                            <div class="form-group">
                                <label for="inputProjectLeader">Secret Key</label>
                                <input type="password" name="SECRET_KEY" class="form-control" value="{{ config($platform.'.secret_key') }}">
                            </div>
                        </div>
                        @if ($platform != 'erp')
                            <div class="col-6">
                                <div class="container-fluid d-flex justify-content-between align-items-center">
                                    <label>Auto-Confirm Orders</label>
                                    <label class="switch my-auto">
                                        <input type="checkbox" class="toggle" name="auto_confirm" value="{{ config($platform.'.auto_confirm') }}" {{ config($platform.'.auto_confirm') ? 'checked' : null }}/>
                                        <span class="slider round"></span>
                                    </label>
                                </div>
                                <div class="container-fluid mt-2">
                                    <div class="form-group">
                                        <span style="font-size: 11pt;">Confirmation Delay (hours)</span>
                                        <input type="text" name="confirmation_delay" class="form-control my-2" value="{{ config($platform.'.confirmation_delay') }}">
                                    </div>
                                </div>
                                <div class="container-fluid mt-2 d-flex justify-content-between align-items-center">
                                    <label>Auto-Cancel Orders</label>
                                    <label class="switch my-auto">
                                        <input type="checkbox" class="toggle" name="auto_cancel" value="{{ config($platform.'.auto_cancel') }}" {{ config($platform.'.auto_cancel') ? 'checked' : null }}/>
                                        <span class="slider round"></span>
                                    </label>
                                </div>
                                <div class="container-fluid mt-2 d-flex justify-content-between align-items-center">
                                    <small class="text-italic">Note: This is to automatically cancel ERP Documents (Sales Order, Delivery Note, Packing Slip, and Sales Invoice) after the client cancels their order</small>
                                </div>
                            </div>
                        @else
                            <div class="col-6">
                                <div class="container-fluid">
                                    <div class="form-group">
                                        <div class="form-group d-flex justify-content-between align-items-center">
                                            <label>Payment Entry Generation</label>
                                            <label class="switch my-auto">
                                                <input type="checkbox" class="toggle" name="enable_payment_entry" {{ config($platform.'.enable_payment_entry') ? 'checked' : null }}/>
                                                <span class="slider round"></span>
                                            </label>
                                        </div>
                                        <hr>
                                        @php
                                            $frequency = ['Daily', 'Weekly', 'Monthly', 'Custom'];
                                        @endphp
                                        <div class="form-group">
                                            <label for="frequency">Frequency</label>
                                            <select name="frequency" class="form-control" required>
                                                @foreach ($frequency as $value)
                                                    <option value="{{ $value }}" {{ config($platform.'.payment_entry_frequency') == $value ? 'selected' : null }}>{{ $value }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div id="payment-entry-custom-frequency" class="form-group">
                                            <label for="frequency">Generate Payment Entry Every __  Days:</label>
                                            <input type="text" name="custom_frequency" class="form-control" placeholder="Specify Number of Days..." value="{{ config($platform.'.custom_frequency') }}">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="card-footer">
                    <div class="d-flex flex-row justify-content-between">
                        <button type="submit" class="btn btn-primary mr-auto"><i class="fas fa-save"></i> SAVE</button>
                        @if ($platform === 'lazada')
                        <a href="https://auth.lazada.com/oauth/authorize?response_type=code&force_auth=true&redirect_uri={{ config($platform.'.callback_url') }}/&client_id={{ config($platform.'.app_key') }}" class="btn btn-secondary"><i class="fas fa-unlock"></i> Generate Access Token</a>
                        @endif
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<style>
    .switch {
        position: relative;
        display: inline-block;
        width: 30px;
        height: 16px;
    }

    .switch input { 
        opacity: 0;
        width: 0;
        height: 0;
    }

    .slider {
        position: absolute;
        cursor: pointer;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background-color: #ccc;
        -webkit-transition: .4s;
        transition: .4s;
    }

    .slider:before {
        position: absolute;
        content: "";
        height: 10px;
        width: 10px;
        left: 3px;
        bottom: 3px;
        background-color: white;
        -webkit-transition: .4s;
        transition: .4s;
    }

    input:checked + .slider {
        background-color: #2196F3;
    }

    input:focus + .slider {
        box-shadow: 0 0 1px #2196F3;
    }

    input:checked + .slider:before {
        -webkit-transform: translateX(16px);
        -ms-transform: translateX(16px);
        transform: translateX(16px);
    }

    /* Rounded sliders */
    .slider.round {
        border-radius: 34px;
    }

    .slider.round:before {
        border-radius: 50%;
    }
</style>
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

        const check_payment_entry_frequency = () => {
            if($('select[name="frequency"]').val() == 'Custom'){
                $('#payment-entry-custom-frequency').slideDown('fast');
            }else{
                $('#payment-entry-custom-frequency').slideUp('fast');
            }
        }

        check_payment_entry_frequency()

        $(document).on('change', 'select[name="frequency"]', function (e){
            check_payment_entry_frequency()
        })
    })
</script>
    
@endsection