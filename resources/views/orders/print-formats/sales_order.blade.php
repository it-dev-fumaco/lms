<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>LMS | Print Sales Order</title>

    <link rel="stylesheet" href="{{asset('/styles.css')}}"> {{-- ✔ CSP --}}
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback"> {{-- ✔ CSP --}}
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('/plugins/fontawesome-free/css/all.min.css')}}"> {{-- ✔ CSP --}}
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css"> {{-- ✔ CSP --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css"> {{-- ✔ CSP --}}
    <link rel="stylesheet" href="{{asset('/dist/css/adminlte.min.css')}}">

    <style nonce="{{ csp_nonce() }}">
        .width-5{
            width: 5% !important;
        }

        .width-8{
            width: 8% !important;
        }

        .width-10{
            width: 10% !important;
        }

        .width-12{
            width: 12% !important;
        }

        .width-13{
            width: 13% !important;
        }

        .width-15{
            width: 15% !important;
        }

        .width-44{
            width: 44% !important;
        }

        .width-60{
            width: 60% !important;
        }

        .font-size-8pt{
            font-size: 8pt !important;
        }

        .font-size-9pt{
            font-size: 9pt !important;
        }
        
        .font-size-10pt{
            font-size: 10pt !important;
        }

        .font-size-11pt{
            font-size: 11pt !important;
        }

        .font-size-12pt{
            font-size: 12pt !important;
        }

        .font-size-13pt{
            font-size: 13pt !important;
        }

        .font-size-14pt{
            font-size: 14pt !important;
        }

        .font-size-15pt{
            font-size: 15pt !important;
        }

        .font-size-16pt{
            font-size: 16pt !important;
        }

        .font-size-3rem{
            font-size: 3rem !important;
        }

        .height-auto{
            height: auto !important;
        }

    </style>
</head>
<body>
    <div class="bg-white font-size-16pt">
        <div class="row">
            <div class="col-8">
                <h2 class="text-uppercase font-weight-bold">sales order</h2>
            </div>
            <div class="col-4">
                <span>Printed by: {{ $user }}</span> <br>
                <span>Date: {{ Carbon\Carbon::now()->format('M d, Y - h:i A') }}</span>
            </div>
        </div>
        {!! isset($sales_order['custom_remarks']) ? $sales_order['custom_remarks'] : null !!}
    </div>

    <script src="{{asset('/plugins/jquery/jquery.min.js')}}"></script> {{-- ✔ CSP --}}
    <script src="{{asset('/plugins/jquery-ui/jquery-ui.min.js')}}"></script> {{-- ✔ CSP --}}
    <script src="{{asset('/plugins/bootstrap/js/bootstrap.bundle.min.js')}}"></script> {{-- ✔ CSP --}}
    <script src="{{asset('/dist/js/adminlte.js')}}"></script> {{-- ✔ CSP --}}

    <script nonce="{{ csp_nonce() }}">
        $(document).ready(function (){
            window.print()
            window.onafterprint = function () {
                // Close the current tab or window
                window.close();
            };
        });
    </script>
</body>
</html>

