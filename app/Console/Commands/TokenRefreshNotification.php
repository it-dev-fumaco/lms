<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;
use App\Traits\LazadaTrait;
use App\Traits\GeneralTrait;
use Illuminate\Support\Facades\Cache;

class TokenRefreshNotification extends Command
{
    use LazadaTrait;
    use GeneralTrait;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'laz:status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check Lazada Access Token validity';

    /**
     * Execute the console command.
     */
    public function handle(){
        $now = Carbon::now();
        $tokenLastUpdate = Carbon::parse(config('lazada.last_updated'));
        $expiryDate = Carbon::parse($tokenLastUpdate)->addSeconds(config('lazada.refresh_expires_in'));

        $diff = $now->diffInDays($expiryDate, false);

        if ($diff <= 3) {
            $this->slackNotification("Warning: Lazada Access Token is about to expire in $diff days.");
            info('Lazada Access Token is about to expire');
        }
    }
}
