<?php

namespace App\Http\Controllers;

use App\Traits\GeneralTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Session;
use Validator;
use LdapRecord\Models\ActiveDirectory\User;
use LdapRecord\Container;
class LoginController extends Controller
{
    use GeneralTrait;

    private function check_ldap_connection(){
        try {
            Container::getDefaultConnection()->connect();

            return true;
        } catch (\Throwable $th) {
            //throw $th;
            return false;
        }
    }
    public function loginForm(Request $request){
        $user = Session::get('logged_user');
        $verified = isset($user['verified']) ? $user['verified'] : 0;
        if($user && $verified){
            return redirect('/');
        }

        return view('login');
    }

    public function checkLockout($lockoutKey){
        $locked_out = $remaining_time = 0;
        if (Cache::has($lockoutKey)) {
            $locked_out = 1;
            $last_attempt = Cache::get($lockoutKey.'_timestamp');

            $currentTime = Carbon::now();
            $targetTime = Carbon::parse($last_attempt)->addMinutes(30);

            $remaining_time = max(0, $targetTime->diffInSeconds($currentTime));
        }

        return compact('locked_out', 'remaining_time');
    }

    public function getBackoffDelay($attempt) {
        $initialDelay = 2;
        $maxDelay = 32;
        $jitterFactor = 0.5; // Jitter factor (0 to 1)
      
        $delay = $initialDelay * pow(2, $attempt - 1);
        $jitter = rand(0, $delay * $jitterFactor);
      
        return min($delay + $jitter, $maxDelay);
    }

