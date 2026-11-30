<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('site_settings', function (Blueprint $table) {
            $table->id();
            $table->string('phone', 32)->nullable();
            $table->string('email')->nullable();
            $table->string('telegram', 32)->nullable();
            $table->json('address')->nullable();
            $table->json('working_hours')->nullable();
            $table->json('response_time')->nullable();
            $table->json('requisites')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('site_settings');
    }
};
