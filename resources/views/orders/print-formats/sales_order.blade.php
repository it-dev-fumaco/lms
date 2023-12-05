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
        <hr class="border border-bottom border-dark">
        <div class="row">
            <div class="col-8">
                <div class="row">
                    <div class="col-3">Sales Order No.:</div>
                    <div class="col-9 font-weight-bold">{{ $sales_order['name'] }}</div>
                </div>
                <div class="row">
                    <div class="col-3">Customer:</div>
                    <div class="col-9 font-weight-bold">{{ $sales_order['customer'] }}</div>
                </div>
                <div class="row">
                    <div class="col-3">Project:</div>
                    <div class="col-9 font-weight-bold"></div>
                </div>
                <div class="row">
                    <div class="col-3">Sales Type:</div>
                    <div class="col-9 font-weight-bold">{{ $sales_order['sales_type'] }}</div>
                </div>
                <div class="row">
                    <div class="col-3">Shipping Address:</div>
                    <div class="col-9 font-weight-bold">
                        {!! $sales_order['shipping_address'] !!}
                    </div>
                </div>
                <div class="row">
                    <div class="col-3">Order Number:</div>
                    <div class="col-9 font-weight-bold">
                        {{ $sales_order['po_no'] }}
                    </div>
                </div>
            </div>
            <div class="col-4">
                <div class="row">
                    <div class="col-5">Date:</div>
                    <div class="col-7 font-weight-bold">{{ Carbon\Carbon::parse($sales_order['creation'])->format('d-F-Y') }}</div>
                </div>
                <div class="row">
                    <div class="col-5">Delivery Date:</div>
                    <div class="col-7 font-weight-bold">{{ Carbon\Carbon::parse($sales_order['delivery_date'])->format('d-F-Y') }}</div>
                </div>
                <div class="row">
                    <div class="col-5">Status:</div>
                    <div class="col-7 font-weight-bold">{{ $sales_order['status'] }}</div>
                </div>
            </div>
            <div class="col-12 p-0 mt-3">
                <table class="table table-bordered font-size-16pt">
                    <colgroup>
                        <col class="width-5">{{-- NO --}}
                        <col class="width-60">{{-- PRODUCT DESCRIPTION --}}
                        <col class="width-10">{{-- QTY --}}
                        <col class="width-10">{{-- UNIT --}}
                        <col class="width-15">{{-- DELIVERY DATE --}}
                    </colgroup>
                    <tr>
                        <th class="text-center">NO</th>
                        <th class="text-center">PRODUCT DESCRIPTION</th>
                        <th class="text-center">QTY</th>
                        <th class="text-center">UNIT</th>
                        <th class="text-center">DELIVERY DATE</th>
                    </tr>
                    @foreach ($sales_order['items'] as $key => $item)
                        <tr>
                            <td class="text-center">{{ $key + 1 }}</td>
                            <td>
                                <b>{{ $item['item_code'] }}</b> <br>
                                <span class="text-justify">
                                    {!! $item['description'] !!}
                                </span>
                            </td>
                            <td class="text-center">{{ number_format($item['qty']) }}</td>
                            <td class="text-center">{{ $item['uom'] }}</td>
                            <td class="text-center">{{ Carbon\Carbon::parse($item['delivery_date'])->format('d-F-Y') }}</td>
                        </tr>
                    @endforeach
                </table>
            </div>
            <div class="col-12">
                <div class="container">
                    <p>{!! isset($sales_order['notes']) ? $sales_order['notes'] : null !!}</p>
                </div>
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

