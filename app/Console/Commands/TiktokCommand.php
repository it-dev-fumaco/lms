<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Traits\TKTrait;
use App\Traits\GeneralTrait;

class TiktokCommand extends Command
{
    use TKTrait;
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
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        // Ensure to call the parent constructor
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        try {
            $this->tiktokRefreshAccessToken();
            info('Tiktok Refresh Token');
            
            return 1;
        } catch (\Throwable $th) {
            $this->slackNotification('Unable to Refresh Tiktok token.');
            return 0;
        }
    }
}
