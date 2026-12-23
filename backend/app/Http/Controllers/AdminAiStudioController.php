<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminAiStudioController extends Controller
{
    private function authorizeStudio(string $permission = 'Update:Product'): void
    {
        abort_unless(auth()->check(), 401, 'غير مسجل الدخول');

        $user = auth()->user();
        $allowed = $user->can($permission)
            || $user->can('Update:Product')
            || $user->can('Create:Product');

        abort_unless($allowed, 403, 'لا تملك صلاحية إدارة المنتجات');
    }

    /** 1) جلب شجرة تصنيفات المتجر للقائمة المنسدلة */
    public function categories(): JsonResponse
    {
        $this->authorizeStudio();

        $options = Category::treeOptions();
        $items = [];
        foreach ($options as $id => $label) {
            $items[] = ['id' => (int) $id, 'label' => $label];
        }

        return response()->json(['categories' => $items]);
    }

    /** 2) سحب المنتجات: منتج واحد بالبحث، أو حسب القسم، أو لكل المتجر */
    public function products(Request $request): JsonResponse
    {
        $this->authorizeStudio();

        $scope = $request->string('scope', 'all')->toString(); // all | category
        $categoryId = $request->integer('category_id');
        $includeChildren = $request->boolean('include_children', true);
        $filter = $request->string('filter', 'missing_any')->toString();
        $search = trim($request->string('search', '')->toString());
        $productId = $request->integer('product_id');
        $perPage = min(max($request->integer('per_page', 25), 1), 50);

        $query = Product::query()
            ->with('categories:id,name')
            ->orderByDesc('id');

        if ($productId > 0) {
            $query->whereKey($productId);
        } else {
            // فلترة حسب القسم (مع أو بدون الأقسام الفرعية)
            if ($scope === 'category' && $categoryId > 0) {
                $catIds = $includeChildren
                    ? $this->collectDescendantCategoryIds($categoryId)
                    : [$categoryId];

                $query->whereHas('categories', fn($q) => $q->whereIn('categories.id', $catIds));
            }

            // بحث بالاسم أو الباركود أو SKU
            if ($search !== '') {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('name_en', 'like', "%{$search}%")
                        ->orWhere('sku', 'like', "%{$search}%")
                        ->orWhere('barcode', 'like', "%{$search}%");
                });
            }

            // فلاتر النواقص الذكية
            $this->applyMissingFilter($query, $filter);
        }

        $page = $query->paginate($perPage);

        $data = $page->getCollection()->map(function (Product $p) {
            $issues = $this->detectIssues($p);
            $firstCat = $p->categories->first();

            return [
                'product_id' => $p->id,
                'sku' => $p->sku ?? '',
                'barcode' => $p->barcode ?? '',
                'category_id' => $firstCat?->id,
                'category' => $firstCat?->name ?? '',
                'nameAr' => $p->name ?? '',
                'nameEn' => $p->name_en ?? '',
                'shortAr' => $p->short_description ?? '',
                'shortEn' => $p->short_description_en ?? '',
                'descAr' => $p->description ?? '',
                'descEn' => $p->description_en ?? '',
                'imageUrl' => $p->main_image_url,
                'issues' => $issues,
                'isComplete' => count($issues) === 0,
            ];
        })->values();

        return response()->json([
            'data' => $data,
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'total' => $page->total(),
        ]);
    }

    /** 3) استدعاء Gemini من السيرفر فقط (للنصوص أو الصور) */
    public function analyze(Request $request): JsonResponse
    {
        $this->authorizeStudio();

        $apiKey = (string) config('services.gemini.key');
        if ($apiKey === '') {
            return response()->json(['message' => 'مفتاح GEMINI_API_KEY غير مضبوط في .env'], 503);
        }

        $type = $request->string('type', 'text')->toString(); // text | image
        $payload = $request->input('payload');
        abort_unless(is_array($payload), 422, 'بيانات الطلب غير صالحة');

        $model = $type === 'image'
            ? config('services.gemini.image_model', 'gemini-3.1-flash-image')
            : config('services.gemini.text_model', 'gemini-3-flash-preview');

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=" . urlencode($apiKey);

        $resp = Http::timeout(90)->post($url, $payload);

        return response()->json($resp->json(), $resp->status());
    }

    /** 4) إنشاء منتج جديد مباشرة في المتجر */
    public function store(Request $request): JsonResponse
    {
        $this->authorizeStudio('Create:Product');

        $validated = $request->validate([
            'nameAr' => ['required', 'string', 'max:255'],
            'nameEn' => ['nullable', 'string', 'max:255'],
            'shortAr' => ['nullable', 'string'],
            'shortEn' => ['nullable', 'string'],
            'descAr' => ['nullable', 'string'],
            'descEn' => ['nullable', 'string'],
            'sku' => ['nullable', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'category' => ['nullable', 'string', 'max:255'],
            'imageDataUrl' => ['nullable', 'string'],
        ]);

        $product = DB::transaction(function () use ($validated) {
            $images = [];
            if (!empty($validated['imageDataUrl'])) {
                $images[] = $this->storeDataUrlImage($validated['imageDataUrl']);
            }

            $product = Product::create([
                'name' => $validated['nameAr'],
                'name_en' => $validated['nameEn'] ?? null,
                'short_description' => $validated['shortAr'] ?? null,
                'short_description_en' => $validated['shortEn'] ?? null,
                'description' => $validated['descAr'] ?? null,
                'description_en' => $validated['descEn'] ?? null,
                'sku' => $validated['sku'] ?: null,
                'barcode' => $validated['barcode'] ?: ($validated['sku'] ?: null),
                'images' => $images,
                'regular_price' => 0,
                'stock_quantity' => 0,
                'stock_status' => 'outofstock',
                'is_active' => false, // يُراجع السعر والمخزون قبل التفعيل
            ]);

            $this->attachCategoryIfProvided($product, $validated['category_id'] ?? null, $validated['category'] ?? null);

            return $product;
        });

        return response()->json([
            'saved' => true,
            'product_id' => $product->id,
            'imageUrl' => $product->main_image_url,
        ], 201);
    }

    /** 5) تحديث منتج موجود مباشرة (بدون لمس السعر أو المخزون أو slug أو الصور الثانوية) */
    public function update(Request $request, Product $product): JsonResponse
    {
        $this->authorizeStudio('Update:Product');

        $validated = $request->validate([
            'fields' => ['nullable', 'array'], // الحقول المختارة فقط
            'nameAr' => ['nullable', 'string', 'max:255'],
            'nameEn' => ['nullable', 'string', 'max:255'],
            'shortAr' => ['nullable', 'string'],
            'shortEn' => ['nullable', 'string'],
            'descAr' => ['nullable', 'string'],
            'descEn' => ['nullable', 'string'],
            'sku' => ['nullable', 'string', 'max:100'],
            'barcode' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'imageDataUrl' => ['nullable', 'string'],
        ]);

        $allowedFields = $validated['fields'] ?? [
            'nameAr',
            'nameEn',
            'shortAr',
            'shortEn',
            'descAr',
            'descEn',
            'sku',
            'barcode',
            'image',
        ];

        $map = [
            'nameAr' => 'name',
            'nameEn' => 'name_en',
            'shortAr' => 'short_description',
            'shortEn' => 'short_description_en',
            'descAr' => 'description',
            'descEn' => 'description_en',
            'sku' => 'sku',
            'barcode' => 'barcode',
        ];

        DB::transaction(function () use ($product, $validated, $allowedFields, $map) {
            $updates = [];
            foreach ($map as $inputKey => $column) {
                if (in_array($inputKey, $allowedFields, true) && array_key_exists($inputKey, $validated)) {
                    $val = $validated[$inputKey];
                    if ($column === 'name' && empty(trim((string) $val))) {
                        continue; // حماية الاسم العربي من المسح بالخطأ
                    }
                    $updates[$column] = $val;
                }
            }

            // استبدال الصورة الرئيسية [0] فقط مع الحفاظ على صور المعرض [1..n]
            if (in_array('image', $allowedFields, true) && !empty($validated['imageDataUrl'])) {
                $newPath = $this->storeDataUrlImage($validated['imageDataUrl']);
                $images = is_array($product->images) ? array_values($product->images) : [];
                $images[0] = $newPath;
                $updates['images'] = $images;
            }

            if (!empty($updates)) {
                $product->fill($updates)->save();
            }

            if (in_array('category', $allowedFields, true) && !empty($validated['category_id'])) {
                $product->categories()->syncWithoutDetaching([$validated['category_id']]);
            }
        });

        $product->refresh();

        return response()->json([
            'saved' => true,
            'product_id' => $product->id,
            'imageUrl' => $product->main_image_url,
            'issues' => $this->detectIssues($product),
        ]);
    }

    private function collectDescendantCategoryIds(int $rootId): array
    {
        $all = Category::query()->select('id', 'parent_id')->get()->groupBy('parent_id');
        $ids = [$rootId];
        $queue = [$rootId];

        while (!empty($queue)) {
            $current = array_shift($queue);
            foreach ($all->get($current, collect()) as $child) {
                $ids[] = (int) $child->id;
                $queue[] = (int) $child->id;
            }
        }

        return array_values(array_unique($ids));
    }

    private function applyMissingFilter($query, string $filter): void
    {
        match ($filter) {
            'missing_en' => $query->where(fn($q) => $q
                ->whereNull('name_en')->orWhere('name_en', '')
                ->orWhereNull('description_en')->orWhere('description_en', '')),
            'missing_short' => $query->where(fn($q) => $q
                ->whereNull('short_description')->orWhere('short_description', '')),
            'missing_desc' => $query->where(fn($q) => $q
                ->whereNull('description')->orWhere('description', '')),
            'missing_barcode' => $query->where(fn($q) => $q
                ->where(fn($x) => $x->whereNull('sku')->orWhere('sku', ''))
                ->where(fn($x) => $x->whereNull('barcode')->orWhere('barcode', ''))),
            'missing_image' => $query->where(fn($q) => $q
                ->whereNull('images')->orWhere('images', '[]')->orWhere('images', '')),
            'missing_any' => $query->where(fn($q) => $q
                ->whereNull('name_en')->orWhere('name_en', '')
                ->orWhereNull('short_description')->orWhere('short_description', '')
                ->orWhereNull('short_description_en')->orWhere('short_description_en', '')
                ->orWhereNull('description')->orWhere('description', '')
                ->orWhereNull('description_en')->orWhere('description_en', '')
                ->orWhereNull('images')->orWhere('images', '[]')),
            default => null, // 'all'
        };
    }

    private function detectIssues(Product $p): array
    {
        $issues = [];
        if (blank($p->name_en))
            $issues[] = 'الاسم الإنجليزي ناقص';
        if (blank($p->short_description))
            $issues[] = 'الوصف المختصر العربي ناقص';
        if (blank($p->short_description_en))
            $issues[] = 'الوصف المختصر الإنجليزي ناقص';
        if (blank($p->description))
            $issues[] = 'الوصف الكامل العربي ناقص';
        if (blank($p->description_en))
            $issues[] = 'الوصف الكامل الإنجليزي ناقص';
        if (blank($p->sku) && blank($p->barcode))
            $issues[] = 'بدون SKU/باركود';
        if (empty($p->images) || empty($p->images[0]))
            $issues[] = 'بدون صورة رئيسية';
        return $issues;
    }

    private function storeDataUrlImage(string $dataUrl): string
    {
        if (!preg_match('#^data:image/(webp|jpeg|jpg|png);base64,(.+)$#i', $dataUrl, $m)) {
            abort(422, 'صيغة الصورة غير مدعومة (المسموح: WebP, JPEG, PNG)');
        }

        $ext = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
        $binary = base64_decode($m[2], true);
        abort_if($binary === false || strlen($binary) > 5 * 1024 * 1024, 422, 'حجم الصورة غير صالح');

        $path = 'products/ai-' . now()->format('Ymd-His') . '-' . Str::lower(Str::random(8)) . '.' . $ext;
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    private function attachCategoryIfProvided(Product $product, ?int $categoryId, ?string $categoryName): void
    {
        if ($categoryId) {
            $product->categories()->syncWithoutDetaching([$categoryId]);
        } elseif (!empty($categoryName)) {
            $cat = Category::resolveByNameOrPath($categoryName);
            $product->categories()->syncWithoutDetaching([$cat->id]);
        }
    }
}