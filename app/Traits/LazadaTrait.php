<?php

namespace App\Traits;

use Carbon\Carbon;
use Lazada\LazopClient;
use Lazada\LazopRequest;

use App\Traits\GeneralTrait;

trait LazadaTrait
{
    use GeneralTrait;

    private function createLazopClient($loc = 'ph') {
        $base_url = $loc == 'ph' ? 'lazada.base_url' : 'lazada.base_url_all';
        $lazadaUrl = config($base_url);
        $apiKey = config('lazada.app_key');
        $apiSecret = config('lazada.secret_key');

        return new LazopClient($lazadaUrl, $apiKey, $apiSecret);
    }

    public function lazSellerDetails(){ // "Ping" Lazada API to check token validity
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/seller/get', 'GET');

            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw new \Exception('An error occured while retrieving Lazada Details.', 500);
        }
    }

    public function lazGetReturns($page = 1, $order_number = null){
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/reverse/getreverseordersforseller', 'GET');

            $lazRequest->addApiParam('page_no', $page);
            $lazRequest->addApiParam('page_size', 20);
            if($order_number){
                $lazRequest->addApiParam('trade_order_id', $order_number);
            }
            
            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw $th;
        }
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

    public function lazSyncItems($sku = null){
        try {
            $lazOp = $this->createLazopClient();

            $lazRequest = new LazopRequest('/products/get', 'GET');

            if($sku){
                $lazRequest->addApiParam('sku_seller_list', json_encode($sku));
            }

            $products = json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
            $products = $products->data->products;

            if($sku){
                $products = collect($products)->filter(function ($q) use ($sku){
                    return collect($q->skus)->where('SellerSku', $sku)->isNotEmpty();
                });
            }

            $unable_to_sync = [];
            $payload = '<Request><Product>'; 
            foreach($products as $product){
                $ItemId = $product->item_id;
                
                foreach($product->skus as $i => $sku){
                    set_time_limit(60);
                    $seller_sku = $sku->SellerSku;
                    $skuId = $sku->SkuId;
                    $item_code = $this->getItemCode($seller_sku);
                    if(!$item_code){
                        $unable_to_sync[] = $seller_sku;
                        continue;
                    }
                    $item_data = $this->getItemData($item_code, null);

                    if(!$item_data || !$item_data['sync_inventory']){
                        $unable_to_sync[] = $seller_sku;
                        continue;
                    }
    
                    $actual_qty = $item_data['actual_qty'] * 1;
                    if($sku->quantity == $actual_qty){
                        continue;
                    }

                    if($i == 0){
                        $payload .= '<Skus>';
                    }
    
                    $payload .= '<Sku>';
                        $payload .= "<ItemId>$ItemId</ItemId>";
                        $payload .= "<SkuId>$skuId</SkuId>";
                        $payload .= "<Quantity>$actual_qty</Quantity>";
                    $payload .= '</Sku>';
    
                    if(count($product->skus) - 1 == $i){
                        $payload .= '</Skus>';
                    }
                }
            }

            $payload .= '</Product></Request>';

            $lazRequest = new LazopRequest('/product/price_quantity/update', 'POST');

            $lazRequest->addApiParam('payload', $payload);

            if($unable_to_sync){ // save for reference
                $this->saveJson(Carbon::now()->format('Y-m-d').'-unable-to-sync-lazada-items', $unable_to_sync);
            }

            return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
        } catch (\Throwable $th) {
            throw $th;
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

    public function lazCancelReasons($order_id){
        try {
            $items = $this->lazGetOrderItems($order_id);
            $items = isset($items->data) ? $items->data : [];

            if(count($items) <= 0){
                throw new \Exception('No items found');
            }

            $item_ids = collect($items)->map(function ($item) {
                return (String) $item->order_item_id;
            });

            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/order/reverse/cancel/validate', 'GET');

            $lazRequest->addApiParam('order_id', $order_id);
            $lazRequest->addApiParam('order_item_id_list', json_encode($item_ids));

            $response = json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
            if($response->code || $response->data->tip_type == 'error'){
                $err = isset($response->data->tip_content) ? $response->data->tip_content : 'An error occured while fetching cancellation reasons';
                throw new \Exception($err);
            }

            return collect($response->data->reason_options)->map(function ($reason){
                return [
                    'id' => $reason->reason_id,
                    'name' => $reason->reason_name
                ];
            });
        } catch (\Throwable $th) {
            // throw $th;
            return ['error' => 1, 'message' => $th->getMessage()];
        }
    }

    public function lazCancelOrder($order_id, $reason_id){
        try {
            $items = $this->lazGetOrderItems($order_id);
            $items = isset($items->data) ? $items->data : [];

            if(count($items) <= 0){
                throw new \Exception('No items found');
            }

            $item_ids = collect($items)->map(function ($item) {
                return (String) $item->order_item_id;
            });

            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/order/reverse/cancel/create', 'GET');

            $lazRequest->addApiParam('order_id', $order_id);
            $lazRequest->addApiParam('order_item_id_list', json_encode($item_ids));
            $lazRequest->addApiParam('reason_id', $reason_id);

            $response = json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
            if($response->code || $response->data->tip_type == 'error'){
                $err = isset($response->data->tip_content) ? $response->data->tip_content : 'An error occured while canceling the order';
                throw new \Exception($err);
            }

            return [
                'success' => 1,
                'message' => "Order Canceled!"
            ];
        } catch (\Throwable $th) {
            // throw $th;
            return [
                'success' => 0,
                'message' => $th->getMessage()
            ];
        }
    }

    public function lazGenerateAccessToken($code) {
        try {
            $lazOp = $this->createLazopClient('all');
            $lazRequest = new LazopRequest('/auth/token/create', 'POST');
        
            $lazRequest->addApiParam('code', $code);
        
            // Process API 
            $response = json_decode($lazOp->execute($lazRequest));

            if($response->code != 0){
                throw new \ErrorException($response->message);
            }

            $this->saveConfig('LAZADA_ACCESS_TOKEN', $response->access_token);
            $this->saveConfig('LAZADA_REFRESH_TOKEN', $response->refresh_token);
            $this->saveConfig('LAZADA_TOKEN_EXPIRY', $response->refresh_expires_in);
            $this->saveConfig('LAZADA_TOKEN_LAST_UPDATE', Carbon::now());
            
            return $response;
        } catch (\Throwable $th) {
            throw $th;
            throw new \Exception('An error occured while generating Lazada Access Token.', 500);
        }
    }
    
    public function lazRefreshAccessToken($refreshToken) {
        try {
            $lazOp = $this->createLazopClient('all');
            $lazRequest = new LazopRequest('/auth/token/refresh', 'POST');
        
            $lazRequest->addApiParam('refresh_token', $refreshToken);

            $response = json_decode($lazOp->execute($lazRequest));

            if($response->code != 0){
                $this->slackNotification('An error occured while refreshing Lazada Access Token.');
                throw new \ErrorException($response->message);
            }
            info('Lazada Refresh Token');

            $this->saveConfig('LAZADA_ACCESS_TOKEN', $response->access_token);
            $this->saveConfig('LAZADA_REFRESH_TOKEN', $response->refresh_token);
            $this->saveConfig('LAZADA_TOKEN_EXPIRY', $response->refresh_expires_in);
            $this->saveConfig('LAZADA_TOKEN_LAST_UPDATE', Carbon::now());
            
            return $response;
        } catch (\Throwable $th) {
            $this->sendMail('it@fumaco.com', 'Lazada Access Token is about to expire', 'mail_templates/laz_token_expiry_reminder');
            $this->slackNotification('An error occured while refreshing Lazada Access Token.');
            throw new \Exception('An error occured while refreshing Lazada Access Token.', 500);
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
            $order_item_list = collect($orderItems->data)->whereIn('status', ['pending', 'packed'])->pluck('package_id')->unique();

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

    public function lazGetItems($skus = []){
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/products/get', 'GET');
            if($skus){
                $skus = json_encode($skus);
                $lazRequest->addApiParam('sku_seller_list', $skus);
            }

            $products = json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
            if($products->code){
                return $products;
                throw new \ErrorException('An error occured while getting Lazada Products', 500);
            }

            $products = isset($products->data->products) ?$products->data->products : [];

            $items = [];

            $lazada_product_properties = [
                'Status',
                'quantity',
                'Images',
                'SellerSku',
                'ShopSku',
                'Url',
                'saleProp',
                'multiWarehouseInventories',
                'package_width',
                'package_height',
                'fblWarehouseInventories',
                'special_price',
                'price',
                'channelInventories',
                'package_length',
                'Available',
                'package_weight',
                'SkuId',
            ];

            foreach ($products as $product) {
                $variants = $product->skus;
            
                foreach ($variants as $variant) {
                    $sku_id = $variant->SellerSku;
                    $name = $product->attributes->name ?? null;
                    $image = isset($product->images[0]) ? $product->images[0] : null;
            
                    $attributes = array_diff(array_keys(collect($variant)->toArray()), $lazada_product_properties);
                    $attributes = collect($attributes)->sort()->toArray();
                    $variant_description = implode(', ', array_map(function ($attribute) use ($variant) {
                        $attribute_value = $variant->$attribute;
                        return "$attribute: $attribute_value";
                    }, $attributes));
            
                    $items[] = [
                        'parent_item_id' => $product->item_id,
                        'sku_id' => $sku_id,
                        'product_url' => $variant->Url,
                        'image' => $image,
                        'name' => $name,
                        'variant' => $variant_description,
                        'qty' => $variant->quantity,
                        'price' => $variant->price
                    ];
                }
            }

            // return $products;
            return $items;
        } catch (\Throwable $th) {
            throw $th;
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

    // public function laz_get_statement ($date){
    //     try {
    //         $lazOp = $this->createLazopClient();
    //         $lazRequest = new LazopRequest('/finance/payout/status/get', 'GET');

    //         $parameters = [
    //             // 'created_after' => '2024-09-30',
    //             'created_after' => Carbon::parse($date)->subDay()->format('Y-m-d'),
    //         ];

    //         foreach($parameters as $title => $value){
    //             $lazRequest->addApiParam($title, $value);
    //         }

    //         $response = json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));

    //         $statement_array = collect($response->data)->map(function ($data) {
    //             $data->transaction_date = str_replace('PH10X4R-', null, $data->statement_number);
    //             $data->transaction_date = Carbon::createFromFormat('Y-md', $data->transaction_date)->format('d M Y');

    //             return $data;
    //         });

    //         return $statement_array;
    //     } catch (\Throwable $th) {
    //         throw $th;
    //     }
    // }

    public function laz_get_settlement ($date) {
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/finance/transaction/details/get', 'GET');

            $start_date = Carbon::parse($date)->subMonths(3)->format('Y-m-d');
            $date = Carbon::parse($date)->format('Y-m-d');

            $parameters = [
                'start_time' => $date,
                'end_time' => $date
            ];

            foreach($parameters as $title => $value){
                $lazRequest->addApiParam($title, $value);
            }

            $response = json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));

            return collect($response->data)->map(function ($arr) {
                $arr->amount = (float) str_replace(',', null, $arr->amount);
                $arr->fee = $arr->amount < 0 ? $arr->amount : 0;

                return $arr;
            });
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function laz_get_statement ($statement_number){
        try {
            $lazOp = $this->createLazopClient();
            $lazRequest = new LazopRequest('/finance/payout/status/get', 'GET');

            $created_after = str_replace('PH10X4R-', null, $statement_number);
            $created_after = Carbon::createFromFormat('Y-md', $created_after)->format('Y-m-d');

            $parameters = [
                'created_after' => $created_after,
                'statement_number' => 'PH10X4R-2025-0214',
            ];

            foreach($parameters as $title => $value){
                $lazRequest->addApiParam($title, $value);
            }

            $response = json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));

            $statement_array = collect($response->data)->map(function ($data) use ($statement_number) {
                if($data->statement_number != $statement_number){
                    return null;
                }

                $data->transaction_date = str_replace('PH10X4R-', null, $data->statement_number);
                $data->transaction_date = Carbon::createFromFormat('Y-md', $data->transaction_date)->format('d M Y');

                return $data;
            })->filter()->first();

            return $statement_array;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    // public function lazPrintManifest($orderId){
    //     try {
    //         $lazOp = $this->createLazopClient();
    //         $lazRequest = new LazopRequest('/order/document/get', 'GET');

    //         $item_data = $this->lazGetOrderItems($orderId);
    //         $order_item_ids = $item_data ? collect($item_data->data)->pluck('order_item_id') : [];

    //         $lazRequest->addApiParam('doc_type', 'carrierManifest');
    //         $lazRequest->addApiParam('order_item_ids', json_encode($order_item_ids));

    //         return json_decode($lazOp->execute($lazRequest, config('lazada.access_token')));
    //     } catch (\Throwable $th) {
    //         throw new \Exception('An error occured while retrieving manifest.', 500);
    //     }
    // }
}