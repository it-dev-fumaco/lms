<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Traits\GeneralTrait;
use App\Traits\LazadaTrait;
use Carbon\Carbon;
use Illuminate\Console\Command;

class TokenRefreshNotification extends Command
{
    use GeneralTrait;
    use LazadaTrait;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'token:status';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Check Access Token validity';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $now = Carbon::now();
        $lazTokenLastUpdate = Carbon::parse(config('lazada.last_updated'));
        $expiryDate = $lazTokenLastUpdate->addSeconds(config('lazada.refresh_expires_in'));

        $diff = $now->diffInDays($expiryDate, false);

        if ($diff <= 3) {
            $this->slackNotification("Warning: Lazada Access Token is about to expire in {$diff} days.");
            info('Lazada Access Token is about to expire');
        }

        $token_expiry = config('tiktok.token_expiry');
        $tkExpiryDate = Carbon::createFromTimestamp($token_expiry);

        $tkDiff = $now->diffInDays($tkExpiryDate, false);
        if ($tkDiff <= 3) {
            $this->slackNotification("Warning: Tiktok Access Token is about to expire in {$tkDiff} days.");
            info('Tiktok Access Token is about to expire');
        }
    }
}
