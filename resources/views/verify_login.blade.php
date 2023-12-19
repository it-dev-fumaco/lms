@extends('login_layout')
@php
    $username = Session::get('logged_user.username');
    $username = str_replace('local', 'com', $username);
    // Split the email address into username and domain
    list($username, $domain) = explode('@', $username);
    // Replace the middle part of the username with asterisks
    $maskedUsername = substr_replace($username, str_repeat('*', strlen($username) - 2), 1, -1);
    // Concatenate the masked username and the domain to get the masked email address
    $maskedEmail = $maskedUsername . '@' . $domain;
@endphp
@section('content')
    <form action="/login/verify" method="post">
        @csrf
        <h5 class="font-weight-bold text-center mb-3">OTP Verification</h5>
        <p class="text-center d-block mb-3">Please enter the code that was sent to <b>{{ $maskedEmail }}</b></p>
        <div class="input-group mb-3">
            <input type="text" name="otp" class="form-control" placeholder="OTP" required>
            <div class="input-group-append">
                <div class="input-group-text">
                    <span class="fas fa-mobile"></span>
                </div>
            </div>
        </div>
        @if ($errors->any())
            <div class="input-group mb-2">
                @foreach ($errors->all() as $error)
                    <small class="text-danger">* {{ $error }}</small> <br>
                @endforeach
            </div>
        @endif
        <div class="row">
            <div class="col-12">
                <button type="submit" class="btn btn-primary btn-block text-uppercase">Verify</button>
                <div class="d-block text-center mt-2 mb-1">
                    <a href="#" class="font-weight-bold" data-toggle="modal" data-target="#resend-otp-modal">Resend OTP <i class="fas fa-caret-right"></i></a>
                </div>
            </div>
            <!-- /.col -->
        </div>
    </form>

    <div class="modal fade" id="resend-otp-modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exampleModalLabel">Resend OTP</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body text-center">
                    <span>Resend OTP to <b>{{ $maskedEmail }}</b>?</span>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary send-otp" data-recipient="{{ $username }}">Resend</button>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('style')
    <style>
        a{
            cursor: pointer;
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

            const sendOTP = (recipient) => {
                $.ajax({
                    type: 'get',
                    url: `/login/send_otp/${recipient}`,
                    success: (response) => {
                        $('.modal').modal('hide')
                        showNotification("success", 'OTP has been sent. Please check your email.', "fa fa-info")
                    },
                    error: (error, xhr, e) => {
                        showNotification("danger", 'An error occured. Please try again.', "fa fa-info")
                    }
                })
            }
            
            $(document).on('click', '.send-otp', function (e){
                e.preventDefault()
                const recipient = $(this).data('recipient')
                sendOTP(recipient)
            })
        })
    </script>
@endsection