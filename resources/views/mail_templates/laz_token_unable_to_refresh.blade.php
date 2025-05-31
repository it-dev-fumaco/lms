<div class="col-md-12">
    <div class="row">
        <div class="col-md-12 margin-left-10prcnt margin-right-10prcnt">
            <h1><b>Unable to Refresh Lazada Access Token</b></h1>
            <br>
            <p class="d-block line-height-15px font-size-14pt">
                LMS is currently unable to automatically refresh lazada access token.
            </p>
            <p class="d-block line-height-15px font-size-14pt">
                To ensure uninterrupted access to Lazada services, kindly use the link below to generate a new token:
            </p>
            <p class="d-block line-height-15px font-size-14pt">
                <a href="{{ 'https://lms.fumaco.com/settings/api/lazada' }}">{{ 'https://lms.fumaco.com/settings/api/lazada' }}</a>
            </p>
            <br>
            <p class="d-block line-height-15px font-size-14pt">
                Error Details:
            </p>
            <ul>
                @foreach ($data as $title => $message)
                    <li>{{ "$title - $message" }}</li>
                @endforeach
            </ul>
            <hr>
            <b>Fumaco, Inc. / LMS </b><br></br><small>Auto Generated E-mail from LMS - DO NOT REPLY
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