<?php

declare(strict_types=1);

namespace Tests\Unit\Shopee;

describe('accessToken', function () {
    test('database value exists');

    test('database value missing');
});

describe('refreshToken', function () {
    test('database value exists');

    test('database value missing');
});

describe('get', function () {
    it('fetches the access token and saves it to the database');

    it('throws an exception if the response has an error');
});

describe('refresh', function () {
    it('fetches the refresh token and saves it to the database');

    it('throws an exception if the response has an error');
});
