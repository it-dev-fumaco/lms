<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LMS | Login</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('plugins/fontawesome-free/css/all.min.css')}}">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{asset('dist/css/adminlte.min.css')}}">
</head>

<body class="hold-transition login-page">
    <div class="login-box">
        <div class="card card-outline card-primary">
            <div class="card-header text-center">
                <h3><b>LMS</b></h3>
            </div>
            <div class="card-body login-card-body">
                <form action="/login" method="post">
                    @csrf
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
                            <span class="text-danger">* Too many failed attempts. You have been locked out</span> <br>
                            Lockout Expiry: <span id="countdown"></span>
                        </small>
                    </div>
                </form>
            </div>
            <!-- /.login-card-body -->
        </div>
    </div>
    <!-- /.login-box -->

    <!-- jQuery -->
    <script src="{{asset('plugins/jquery/jquery.min.js')}}"></script>
    <!-- Bootstrap 4 -->
    <script src="{{asset('plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script>
    <script src="{{asset('plugins/bootstrap-notify.js')}}"></script>
    <!-- AdminLTE App -->
    <script src="{{asset('dist/js/adminlte.min.js')}}"></script>

    <script>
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
</body>

</html>