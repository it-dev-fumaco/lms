<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrderStatusChange extends Model
{
    use HasFactory;

    protected $connection = 'local';

    protected $table = 'tabLMS Order Status Changes';

    protected $guarded = [];
}
