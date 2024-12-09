<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

use App\Traits\LazadaTrait;

class LazadaSyncItemsCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */

    use LazadaTrait;
    
    protected $signature = 'laz:sync-items';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync Lazada Items with ERP';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        try {
            $this->lazSyncItems();

            return 1;
        } catch (\Throwable $th) {
            //throw $th;
            return 0;
        }
    }
}
