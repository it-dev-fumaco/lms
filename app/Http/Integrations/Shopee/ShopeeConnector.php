<?php

declare(strict_types=1);

namespace App\Http\Integrations\Shopee;

use App\Http\Integrations\Shopee\Requests\GetAccessTokenRequest;
use App\Http\Integrations\Shopee\Requests\RefreshAccessTokenRequest;
use App\Models\ApiRequestLog;
use App\Shopee\Facades\Tokens;
use Saloon\Exceptions\Request\FatalRequestException;
use Saloon\Exceptions\Request\RequestException;
use Saloon\Http\Connector;
use Saloon\Http\PendingRequest;
use Saloon\Http\Request;
use Saloon\Http\Response;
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

    public function boot(PendingRequest $pendingRequest): void
    {
        $pendingRequest->middleware()->onRequest(function (PendingRequest $request) {
            $request->config()->add('request_started_at', hrtime(true));
        });

        $pendingRequest->middleware()->onResponse(function (Response $response) {
            $startedAt = $response->getPendingRequest()->config()->get('request_started_at');
            $durationMs = (int) ((hrtime(true) - $startedAt) / 1_000_000);

            $uri = $response->getPendingRequest()->getUri();

            ApiRequestLog::create([
                'method' => $response->getPendingRequest()->getMethod()->value,
                'endpoint' => $uri->getPath(),
                'status_code' => $response->status(),
                'duration_ms' => $durationMs,
                'source' => app()->runningInConsole() ? 'cli' : 'http',
            ]);
        });
    }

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
