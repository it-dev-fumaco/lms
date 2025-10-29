<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryNote extends Model
{
    use HasFactory;

    protected $table = 'tabDelivery Note';

    protected $connection = 'mysql';

    protected $primaryKey = 'name';

    public $timestamps = false;

    protected $keyType = 'string';

    public function items()
    {
        return $this->hasMany(DeliveryNoteItem::class, 'parent', 'name');
    }

    public function parent_sales_order()
    {
        return $this->belongsTo(SalesOrder::class, 'sales_order', 'name');
    }

    public function packing_slips()
    {
        return $this->hasMany(PackingSlip::class, 'delivery_note', 'name');
    }
}
