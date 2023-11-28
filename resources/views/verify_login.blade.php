@extends('login_layout')
@php
    $username = Session::get('logged_user.username');
    $username = str_replace('local', 'com', $username);
    // $mobile = Session::get('logged_user.mobile');
@endphp
@section('content')
    <form action="/login/verify" method="post">
        @csrf
        <div class="input-group mb-3">
            <label class="text-center">An OTP has been sent to your mobile number</label>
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
                <button type="submit" class="btn btn-primary btn-block">Verify</button>
            </div>
            <!-- /.col -->
        </div>
        <small>* Didn't receive an email? <a href="#" data-toggle="modal" data-target="#resend-otp-modal">&nbsp;<i class="fa fa-refresh font-size-8pt"></i> Resend OTP</a></small> <br>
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
                    <span>Resend OTP?</span>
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
                        showNotification("success", 'OTP sent!.', "fa fa-info")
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