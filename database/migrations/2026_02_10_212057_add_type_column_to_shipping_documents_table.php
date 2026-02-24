<?php

use App\Models\ShippingDocument;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('local')->table('tabLMS Shipping Documents', function (Blueprint $table) {
            $table->string('type')->nullable()->after('status');
        });

        DB::connection('local')->table('tabLMS Shipping Documents')->update([
            'type' => ShippingDocument\ShippingDocumentType::ThermalAirWaybill->value,
        ]);
    }
};
