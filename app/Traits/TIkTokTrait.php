<?php

namespace App\Traits;

use Carbon\Carbon;

use App\Traits\GeneralTrait;
use EcomPHP\TiktokShop\Client;

trait TikTokTrait
{
    use GeneralTrait;

    private function generateTiktokSign($endpoint, $body = null) {
        $access_token = config('tiktok.access_token');
        $app_key = config('tiktok.app_key');
        $shop_id = config('tiktok.client_id');
        $timestamp = Carbon::now()->timestamp;
        $secret = config('tiktok.secret_key');

        $queries = [
            'access_token' => $access_token,
            'app_key' => $app_key,
            'shop_id' => $shop_id,
            'timestamp' => $timestamp,
        ];
        
        // Filter out 'sign' and 'access_token' from keys
        $keys = array_filter(array_keys($queries), function ($key) {
            return $key != 'sign' && $key != 'access_token';
        });
        
        // Sort the keys
        sort($keys);

        // Concatenate all parameters
        $input = '';
        foreach ($keys as $key) {
            $input .= $key . $queries[$key];
        }

        $input = $secret . $endpoint . $input . $secret;
        
        return hash_hmac('sha256', $input, $secret);
    }

    private function createTiktokClient() {
        $app_key = config('tiktok.app_key');
        $app_secret = config('tiktok.secret_key');

        $access_token = config('tiktok.access_token');

        $client = new Client($app_key, $app_secret);

        $client->setAccessToken($access_token);

        $shop_list = $client->Authorization->getAuthorizedShop();
        $shop_cipher = isset($shop_list['shops'][0]['cipher']) ? $shop_list['shops'][0]['cipher'] : null;
        $client->setShopCipher($shop_cipher);

        if(config('tiktok.enable_sandbox')){
            $client->useSandboxMode();
        }

        return $client;
    }

    public function tiktokGenerateAccessToken($access_token) {
        try {
            $client = $this->createTiktokClient();
            // $auth = $client->auth();

            $client->setAccessToken($access_token);
            $shop_list = $client->Authorization->getAuthorizedShop();

            if($shop_list['code']){
                throw new \ErrorException($shop_list['message']);
            }

            $shop_cipher = isset($shop_list['data']['shops'][0]['cipher']) ? $shop_list['data']['shops'][0]['cipher'] : null;
            
            $client->setShopCipher($shop_cipher);

            $this->saveConfig('TIKTOK_ACCESS_TOKEN', $access_token);
            // $this->saveConfig('TIKTOK_REFRESH_TOKEN', $refresh_token);
            $this->saveConfig('TIKTOK_TOKEN_EXPIRY', 0);
            $this->saveConfig('TIKTOK_TOKEN_LAST_UPDATE', Carbon::now());
            
            return $client;
        } catch (\Throwable $th) {
            throw $th;
            throw new \Exception('An error occured while generating TikTok Access Token.', 500);
        }
    }
    
    public function tiktokRefreshAccessToken() {
        try {
            $client = $this->createTiktokClient();
            $auth = $client->auth();

            $current_refresh_token = config('tiktok.refresh_token');

            $response = $auth->refreshNewToken($current_refresh_token);
        
            if($response['code']){
                throw new \ErrorException($response['message']);
            }

            $access_token = $response['access_token'];
            $refresh_token = $response['refresh_token'];

            $shop_list = $client->Authorization->getAuthorizedShop();

            if($shop_list['code']){
                throw new \ErrorException($shop_list['message']);
            }

            $shop_cipher = isset($shop_list['data']['shops'][0]['cipher']) ? $shop_list['data']['shops'][0]['cipher'] : null;
            
            $client->setAccessToken($access_token);
            $client->setShopCipher($shop_cipher);

            $this->saveConfig('TIKTOK_ACCESS_TOKEN', $access_token);
            $this->saveConfig('TIKTOK_REFRESH_TOKEN', $refresh_token);
            $this->saveConfig('TIKTOK_TOKEN_EXPIRY', 0);
            $this->saveConfig('TIKTOK_TOKEN_LAST_UPDATE', Carbon::now());
            
            return $response;
        } catch (\Throwable $th) {
            // $this->sendMail('it@fumaco.com', 'Lazada Access Token is about to expire', 'mail_templates/laz_token_expiry_reminder');
            throw new \Exception('An error occured while refreshing TikTok Access Token.', 500);
        }
    }

    public function tiktokGetOrders($parameters = []) {
        try {
            $client = $this->createTiktokClient();

            $orders = $client->Order->getOrderList([
                'page_size' => 50,
            ]);

            return $orders;
        } catch (\Throwable $th) {
            throw $th;
            // throw new \Exception('An error occured while retrieving TikTok Orders.', 500);
        }
    }