    public function login(Request $request){
        try {
            $ldap_connection = $this->check_ldap_connection();

            if(!$ldap_connection){
                return response()->json(['success' => 0, 'message' => 'LDAP connection failure. Please contact the system administrator.']);
            }

            $username = str_replace('@fumaco.local', null, $request->email);
            $username = str_replace('@fumaco.com', null, $username);
            $lock_username = str_replace('.', null, $username);
            $lockoutKey = 'lockout_' . $lock_username;

            if(Cache::get($lockoutKey)){
                $log = [
                    'username' => $username,
                    'ip' => $request->ip(),
                    'timestamp' => Carbon::now()->toDateTimeString(),
                    'attempts' => 1,
                    'locked_out' => 1
                ];

                $this->failedLogin($log);

                if(!$request->ajax()){
                    return redirect('/login')->with('error', 'Your account is temporarily locked for 30 minutes due to several failed login attempts. Please try again later.');
                }

                return response()->json(['success' => 0, 'message' => 'Your account is temporarily locked for 30 minutes due to several failed login attempts. Please try again later.', 'locked' => $lockoutKey]);
            }

            $rules = array(
                'email' => 'required'
            );

            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                return response()->json(['success' => 0, 'message' => 'All fields are required.']);
            }

            $full_username = $username . '@fumaco.local';

            $ldap_groups = env('LDAP_GROUPS', '');
            $allowedGroups = $ldap_groups ? explode(',', $ldap_groups) : [];
            $connection = Container::getDefaultConnection();
            if ($connection->auth()->attempt($full_username, $request->password, true)) {
                $this->clearLockout($lockoutKey);

                $user = User::findBy('samaccountname', $username);

                $name = ucwords(str_replace('.', ' ', $username));
                $name = isset($user->cn[0]) ? $user->cn[0] : $name;
                $groups = $user->groups()->get();
    
                $userGroups = [];
                foreach ($groups as $group) {
                    array_push($userGroups, $group->getName());
                }

                $allowedUserGroups = array_intersect($allowedGroups, $userGroups);    
                $isAllowed = count($allowedUserGroups) > 0 ? true : false;
    
                if ($isAllowed) {
                    $otp = $this->sendOTP($username);
                    if(!$otp){
                        return response()->json(['success' => 0, 'message' => 'An error occured while sending OTP. Please try again.']);
                    }

                    $user_arr = [
                        'name' => $name,
                        'username' => $full_username,
                        'last_login' => Carbon::now()->toDateTimeString(),
                        'user_group' => collect($allowedUserGroups)->first(),
                        'verified' => 0
                    ];
            
                    Session::put('logged_user', $user_arr);
    
                    return response()->json(['success' => 1, 'message' => 'User allowed.', 'user' => $full_username]);
                } else {
                    Session::forget('logged_user');
                    return response()->json(['success' => 0, 'message' => 'User not allowed.']);
                }
            } else {
                Session::forget('logged_user');

                $error = 'Invalid username and/or password.';

                if(!Cache::has($lockoutKey.'_attempts')){
                    Cache::add($lockoutKey.'_attempts', 0, Carbon::now()->addMinutes(30));
                }

                $attempts = Cache::increment($lockoutKey.'_attempts', 1);

                $log = [
                    'username' => $request->email,
                    'ip' => $request->ip(),
                    'timestamp' => Carbon::now()->toDateTimeString(),
                    'attempts' => $attempts,
                    'lockout_key' => $lockoutKey
                ];

                if ($attempts >= 3) {
                    Cache::put($lockoutKey, true, Carbon::now()->addMinutes(30));
                    Cache::put($lockoutKey.'_timestamp', Carbon::now()->toDateTimeString(), Carbon::now()->addMinutes(30));
    
                    $error = 'Too many failed attempts. Please try again later.';
                    $this->sendMail('it@fumaco.com', 'LMS - A User has been locked out', 'mail_templates/lockout', $log);
                }

                $this->failedLogin($log);

                sleep($this->getBackoffDelay($attempts));
                return response()->json(['success' => 0, 'message' => $error]);
                // return redirect()->back()->withErrors($error)->withInput($request->except('password'));
            }
        } catch (\Throwable $th) {
            Session::forget('logged_user');
            // throw $th;
            return response()->json(['success' => 0, 'message' => 'An error occured. Please try again']);
            // return redirect()->back()->withErrors('An error occured. Please try again')->withInput($request->except('password'));
        }
    }

    public function sendOTP($recipient){
        try {
            $otp = rand(11111, 99999);

            $mail = $this->sendMail("$recipient@fumaco.com", 'LMS - TWO-FACTOR AUTHENTICATION', 'mail_templates/otp', compact('otp'));

            Cache::put("OTP", $otp, now()->addMinutes(10));

            return 1;
        } catch (\Throwable $th) {
            // throw $th;
            return 0;
        }
    }

    public function verify(Request $request){
        if(!Cache::has('OTP')){
            return response()->json(['success' => 0, 'message' => 'OTP has expired. Please login again.']);
        }

        $otp = Cache::get('OTP');
        if($otp != $request->otp){
            sleep(5);
            return response()->json(['success' => 0, 'message' => 'Incorrect OTP. Please try again.']);
        }

        Cache::forget('OTP');
        Session::put('logged_user.verified', 1);
        $user_arr = Session::get('logged_user');

        $log_data = $this->getJson('logs.json');
        $log_data = isset($log_data['login']) ? $log_data['login'] : [];

        $log_data = collect($log_data)->merge([$user_arr]);

        $log['login'] = $log_data;

        Storage::disk('public')->put('logs.json', json_encode($log));

        return response()->json(['success' => 1, 'message' => 'Verified!']);
    }

    public function failedLogin($data){
        $username = str_replace('.', '-', $data['username']);
        $lockedout_arr = Cache::has('lockedout_users') ? Cache::get('lockedout_users') : [];

        if(isset($lockedout_arr[$username])){
            $attempts = $lockedout_arr[$username]['attempts'] + 1;
            $lockedout_arr[$username]['attempts'] = $attempts;
            $lockedout_arr[$username]['timestamp'] = Carbon::now()->toDateTimeString();
        }else{
            $lockedout_arr[$username] = $data;
        }

        Cache::put('lockedout_users', $lockedout_arr, Carbon::now()->addMinutes(30));

        return 1;
    }

    public function clearLockout($lockoutKey){
        Cache::forget($lockoutKey);
        Cache::forget($lockoutKey.'_timestamp');
        Cache::forget($lockoutKey.'_attempts');

        return 1;
    }

    public function logout(){
        Cache::forget('OTP');
        Session::forget('logged_user');
        Session::flush();

        return redirect('/login');
    }
}
