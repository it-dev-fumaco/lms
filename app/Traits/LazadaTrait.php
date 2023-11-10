<?php

namespace App\Traits;

use Lazada\LazopClient;
use Lazada\LazopRequest;

trait LazadaTrait
{
    public function lazGetOrders($parameters = []) {
        $lazadaUrl = env('LAZADA_BASE_URL');
        $apiKey = env('LAZADA_API_KEY');
        $apiSecret = env('LAZADA_SECRET_KEY');

        try {
            $lazOp = new LazopClient($lazadaUrl, $apiKey, $apiSecret);
            $lazRequest = new LazopRequest('/orders/get', 'GET');
        
            $lazRequest->addApiParam('created_after', "2017-02-10T09:00:00+08:00");
            if($parameters){
                foreach($parameters as $key => $val){
                    $lazRequest->addApiParam($key, $val);
                }
            }
        
            // Process API 
            return $lazOp->execute($lazRequest, env('LAZADA_ACCESS_TOKEN'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function lazGetOrder($orderId) {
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

    public function lazGetOrderItems($orderId) {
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

    public function lazGenerateAccessToken($code) {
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
    
    public function lazRefreshAccessToken($refreshToken) {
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

    public function lazPack($packReq) {
        $lazadaUrl = env('LAZADA_BASE_URL');
        $apiKey = env('LAZADA_API_KEY');
        $apiSecret = env('LAZADA_SECRET_KEY');

        try {
            $lazOp = new LazopClient($lazadaUrl, $apiKey, $apiSecret);
            $lazRequest = new LazopRequest('/order/fulfill/pack', 'POST');
        
            $lazRequest->addApiParam('packReq', $packReq);
        
            // Process API 
            return $lazOp->execute($lazRequest, env('LAZADA_ACCESS_TOKEN'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function lazPrintAWB($getDocumentReq) {
        $lazadaUrl = env('LAZADA_BASE_URL');
        $apiKey = env('LAZADA_API_KEY');
        $apiSecret = env('LAZADA_SECRET_KEY');

        try {
            $lazOp = new LazopClient($lazadaUrl, $apiKey, $apiSecret);
            $lazRequest = new LazopRequest('/order/package/document/get', 'POST');
        
            $lazRequest->addApiParam('getDocumentReq', $getDocumentReq);
        
            // Process API 
            return $lazOp->execute($lazRequest, env('LAZADA_ACCESS_TOKEN'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function lazReadyToShip($readyToShipReq) {
        $lazadaUrl = env('LAZADA_BASE_URL');
        $apiKey = env('LAZADA_API_KEY');
        $apiSecret = env('LAZADA_SECRET_KEY');

        try {
            $lazOp = new LazopClient($lazadaUrl, $apiKey, $apiSecret);
            $lazRequest = new LazopRequest('/order/package/rts', 'POST');
        
            $lazRequest->addApiParam('readyToShipReq', $readyToShipReq);
        
            // Process API 
            return $lazOp->execute($lazRequest, env('LAZADA_ACCESS_TOKEN'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}