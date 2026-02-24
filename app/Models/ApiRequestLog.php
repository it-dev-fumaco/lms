<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApiRequestLog extends Model
{
    protected $connection = 'local';

    protected $table = 'tabLMS API Request Logs';

    protected $guarded = [];
}
