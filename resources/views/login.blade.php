@extends('login_layout')

@section('content')
    <form action="/login" method="post">
        @csrf
        @if(session('error'))
        <small class="text-danger">* {{ session('error') }}</small>
        @endif
        <div class="input-group mb-3">
            <input type="text" name="email" class="form-control" placeholder="Email" required>
            <div class="input-group-append">
                <div class="input-group-text">
                    <span class="fas fa-envelope"></span>
                </div>
            </div>
        </div>
        <div class="input-group mb-3">
            <input type="password" name="password" class="form-control" placeholder="Password" required>
            <div class="input-group-append">
                <div class="input-group-text">
                    <span class="fas fa-lock"></span>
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
                <button type="submit" id="submit-btn" class="btn btn-primary btn-block">SIGN IN</button>
            </div>
            <!-- /.col -->
        </div>
        <div id="timer-container" class="d-none">
            <small>
                <span class="text-danger">* Your account is locked-out due to several login attempts failed, please wait 45 minutes (<span id="countdown"></span>) to login again, or contact System Administrator</span> <br>
            </small>
        </div>
    </form>
@endsection

@section('script')
    <script nonce="{{ csp_nonce() }}">
        $(document).ready(function (){
            const lockoutKey = 'lockout_{{ request()->ip() }}'

            const clearLockout = () => {
                $.ajax({
                    url: `/clear_lockout/${lockoutKey}`,
                    type: 'GET',
                    dataType: 'json',
                    success: (data) => {
                        console.log('cleared!');
                    },
                    error: (error) => {
                    }
                });
            }
            const fetchRemainingTime = () => {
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

                                $('#countdown').html(minutes + 'm ' + seconds + 's ')

                                if (timeRemaining <= 0) {
                                    clearInterval(countdownInterval)
                                    clearLockout()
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

            fetchRemainingTime()
        });
    </script>
@endsection