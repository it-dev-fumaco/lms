<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesOrder extends Model
{
    use HasFactory;

    protected $table = 'tabSales Order';

    protected $connection = 'mysql';

    protected $primaryKey = 'name';

    public $timestamps = false;

    protected $keyType = 'string';

    public function items()
    {
        return $this->hasMany(SalesOrderItem::class, 'parent', 'name');
    }

    public function delivery_note()
    {
        return $this->hasOne(DeliveryNote::class, 'sales_order', 'name')->whereNotIn('naming_series', ['DR-RET-', 'DRO-RET-']);
    }

    public function delivery_return()
    {
        return $this->hasOne(DeliveryNote::class, 'sales_order', 'name')->whereIn('naming_series', ['DR-RET-', 'DRO-RET-']);
    }

    public function sales_invoice()
    {
        return $this->hasOne(SalesInvoice::class, 'reference', 'name');
    }
}
