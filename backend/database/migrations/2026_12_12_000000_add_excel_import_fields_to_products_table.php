<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * إضافة أعمدة لحفظ كامل بيانات ملف الإكسل التي لم يكن لها مكان في جدول المنتجات.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->string('external_id')->nullable()->after('woo_product_id');        // معرف النظام (ID)
            $table->string('item_number')->nullable()->after('external_id');           // رقم الصنف (Number)
            $table->decimal('discount_percent', 5, 2)->nullable()->after('sale_price'); // نسبة الخصم %
            $table->boolean('show_arrival_time')->default(false)->after('is_featured'); // إظهار وقت الوصول
            $table->string('display_tags')->nullable();                                 // وسوم العرض
            $table->string('category_slugs')->nullable();                               // وسوم الأقسام (Slugs)
            $table->text('external_category_ids')->nullable();                          // معرفات الأقسام الفرعية
            $table->string('source_url', 1000)->nullable();                             // رابط المنتج
            $table->json('extra_data')->nullable();                                     // أي أعمدة إضافية أخرى في الملف
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'external_id', 'item_number', 'discount_percent', 'show_arrival_time',
                'display_tags', 'category_slugs', 'external_category_ids', 'source_url', 'extra_data',
            ]);
        });
    }
};
