<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('local')->create('tabLMS Shipping Documents', function (Blueprint $table) {
            $table->id();
            $table->string('provider');
            $table->string('order_sn');
            $table->string('status')->default('processing');
            $table->timestamp('ready_at')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'order_sn']);
        });
    }

    public function down(): void
    {
        Schema::connection('local')->dropIfExists('tabLMS Shipping Documents');
    }
};
