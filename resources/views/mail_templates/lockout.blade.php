<div class="col-md-12">
    <div class="row">
        <div class="col-md-12 margin-left-10prcnt margin-right-10prcnt">
            <h1><b>A user has been locked out</b></h1>
            <br>
            <p class="d-block line-height-15px font-size-14pt">
                <span><b>Username: </b> {{ $username }}</span>
            </p>
            <p class="d-block line-height-15px font-size-14pt">
                <span><b>IP Address: </b> {{ $ip }}</span>
            </p>
            <p class="d-block line-height-15px font-size-14pt">
                <span><b>Last Login Attempt: </b> {{ Carbon\Carbon::parse($timestamp)->format('M. d, Y - h: i A') }}</span>
            </p>
            <p class="d-block line-height-15px font-size-14pt">
                <span><b>No. of attempts: </b> {{ $attempts }}</span>
            </p>
            <br>
            <hr>
            <b>Fumaco, Inc. / LMS </b><br><br><small>Auto Generated E-mail from LMS - DO NOT REPLY
            </small>
        </div>
    </div>
</div>
<style nonce="{{ csp_nonce() }}">
    .col-md-12 {
        width: 90%;
    }

    .d-block{
        display: block;
    }

    .line-height-15px{
        line-height: 15px;
    }

    .font-size-14pt{
        font-size: 14pt;
    }

    .margin-left-10prcnt{
        margin-left:10%;
    }

    .margin-right-10prcnt{
        margin-right:10%;
    }
</style>