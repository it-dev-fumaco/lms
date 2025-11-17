<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfirmedOrder extends Model
{
    use HasFactory;

    protected $connection = 'local';

    protected $guarded = [];
}
