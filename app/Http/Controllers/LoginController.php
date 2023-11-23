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
    public function loginForm(Request $request){
        $user = Session::get('logged_user');
        $verified = isset($user['verified']) ? $user['verified'] : 0;
        if($user && $verified){
            return redirect('/');
        }

        if(Cache::has('OTP')){
            return redirect('/login/verify');
        }

        return view('login');
    }

    public function checkLockout($lockoutKey){
        $locked_out = $remaining_time = 0;
        if (Cache::has($lockoutKey)) {
            $locked_out = 1;
            $last_attempt = Cache::get($lockoutKey.'_timestamp');

            $currentTime = Carbon::now();
            $targetTime = Carbon::parse($last_attempt)->addMinutes(45);

            $remaining_time = max(0, $targetTime->diffInSeconds($currentTime));
        }

        return compact('locked_out', 'remaining_time');
    }

    public function login(Request $request){
        try {
            $lockoutKey = 'lockout_' . $request->ip();

            if(Cache::get($lockoutKey)){
                $log = [
                    'username' => $request->email,
                    'ip' => $request->ip(),
                    'timestamp' => Carbon::now()->toDateTimeString(),
                    'attempts' => 1,
                    'locked_out' => 1
                ];

                $this->failedLogin($log);

                return redirect()->back()->withErrors('Too many failed attempts. Please try again later.')->withInput($request->except('password'));
            }

            $rules = array(
                'email' => 'required'
            );

            $validator = Validator::make($request->all(), $rules);

            if ($validator->fails()) {
                return redirect()->back()->withErrors($validator)->withInput($request->except('password'));
            }

            $username = str_replace('@fumaco.local', null, $request->email);
            $full_username = $username . '@fumaco.local';

            $ldap_groups = env('LDAP_GROUPS', '');
            $allowedGroups = $ldap_groups ? explode(',', $ldap_groups) : [];
            $connection = Container::getDefaultConnection();
            if ($connection->auth()->attempt($full_username, $request->password, true)) {
                $this->clearLockout($lockoutKey);

                $user = User::findBy('samaccountname', $username);
                $groups = $user->groups()->get();
    
                $userGroups = [];
                foreach ($groups as $group) {
                    array_push($userGroups, $group->getName());
                }

                $allowedUserGroups = array_intersect($allowedGroups, $userGroups);    
                $isAllowed = count($allowedUserGroups) > 0 ? true : false;
    
                if ($isAllowed) {
                    $mobile = $user->getFirstAttribute('mobile');
    
                    if (!$mobile) {
                        return redirect()->back()->withErrors('Unable to send OTP, please set user mobile.')
                            ->withInput($request->except('password'));
                    }
    
                    $sms = $this->sendOTP($mobile);
                    if(!$sms){
                        return redirect()->back()->withErrors('An error occured while sending OTP. Please try again.')
                            ->withInput($request->except('password'));
                    }

                    $user_arr = [
                        'username' => $full_username,
                        'last_login' => Carbon::now()->toDateTimeString(),
                        'user_group' => collect($allowedUserGroups)->first(),
                        'mobile' => $mobile,
                        'verified' => 0
                    ];
            
                    Session::put('logged_user', $user_arr);
    
                    return redirect('/login/verify');
                } else {
                    return redirect()->back()->withErrors('User not allowed.')
                        ->withInput($request->except('password'));
                }
            } else {
                Session::forget('logged_user');

                $error = 'Invalid username and/or password.';

                if(!Cache::has($lockoutKey.'_attempts')){
                    Cache::add($lockoutKey.'_attempts', 0, Carbon::now()->addMinutes(45));
                }

                $attempts = Cache::increment($lockoutKey.'_attempts', 1);
                $locked_out = 0;

                $log = [
                    'username' => $request->email,
                    'ip' => $request->ip(),
                    'timestamp' => Carbon::now()->toDateTimeString(),
                    'attempts' => $attempts,
                    'locked_out' => $locked_out
                ];

                if ($attempts >= 3) {
                    Cache::put($lockoutKey, true, Carbon::now()->addMinutes(45));
                    Cache::put($lockoutKey.'_timestamp', Carbon::now()->toDateTimeString(), Carbon::now()->addMinutes(45));
                    $locked_out = 1;
    
                    $error = 'Too many failed attempts. Please try again later.';
                    $this->sendMail('it@fumaco.com', 'LMS - A User has been locked out', 'mail_templates/lockout', $log);
                }

                $this->failedLogin($log);

                return redirect()->back()->withErrors($error)->withInput($request->except('password'));
            }
        } catch (\Throwable $th) {
            Session::forget('logged_user');
            return redirect()->back()->withErrors('An error occured. Please try again')->withInput($request->except('password'));
        }
    }

    public function sendOTP($number){
        try {
            $otp = rand(11111, 99999);

            $msg = "TWO-FACTOR AUTHENTICATION: Your OTP is $otp to login in LMS Admin, valid only within 10 mins. For any help, please contact us at it@fumaco.local";

            $data = [
                'from' => 'FUMACO',
                'to' => $number,
                'text' => $msg
            ];

            $this->moviderOP('sms', $data);

            Cache::put("OTP", $otp, now()->addMinutes(10));

            return 1;
        } catch (\Throwable $th) {
            // throw $th;
            return 0;
        }
    }

    public function verifyForm(){
        if(!Cache::has('OTP')){
            return redirect('/login');
        }

        return view('verify_login');
    }

    public function verify(Request $request){
        if(!Cache::has('OTP')){
            return redirect('/login')->withErrors('OTP has expired. Please try again');
        }

        $otp = Cache::get('OTP');
        if($otp != $request->otp){
            return redirect()->back()->withErrors('Incorrect OTP. Please try again');
        }

        Cache::forget('OTP');
        Session::put('logged_user.verified', 1);
        $user_arr = Session::get('logged_user');

        $log_data = $this->getJson('logs.json');
        $log_data = isset($log_data['login']) ? $log_data['login'] : [];

        $log_data = collect($log_data)->merge([$user_arr]);

        $log['login'] = $log_data;

        Storage::disk('public')->put('logs.json', json_encode($log));

        return redirect('/');
    }

    public function failedLogin($data){
        $log_data = $this->getJson('logs.json');
        $failed_logins = isset($log_data['failed_login']) ? $log_data['failed_login'] : [];

        $log_index = collect($failed_logins)->search(function ($log) use ($data) {
            $logDate = Carbon::parse($log['timestamp'])->toDateString();
            return $logDate == Carbon::now()->toDateString() && $data['ip'] === $log['ip'] && $data['username'] === $log['username'];
        });

        if($log_index !== false){
            $log_data['failed_login'][$log_index]['attempts'] = $log_data['failed_login'][$log_index]['attempts'] + 1;
            $log_data['failed_login'][$log_index]['timestamp'] = Carbon::now()->toDateTimeString();
            $log_data['failed_login'][$log_index]['locked_out'] = $data['locked_out'];
        }else{
            $log_data['failed_login'][] = $data;
        }
        Storage::disk('public')->put('logs.json', json_encode($log_data));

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
