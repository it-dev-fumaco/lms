<?php

declare(strict_types=1);

namespace App\Traits;

use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Mail;

trait GeneralTrait
{
    public function saveConfig($key, $value)
    {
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

    public function paginateCollection($collection, $perPage = 10)
    {
        // Get current page form url e.x. &page=1
        $currentPage = LengthAwarePaginator::resolveCurrentPage();
        // Create a new Laravel collection from the array data
        $itemCollection = collect($collection);
        // Slice the collection to get the items to display in current page
        $currentPageItems = $itemCollection->slice(($currentPage * $perPage) - $perPage, $perPage)->all();
        // Create our paginator and pass it to the view
        $paginatedItems = new LengthAwarePaginator($currentPageItems, count($itemCollection), $perPage);
        // set url path for generted links
        $paginatedItems->setPath(request()->url());

        return $paginatedItems;
    }

    public function getJson($file)
    {
        try {
            $log_data = [];
            if (Storage::disk('public')->exists("{$file}.json")) {
                $log_data = json_decode(file_get_contents(storage_path("/app/public/{$file}.json")), true);
            }

            return $log_data;
        } catch (\Throwable $th) {
            return [];
        }
    }

    public function saveJson($file, $data)
    {
        try {
            Storage::disk('public')->put($file, json_encode($data));

            return 1;
        } catch (\Throwable $th) {
            return 0;
        }
    }

    public function sendMail($recipient, $subject, $template, $data = [])
    {
        try {
            Mail::mailer('smtp')->send($template, $data, function ($message) use ($recipient, $subject) {
                $message->to($recipient);
                $message->subject($subject);
            });

            return 1;
        } catch (\Throwable $th) {
            throw $th;
            // return 0;
        }
    }

    public function timestampFromMilisecond($timestamp, $format = null)
    {
        try {
            $timestampInSeconds = $timestamp / 1000;

            $time = Carbon::createFromTimestamp($timestampInSeconds)->toDateTimeString();
            if ($format) {
                $time = Carbon::parse($time)->format($format);
            }

            return $time;
        } catch (\Throwable $th) {
            // throw $th;
            return 0;
        }
    }

    public function slackNotification($message)
    {
        try {
            $response = Http::withOptions([
                'Content-Type' => 'application/json',
                'verify' => false,
            ])->post(config('general.slack-webhook'), [
                'text' => $message,
            ]);

            if ($response !== 'ok') {
                info('Error sending Slack Notification');

                return new \ErrorException;
            }

            return 1;
        } catch (\Throwable $th) {
            throw $th;
        }
    }
}
