@if (env('APP_ENV') == 'production')
<script async src="https://www.googletagmanager.com/gtag/js?id={{ config('services.ga4.measurementId') }}" nonce="{{ csp_nonce() }}"></script>
<script nonce="{{ csp_nonce() }}">
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', '{{ config('services.ga4.measurementId') }}');
</script>
@endif