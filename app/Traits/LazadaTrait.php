<?php

namespace App\Traits;

use Lazada\LazopClient;
use Lazada\LazopRequest;

trait LazadaTrait
{
    public function getOrders() {
        $lazadaUrl = env('LAZADA_BASE_URL');
        $apiKey = env('LAZADA_API_KEY');
        $apiSecret = env('LAZADA_SECRET_KEY');

        try {
            $lazOp = new LazopClient($lazadaUrl, $apiKey, $apiSecret);
            $lazRequest = new LazopRequest('/orders/get', 'GET');
        
            $lazRequest->addApiParam('created_after', "2017-02-10T09:00:00+08:00");
        
            // Process API 
            return $lazOp->execute($lazRequest, env('LAZADA_ACCESS_TOKEN'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getOrder($orderId) {
        $lazadaUrl = env('LAZADA_BASE_URL');
        $apiKey = env('LAZADA_API_KEY');
        $apiSecret = env('LAZADA_SECRET_KEY');

        try {
            $lazOp = new LazopClient($lazadaUrl, $apiKey, $apiSecret);
            $lazRequest = new LazopRequest('/order/get', 'GET');
        
            $lazRequest->addApiParam('order_id', $orderId);
        
            // Process API 
            return $lazOp->execute($lazRequest, env('LAZADA_ACCESS_TOKEN'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getOrderItems($orderId) {
        $lazadaUrl = env('LAZADA_BASE_URL');
        $apiKey = env('LAZADA_API_KEY');
        $apiSecret = env('LAZADA_SECRET_KEY');

        try {
            $lazOp = new LazopClient($lazadaUrl, $apiKey, $apiSecret);
            $lazRequest = new LazopRequest('/order/items/get', 'GET');
        
            $lazRequest->addApiParam('order_id', $orderId);
        
            // Process API 
            return $lazOp->execute($lazRequest, env('LAZADA_ACCESS_TOKEN'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function generateAccessToken($code) {
        $lazadaUrl = env('LAZADA_BASE_URL');
        $apiKey = env('LAZADA_API_KEY');
        $apiSecret = env('LAZADA_SECRET_KEY');

        try {
            $lazOp = new LazopClient($lazadaUrl, $apiKey, $apiSecret);
            $lazRequest = new LazopRequest('/auth/token/create', 'GET');
        
            $lazRequest->addApiParam('code', $code);
        
            // Process API 
            return $lazOp->execute($lazRequest, env('LAZADA_ACCESS_TOKEN'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    
    public function refreshAccessToken($refreshToken) {
        $lazadaUrl = env('LAZADA_BASE_URL');
        $apiKey = env('LAZADA_API_KEY');
        $apiSecret = env('LAZADA_SECRET_KEY');

        try {
            $lazOp = new LazopClient($lazadaUrl, $apiKey, $apiSecret);
            $lazRequest = new LazopRequest('/auth/token/create', 'GET');
        
            $lazRequest->addApiParam('refresh_token', $refreshToken);
        
            // Process API 
            return $lazOp->execute($lazRequest, env('LAZADA_ACCESS_TOKEN'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}