<?php

declare(strict_types=1);

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Support\Facades\Http;

trait TKTrait
{
    use GeneralTrait;

    protected $app_key;

    protected $shop_id;

    protected $secret_key;

    protected $shop_cipher;

    protected $access_token;

    protected $current_refresh_token;

    public function __construct()
    {
        $this->app_key = config('tiktok.app_key');
        $this->shop_id = config('tiktok.client_id');
        $this->secret_key = config('tiktok.secret_key');
        $this->shop_cipher = config('tiktok.shop_cipher');
        $this->access_token = config('tiktok.access_token');
        $this->current_refresh_token = config('tiktok.refresh_token');
    }

    public function generateTiktokSign($apiPathName, $appSecret, $params = [])
    {
        try {
            $paramsToBeSigned = $params;
            $stringToBeSigned = '';

            // 1. Extract all query param EXCEPT ' sign ', ' access_token ', reorder the params based on alphabetical order.
            unset($paramsToBeSigned['sign'], $paramsToBeSigned['access_token']);
            ksort($paramsToBeSigned);

            // 2. Concat all the param in the format of {key}{value}
            foreach ($paramsToBeSigned as $k => $v) {
                if (! is_array($v)) {
                    $stringToBeSigned .= "{$k}{$v}";
                }
            }

            // 3. Append the request path to the beginning
            $stringToBeSigned = $apiPathName.$stringToBeSigned;

            // 4. Wrap string generated in step 3 with app_secret.
            $stringToBeSigned = $appSecret.$stringToBeSigned.$appSecret;

            // 7. Use sha256 to generate sign with salt(secret).
            return hash_hmac('sha256', $stringToBeSigned, $appSecret);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    private function tiktokOperation($method, $endpoint, $params = [], $auth = false)
    {
        try {
            $access_token = $this->access_token;

            $url = $auth ? config('tiktok.auth_url') : config('tiktok.base_url');
            $full_url = $url.$endpoint;

            $response = Http::withOptions([
                'Content-Type' => 'application/json',
                'verify' => false,
            ])->withHeaders([
                'x-tts-access-token' => $access_token,
            ])->$method($full_url, $params);
            $response = json_decode($response, true);

            return $response;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function tiktokGenerateAccessToken($auth_code)
    {
        try {
            $endpoint = '/api/v2/token/get';
            $secret_key = $this->secret_key;
            $app_key = $this->app_key;

            $params = [
                'app_key' => $app_key,
                'app_secret' => $secret_key,
                'auth_code' => $auth_code,
                'grant_type' => 'authorized_code',
            ];

            $response = $this->tiktokOperation('get', $endpoint, $params, true);

            if ($response['code']) {
                throw new \ErrorException($response['message']);
            }

            $data = $response['data'];

            $this->saveConfig('TIKTOK_ACCESS_TOKEN', $data['access_token']);
            $this->saveConfig('TIKTOK_REFRESH_TOKEN', $data['refresh_token']);
            $this->saveConfig('TIKTOK_REFRESH_TOKEN_EXPIRY', $data['refresh_token_expire_in']);
            $this->saveConfig('TIKTOK_TOKEN_EXPIRY', $data['access_token_expire_in']);
            $this->saveConfig('TIKTOK_TOKEN_LAST_UPDATE', Carbon::now());

            return $response;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function tiktokRefreshAccessToken()
    {
        try {
            $endpoint = '/api/v2/token/refresh';

            $current_refresh_token = config('tiktok.refresh_token');
            $secret_key = config('tiktok.secret_key');
            $app_key = config('tiktok.app_key');

            $params = [
                'app_key' => $app_key,
                'app_secret' => $secret_key,
                'refresh_token' => $current_refresh_token,
                'grant_type' => 'refresh_token',
            ];

            $response = $this->tiktokOperation('get', $endpoint, $params, true);

            if ($response['code']) {
                $this->slackNotification('An error occured while refreshing Tiktok Access Token.');
                throw new \ErrorException($response['message']);
            }

            $data = $response['data'];

            $this->saveConfig('TIKTOK_ACCESS_TOKEN', $data['access_token']);
            $this->saveConfig('TIKTOK_REFRESH_TOKEN', $data['refresh_token']);
            $this->saveConfig('TIKTOK_REFRESH_TOKEN_EXPIRY', $data['refresh_token_expire_in']);
            $this->saveConfig('TIKTOK_TOKEN_EXPIRY', $data['access_token_expire_in']);
            $this->saveConfig('TIKTOK_TOKEN_LAST_UPDATE', Carbon::now());

            return $data;
        } catch (\Throwable $th) {
            $this->slackNotification('An error occured while refreshing Tiktok Access Token.');
            throw $th;
        }
    }

    public function tiktokGetReturns($size = 10, $sort_type = 1, $order_number = null)
    {
        try {
            $endpoint = '/api/reverse/reverse_order/list';
            $timestamp = Carbon::now()->timestamp;
            $access_token = config('tiktok.access_token');
            $secret = config('tiktok.secret_key');
            $app_key = config('tiktok.app_key');

            $params = [
                'access_token' => $access_token,
                'app_key' => $app_key,
                'timestamp' => $timestamp,
                'offset' => 0,
                'size' => $size,
                'sort_type' => $sort_type,
                'reverse_type' => 2,
            ];

            if ($order_number) {
                $params['order_id'] = $order_number;
            }

            $sign = $this->generateTiktokSign($endpoint, $secret, $params);

            $params['sign'] = $sign;
            $query = http_build_query($params);

            $response = $this->tiktokOperation('POST', $endpoint.'?'.$query, $params);

            if ($response['message'] !== 'Success') {
                throw new \ErrorException($response['message']);
            }

            return isset($response['data']['reverse_list']) ? $response['data']['reverse_list'] : [];
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function tiktokCancelReasons($order_number)
    {
        try {
            $order_data = $this->tiktokGetOrderDetails([(string) $order_number]);
            if (! isset($order_data[0])) {
                return [];
            }

            $order_details = $order_data[0];
            $order_status = $order_details['order_status'];

            $endpoint = '/api/reverse/reverse_reason/list';
            $timestamp = Carbon::now()->timestamp;
            $access_token = $this->access_token;
            $secret = $this->secret_key;
            $app_key = $this->app_key;

            switch ($order_status) {
                case 100: // UNPAID
                case 105: // ON_HOLD
                    $fulfillment_status = 1; // UNINITIATE
                    break;
                case 111: // AWAITING_SHIPMENT
                case 112: // AWAITING_COLLECTION
                case 114: // PARTIALLY_SHIPPING
                    $fulfillment_status = 2; // BEFORE_RTS
                    break;
                case 121: // IN_TRANSIT
                    $fulfillment_status = 3; // RTS
                    break;
                case 122: // DELIVERED
                case 130: // COMPLETED
                    $fulfillment_status = 4; // DELIVERED
                    break;
                default:
                    $fulfillment_status = null;
            }

            if (! $fulfillment_status) {
                return [];
            }

            $params = [
                'access_token' => $access_token,
                'app_key' => $app_key,
                'timestamp' => $timestamp,
                'reverse_action_type' => 1,
                'reason_type' => 1,
                'fulfillment_status' => $fulfillment_status,
            ];
            $sign = $this->generateTiktokSign($endpoint, $secret, $params);

            $params['sign'] = $sign;
            $query = http_build_query($params);

            $response = $this->tiktokOperation('GET', "{$endpoint}?{$query}", $params);
            if (! isset($response['code']) || $response['code']) {
                $err = isset($response['message']) ? $response['message'] : 'An error occured while getting cancel reasons';
                throw new \ErrorException($err);
            }

            return collect($response['data']['reverse_reason_list'])->map(function ($reason) {
                return [
                    'id' => $reason['reverse_reason_key'],
                    'name' => $reason['reverse_reason'],
                ];
            });
        } catch (\Throwable $th) {
            // throw $th;
            return ['error' => 1, 'message' => $th->getMessage()];
        }
    }

    public function tiktokCancelOrder($order_id, $cancel_reason_key)
    {
        try {
            $endpoint = '/api/reverse/order/cancel';
            $timestamp = Carbon::now()->timestamp;
            $access_token = $this->access_token;
            $secret = $this->secret_key;
            $app_key = $this->app_key;
            $shop_id = $this->shop_id;

            $params = [
                'access_token' => $access_token,
                'app_key' => $app_key,
                'timestamp' => $timestamp,
                'order_id' => (string) $order_id,
                'shop_id' => $shop_id,
                'cancel_reason_key' => $cancel_reason_key,
                'version' => 202212,
            ];

            $sign = $this->generateTiktokSign($endpoint, $secret, $params);

            $params['sign'] = $sign;
            $query = http_build_query($params);

            $response = $this->tiktokOperation('POST', "{$endpoint}?{$query}", $params);

            if ($response['message'] !== 'Success') {
                throw new \ErrorException($response['message']);
            }

            return ['success' => 1, 'message' => 'Order Canceled'];
        } catch (\Throwable $th) {
            return ['success' => 0, 'message' => $th->getMessage()];
        }
    }

    public function tiktokReturnOrder($return_id)
    {
        try {
            $endpoint = '/api/reverse/reverse_request/confirm';
            $timestamp = Carbon::now()->timestamp;
            $access_token = config('tiktok.access_token');
            $secret = config('tiktok.secret_key');
            $app_key = config('tiktok.app_key');
            $shop_id = config('tiktok.client_id');

            $params = [
                'access_token' => $access_token,
                'app_key' => $app_key,
                'timestamp' => $timestamp,
                'shop_id' => $shop_id,
                'version' => 202212,
                'reverse_order_id' => $return_id,
            ];

            $sign = $this->generateTiktokSign($endpoint, $secret, $params);

            $params['sign'] = $sign;
            $query = http_build_query($params);

            $response = $this->tiktokOperation('POST', "{$endpoint}?{$query}", $params);

            if ($response['message'] !== 'Success') {
                throw new \ErrorException($response['message']);
            }

            return ['success' => 1, 'message' => 'Order Canceled'];
        } catch (\Throwable $th) {
            return ['success' => 0, 'message' => $th->getMessage()];
        }
    }

    public function tiktokGetOrders($additional_params = [])
    {
        try {
            $timestamp = Carbon::now()->timestamp;
            $access_token = $this->access_token;
            $secret = $this->secret_key;
            $app_key = $this->app_key;

            $params = [
                'access_token' => $access_token,
                'app_key' => $app_key,
                'shop_cipher' => '',
                'timestamp' => $timestamp,
                'version' => '202212',
                'page_size' => 10,
            ];

            if ($additional_params) {
                $params = collect($params)->merge($additional_params)->toArray();
            }

            $endpoint = '/api/orders/search';
            $sign = $this->generateTiktokSign($endpoint, $secret, $params);

            $params['sign'] = $sign;
            $query = http_build_query($params);

            $url = "{$endpoint}?{$query}";

            $response = $this->tiktokOperation('post', $url, $params);

            if (! isset($response['code']) || $response['code']) {
                return $response;
                throw new \ErrorException('error', 1);
            }

            return $response;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function tiktokGetOrderDetails($order_ids)
    {
        try {
            $order_ids = collect($order_ids)->unique()->values()->all();
            $timestamp = Carbon::now()->timestamp;
            $access_token = $this->access_token;
            $secret = $this->secret_key;
            $app_key = $this->app_key;

            $params = [
                'access_token' => $access_token,
                'app_key' => $app_key,
                'timestamp' => $timestamp,
                'version' => '202212',
            ];
            $endpoint = '/api/orders/detail/query';
            $sign = $this->generateTiktokSign($endpoint, $secret, $params);

            $params['sign'] = $sign;
            $query = http_build_query($params);
            $params['order_id_list'] = $order_ids;

            $url = "{$endpoint}?{$query}";

            $response = $this->tiktokOperation('post', $url, $params);

            if (! isset($response['code']) || $response['code']) {
                return $response;
                throw new \ErrorException('error', 1);
            }

            $order_details = $response['data']['order_list'];
            $order_details = collect($order_details)->map(function ($order) {
                $created_at = Carbon::now();
                if (isset($order['create_time'])) {
                    $created_at = $this->timestampFromMilisecond($order['create_time']);
                }

                $sla_time_stamp = Carbon::now();
                if (isset($order['tts_sla'])) {
                    $sla_time_stamp = Carbon::createFromTimestamp($order['tts_sla'])->toDateTimeString();
                }

                $order['created_at'] = $created_at;
                $order['sla_time_stamp'] = $sla_time_stamp;

                return $order;
            });

            return $order_details;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function tiktokShipPackage($order_id)
    {
        try {
            $timestamp = Carbon::now()->timestamp;
            $access_token = $this->access_token;
            $secret = $this->secret_key;
            $app_key = $this->app_key;

            $order_details = $this->tiktokGetOrderDetails([(string) $order_id]);

            // Get all package ids from multidimensional array
            $package_ids = collect($order_details)->flatMap(function ($order) {
                return collect($order['package_list'])->pluck('package_id');
            })->unique()->values();

            $params = [
                'access_token' => $access_token,
                'app_key' => $app_key,
                'timestamp' => $timestamp,
                'version' => '202212',
            ];
            $endpoint = '/api/fulfillment/rts';

            foreach ($package_ids as $package_id) {
                $params['package_id'] = $package_id;
                $sign = $this->generateTiktokSign($endpoint, $secret, $params);

                $params['sign'] = $sign;
                $query = http_build_query($params);

                $url = "{$endpoint}?{$query}";

                $response = $this->tiktokOperation('post', $url, $params);

                if ($response['code']) {
                    throw new \ErrorException(isset($response['message']) ? $response['message'] : 'An error occured. Please try again.');
                }
            }

            return $response;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function tiktokGetDocument($order_id, $document = 'SHIPPING_LABEL')
    {
        try {
            $timestamp = Carbon::now()->timestamp;
            $access_token = $this->access_token;
            $secret = $this->secret_key;
            $app_key = $this->app_key;

            $params = [
                'access_token' => $access_token,
                'app_key' => $app_key,
                'shop_cipher' => '',
                // 'shop_id' => '',
                'timestamp' => $timestamp,
                'version' => '202212',
                'order_id' => $order_id,
                'document_type' => $document,
            ];
            $endpoint = '/api/logistics/shipping_document';
            $sign = $this->generateTiktokSign($endpoint, $secret, $params);

            $params['sign'] = $sign;
            $query = http_build_query($params);

            $url = "{$endpoint}?{$query}";

            $response = $this->tiktokOperation('get', $url, $params);

            return $response;
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function tiktokGetOrderTrace($order_id)
    {
        try {
            $timestamp = Carbon::now()->timestamp;
            $access_token = $this->access_token;
            $secret = $this->secret_key;
            $app_key = $this->app_key;
            $shop_id = $this->shop_id;
            $shop_cipher = $this->shop_cipher;

            $params = [
                'access_token' => $access_token,
                'app_key' => $app_key,
                'shop_cipher' => $shop_cipher,
                'shop_id' => $shop_id,
                'timestamp' => $timestamp,
                'version' => '202212',
                'order_id' => $order_id,
            ];

            $endpoint = '/api/logistics/ship/get';
            $sign = $this->generateTiktokSign($endpoint, $secret, $params);

            $params['sign'] = $sign;
            $query = http_build_query($params);

            $url = "{$endpoint}?{$query}";

            $response = $this->tiktokOperation('get', $url, $params);

            if (! isset($response['code']) || $response['code']) {
                // return $response;
                throw new \ErrorException('error', 1);
            }

            $tracking_info = $response['data']['tracking_info_list'][0]['tracking_info'];
            $tracking_info = collect($tracking_info)->map(function ($info) {
                $info = (object) $info;
                $explode = explode('.', $info->description);
                $title = $explode[0];
                $description = $explode[1];
                $update_time = $this->timestampFromMilisecond($info->update_time);

                $info->package_location_name = null;
                $info->status_code = null;
                $info->proof_images = null;
                $info->detail_type = null;
                $info->receive_time = $update_time;
                $info->description = $description;
                $info->title = $title;
                $info->event_time = $update_time;

                return $info;
            });

            return $tracking_info;

        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
