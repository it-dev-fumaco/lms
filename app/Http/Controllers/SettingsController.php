<?php

namespace App\Http\Controllers;

use Validator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use App\Traits\GeneralTrait;
use App\Traits\LazadaTrait;
use Illuminate\Support\Facades\Cache;
use Illuminate\Pagination\LengthAwarePaginator;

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
            return redirect()->back()->with("error", "An error occured. Please try again!");
        }
    }

    public function systemSettings(){
        return view('settings.system');
    }

    public function lockedUsers(Request $request){
        try {
            $locked_users = Cache::has('lockedout_users') ? Cache::get('lockedout_users') : [];
            $locked_users = collect($locked_users)->filter(function ($q){
                $now = Carbon::now();
                $last_login = Carbon::parse($q['timestamp']);
                $check_expiry = $last_login->diffInMinutes($now);

                return $last_login->toDateString() === $now->toDateString() && $check_expiry < 45;
                return $last_login->toDateString() === $now->toDateString() && $check_expiry < 45 && $q['attempts'] >= 3;
            })->values()->all();

            Cache::forget('lockedout_users');
            Cache::put('lockedout_users', $locked_users);

            // Get current page form url e.x. &page=1
            $currentPage = LengthAwarePaginator::resolveCurrentPage();
            // Create a new Laravel collection from the array data
            $itemCollection = collect($locked_users);
            // Define how many items we want to be visible in each page
            $perPage = 10;
            // Slice the collection to get the items to display in current page
            $currentPageItems = $itemCollection->slice(($currentPage * $perPage) - $perPage, $perPage)->all();
            // Create our paginator and pass it to the view
            $paginatedItems= new LengthAwarePaginator($currentPageItems , count($itemCollection), $perPage);
            // set url path for generted links
            $paginatedItems->setPath($request->url());
            $locked_users = $paginatedItems;

            return view('settings.locked_users', compact('locked_users'));
        } catch (\Throwable $th) {
            throw $th;
            // return response()->json(['success' => 0, 'message' => 'An error occured. Please try again.']);
        }
    }

    public function unlockAccount(Request $request){
        try {
            $key = $request->key;
            $ip = $request->ip;
            $locked_users = Cache::get('lockedout_users');

            if(isset($locked_users)){
                unset($locked_users[$key]);
            }
            
            $locked_users = collect($locked_users)->values()->all();

            Cache::forget('lockedout_users');
            Cache::forget("lockout_$ip");
            Cache::forget("lockout_${ip}_attempts");
            Cache::forget("lockout_${ip}_timestamp");
            Cache::put('lockedout_users', $locked_users);

            return response()->json(['success' => 1, 'message' => "Account Unlocked!"]);
        } catch (\Throwable $th) {
            //throw $th;
            return response()->json(['success' => 0, 'message' => 'An error occured. Please try again.']);
        }
    }
}
