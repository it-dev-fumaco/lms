<?php

Route::get('signin', function () {
    session()->put('logged_user', [
        'name' => 'Jaggy Gauran',
        'username' => 'jaggy',
        'last_login' => now()->toDateTimeString(),
        'user_group' => 'Accounting',
        'verified' => true,
    ]);

    return session()->all();
});

Route::get('whoami', function () {
    return session()->get('logged_user');
});
