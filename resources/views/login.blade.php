@extends('login_layout')

@section('content')
    <ul class="d-none nav nav-tabs" id="myTab" role="tablist">
        <li class="nav-item">
            <a class="nav-link active" id="login-ctrl" data-toggle="tab" href="#login-tab" role="tab" aria-controls="login-tab" aria-selected="true">Login</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" id="verify-ctrl" data-toggle="tab" href="#verify-tab" role="tab" aria-controls="verify-tab" aria-selected="false">Verify</a>
        </li>
    </ul>
    <div class="tab-content" id="tab-container">

        <!-- Login Tab -->
        <div class="tab-pane fade show active position-relative" id="login-tab" role="tabpanel" aria-labelledby="login-tab">
            <div id="login-overlay" class="container d-none justify-content-center align-items-center w-100 h-100 position-absolute top-0 right-0">
                <div class="spinner-border" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
            </div>
            <form action="/login" method="post" id="login-form">
                @csrf
                @if(session('error'))
                <small class="text-danger">* {{ session('error') }}</small>
                @endif
                <div id="timer-container" class="d-none mb-3">
                    <span class="text-danger">
                        * Your account is temporarily locked due to several failed login attempts. Try again later, and if you still have trouble, contact your System Administrator
                    </span>
                </div>
                <div class="input-group mb-3">
                    <input type="text" name="email" class="form-control" placeholder="Email" required>
                    <div class="input-group-append">
                        <div class="input-group-text">
                            <span class="fas fa-envelope"></span>
                        </div>
                    </div>
                </div>
                {{-- <div class="input-group mb-3">
                    <input type="password" name="password" class="form-control" placeholder="Password" required>
                    <div class="input-group-append">
                        <div class="input-group-text">
                            <span class="fas fa-lock"></span>
                        </div>
                    </div>
                </div> --}}
                @if ($errors->any())
                    <div class="input-group mb-2">
                        @foreach ($errors->all() as $error)
                            <small class="text-danger">* {{ $error }}</small> <br>
                        @endforeach
                    </div>
                @endif
                <span id="login-error" class="text-danger d-none font-size-10pt"></span>
                <div class="row">
                    <div class="col-12">
                        <button type="submit" id="submit-btn" class="btn btn-primary btn-block">
                            SIGN IN
                        </button>
                        <small id="countdown"></small>
                    </div>
                </div>
            </form>
        </div>

        <!-- Verify Tab -->
        <div class="tab-pane fade position-relative" id="verify-tab" role="tabpanel" aria-labelledby="verify-tab">
            <div id="verify-overlay" class="container d-none justify-content-center align-items-center w-100 h-100 position-absolute top-0 right-0">
                <div class="spinner-border" role="status">
                    <span class="sr-only">Loading...</span>
                </div>
            </div>
            <form id="verify-form" action="/login/verify" method="post">
                @csrf
                <h5 class="font-weight-bold text-center text-dark mb-3">OTP Verification</h5>
                <p class="text-center d-block mb-3">Please enter the code that was sent to <b class="user-email"></b></p>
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
                </div>
            </form>
        </div>
    </div>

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
                    <span>Resend OTP to <b class="user-email"></b>?</span>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary send-otp recipient" data-recipient="">Resend</button>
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

            const clearLockout = (lockoutKey) => {
                $.ajax({
                    url: `/clear_lockout/${lockoutKey}`,
                    type: 'GET',
                    dataType: 'json',
                    success: (data) => {
                        console.log('cleared!');
                    },
                    error: (error) => {
                        showNotification("danger", 'An error occured. Please refresh the page and try again.', "fa fa-info")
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
                        showNotification("danger", 'An error occured. Please refresh the page and try again.', "fa fa-info")
                    }
                })
            }

            const fetchRemainingTime = (lockoutKey) => {
                $.ajax({
                    url: `/get_lockout_remaining_time/${lockoutKey}`,
                    type: 'GET',
                    dataType: 'json',
                    success: (data) => {
                        const { remaining_time } = data
                        if(data.locked_out){
                            $('#submit-btn').attr('disabled', true)
                            $('#timer-container').removeClass('d-none')
                            var countdownTime = remaining_time * 1000

                            var targetDate = new Date().getTime() + countdownTime

                            var countdownInterval = setInterval(function() {
                                var currentDate = new Date().getTime()

                                var timeRemaining = targetDate - currentDate

                                var minutes = Math.floor(timeRemaining / (1000 * 60))
                                var seconds = Math.floor((timeRemaining % (1000 * 60)) / 1000)

                                $('#countdown').html(`Time Remaining: (${minutes}m ${seconds}s)`)

                                if (timeRemaining <= 0) {
                                    $('#countdown').addClass('d-none')
                                    clearInterval(countdownInterval)
                                    clearLockout(lockoutKey)
                                    $('#timer-container').addClass('d-none')
                                    $('#submit-btn').attr('disabled', false)
                                }
                            }, 1000);
                        }
                    },
                    error: (error) => {
                        console.error('Error fetching remaining time:', error);
                    }
                });
            }

            $(document).on('submit', '#login-form', function (e){
                e.preventDefault()
                const form = $(this)
                $('#login-overlay').removeClass('d-none').addClass('d-flex')
                $.ajax({
                    url: `/login`,
                    type: 'post',
                    data: form.serialize(),
                    success: (data) => {
                        $('#login-overlay').addClass('d-none').removeClass('d-flex')

                        if(data.locked){
                            fetchRemainingTime(data.locked)
                        }

                        if(!data.success){
                            let err_message = typeof data.message === "undefined" ? 'An error occured. Please refresh the page and try again.' : data.message
                            // showNotification('danger', err_message, 'fa fa-info')
                            $('#login-error').removeClass('d-none').text(err_message)
                            return false
                        }
                        $('#login-error').addClass('d-none').text('')

                        const username = data.user

                        $('.recipient').attr('data-recipient', username.split('@')[0])
                        $('.user-email').text(username.replace(/(?<=.).(?=[^@]*?@)/g, '*').replace('local', 'com'))
                        $('#login-tab').removeClass('show').removeClass('active')
                        $('#verify-tab').addClass('show').addClass('active')
                    },
                    error: (error, xhr, system) => {
                        let err_message = typeof xhr.error === "undefined" ? 'An error occured. Please refresh the page and try again.' : xhr.error
                        $('#login-error').removeClass('d-none').text(err_message)
                        $('#login-overlay').addClass('d-none').removeClass('d-flex')
                    }
                })
            })

            $(document).on('submit', '#verify-form', function (e){
                e.preventDefault()
                const form = $(this)
                $('#verify-overlay').removeClass('d-none').addClass('d-flex')
                $.ajax({
                    url: `/login/verify`,
                    type: 'post',
                    data: form.serialize(),
                    success: (data) => {
                        $('#verify-overlay').addClass('d-none').removeClass('d-flex')
                        if(!data.success){
                            let err_message = typeof data.message === "undefined" ? 'An error occured. Please refresh the page and try again.' : data.message
                            showNotification('danger', err_message, 'fa fa-info')
                            return false
                        }

                        location.reload()
                        showNotification('success', "Verified!", 'fa fa-info')
                    },
                    error: (error, xhr, system) => {
                        let err_message = typeof xhr.error === "undefined" ? 'An error occured. Please refresh the page and try again.' : xhr.error
                        showNotification('danger', err_message, 'fa fa-info')
                        $('#verify-overlay').addClass('d-none').removeClass('d-flex')
                    }
                })
            })
            
            $(document).on('click', '.send-otp', function (e){
                e.preventDefault()
                const recipient = $(this).data('recipient')
                sendOTP(recipient)
            })
        });
    </script>
@endsection