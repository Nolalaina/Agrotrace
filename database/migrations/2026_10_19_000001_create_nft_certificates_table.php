<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('nft_certificates')) {
            return;
        }

        Schema::create('nft_certificates', function (Blueprint $table) {
            $table->id();
            $table->morphs('certifiable');
            $table->string('token_id')->unique();
            $table->string('token_uri');
            $table->json('metadata');
            $table->string('certification_type'); // biologique, HVE, etc.
            $table->date('harvest_date');
            $table->string('exploitation_name');
            $table->string('parcelle_code');
            $table->decimal('total_quantity', 15, 2);
            $table->boolean('is_redeemed')->default(false);
            $table->timestamp('redeemed_at')->nullable();
            $table->timestamps();

            $table->index('token_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nft_certificates');
    }
};