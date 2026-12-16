<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->index(['is_active', 'stock_status', 'total_sales', 'sort_order', 'id'], 'idx_products_active_listing');
            $table->index(['is_active', 'stock_status', 'regular_price'], 'idx_products_active_price');
            $table->index(['is_active', 'is_featured', 'stock_status'], 'idx_products_active_featured');
            $table->index(['brand_id', 'is_active'], 'idx_products_brand_active');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['status', 'created_at'], 'idx_orders_status_created');
            $table->index(['delivery_status', 'created_at'], 'idx_orders_delivery_created');
            $table->index(['driver_user_id', 'delivery_status'], 'idx_orders_driver_delivery');
        });

        Schema::table('category_product', function (Blueprint $table) {
            $table->index(['category_id', 'product_id'], 'idx_cat_prod_cat_first');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_active_listing');
            $table->dropIndex('idx_products_active_price');
            $table->dropIndex('idx_products_active_featured');
            $table->dropIndex('idx_products_brand_active');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_status_created');
            $table->dropIndex('idx_orders_delivery_created');
            $table->dropIndex('idx_orders_driver_delivery');
        });

        Schema::table('category_product', function (Blueprint $table) {
            $table->dropIndex('idx_cat_prod_cat_first');
        });
    }
};
