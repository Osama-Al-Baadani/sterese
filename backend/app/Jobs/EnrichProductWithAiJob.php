<?php

namespace App\Jobs;

use App\Models\Product;
use App\Services\MeilisearchService;
use App\Services\ProductAiService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class EnrichProductWithAiJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 60;

    public function __construct(public int $productId)
    {
    }

    public function handle(ProductAiService $ai): void
    {
        $product = Product::find($this->productId);
        if (!$product) {
            return;
        }

        // نملأ الحقول الفارغة فقط حتى لا نكتب فوق تعديل يدوي للتاجر
        $needsWork = blank($product->name_en)
            || blank($product->short_description)
            || blank($product->short_description_en)
            || blank($product->description)
            || blank($product->description_en);

        if (!$needsWork) {
            return;
        }

        try {
            $generated = $ai->generateCopyAndTranslate([
                'name' => $product->name,
                'name_en' => $product->name_en,
                'unit' => $product->unit,
                'regular_price' => $product->regular_price,
                'short_description' => $product->short_description,
                'description' => $product->description,
            ]);

            if (blank($product->name_en) && !empty($generated['name_en'])) {
                $product->name_en = $generated['name_en'];
            }
            if (blank($product->short_description) && !empty($generated['short_description'])) {
                $product->short_description = $generated['short_description'];
            }
            if (blank($product->short_description_en) && !empty($generated['short_description_en'])) {
                $product->short_description_en = $generated['short_description_en'];
            }
            if (blank($product->description) && !empty($generated['description'])) {
                $product->description = $generated['description'];
            }
            if (blank($product->description_en) && !empty($generated['description_en'])) {
                $product->description_en = $generated['description_en'];
            }

            $product->saveQuietly();

            // تحديث فهرس البحث لأن saveQuietly لا يُطلق الـ Observer
            app(MeilisearchService::class)->indexProduct($product);
        } catch (\Throwable $e) {
            Log::warning('EnrichProductWithAiJob failed', [
                'product_id' => $this->productId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}