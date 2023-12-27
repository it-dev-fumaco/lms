<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;

use App\Traits\LazadaTrait;
use App\Traits\GeneralTrait;

class LazadaCommand extends Command
{
    use LazadaTrait;
    use GeneralTrait;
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
                $now = Carbon::now();
                $expiryDate = Carbon::parse(config('lazada.last_updated'))->addSeconds(config('lazada.refresh_expires_in'));
    
                $diffInMinutes = $now->diffInMinutes($expiryDate);
    
                if ($diffInMinutes <= 30) {
                    $this->lazRefreshAccessToken(config('lazada.refresh_token'));
                    info('Lazada Refresh Token');
                }
            } else {
                $this->sendMail('it@fumaco.com', 'Lazada Access Token has been Expired', 'mail_templates/laz_token_expired');
            }
            
            return 1;
        } catch (\Throwable $th) {
            //throw $th;
            $this->sendMail('it@fumaco.com', 'Unable to Refresh Lazada Access Token', 'mail_templates/laz_token_unable_to_refresh');
            return 0;
        }
    }

    // public function handle()
    // {
    //     if (config('lazada.access_token')) {
    //         $now = Carbon::now();
    //         $tokenLastUpdate = Carbon::parse(config('lazada.last_updated'));
    //         $expiryDate = Carbon::parse($tokenLastUpdate)->addSeconds(config('lazada.refresh_expires_in'));

    //         $diffInSeconds = $now->diffInSeconds($expiryDate, false);

    //         if ($diffInSeconds <= 1800) {
    //             $this->lazRefreshAccessToken(config('lazada.refresh_token'));
    //             info('Lazada Refresh Token');
    //         }
    //     } else {
    //         $this->sendMail('it@fumaco.com', 'Lazada Access Token has been Expired', 'mail_templates/laz_token_expired');
    //     }
        
    //     return 0;
    // }
}
