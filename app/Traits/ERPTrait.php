<?php

namespace App\Traits;
use Illuminate\Support\Facades\Http;

trait ERPTrait
{
    public function erpOperation($method, $doctype, $body, $params = '')
    {
        if (empty(config('services.erp.api_url'))) {
            throw new \Exception('ERP API not configured.');
        }

        $response = Http::withHeaders([
            'Authorization' => 'token ' . env('ERP_API_KEY') . ':' . env('ERP_API_SECRET'),
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'Accept-Language' => 'en',
        ])
        ->$method(env('ERP_API_URL') . "/api/resource/$doctype/$params", $body);

        if ($response->successful()) {
            return $response->json();
        } else {
            throw new \Exception('Request failed with status code: ' . $response->status());
        }
    }
}