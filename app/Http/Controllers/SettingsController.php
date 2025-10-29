<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Traits\GeneralTrait;
use App\Traits\LazadaTrait;
use App\Traits\TKTrait;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Validator;

class SettingsController extends Controller
{
    use GeneralTrait;
    use LazadaTrait;
    use TKTrait;

    public function viewForm($platform)
    {
        return view('settings.api', compact('platform'));
    }

    public function saveForm($platform, Request $request)
    {
        try {
            $values = $request->except('_token');
            $filePath = config_path("{$platform}.php");

            $values['auto_confirm'] = isset($values['auto_confirm']) ? 1 : 0;
            $values['auto_cancel'] = isset($values['auto_cancel']) ? 1 : 0;

            if ($platform === 'erp') {
                $values['enable_payment_entry'] = isset($values['enable_payment_entry']) ? 1 : 0;
            }

            foreach ($values as $key => $value) {
                if ($platform === 'erp') {
                    if (in_array(strtolower($key), ['auto_confirm', 'auto_cancel', 'callback_url', 'client_id'])) {
                        continue;
                    }

                    $map = [
                        'base_url' => 'api_url',
                        'secret_key' => 'api_secret',
                        'frequency' => 'payment_entry_frequency',
                    ];

                    $key = isset($map[strtolower($key)]) ? $map[strtolower($key)] : $key;
                }

                $this->saveConfig(strtoupper($platform.'_'.$key), $value);
            }

            if (! File::exists($filePath)) {
                File::put($filePath, '<?php'.PHP_EOL.PHP_EOL.'return ['.PHP_EOL);
                foreach ($values as $key => $value) {
                    $config_key = strtolower($key) === 'api_key' ? 'app_key' : strtolower($key);

                    File::append($filePath, '    "'.$config_key.'" => env(\''.strtoupper($platform.'_'.$key).'\', \'\'),'.PHP_EOL);
                }
                File::append($filePath, '];'.PHP_EOL);
            }

            return redirect()->back()->with('success', 'API Configuration Updated!');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'An error occured. Please try again!');
        }
    }

    public function generateAccessToken($platform, Request $request)
    {
        try {
            $validator = Validator::make($request->all(), ['code' => 'required']);

            if ($validator->fails()) {
                throw new \ErrorException('Authentication Code is required');
            }

            $code = 0;
            $message = null;
            if ($platform === 'lazada') {
                $response = $this->lazGenerateAccessToken($request->code);

                $code = $response->code;
                $message = $response->message ?? null;
            } elseif ($platform === 'tiktok') {
                $response = $this->tiktokGenerateAccessToken($request->code);

                $code = $response['code'];
                $message = $response['message'] ?? null;
            }

            if ($code) {
                return redirect("/settings/api/{$platform}")->with('error', "{$code} : {$message}");
            }

            return redirect("/settings/api/{$platform}")->with('success', ucwords($platform).' access token has been generated!');
        } catch (\Throwable $th) {
            return redirect("/settings/api/{$platform}")->with('error', 'An error occured while generating '.ucwords($platform).' access token.');
        }
    }

    public function emailForm()
    {
        return view('settings.email');
    }

    public function saveEmail(Request $request)
    {
        try {
            $values = $request->except('_token');

            foreach ($values as $key => $value) {
                $this->saveConfig($key, $value);
            }

            return redirect()->back()->with('success', 'Email Setup Updated!');
        } catch (\Throwable $th) {
            return redirect()->back()->with('error', 'An error occured. Please try again!');
        }
    }

    public function systemSettings()
    {
        return view('settings.system');
    }

    public function lockedUsers(Request $request)
    {
        try {
            $locked_users = Cache::has('lockedout_users') ? Cache::get('lockedout_users') : [];
            $locked_users = collect($locked_users)->filter(function ($q) {
                $now = Carbon::now();
                $last_login = Carbon::parse($q['timestamp']);
                $check_expiry = $last_login->diffInMinutes($now);

                return $last_login->toDateString() === $now->toDateString() && $check_expiry < 45 && $q['attempts'] >= 3;
            })->values()->all();

            Cache::forget('lockedout_users');
            Cache::put('lockedout_users', $locked_users);

            $locked_users = $this->paginateCollection($locked_users, 20);

            return view('settings.locked_users', compact('locked_users'));
        } catch (\Throwable $th) {
            throw $th;
            // return response()->json(['success' => 0, 'message' => 'An error occured. Please try again.']);
        }
    }

    public function loginLogs(Request $request)
    {
        try {
            $logs = $this->getJson('logs.json');
            $logs = $logs['login'] ?? [];

            $logs = collect($logs)->map(function ($q) {
                $q['last_login'] = Carbon::parse($q['last_login'])->toDateTimeString();

                return $q;
            })->sortByDesc('last_login')->values()->all();

            $logs = $this->paginateCollection($logs, 10);

            return view('settings.login_logs', compact('logs'));
        } catch (\Throwable $th) {
            throw $th;
        }
    }

    public function unlockAccount(Request $request)
    {
        try {
            $key = $request->key;
            $locked_users = Cache::get('lockedout_users');

            $locked_users = collect($locked_users)->filter(function ($user) use ($key) {
                return $user['lockout_key'] !== $key;
            })->values()->all();

            Cache::forget('lockedout_users');
            Cache::forget($key);
            Cache::forget("${key}_attempts");
            Cache::forget("${key}_timestamp");

            Cache::put('lockedout_users', $locked_users);

            return response()->json(['success' => 1, 'message' => 'Account Unlocked!']);
        } catch (\Throwable $th) {
            // throw $th;
            return response()->json(['success' => 0, 'message' => 'An error occured. Please try again.']);
        }
    }
}
