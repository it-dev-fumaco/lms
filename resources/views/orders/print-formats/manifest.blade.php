<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>LMS | Print Receiving Copy</title>

    <link rel="stylesheet" href="{{asset('/styles.css')}}"> {{-- ✔ CSP --}}
    <!-- Google Font: Source Sans Pro -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700&display=fallback"> {{-- ✔ CSP --}}
    <!-- Font Awesome -->
    <link rel="stylesheet" href="{{asset('/plugins/fontawesome-free/css/all.min.css')}}"> {{-- ✔ CSP --}}
    <link rel="stylesheet" href="https://code.ionicframework.com/ionicons/2.0.1/css/ionicons.min.css"> {{-- ✔ CSP --}}
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css"> {{-- ✔ CSP --}}
    <link rel="stylesheet" href="{{asset('/dist/css/adminlte.min.css')}}">

    <style nonce="{{ csp_nonce() }}">
        .width-10{
            width: 10%;
        }

        #items td, #items thead th{
            text-align: center;
        }

        .receiving_copy__header_text{
            font-size: 42pt;
        }

        .receiving_copy__merchant{
            font-size: 13pt;
        }

        .border-top-solid-30px-84D195{
            border-top: solid 30px #84D195;
        }

        .border-top-solid-30px-DAA3DB{
            border-top: solid 30px #DAA3DB;
        }

        .border-top-solid-30px-A1B6DB{
            border-top: solid 30px #A1B6DB;
        }

        .border-top-solid-30px-EDA2A4{
            border-top: solid 30px #EDA2A4;
        }

        .receiving_copy__header_date{
            border-top: 8px solid #F2F2F2
        }

        #receiving-copy table{
            margin-top: 5px;
        }

        .height-11in{
            height: 11in;
        }

        .height-121px{
            height: 121px;
        }

        .font-weight-100{
            font-weight: 100;
        }

        .custom-badge-success{
            background-color: #D1EEC4 !important;
            border: 1px solid #58C266 !important;
            color: #58C266 !important;
        }

        #sales-order-print-container{
            font-size: 14pt !important;
        }

        #sales-order-print-container table{
            font-size: 11pt !important
        }

        .receiving_copy__header_text{
            font-size: 52pt !important;
        }

        .receiving_copy__merchant, .receiving_copy__header_date{
            font-size: 15pt !important;
        }

        .receiving_copy__font_size{
            font-size: 14pt !important;
        }
    </style>
</head>
<body>
    <div class="row">
        <div class="col-3 border-top-solid-30px-84D195"></div> 
        <div class="col-3 border-top-solid-30px-DAA3DB"></div> 
        <div class="col-6 row p-0" >
            <div class="col-11 h-100 border-top-solid-30px-A1B6DB"></div> 
            <div class="col-1 h-100 border-top-solid-30px-EDA2A4"></div> 
        </div>
    
        <div class="col-12">
            <span class="receiving_copy__header_text text-uppercase">
                <b>Seller</b><span class="font-weight-100">Center</span>
            </span> <br>
            <b class="receiving_copy__merchant" >Merchant name: Fumaco, Inc.</b>
            <br>
            <br>
            <p class="receiving_copy__header_date">Carrier manifest printed on: {{ Carbon\Carbon::now()->format('d M Y h:i') }}</p>
            <br>
            <br>
            <table class="table">
                <tr>
                    <th class="p-2 receiving_copy__font_size border border-dark">Order Number</th>
                    <th class="p-2 receiving_copy__font_size border border-dark">Parcel Tracking Number</th>
                    <th class="p-2 receiving_copy__font_size border border-dark">Number of Pieces in Parcel</th>
                </tr>
                @foreach ($items as $tracking_code => $order_items)
                    @php
                        $total_qty_in_parcel = 0;
                        foreach ($order_items as $item_code => $item){
                            $total_qty_in_parcel += $item['qty'];
                        }
                    @endphp
                    <tr>
                        <td class="p-2 receiving_copy__font_size border border-dark">{{ $order_number }}</th>
                        <td class="p-2 receiving_copy__font_size border border-dark">{{ $tracking_code }}</th>
                        <td class="p-2 receiving_copy__font_size border border-dark">{{ $total_qty_in_parcel }}</th>
                    </tr>
                @endforeach
            </table>
            <br>
            <div class="border p-2 col-6 receiving_copy__font_size">
                Total Number of Parcels: {{ count($items) }}
            </div>
            <br>
            <div class="border col-6 receiving_copy__font_size height-121px">
                Date: {{ Carbon\Carbon::now()->format('d M Y h:i') }}
            </div>
            <div class="border col-6 receiving_copy__font_size height-121px">
                Signature of LEX Driver
            </div>
            <div class="border col-6 receiving_copy__font_size height-121px">
                Signature of Authorized Seller Personnel
            </div>
        </div>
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

