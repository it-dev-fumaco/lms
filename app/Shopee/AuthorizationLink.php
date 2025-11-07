<?php

declare(strict_types=1);

namespace App\Shopee;

class AuthorizationLink
{
    public function make()
    {
        $path = '/api/v2/shop/auth_partner';
        $redirectUrl = config('app.url').'/callbacks/shopee';
        $time = time();

        $signature = hash_hmac(
            'sha256',
            sprintf('%s%s%s', config('shopee.partner_id'), $path, $time),
            config('shopee.partner_key')
        );

        return sprintf(
            '%s%s?partner_id=%s&timestamp=%s&sign=%s&redirect=%s',
            config('shopee.base_url'),
            $path,
            config('shopee.partner_id'),
            $time,
            $signature,
            $redirectUrl
        );
    }
}
