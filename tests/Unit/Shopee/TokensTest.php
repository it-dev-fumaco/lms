<?php

declare(strict_types=1);

namespace Tests\Unit\Shopee;

use App\Http\Integrations\Shopee\Requests\GetAccessTokenRequest;
use App\Http\Integrations\ShopeeConnector\ShopeeConnector;
use App\Shopee\Facades\AuthorizationCode;
use App\Shopee\Tokens;
use Exception;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

use function Pest\Laravel\assertDatabaseCount;
use function Pest\Laravel\assertDatabaseHas;

describe('accessToken', function () {
    test('database value exists');

    test('database value missing');
});

describe('refreshToken', function () {
    test('database value exists');

    test('database value missing');
});

describe('get', function () {
    it('fetches the access token and saves it to the database', function () {
        AuthorizationCode::shouldReceive('value')->andReturn('some-fake-authorization-code')->once();

        $mockClient = new MockClient([
            GetAccessTokenRequest::class => MockResponse::make(body: [
                'refresh_token' => 'some-fake-refresh-token',
                'access_token' => 'some-fake-access-token',
                'expire_in' => 14400,
                'request_id' => 'some-fake-request-id',
                'merchant_id_list' => [],
                'shop_id_list' => [225708629],
                'supplier_id_list' => [],
                'user_id_list' => [],
                'error' => '',
                'message' => '',
            ], status: 200),
        ]);

        $shopee = (new ShopeeConnector)->withMockClient($mockClient);

        assertDatabaseCount('settings', 0, 'local');

        (new Tokens($shopee))->get();

        assertDatabaseCount('settings', 2, 'local');

        assertDatabaseHas('settings', [
            'key' => 'shopee:access-token',
            'value' => 'some-fake-access-token',
        ], 'local');

        assertDatabaseHas('settings', [
            'key' => 'shopee:refresh-token',
            'value' => 'some-fake-refresh-token',
        ], 'local');
    });

    it('throws an exception if the response has an error', function () {
        AuthorizationCode::shouldReceive('value')->andReturn('some-fake-authorization-code')->once();

        $mockClient = new MockClient([
            GetAccessTokenRequest::class => MockResponse::make(body: [
                'error' => 'invalid_code',
                'message' => 'The code is expired or used or invalid, please check the code.',
                'request_id' => 'e3e3e7f342500707b2a4c0233376e601',
            ], status: 200),
        ]);

        assertDatabaseCount('settings', 0, 'local');

        try {
            $shopee = (new ShopeeConnector)->withMockClient($mockClient);

            (new Tokens($shopee))->get();
        } catch (Exception $e) {
            expect($e->getMessage())->toBe('The code is expired or used or invalid, please check the code.');
        }

        assertDatabaseCount('settings', 0, 'local');
    });
});

describe('refresh', function () {
    it('fetches the refresh token and saves it to the database');

    it('throws an exception if the response has an error');
});
