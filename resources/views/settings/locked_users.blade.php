<table class="table table-bordered table-striped font-size-10pt">
    <tr>
        <th class="p-2 text-center">IP Address</th>
        <th class="p-2 text-center">Username</th>
        <th class="p-2 text-center">No. of Attempts</th>
        <th class="p-2 text-center">Last Login</th>
        <th class="p-2 text-center">Action</th>
    </tr>
    @forelse ($locked_users as $key => $user)
        <tr>
            <td class="p-2 text-center">{{ $user['ip'] }}</td>
            <td class="p-2 text-center">{{ $user['username'] }}</td>
            <td class="p-2 text-center">{{ number_format($user['attempts']) }}</td>
            <td class="p-2 text-center">{{ Carbon\Carbon::parse($user['timestamp'])->format('M. d, Y - h:i A') }}</td>
            <td class="p-2 text-center">
                <a href="#" data-toggle='modal' data-target="#unlock-{{ $key }}-modal"><i class="fa fa-unlock-alt"></i> Unlock Account</a>

                <div class="modal" id="unlock-{{ $key }}-modal" tabindex="-1" role="dialog">
                    <div class="modal-dialog" role="document">
                        <div class="modal-content font-size-12pt">
                            <form action="/settings/system/unlock-account" class="lockout-form" method="post">
                                @csrf
                                <div class="d-none">
                                    @php
                                        $username = str_replace('@fumaco.local', null, $user['username']);
                                        $username = str_replace('@fumaco.com', null, $username);
                                        $lock_username = str_replace('.', null, $username);
                                        $lockout_key = 'lockout_'.$lock_username;
                                    @endphp
                                    <input type="text" name="key" value="{{ $lockout_key }}">
                                </div>
                                <div class="modal-header">
                                    <h5 class="modal-title">Unlock Account?</h5>
                                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                                        <span aria-hidden="true">&times;</span>
                                    </button>
                                </div>
                                <div class="modal-body text-center">
                                    <p>Unlock <b>{{ $user['username'] }}</b>({{ $user['ip'] }})?</p>
                                </div>
                                <div class="modal-footer">
                                    <button type="submit" class="btn btn-primary"><i class="fa fa-unlock-alt"></i> Unlock</button>
                                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </td>
        </tr>
    @empty
        <tr>
            <td colspan=5 class="text-center">No result(s) found.</td>
        </tr>
    @endforelse
</table>
<div id="locked-users-pagination" class="float-right mt-4">
    {{ $locked_users->withQueryString()->links('pagination::bootstrap-4') }}
</div>