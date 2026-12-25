<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductBarcode;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class AdminAiStudioController extends Controller
{
    private const GEMINI_BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models';

    private function authorizeStudio(string $permission = 'Update:Product'): void
    {
        abort_unless(auth()->check(), 401, 'غير مسجل الدخول');

        $user = auth()->user();
        $allowed = $user->can($permission)
            || $user->can('Update:Product')
            || $user->can('Create:Product');

        abort_unless($allowed, 403, 'لا تملك صلاحية إدارة المنتجات');
    }

    /** 1) جلب شجرة تصنيفات المتجر للقائمة المنسدلة + حالة الحد اليومي */
    public function categories(): JsonResponse
    {
        $this->authorizeStudio();

        $options = Category::treeOptions();
        $items = [];
        foreach ($options as $id => $label) {
            $items[] = ['id' => (int) $id, 'label' => $label];
        }

        $limit = (int) config('services.gemini.daily_limit', 300);
        $used = (int) Cache::get('ai_admin_calls:' . now()->toDateString(), 0);

        return response()->json([
            'categories' => $items,
            'quota' => [
                'used' => $used,
                'limit' => $limit,
                'remaining' => $limit > 0 ? max(0, $limit - $used) : null,
            ],
        ]);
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
            $imageUrl = $p->main_image_url;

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
                'imageUrl' => $imageUrl,
                'imageProxyUrl' => $imageUrl
                    ? route('admin-ai-studio.image-proxy', ['product_id' => $p->id], false)
                    : null,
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

    /** 2.5) بروكسي آمن للصورة الرئيسية للمنتج لتجاوز قيود CORS داخل Canvas ومنع SSRF */
    public function imageProxy(Request $request): Response
    {
        $this->authorizeStudio();

        $productId = $request->integer('product_id');
        abort_if($productId <= 0, 422, 'معرف المنتج غير صالح');

        $product = Product::findOrFail($productId);
        $mainImage = is_array($product->images) ? ($product->images[0] ?? null) : null;
        abort_if(!is_string($mainImage) || trim($mainImage) === '', 404, 'المنتج لا يملك صورة رئيسية');

        $mainImage = trim($mainImage);

        // صورة محلية مخزنة على القرص
        if (!str_starts_with($mainImage, 'http://') && !str_starts_with($mainImage, 'https://')) {
            abort_unless(Storage::disk('public')->exists($mainImage), 404, 'ملف الصورة غير موجود');

            $fullPath = Storage::disk('public')->path($mainImage);
            $bytes = (string) file_get_contents($fullPath);
            $mime = mime_content_type($fullPath) ?: 'image/webp';

            return response($bytes, 200, [
                'Content-Type' => $mime,
                'Cache-Control' => 'private, max-age=300',
            ]);
        }

        // صورة خارجية — فحص أمان الرابط لمنع SSRF (نفس منطق ProductAiService)
        $this->assertSafePublicUrl($mainImage);

        try {
            $resp = Http::timeout(20)->get($mainImage);
        } catch (\Throwable) {
            abort(502, 'تعذّر تحميل صورة المنتج من المصدر الخارجي');
        }

        abort_unless($resp->successful(), 502, 'تعذّر تحميل صورة المنتج');

        $body = $resp->body();
        abort_if($body === '' || strlen($body) > 10 * 1024 * 1024, 422, 'حجم الصورة غير صالح');

        $contentType = strtolower(trim(explode(';', (string) $resp->header('Content-Type'))[0]));
        if (!str_starts_with($contentType, 'image/')) {
            $contentType = 'image/jpeg';
        }

        return response($body, 200, [
            'Content-Type' => $contentType,
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /** 3) استدعاء Gemini من السيرفر فقط (للنصوص أو الصور) مع الحد اليومي والـ Fallback */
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

        // فحص وحجز الحد اليومي بشكل ذري (نفس عدّاد ProductAiService)
        $limit = (int) config('services.gemini.daily_limit', 300);
        $cacheKey = 'ai_admin_calls:' . now()->toDateString();
        $used = (int) Cache::get($cacheKey, 0);

        if ($limit > 0) {
            Cache::add($cacheKey, 0, now()->endOfDay());
            $count = (int) Cache::increment($cacheKey);
            if ($count > $limit) {
                Cache::decrement($cacheKey);

                return response()->json([
                    'message' => "تم الوصول للحد اليومي لطلبات الذكاء الاصطناعي ({$limit} طلب/يوم).",
                    'quota' => ['used' => $limit, 'limit' => $limit, 'remaining' => 0],
                ], 429);
            }
            $used = $count;
        }

        $primaryModel = $type === 'image'
            ? (string) config('services.gemini.image_model', 'gemini-2.5-flash-image')
            : (string) config('services.gemini.text_model', 'gemini-2.5-flash');

        $fallbackModel = $type === 'image'
            ? (string) config('services.gemini.fallback_image_model', 'gemini-3.1-flash-image-preview')
            : (string) config('services.gemini.fallback_text_model', 'gemini-3-flash-preview');

        $chain = array_values(array_unique(array_filter([$primaryModel, $fallbackModel])));
        $timeout = $type === 'image' ? 90 : 50;

        @set_time_limit(120);

        $lastResponse = null;
        $usedModel = $primaryModel;

        foreach ($chain as $idx => $model) {
            if ($idx > 0) {
                usleep(750_000);
            }

            try {
                $resp = Http::withHeaders(['x-goog-api-key' => $apiKey])
                    ->connectTimeout(10)
                    ->timeout($timeout)
                    ->post(self::GEMINI_BASE_URL . "/{$model}:generateContent", $payload);

                if ($resp->successful()) {
                    $usedModel = $model;
                    $body = $resp->json();
                    if (is_array($body)) {
                        $body['_studio_meta'] = [
                            'model' => $usedModel,
                            'quota' => [
                                'used' => $used,
                                'limit' => $limit,
                                'remaining' => $limit > 0 ? max(0, $limit - $used) : null,
                            ],
                        ];
                    }

                    return response()->json($body, 200);
                }

                $lastResponse = $resp;

                if (!in_array($resp->status(), [404, 429, 500, 502, 503, 504], true)) {
                    break;
                }

                Log::info("AdminAiStudioController retrying next model after HTTP {$resp->status()}", [
                    'failed_model' => $model,
                    'type' => $type,
                ]);
            } catch (\Throwable $e) {
                Log::warning("AdminAiStudioController connection/timeout on {$model}", [
                    'type' => $type,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // في حال فشل كل الموديلات، نسترجع النقطة المحجوزة من الحد اليومي إذا لم ينجح الطلب
        if ($limit > 0) {
            Cache::decrement($cacheKey);
        }

        if ($lastResponse !== null) {
            $errJson = $lastResponse->json();
            $status = $lastResponse->status();

            return response()->json(
                is_array($errJson) ? $errJson : ['message' => 'تعذّر الاتصال بخدمة الذكاء الاصطناعي.'],
                $status >= 400 ? $status : 502
            );
        }

        return response()->json(['message' => 'انتهت مهلة الاتصال بخدمة الذكاء الاصطناعي، يرجى المحاولة مرة أخرى.'], 504);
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

        $sku = trim((string) ($validated['sku'] ?? ''));
        $barcode = trim((string) ($validated['barcode'] ?? ''));
        if ($barcode === '' && $sku !== '') {
            $barcode = $sku;
        }

        if ($sku !== '' && Product::where('sku', $sku)->exists()) {
            return response()->json(['message' => "رقم SKU ({$sku}) مستخدم مسبقاً لمنتج آخر."], 422);
        }
        if ($barcode !== '' && (Product::where('barcode', $barcode)->exists() || ProductBarcode::where('barcode', $barcode)->exists())) {
            return response()->json(['message' => "الباركود ({$barcode}) مستخدم مسبقاً لمنتج آخر."], 422);
        }

        $product = DB::transaction(function () use ($validated, $sku, $barcode) {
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
                'sku' => $sku !== '' ? $sku : null,
                'barcode' => $barcode !== '' ? $barcode : null,
                'images' => $images,
                'regular_price' => 0,
                'stock_quantity' => 0,
                'stock_status' => 'outofstock',
                'is_active' => false, // يُراجع السعر والمخزون قبل التفعيل
            ]);

            $this->attachCategoryIfProvided($product, $validated['category_id'] ?? null, $validated['category'] ?? null);

            return $product;
        });

        $product->refresh();

        return response()->json([
            'saved' => true,
            'product_id' => $product->id,
            'imageUrl' => $product->main_image_url,
            'imageProxyUrl' => $product->main_image_url
                ? route('admin-ai-studio.image-proxy', ['product_id' => $product->id], false)
                : null,
            'issues' => $this->detectIssues($product),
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

        // التحقق من عدم تعارض SKU/الباركود مع منتج آخر قبل الحفظ
        if (in_array('sku', $allowedFields, true) && array_key_exists('sku', $validated)) {
            $newSku = trim((string) ($validated['sku'] ?? ''));
            if ($newSku !== '' && Product::where('sku', $newSku)->where('id', '!=', $product->id)->exists()) {
                return response()->json(['message' => "رقم SKU ({$newSku}) مستخدم مسبقاً لمنتج آخر."], 422);
            }
        }
        if (in_array('barcode', $allowedFields, true) && array_key_exists('barcode', $validated)) {
            $newBarcode = trim((string) ($validated['barcode'] ?? ''));
            if (
                $newBarcode !== ''
                && (
                    Product::where('barcode', $newBarcode)->where('id', '!=', $product->id)->exists()
                    || ProductBarcode::where('barcode', $newBarcode)->where('product_id', '!=', $product->id)->exists()
                )
            ) {
                return response()->json(['message' => "الباركود ({$newBarcode}) مستخدم مسبقاً لمنتج آخر."], 422);
            }
        }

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

            // save() العادي ليعمل ActivityLog و MeilisearchService تلقائياً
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
            'imageProxyUrl' => $product->main_image_url
                ? route('admin-ai-studio.image-proxy', ['product_id' => $product->id], false)
                : null,
            'issues' => $this->detectIssues($product),
        ]);
    }

    private function assertSafePublicUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            abort(422, 'رابط الصورة غير صالح');
        }

        $ip = gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            abort(403, 'رابط الصورة غير مسموح به');
        }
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
                ->orWhereNull('short_description_en')->orWhere('short_description_en', '')
                ->orWhereNull('description_en')->orWhere('description_en', '')),
            'missing_short' => $query->where(fn($q) => $q
                ->whereNull('short_description')->orWhere('short_description', '')
                ->orWhereNull('short_description_en')->orWhere('short_description_en', '')),
            'missing_desc' => $query->where(fn($q) => $q
                ->whereNull('description')->orWhere('description', '')
                ->orWhereNull('description_en')->orWhere('description_en', '')),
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
                ->orWhere(fn($x) => $x
                    ->where(fn($a) => $a->whereNull('sku')->orWhere('sku', ''))
                    ->where(fn($b) => $b->whereNull('barcode')->orWhere('barcode', '')))
                ->orWhereNull('images')->orWhere('images', '[]')->orWhere('images', '')),
            default => null, // 'all'
        };
    }

    private function detectIssues(Product $p): array
    {
        $issues = [];
        if (blank($p->name_en)) {
            $issues[] = 'الاسم الإنجليزي ناقص';
        }
        if (blank($p->short_description)) {
            $issues[] = 'الوصف المختصر العربي ناقص';
        }
        if (blank($p->short_description_en)) {
            $issues[] = 'الوصف المختصر الإنجليزي ناقص';
        }
        if (blank($p->description)) {
            $issues[] = 'الوصف الكامل العربي ناقص';
        }
        if (blank($p->description_en)) {
            $issues[] = 'الوصف الكامل الإنجليزي ناقص';
        }
        if (blank($p->sku) && blank($p->barcode)) {
            $issues[] = 'بدون SKU/باركود';
        }
        if (empty($p->images) || empty($p->images[0])) {
            $issues[] = 'بدون صورة رئيسية';
        }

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
