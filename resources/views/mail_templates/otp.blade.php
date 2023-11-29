<div class="col-md-12">
    <div class="row">
        <div class="col-md-12 margin-left-10prcnt margin-right-10prcnt text-center">
            {{-- <h1><b>TWO-FACTOR AUTHENTICATION</b></h1> --}}
            <h1 class="d-block line-height-15px font-size-40pt">
                <b>{{ $otp }}</b>
            </h1>
            <br>
            <p class="d-block line-height-15px font-size-14pt">
                Here is your one-time password to verify your account, use this code to continue logging into your account.
            </p>
            <p class="d-block line-height-15px font-size-14pt">
                This code is only valid for 10 minutes only. If you did not initiate this request, please inform the system administrator.
            </p>
            <p class="d-block line-height-15px font-size-14pt">
                For any help, please contact us at it@fumaco.local or it@fumaco.com
            </p>
            <br>
        </div>
        <hr>
        <b>Fumaco, Inc. / LMS </b><br></br><small>Auto Generated E-mail from LMS - DO NOT REPLY
        </small>
    </div>
</div>

<style nonce="{{ csp_nonce() }}">
    .text-center{
        text-align: center;
    }

    .col-md-12 {
        width: 90%;
    }

    .d-block{
        display: block;
    }

    .line-height-15px{
        line-height: 15px;
    }

    .font-size-40pt{
        font-size: 40pt !important;
    }
    
    .font-size-14pt{
        font-size: 16px;
    }

    .margin-left-10prcnt{
        margin-left:10%;
    }

    .margin-right-10prcnt{
        margin-right:10%;
    }
</style>