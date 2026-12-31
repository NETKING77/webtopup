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
        Schema::table('accounts', function (Blueprint $table) {
            $table->index(['game', 'uid']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index('created_at');
            $table->index(['payment_status', 'created_at']);
            $table->index(['archive_at', 'created_at']);
            $table->index(['user_id', 'created_at']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->index('expired_at');
            $table->index('paid_at');
            $table->index('driver');
        });

        Schema::table('p_p_o_b_products', function (Blueprint $table) {
            $table->index(['p_p_o_b_brand_id', 'status']);
            $table->index('provider');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('accounts', function (Blueprint $table) {
            $table->dropIndex(['game', 'uid']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['created_at']);
            $table->dropIndex(['payment_status', 'created_at']);
            $table->dropIndex(['archive_at', 'created_at']);
            $table->dropIndex(['user_id', 'created_at']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropIndex(['expired_at']);
            $table->dropIndex(['paid_at']);
            $table->dropIndex(['driver']);
        });

        Schema::table('p_p_o_b_products', function (Blueprint $table) {
            $table->dropIndex(['p_p_o_b_brand_id', 'status']);
            $table->dropIndex(['provider']);
        });
    }
};
