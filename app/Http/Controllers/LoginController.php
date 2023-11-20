<?php

namespace App\Http\Controllers;

use App\LdapClasses\adLDAP;
use App\Traits\GeneralTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Session;
use Validator;
class LoginController extends Controller
{
    use GeneralTrait;
    public function loginForm(Request $request){
        $user = Session::get('logged_user');
        if($user){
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

            $adldap = new adLDAP();
            $email = str_replace('@fumaco.local', null, $request->email);
            $authUser = $adldap->user()->authenticate($email, $request->password);

            $ldap_groups = env('LDAP_GROUPS', '');
            $allowed_groups = $ldap_groups ? explode(',', $ldap_groups) : [];
            $group = array_map(function ($group) use ($adldap, $email) {
                return $adldap->user()->inGroup($email, $group, false) ? $group : null;
            }, $allowed_groups);
            $group = reset($group);

            $allowed_access = $group ? 1 : 0;

            if ($authUser && $allowed_access) {
                $this->clearLockout($lockoutKey);

                $user_arr = [
                    'username' => $email . '@fumaco.local',
                    'last_login' => Carbon::now()->toDateTimeString(),
                    'user_group' => $group
                ];
    
                Session::put('logged_user', $user_arr);

                $log_data = $this->getJson('logs.json');
                $log_data = isset($log_data['login']) ? $log_data['login'] : [];
        
                $log_data = collect($log_data)->merge([$user_arr]);
        
                $log['login'] = $log_data;
        
                Storage::disk('public')->put('logs.json', json_encode($log));

                return redirect('/');
            }else{
                Session::forget('logged_user');

                $error = 'Incorrect username and/or password.';
                if(!$allowed_access){
                    $error = 'Unauthorized!';
                }

                if(!Cache::has($lockoutKey.'_attempts')){
                    Cache::add($lockoutKey.'_attempts', 0, Carbon::now()->addMinutes(45));
                }

                $attempts = Cache::increment($lockoutKey.'_attempts', 1);
                $locked_out = 0;

                if ($attempts >= 3) {
                    Cache::put($lockoutKey, true, Carbon::now()->addMinutes(45));
                    Cache::put($lockoutKey.'_timestamp', Carbon::now()->toDateTimeString(), Carbon::now()->addMinutes(45));
                    $locked_out = 1;
    
                    $error = 'Too many failed attempts. Please try again later.';
                }

                $log = [
                    'username' => $request->email,
                    'ip' => $request->ip(),
                    'timestamp' => Carbon::now()->toDateTimeString(),
                    'attempts' => $attempts,
                    'locked_out' => $locked_out
                ];

                $this->failedLogin($log);

                return redirect()->back()->withErrors($error)->withInput($request->except('password'));
            }
        } catch (\Throwable $th) {
            Session::forget('logged_user');
            return redirect()->back()->withErrors('An error occured. Please try again')->withInput($request->except('password'));
        }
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
        Session::forget('logged_user');
        Session::flush();

        return redirect('/login');
    }
}
