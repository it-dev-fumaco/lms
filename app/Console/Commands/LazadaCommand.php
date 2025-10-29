<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Traits\GeneralTrait;
use App\Traits\LazadaTrait;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class LazadaCommand extends Command
{
    use GeneralTrait;
    use LazadaTrait;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'laz:refresh_token';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'A command tp refresh Lazada Access Token.';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        try {
            if (config('lazada.access_token')) {
                Cache::forget('refresh_lazada_token_notification');
                $this->lazRefreshAccessToken(config('lazada.refresh_token'));
            } else {
                $this->sendMail('it@fumaco.com', 'Lazada Access Token has been Expired', 'mail_templates/laz_token_expired');
            }

            return 1;
        } catch (\Throwable $th) {
            // throw $th;
            if (! Cache::get('refresh_lazada_token_notification')) {
                Cache::forever('refresh_lazada_token_notification', true);
                // $this->sendMail('it@fumaco.com', 'Unable to Refresh Lazada Access Token', 'mail_templates/laz_token_unable_to_refresh');
                $data = ['data' => [
                    'error_message' => $th->getMessage(),
                    'file' => $th->getFile(),
                    'line' => $th->getLine(),
                    'stack_trace' => $th->getTraceAsString(),
                ]];
                $this->sendMail('it@fumaco.com', 'Unable to Refresh Lazada Access Token', 'mail_templates/laz_token_unable_to_refresh', $data);
            }

            return 0;
        }
    }

    // public function handle(){
    //     if (config('lazada.access_token')) {
    //         $now = Carbon::now();
    //         $tokenLastUpdate = Carbon::parse(config('lazada.last_updated'));
    //         $expiryDate = Carbon::parse($tokenLastUpdate)->addSeconds(config('lazada.refresh_expires_in'));

    //         $diff = $now->diffInDays($expiryDate, false);

    //         if ($diff <= 5) {
    //             $this->lazRefreshAccessToken(config('lazada.refresh_token'));
    //             $this->slackNotification('Lazada Access Token has been Refreshed!');
    //             info('Lazada Refresh Token');
    //         }
    //     } else {
    //         $this->sendMail('it@fumaco.com', 'Lazada Access Token has been Expired', 'mail_templates/laz_token_expired');
    //         $this->slackNotification('Lazada Access Token has been Expired');
    //     }

    //     return 0;
    // }
}
