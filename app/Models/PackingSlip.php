<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PackingSlip extends Model
{
    use HasFactory;

    protected $table = 'tabPacking Slip';

    protected $connection = 'mysql';

    protected $primaryKey = 'name';

    public $timestamps = false;

    protected $keyType = 'string';

    public function items()
    {
        return $this->hasMany(PackingSlipItem::class, 'parent', 'name');
    }

    public function parent()
    {
        return $this->belongsTo(DeliveryNote::class, 'delivery_note', 'name');
    }
}
