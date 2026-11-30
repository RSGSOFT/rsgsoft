<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * How RSG SOFT sells each product (App\Enums\SalesModel). Existing rows become
 * "license_resale". revenue_share_percent and commercial_notes are internal (admin only).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('sales_model', 30)->default('license_resale')->index()->after('status');
            $table->string('referral_url', 2048)->nullable()->after('sales_model');
            $table->decimal('revenue_share_percent', 5, 2)->nullable()->after('referral_url');
            $table->text('commercial_notes')->nullable()->after('revenue_share_percent');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['sales_model']);
            $table->dropColumn(['sales_model', 'referral_url', 'revenue_share_percent', 'commercial_notes']);
        });
    }
};
