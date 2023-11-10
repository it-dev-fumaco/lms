<?php

namespace App\Traits;

use Lazada\LazopClient;
use Lazada\LazopRequest;

trait LazadaTrait
{
    private function createLazopClient() {
        $lazadaUrl = config('lazada.base_url');
        $apiKey = config('lazada.app_key');
        $apiSecret = config('lazada.secret_key');

        return new LazopClient($lazadaUrl, $apiKey, $apiSecret);
    }

    public function lazGetOrders($parameters = []) {
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/orders/get', 'GET');
        
            $lazRequest->addApiParam('created_after', "2017-02-10T09:00:00+08:00");

            if($parameters){
                foreach($parameters as $key => $val){
                    $lazRequest->addApiParam($key, $val);
                }
            }

            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while retrieving Lazada Orders.', 500);
        }
    }

    public function lazGetOrder($orderId) {
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/order/get', 'GET');
        
            $lazRequest->addApiParam('order_id', $orderId);
        
            // Process API 
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while retrieving Lazada Order.', 500);
        }
    }

    public function lazGetOrderItems($orderId) {
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/order/items/get', 'GET');
        
            $lazRequest->addApiParam('order_id', $orderId);
        
            // Process API 
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while retrieving Lazada Order Items.', 500);
        }
    }

    public function lazGenerateAccessToken($code) {
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/auth/token/create', 'GET');
        
            $lazRequest->addApiParam('code', $code);
        
            // Process API 
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while generating Lazada Access Token.', 500);
        }
    }
    
    public function lazRefreshAccessToken($refreshToken) {
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/auth/token/create', 'GET');
        
            $lazRequest->addApiParam('refresh_token', $refreshToken);
        
            // Process API 
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while refreshing Lazada Access Token.', 500);
        }
    }

    public function lazPack($packReq) {
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/order/fulfill/pack', 'POST');
        
            $lazRequest->addApiParam('packReq', $packReq);
        
            // Process API 
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while packing Lazada Order.', 500);
        }
    }

    public function lazPrintAWB($getDocumentReq) {
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/order/package/document/get', 'POST');
        
            $lazRequest->addApiParam('getDocumentReq', $getDocumentReq);
        
            // Process API 
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while printing Lazada AWB.', 500);
        }
    }

    public function lazReadyToShip($readyToShipReq) {
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/order/package/rts', 'POST');
        
            $lazRequest->addApiParam('readyToShipReq', $readyToShipReq);
        
            // Process API 
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while updating Lazada Order as "Ready to Ship".', 500);
        }
    }
}