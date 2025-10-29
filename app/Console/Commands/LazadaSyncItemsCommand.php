<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Traits\LazadaTrait;
use Illuminate\Console\Command;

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
            // throw $th;
            return 0;
        }
    }
}
