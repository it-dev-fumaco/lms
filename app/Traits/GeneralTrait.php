<?php

namespace App\Traits;

use Mail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

trait GeneralTrait
{
    public function saveConfig($key, $value){
        $envFile = base_path('.env');

        $currentContent = file_get_contents($envFile);

        $value = str_replace(' ', null, $value);
        $key = str_replace(' ', null, $key);

        $keyPattern = "/^{$key}=.*/m";
        if (preg_match($keyPattern, $currentContent)) {
            $currentContent = preg_replace($keyPattern, "{$key}={$value}", $currentContent);
        } else {
            $currentContent .= "\n{$key}={$value}";
        }

        file_put_contents($envFile, $currentContent);
    }

    public function getJson($file){
        try {
            $log_data = [];
            if(Storage::disk('public')->exists($file)){
                $log_data = json_decode(file_get_contents(storage_path("/app/public/$file")), true);
            }

            return $log_data;
        } catch (\Throwable $th) {
            return [];
        }
    }

    public function saveJson($file, $data){
        try {
            Storage::disk('public')->put($file, json_encode($data));

            return 1;
        } catch (\Throwable $th) {
            return 0;
        }
    }

    public function sendMail($recipient, $subject, $template, $data = []){
        try {
            Mail::mailer('smtp')->send($template, $data, function($message) use ($recipient, $subject){
                $message->to($recipient);
                $message->subject($subject);
            });

            return 1;
        } catch (\Throwable $th) {
            // throw $th;
            return 0;
        }
    }
}

