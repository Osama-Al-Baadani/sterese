<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductBranchStock extends Model
{
    // تحديد اسم الجدول الفعلي في قاعدة البيانات (بالمفرد) لتجنب خطأ البحث عن product_branch_stocks
    protected $table = 'product_branch_stock';

    protected $fillable = ['product_id', 'branch_id', 'stock_quantity', 'stock_status'];

    protected $casts = [
        'stock_quantity' => 'integer',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
