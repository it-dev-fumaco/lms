<table class="table table-bordered table-striped font-size-10pt">
    <tr>
        <th class="p-2 text-center">Username</th>
        <th class="p-2 text-center">User Group</th>
        <th class="p-2 text-center">Last Login</th>
    </tr>
    @forelse ($logs as $log)
        <tr>
            <td class="p-2 text-center">{{ $log['username'] }}</td>
            <td class="p-2 text-center">{{ $log['user_group'] }}</td>
            <td class="p-2 text-center">{{ Carbon\Carbon::parse($log['last_login'])->format('M. d, Y - h:i A') }}</td>
        </tr>
    @empty
        <tr>
            <td colspan=3 class="text-center">No result(s) found.</td>
        </tr>
    @endforelse
</table>
<div id="login-logs-pagination" class="float-right mt-4">
    {{ $logs->withQueryString()->links('pagination::bootstrap-4') }}
</div>