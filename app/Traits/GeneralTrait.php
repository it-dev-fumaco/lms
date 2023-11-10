<?php

namespace App\Traits;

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
}

