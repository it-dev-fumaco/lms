<?php

namespace App\Http\Controllers;

use Validator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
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
            $validator = Validator::make($request->all(), ['code' => 'required']);

            if ($validator->fails()) {
                throw new \ErrorException('Authentication Code is required');
            }

            $response = $this->lazGenerateAccessToken($request->code);
            if($response->code != 0){
                return redirect('/settings/api/' . $platform)->with("error", $response->code . ": " . $response->message);
            }

            return redirect('/settings/api/' . $platform)->with("success", 'Lazada access token has been generated!');
        } catch (\Throwable $th) {
            return redirect('/settings/api/' . $platform)->with("error", 'An error occured while generating Lazada access token.');
        }
    }

    public function getMoviderBalance(){
        try {
            $sms = $this->moviderOP('balance');
            $sms['date'] = Carbon::now()->format('M. d, Y - h:i A');

            return response()->json($sms);
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function emailForm(){
        return view('settings.email');
    }

    public function saveEmail(Request $request){
        try {
            $values = $request->except('_token');

            foreach($values as $key => $value){
                $this->saveConfig($key, $value);
            }

            return redirect()->back()->with("success", "Email Setup Updated!");
        } catch (\Throwable $th) {
            throw $th;
            return redirect()->back()->with("error", "An error occured. Please try again!");
        }
    }
}
