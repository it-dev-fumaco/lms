<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>LMS | Service Unavailable</title>

    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('/plugins/fontawesome-free/css/all.min.css')}}">
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="{{asset('dist/css/adminlte.min.css')}}">

    @include('includes.gtag')

    <style nonce="{{ csp_nonce() }}">
        .title{
            font-size: 21pt;
            font-weight: bold;
        }

        .message{
            font-size: 14pt;
        }

        .status-code{
            font-size: 10rem;
            border-right: 5px solid #3D9970;
        }

        #login-overlay, #verify-overlay{
            z-index: 99;
            background-color: rgba(255, 255, 255, .4)
        }

        #login-form, #verify-form{
            z-index: 98;
        }
    </style>
</head>

<body class="hold-transition login-page d-flex justify-content-center align-items-center height-100">
    <div class="container">
        <div class="row justify-content-center align-items-center vh-100">
          <div class="col-8">
            <div class="row">
                <div class="col-5 d-flex justify-content-end align-items-center">
                    <div>
                        <span class="status-code">503&nbsp;</span>
                    </div>
                </div>
                <div class="col-7 pl-4 d-flex justify-content-start align-items-center">
                    <div>
                        <span class="title">Service Unavailable</span> <br>
                        <span class="message">Could not connect to ERP. Please refresh the page. If refreshing does not work, contact your system administrator.</span>
                    </div>
                </div>
            </div>
          </div>
        </div>
      </div>

    <!-- jQuery -->
    <script src="{{asset('plugins/jquery/jquery.min.js')}}"></script>
    <!-- Bootstrap 4 -->
    <script src="{{asset('plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script>
    <script src="{{asset('plugins/bootstrap-notify.js')}}"></script>
    <!-- AdminLTE App -->
    <script src="{{asset('dist/js/adminlte.min.js')}}"></script>
</body>

</html>