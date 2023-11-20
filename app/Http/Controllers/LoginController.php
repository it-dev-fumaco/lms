<?php

namespace App\Http\Controllers;

use App\LdapClasses\adLDAP;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Session;
use Validator;
class LoginController extends Controller
{
    public function loginForm(){
        $user = Session::get('logged_user');
        if($user){
            return redirect('/');
        }

        return view('login');
    }
    public function login(Request $request){
        try {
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
                $user_arr = [
                    'username' => $email . '@fumaco.local',
                    'last_login' => Carbon::now()->toDateTimeString(),
                    'user_group' => $group
                ];
    
                Session::put('logged_user', $user_arr);

                $log_data = $log = [];
                if(Storage::disk('public')->exists('logs.json')){
                    $log_data = json_decode(file_get_contents(storage_path('/app/public/logs.json')), true);
                    $log_data = isset($log_data['login']) ? $log_data['login'] : [];
                }
        
                $log_data = collect($log_data)->merge([$user_arr]);
        
                $log['login'] = $log_data;
        
                Storage::disk('public')->put('logs.json', json_encode($log));

                return redirect('/');
            }else{
                Session::forget('logged_user');
                Session::flush();

                $error = 'Incorrect username and/or password.';
                if(!$allowed_access){
                    $error = 'Unauthorized!';
                }

                return redirect()->back()->withErrors($error)->withInput($request->except('password'));
            }
        } catch (\Throwable $th) {
            Session::forget('logged_user');
            Session::flush();
            // throw $th;
            return redirect()->back()->withErrors('An error occured. Please try again')->withInput($request->except('password'));
        }
    }

    public function logout(){
        Session::forget('logged_user');
        Session::flush();

        return redirect('/login');
    }
}
