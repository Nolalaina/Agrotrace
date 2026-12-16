<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_transactions', function (Blueprint $table) {
$table->id();
            $table->morphs('earner');
            $table->string('type'); // mint, transfer, redeem, earn
            $table->decimal('amount', 15, 2);
            $table->string('description');
            $table->morphs('related_lot');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('token_transactions');
    }
};