<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackingSlipItem extends Model
{
    use HasFactory;

    protected $table = 'tabPacking Slip Item';

    protected $connection = 'mysql';

    protected $primaryKey = 'name';

    public $timestamps = false;

    protected $keyType = 'string';

    public function parent_doctype()
    {
        return $this->belongsTo(PackingSlip::class, 'parent', 'name');
    }
}