    public function tiktokGetProducts($parameters = []) {
        try {
            $client = $this->createTiktokClient();

            $orders = $client->Product->getProductList([
                'page_size' => 50,
            ]);

            return $orders;
        } catch (\Throwable $th) {
            throw $th;
            // throw new \Exception('An error occured while retrieving TikTok Orders.', 500);
        }
    }
}
/*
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

    public function lazPack($orderId) {
        try {
            $orderItems = $this->lazGetOrderItems($orderId);
            $order_item_list = collect($orderItems->data)->pluck('order_item_id');
            $packReq = [
                "pack_order_list" => [
                    ['order_item_list' => $order_item_list, 'order_id' => $orderId]
                 ],
                "delivery_type" => "dropship",
                "shipping_allocate_type" => "TFS"
            ];

            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/order/fulfill/pack', 'POST');
        
            $lazRequest->addApiParam('packReq', json_encode($packReq));
        
            // Process API 
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while packing Lazada Order.', 500);
        }
    }

    public function lazPrintAWB($orderId, $trackingNumber = null) {
        try {
            $orderItems = $this->lazGetOrderItems($orderId);
            if ($trackingNumber) {
                $order_item_list = isset($orderItems->data) ? collect($orderItems->data)->where('tracking_code', $trackingNumber)->pluck('package_id')->unique() : [];
            } else {
                $order_item_list = isset($orderItems->data) ? collect($orderItems->data)->pluck('package_id')->unique() : [];
            }

            $packages = [];
            foreach($order_item_list as $package_id) {
                $packages[] = [
                    'package_id' => $package_id
                ];
            }

            $getDocumentReq = [
                'doc_type' => 'PDF',
                'packages' => $packages
            ];

            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/order/package/document/get', 'POST');
        
            $lazRequest->addApiParam('getDocumentReq', json_encode($getDocumentReq));
        
            // Process API 
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while printing Lazada AWB.', 500);
        }
    }

    public function lazaPrintAll($orderId, $document = 'shippingLabel') {
        try {
            $orderItems = $this->lazGetOrderItems($orderId);
            $order_item_ids = collect($orderItems->data)->pluck('order_item_id');

            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/order/document/get', 'GET');
        
            $lazRequest->addApiParam('order_item_ids', json_encode($order_item_ids));
            $lazRequest->addApiParam('doc_type', $document);
        
            // Process API 
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while printing Lazada Documents.', 500);
        }
    }

    public function lazReadyToShip($orderId) {
        try {
            $orderItems = $this->lazGetOrderItems($orderId);
            $order_item_list = collect($orderItems->data)->pluck('package_id')->unique();

            $packages = [];
            foreach($order_item_list as $package_id) {
                $packages[] = [
                    'package_id' => $package_id
                ];
            }

            $chunked = collect($packages)->chunk(20);

            foreach($chunked as $package){
                $readyToShipReq = [
                    'packages' => $package
                ];
                
                $lazOp = $this->createLazopClient();
                $lazRequest = new LazopRequest('/order/package/rts', 'POST');
            
                $lazRequest->addApiParam('readyToShipReq', json_encode($readyToShipReq));

                $laz_execute = json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
            }
        
            return $laz_execute;
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while updating Lazada Order as "Ready to Ship".', 500);
        }
    }

    public function lazGetOrderTrace($orderId){
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/logistic/order/trace', 'POST');
            $lazRequest->addApiParam('order_id', $orderId);

            $response = json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));

            $logs = [];
            if(isset($response->result->module[0]->package_detail_info_list[0]->logistic_detail_info_list)){
                $logs = $response->result->module[0]->package_detail_info_list[0]->logistic_detail_info_list;

                $logs = collect($logs)->map(function ($log){
                    $formatted_date = null;
                    try {
                        $timestamp = $log->event_time;
                        $timestampInSeconds = $timestamp / 1000;

                        $date = Carbon::createFromTimestamp($timestampInSeconds);
                        $formatted_date = $date->toDateTimeString();
                    } catch (\Throwable $th) {}

                    $log->event_time = $formatted_date;

                    return $log;
                })->sortByDesc('event_time')->values()->all();
            }

            return $logs;
        } catch (\Throwable $th) {
            // throw new \Exception('An error occured while printing Lazada AWB.', 500);
            return [];
        }
    }

    public function lazGetMultipleOrderItems($orderIds) {
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/orders/items/get', 'GET');
        
            $lazRequest->addApiParam('order_ids', json_encode($orderIds));
        
            // Process API 
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while retrieving multiple orders items.', 500);
        }
    }
}

*/