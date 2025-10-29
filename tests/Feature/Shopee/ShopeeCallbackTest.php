<?php

declare(strict_types=1);

namespace Tests\Feature\Shopee;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

// shopee/callback/auth?code=6f6c7371636e5776776e624d496b7572&shop_id=225708629
it('saves the shopee shop access code to the settings table', function () {
    $code = '6f6c7371636e5776776e624d496b7572';

    test()->get("/callbacks/shopee?code={$code}&shop_id=225708629");

    assertDatabaseHas('settings', [
        'key'   => 'shopee:shop-authorization-code',
        'value' => '6f6c7371636e5776776e624d496b7572',
    ], 'local');

    assertDatabaseCount('settings', 1, 'local');
});
