<ol class="activity-feed">
    @foreach ($logistics_logs as $log)
        @php
            $title = isset($log->title) ? $log->title : null;
            $package_location = isset($log->package_location_name) ? $log->package_location_name : null;
            $description = isset($log->description) ? $log->description : null;
            $detail_type = isset($log->detail_type) ? $log->detail_type : null;
        @endphp
        <li class="feed-item">
            <time class="date">{{ Carbon\Carbon::parse($log->event_time)->format('M d, Y - h:i A') }}</time>
            <span class="font-weight-bold">{{ $title ? $title : $package_location }}</span> <br>
            <small style="text-transform: capitalize">{!! $description ? $description : $detail_type !!}</small>
        </li>
    @endforeach
</ol>

<script nonce="{{ csp_nonce() }}">
    $('li.feed-item').each(function() {
        var anchors = $(this).find('a')

        anchors.each(function() {
            $(this).attr('target', '_blank')
        })
    })
</script>