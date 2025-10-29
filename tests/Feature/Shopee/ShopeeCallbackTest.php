<?php

declare(strict_types=1);

namespace Tests\Feature\Shopee;

// shopee/callback/auth?code=6f6c7371636e5776776e624d496b7572&shop_id=225708629
it('saves the shopee shop access code to the settings table', function () {
    test()->get('/callbacks/shopee?code=6f6c7371636e5776776e624d496b7572&shop_id=225708629');
});
