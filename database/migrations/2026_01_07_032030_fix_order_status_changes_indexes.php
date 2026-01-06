<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('local')->table('tabLMS Order Status Changes', function (Blueprint $table) {
            $table->dropUnique(['provider', 'order_number']);
            $table->dropUnique(['order_number']);
            $table->index(['provider', 'order_number']);
            $table->index(['order_number']);
            $table->unique(['provider', 'order_number', 'status']);
        });
    }
};
