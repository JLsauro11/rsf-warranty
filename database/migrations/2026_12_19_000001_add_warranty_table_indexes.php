<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('warranty_registrations', function (Blueprint $table) {
            $table->index(['product_id', 'created_at'], 'warranty_product_created_idx');
            $table->index(['product_id', 'purchase_date'], 'warranty_product_purchase_idx');
        });
    }

    public function down(): void
    {
        Schema::table('warranty_registrations', function (Blueprint $table) {
            $table->dropIndex('warranty_product_created_idx');
            $table->dropIndex('warranty_product_purchase_idx');
        });
    }
};
