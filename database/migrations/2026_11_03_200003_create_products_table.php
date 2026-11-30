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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vendor_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->json('tagline')->nullable();
            $table->json('description')->nullable();
            $table->json('deployment')->nullable();
            $table->json('platforms')->nullable();
            $table->json('business_sizes')->nullable();
            $table->json('ui_languages')->nullable();
            $table->string('price_display', 20)->default('on_request');
            $table->decimal('price_from', 15, 2)->nullable();
            $table->char('currency', 3)->default('UZS');
            $table->string('price_period', 20)->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->string('video_url')->nullable();
            $table->string('brochure')->nullable();
            $table->string('website_url')->nullable();
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
