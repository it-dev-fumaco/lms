<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('local')->table('tabLMS API Request Logs', function (Blueprint $table) {
            $table->string('source')->default('http')->after('duration_ms');
        });
    }

    public function down(): void
    {
        Schema::connection('local')->table('tabLMS API Request Logs', function (Blueprint $table) {
            $table->dropColumn('source');
        });
    }
};
