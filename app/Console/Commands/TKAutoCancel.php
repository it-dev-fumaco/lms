<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Models\SalesOrder;

use App\Traits\TKTrait;
use App\Traits\OrdersTrait;
use Illuminate\Support\Facades\Http;

use Carbon\Carbon;

class TKAutoCancel extends Command
{
    use TKTrait, OrdersTrait;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tk:auto-cancel';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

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
        parent::__construct(); // Call the parent constructor
    }

    /**
     * Execute the console command.
     */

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

    private function tiktokOperation($method, $endpoint, $params = [], $auth = false){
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
    public function tiktokGetOrders($additional_params = []){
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
                'page_size' => 10
            ];

            if($additional_params){
                $params = collect($params)->merge($additional_params)->toArray();
            }

            $endpoint = '/api/orders/search';
            $sign = $this->generateTiktokSign($endpoint, $secret, $params);
    
            $params['sign'] = $sign;
            $query = http_build_query($params);
    
            $url = "$endpoint?$query";
    
            $response = $this->tiktokOperation('post', $url, $params);

            if(!isset($response['code']) || $response['code']){
                throw new \ErrorException('error', 1);
            }

            return $response;
        } catch (\Throwable $th) {
            throw $th;
        }
    }
    public function handle()
    {
        ini_set('max_execution_time', 3600);
        try {
            if(!config('tiktok.auto_cancel')){
                return null;
            }

            $parameters = [
                'page_size' => 100,
                'sort_by' => 'CREATE_TIME',
                'sort_type' => 1,
                'order_status' => 140
            ];
        
            $canceled_orders = $this->tiktokGetOrders($parameters);
            info($canceled_orders);
        
            if(!isset($canceled_orders['data']['order_list'])){
                return 0;
            }
        
            $canceled_orders = $canceled_orders['data']['order_list'];
        
            $order_numbers = collect($canceled_orders)->pluck('order_id');
            $pending_to_cancel = SalesOrder::whereIn('po_no', $order_numbers)->where('customer', 'TIKTOK SHOP PHILIPPINES')->where('docstatus', 1)->pluck('po_no');
        
            $diff = 100 - count($pending_to_cancel);
        
            if($diff > 0){
                $parameters = [
                    'page_size' => $diff,
                    'sort_by' => 'CREATE_TIME',
                    'sort_type' => 1,
                    'order_status' => 111
                ];
        
                $cancel_requests = $this->tiktokGetOrders($parameters);
        
                if(!isset($cancel_requests['data']['order_list'])){
                    return 0;
                }
        
                $cancel_requests = $cancel_requests['data']['order_list'];

                $cancel_requests_order_numbers = collect($cancel_requests)->pluck('order_id');
                $cancel_requests = SalesOrder::whereIn('po_no', $cancel_requests_order_numbers)->where('customer', 'TIKTOK SHOP PHILIPPINES')->where('docstatus', 1)->pluck('po_no');
        
                $pending_to_cancel = collect($pending_to_cancel)->merge($cancel_requests);
            }

            $count = count($pending_to_cancel);
            
            if($count > 0){
                info("Tiktok Auto-cancel Initialized...");

                info("No. of orders to cancel: $count");
                foreach($pending_to_cancel as $order_number){
                    $cancellation_array[$order_number] = $this->cancelERPDocuments($order_number, 'TIKTOK SHOP PHILIPPINES');
                }

                info($cancellation_array);

                info("Tiktok Auto-cancel Complete...");
            }
        } catch (\Throwable $th) {
            info($th);
            throw $th;
        }
    }
}
