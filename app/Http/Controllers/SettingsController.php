<?php

namespace App\Http\Controllers;

use Validator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use App\Traits\GeneralTrait;
use App\Traits\LazadaTrait;

class SettingsController extends Controller
{    
    use LazadaTrait;
    use GeneralTrait;
    public function viewForm($platform){
        return view('settings.api', compact('platform'));
    }

    public function saveForm($platform, Request $request){
        try {
            $values = $request->except('_token');
            $filePath = config_path("$platform.php");

            File::put($filePath, '<?php' . PHP_EOL . PHP_EOL . 'return [' . PHP_EOL);
            foreach($values as $key => $value){
                $this->saveConfig(strtoupper($platform."_".$key), $value);
                switch (strtolower($key)) {
                    case 'api_key':
                        $config_key = 'app_key';
                        break;
                    case 'client_id':
                        $config_key = 'secret_key';
                        break;
                    default:
                        $config_key = strtolower($key);
                        break;
                }

                File::append($filePath, '    "'.$config_key.'" => env(\''.strtoupper($platform."_".$key).'\', \'\'),' . PHP_EOL);
            }
            File::append($filePath, '];' . PHP_EOL);

            return redirect()->back()->with("success", "API Configuration Updated!");
        } catch (\Throwable $th) {
            return redirect()->back()->with("error", "An error occured. Please try again!");
        }
    }

    public function generateAccessToken($platform, Request $request){
        try {
            $validator = Validator::make($request->all(), ['auth_code' => 'required']);

            if ($validator->fails()) {
                throw new \ErrorException('Authentication Code is required');
            }

            $response = $this->lazGenerateAccessToken($request->auth_code);

            if($response->code != 0){
                throw new \ErrorException('An error occured. Please try again.');
            }

            return response()->json(['success' => 1, 'message' => 'Lazada access token has been generated!']);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function getMoviderBalance(){
        try {
            $base_url = config('movider.base_url');

            if(!$base_url){
                throw new \ErrorException('Movider API not configured!');
            }
            $api_key = config('movider.app_key');
            $secret_key = config('movider.secret_key');
            $sms = Http::asForm()->withHeaders([
                'Accept' => 'application/json',
                'Content-Type' => 'application/x-www-form-urlencoded',
            ])->post("$base_url/balance", [
                'api_key' => $api_key,
                'api_secret' => $secret_key
            ]);

            $sms = json_decode($sms, true);
            $sms['date'] = Carbon::now()->format('M. d, Y - h:i A');

            return response()->json($sms);
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
