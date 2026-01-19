<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingDocument extends Model
{
    protected $connection = 'local';

    protected $table = 'tabLMS Shipping Documents';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'ready_at' => 'datetime',
        ];
    }
}
