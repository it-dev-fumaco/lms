<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use Illuminate\Console\Command;

use App\Traits\TikTokTrait;
use App\Traits\GeneralTrait;

class TiktokCommand extends Command
{
    use TikTokTrait;
    use GeneralTrait;
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tiktok:refresh_token';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Command description';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            $this->tiktokRefreshAccessToken();
            info('Tiktok Refresh Token');
            
            return 1;
        } catch (\Throwable $th) {
            return 0;
        }
    }
}
