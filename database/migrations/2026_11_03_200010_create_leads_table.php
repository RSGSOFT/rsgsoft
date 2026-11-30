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
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('type', 20)->index();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('edition_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone', 32);
            $table->string('company')->nullable();
            $table->string('email')->nullable();
            $table->string('stores_count', 10)->nullable();
            $table->text('message')->nullable();
            $table->string('locale', 5);
            $table->text('source_url');
            $table->json('utm')->nullable();
            $table->string('ip_hash', 64)->index();
            $table->string('status', 20)->default('new')->index();
            $table->text('manager_note')->nullable();
            $table->timestamp('telegram_sent_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leads');
    }
};
