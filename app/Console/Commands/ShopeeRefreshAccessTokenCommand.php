<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Shopee\Tokens;
use Illuminate\Console\Command;

class ShopeeRefreshAccessTokenCommand extends Command
{
    protected $signature = 'shopee:access-token:refresh';

    protected $description = 'Command description';

    public function handle(Tokens $tokens)
    {
        info('shopee:access-token:refresh');

        $tokens->refresh();
    }
}
