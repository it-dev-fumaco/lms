<?php

declare(strict_types=1);

use App\Shopee\Facades\AuthorizationLink;
use Laravel\Dusk\Browser;

test('example', function () {
    $username = $GLOBALS['username'] ?? env('SHOPEE_SB_USERNAME', 'SANDBOX.65f34c7a990cf15ec6b2');
    $password = $GLOBALS['password'] ?? env('SHOPEE_SB_PASSWORD', 'c7a14f9eb480a6db');

    $this->browse(function (Browser $browser) use ($username, $password) {
        $browser->visit(AuthorizationLink::make())
            ->waitFor('.region')
            ->click('.region')
            ->click('.shopee-option:nth-child(5)')
            ->type('.username input', $username)
            ->type('.password input', $password)
            ->click('.login-btn')
            ->pause(5000)
            ->press('Confirm Authorization')
            ->pause(5000)
            ->click('.shopee-modal__box .shopee-button--primary')
            ->pause(10000);
    });
});
