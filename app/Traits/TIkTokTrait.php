<?php

namespace App\Traits;

use Carbon\Carbon;

use App\Traits\GeneralTrait;
use Illuminate\Support\Facades\Http;

trait TikTokTrait
{
    use GeneralTrait;

    public function generateTiktokSign($apiPathName, $appSecret, $params = []){
        try {
            $paramsToBeSigned = $params;
            $stringToBeSigned = '';

            // 1. Extract all query param EXCEPT ' sign ', ' access_token ', reorder the params based on alphabetical order.
            unset($paramsToBeSigned['sign'], $paramsToBeSigned['access_token']);
            ksort($paramsToBeSigned);

            // 2. Concat all the param in the format of {key}{value}
            foreach ($paramsToBeSigned as $k => $v) {
                if (!is_array($v)) {
                    $stringToBeSigned .= "$k$v";
                }
            }

            // 3. Append the request path to the beginning
            $stringToBeSigned = $apiPathName . $stringToBeSigned;

            // 4. Wrap string generated in step 3 with app_secret.
            $stringToBeSigned = $appSecret . $stringToBeSigned . $appSecret;

            // 7. Use sha256 to generate sign with salt(secret).
            return hash_hmac('sha256', $stringToBeSigned, $appSecret);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    private function tiktokOperation($method, $endpoint, $additional_params = [], $auth = false){
        try {
            $access_token = config('tiktok.access_token');
            $timestamp = Carbon::now()->timestamp;
            $secret_key = config('tiktok.secret_key');
            $app_key = config('tiktok.app_key');
            $shop_id = config('tiktok.client_id');

            $url = $auth ? config('tiktok.auth_url') : config('tiktok.base_url');
            $full_url = $url.$endpoint;

            if($auth){
                $params = [
                    'app_key' => config('tiktok.app_key'),
                    'app_secret' => config('tiktok.secret_key'),
                ];
            }else{
                $params = [
                    'access_token' => $access_token,
                    'app_key' => $app_key,
                    'shop_id' => $shop_id,
                    'timestamp' => $timestamp,
                    'version' => '202309',
                ];

                $sign = $this->generateTikTokSign($endpoint, $secret_key, $params);

                $params['sign'] = $sign;
            }

            $params = collect($params)->merge($additional_params)->toArray();

            $response = Http::withOptions([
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

    public function tiktokGenerateAccessToken($auth_code){
        try {
            $endpoint = '/api/v2/token/get';

            $params = [
                'auth_code' => $auth_code,
                'grant_type' => 'authorized_code'
            ];

            $response = $this->tiktokOperation('get', $endpoint, $params, true);

            if($response['code']){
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

    public function tiktokRefreshAccessToken() {
        try {
            $endpoint = '/api/v2/token/refresh';

            $current_refresh_token = config('tiktok.refresh_token');

            $params = [
                'refresh_token' => $current_refresh_token,
                'grant_type' => 'refresh_token'
            ];

            $response = $this->tiktokOperation('get', $endpoint, $params, true);

            if($response['code']){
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
            throw $th;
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
}