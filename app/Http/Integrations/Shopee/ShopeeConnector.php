<?php

declare(strict_types=1);

namespace App\Http\Integrations\Shopee;

use App\Http\Integrations\Shopee\Requests\GetAccessTokenRequest;
use App\Http\Integrations\Shopee\Requests\RefreshAccessTokenRequest;
use App\Shopee\Facades\Tokens;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Connector;
use Saloon\Http\Request;
use Saloon\Traits\Plugins\AcceptsJson;
use Saloon\Traits\Plugins\AlwaysThrowOnErrors;
use Saloon\Traits\Plugins\HasTimeout;

class ShopeeConnector extends Connector
{
    use AcceptsJson, AlwaysThrowOnErrors, HasTimeout;

    public ?int $tries = 3;

    protected int $connectTimeout = 60;

    protected int $requestTimeout = 120;

    public ?int $retryInterval = 1000;

    public ?bool $useExponentialBackoff = true;

    public function resolveBaseUrl(): string
    {
        return config('shopee.base_url');
    }

    protected function defaultHeaders(): array
    {
        return [
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ];
    }

    protected function defaultConfig(): array
    {
        return [];
    }

    public function handleRetry(FatalRequestException|RequestException $exception, Request $request): bool
    {
        if ($request instanceof RefreshAccessTokenRequest || $request instanceof GetAccessTokenRequest) {
            return false;
        }

        if ($exception instanceof RequestException && $exception->getResponse()->status() === 403) {
            Tokens::refresh();
        }

        return true;
    }
}
