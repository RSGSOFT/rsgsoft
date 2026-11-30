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
        Schema::create('feature_groups', function (Blueprint $table) {
            $table->id();
            $table->json('name');
            $table->unsignedInteger('sort_order')->default(0)->index();
        });

        Schema::create('features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('feature_group_id')->constrained()->restrictOnDelete();
            $table->json('name');
            $table->string('slug')->unique();
            $table->json('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);

            $table->index(['feature_group_id', 'sort_order']);
        });

        Schema::create('feature_product', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('feature_id')->constrained()->cascadeOnDelete();
            $table->string('value', 20);
            $table->json('note')->nullable();

            $table->primary(['product_id', 'feature_id']);
            $table->index('feature_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('feature_product');
        Schema::dropIfExists('features');
        Schema::dropIfExists('feature_groups');
    }
};
