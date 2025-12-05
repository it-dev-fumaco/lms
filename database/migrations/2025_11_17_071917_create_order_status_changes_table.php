<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::connection('local')->create('tabLMS Order Status Changes', function (Blueprint $table) {
            $table->id();
            $table->string('provider');
            $table->string('order_number')->unique();
            $table->string('status');
            $table->timestamps();

            $table->unique(['provider', 'order_number']);
        });
    }
};
