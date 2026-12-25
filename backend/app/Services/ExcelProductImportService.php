<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;

/**
 * خدمة استيراد المنتجات من ملف إكسل (.xlsx) مباشرة — منفصلة عن استيراد CSV.
 *
 * تقرأ جميع أوراق الملف، وتطابق أعمدة الإكسل مع حقول جدول products فقط،
 * وأي عمود زائد في الملف (مثل نسبة الخصم، رابط المنتج، معرفات الأقسام...) يتم تجاهله.
 * المطابقة تتم عبر SKU: إذا كان المنتج موجوداً يتم تحديثه، وإلا يتم إنشاؤه.
 */
class ExcelProductImportService
{
    /**
     * أسماء الأعمدة المقبولة في ملف الإكسل لكل حقل في قاعدة البيانات.
     * (يمكن إضافة أسماء بديلة لأي حقل هنا)
     */
    private const COLUMN_MAP = [
        'sku'              => ['رمز المنتج (SKU / Product ID)', 'SKU', 'sku', 'رمز المنتج'],
        'barcode'          => ['الباركود', 'barcode'],
        'brand'            => ['العلامة التجارية', 'brand'],
        'name'             => ['اسم المنتج (عربي)', 'الاسم', 'name'],
        'name_en'          => ['اسم المنتج (إنجليزي)', 'الاسم (إنجليزي)', 'الاسم Eg', 'الاسم eg', 'name_en'],
        'description'      => ['الوصف (عربي)', 'الوصف الكامل', 'description'],
        'description_en'   => ['الوصف (إنجليزي)', 'الوصف الكامل (إنجليزي)', 'الوصف الكامل Eg', 'الوصف الكامل eg', 'description_en'],
        'short_description' => ['وصف مختصر', 'short_description'],
        'short_description_en' => ['وصف مختصر (إنجليزي)', 'وصف مختصر Eg', 'وصف مختصر eg', 'short_description_en'],
        'parent_category'  => ['القسم الرئيسي', 'التصنيف الرئيسي', 'القسم الرئيسي (عربي)', 'main_category', 'parent_category'],
        'categories'       => ['الأقسام الفرعية (عربي)', 'الأقسام الفرعية', 'القسم الفرعي', 'التصنيفات', 'categories'],
        'current_price'    => ['السعر الحالي (ريال)'],
        'regular_price'    => ['السعر الأصلي (ريال)', 'السعر الأساسي', 'السعر', 'regular_price'],
        'sale_price'       => ['سعر العرض', 'sale_price'],
        'in_stock'         => ['متوفر', 'حالة المخزون', 'stock_status'],
        'stock_quantity'   => ['الكمية', 'الكمية بالمخزون', 'stock_quantity'],
        'sort_order'       => ['الوزن / الترتيب', 'الترتيب', 'sort_order'],
        'is_featured'      => ['منتج مميز', 'مميز', 'is_featured'],
        'images'           => ['جميع روابط الصور', 'الصور', 'images'],
        'main_image'       => ['رابط الصورة الرئيسية'],
        'sub_images'       => ['صور فرعية'],
        'sub_images_count' => ['عدد الصور الفرعية'],
        // الأعمدة التالية تُحفظ في الحقول الجديدة المضافة لجدول products
        'external_id'      => ['معرف النظام (ID)'],
        'item_number'      => ['رقم الصنف (Number)'],
        'categories_en'    => ['الأقسام الفرعية (إنجليزي)'],
        'external_category_ids' => ['معرفات الأقسام الفرعية'],
        'category_slugs'   => ['وسوم الأقسام (Slugs)'],
        'discount_price'   => ['سعر الخصم (ريال)'],
        'discount_percent' => ['نسبة الخصم %'],
        'show_arrival_time' => ['إظهار وقت الوصول'],
        'item_type'        => ['النوع'],
        'display_tags'     => ['وسوم العرض'],
        'source_url'       => ['رابط المنتج'],
    ];

    private array $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0, 'errors' => []];

    /** ذاكرة مؤقتة لتجنب البحث المتكرر عن نفس العلامة/القسم */
    private array $brandCache = [];
    private array $categoryCache = [];
    private array $categoryEnUpdated = [];

    /** أعمدة الملف التي لا تطابق أي حقل معروف (تُحفظ كاملة في extra_data) */
    private array $unknownHeaders = [];

    public function __construct(
        private bool $downloadImages = false,
        private ?int $parentCategoryId = null,
        private bool $clearExisting = false,
    ) {
    }

    /**
     * تنفيذ الاستيراد من مسار ملف الإكسل وإرجاع إحصائيات العملية.
     */
    public function import(string $filePath): array
    {
        @set_time_limit(0);

        // مسح المنتجات والأقسام القديمة قبل الاستيراد إذا اختار المستخدم ذلك
        if ($this->clearExisting) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            DB::table('category_product')->truncate();
            DB::table('product_tag')->truncate();
            DB::table('products')->truncate();
            if ($this->parentCategoryId) {
                Category::where('id', '!=', $this->parentCategoryId)->delete();
            } else {
                DB::table('categories')->truncate();
            }
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
            $this->categoryCache = [];
        }

        $reader = new Reader();
        $reader->open($filePath);

        foreach ($reader->getSheetIterator() as $sheet) {
            $headerMap = null;
            $rowNumber = 0;
            $batchCount = 0;
            $sheetParentId = $this->parentCategoryId;
            if (! $sheetParentId) {
                $rawName = trim((string) $sheet->getName());
                if ($rawName === '' || preg_match('/^sheet\s*\d*$/i', $rawName)) {
                    $rawName = pathinfo($filePath, PATHINFO_FILENAME);
                }
                $cleanName = $this->cleanCategoryName($rawName);
                if ($cleanName !== '' && ! preg_match('/^(sheet|book|export|products?|data)\s*\d*$/i', $cleanName)) {
                    $sheetParentId = Category::firstOrCreate([
                        'name'      => $cleanName,
                        'parent_id' => null,
                    ])->id;
                }
            }

            DB::beginTransaction();
            try {
                foreach ($sheet->getRowIterator() as $row) {
                    $rowNumber++;
                    $cells = $row->toArray();

                    // الصف الأول في كل ورقة هو صف العناوين
                    if ($headerMap === null) {
                        $headerMap = $this->buildHeaderMap($cells);
                        if (! isset($headerMap['sku']) || ! isset($headerMap['name'])) {
                            // ورقة لا تحتوي على أعمدة SKU والاسم — يتم تجاهلها
                            break;
                        }
                        continue;
                    }

                    $data = $this->extractRow($cells, $headerMap);
                    if ($data === null) {
                        $this->stats['skipped']++;
                        continue;
                    }

                    try {
                        $this->saveProduct($data, $sheetParentId);
                        $batchCount++;
                        if ($batchCount >= 100) {
                            DB::commit();
                            DB::beginTransaction();
                            $batchCount = 0;
                        }
                    } catch (\Throwable $e) {
                        $this->stats['failed']++;
                        if (count($this->stats['errors']) < 20) {
                            $this->stats['errors'][] = "{$sheet->getName()} صف {$rowNumber}: " . Str::limit($e->getMessage(), 150);
                        }
                        Log::warning('Excel product import row failed', ['sheet' => $sheet->getName(), 'row' => $rowNumber, 'error' => $e->getMessage()]);
                    }
                }
                DB::commit();
            } catch (\Throwable $e) {
                DB::rollBack();
                throw $e;
            }
        }

        $reader->close();

        return $this->stats;
    }

    /** يحوّل صف العناوين إلى خريطة: اسم الحقل => رقم العمود */
    private function buildHeaderMap(array $headers): array
    {
        $normalized = array_map(fn ($h) => $this->normalizeHeader((string) $h), $headers);
        $map = [];

        foreach (self::COLUMN_MAP as $field => $aliases) {
            foreach ($aliases as $alias) {
                $idx = array_search($this->normalizeHeader($alias), $normalized, true);
                if ($idx !== false) {
                    $map[$field] = $idx;
                    break;
                }
            }
        }

        // تحديد الأعمدة غير المعروفة لحفظها في extra_data
        $this->unknownHeaders = [];
        $known = array_flip($map);
        foreach ($headers as $idx => $h) {
            if (! isset($known[$idx]) && trim((string) $h) !== '') {
                $this->unknownHeaders[$idx] = trim((string) $h);
            }
        }

        return $map;
    }

    private function normalizeHeader(string $h): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($h)));
    }

    /** يستخرج بيانات المنتج من صف الإكسل حسب حقول قاعدة البيانات فقط */
    private function extractRow(array $cells, array $map): ?array
    {
        $get = function (string $field) use ($cells, $map) {
            if (! isset($map[$field])) {
                return null;
            }
            $v = $cells[$map[$field]] ?? null;
            if ($v instanceof \DateTimeInterface) {
                $v = $v->format('Y-m-d');
            }
            $v = is_string($v) ? trim($v) : $v;
            return ($v === '' ? null : $v);
        };

        // حفظ كل أعمدة الصف الغير معرّفة في extra_data حتى لا يضيع أي عمود من الملف
        $extra = [];
        foreach ($this->unknownHeaders as $idx => $header) {
            $v = $cells[$idx] ?? null;
            if ($v instanceof \DateTimeInterface) {
                $v = $v->format('Y-m-d H:i:s');
            }
            if ($v !== null && $v !== '') {
                $extra[$header] = $v;
            }
        }
        // القيم الأصلية التي ليس لها عمود مستقل في الجدول
        foreach (['current_price' => 'السعر الحالي (ريال)', 'discount_price' => 'سعر الخصم (ريال)', 'item_type' => 'النوع', 'categories_en' => 'الأقسام الفرعية (إنجليزي)', 'main_image' => 'رابط الصورة الرئيسية', 'sub_images' => 'صور فرعية', 'sub_images_count' => 'عدد الصور الفرعية', 'images' => 'جميع روابط الصور'] as $f => $label) {
            if (($v = $get($f)) !== null) {
                $extra[$label] = $v;
            }
        }

        $sku = $get('sku');
        $name = $get('name');
        if ($sku === null || $name === null) {
            return null;
        }

        // تحويل الأرقام الطويلة (SKU/باركود) إلى نص بدون صيغة علمية
        $toCode = fn ($v) => $v === null ? null : (is_float($v) ? number_format($v, 0, '', '') : (string) $v);

        // تحديد السعر الأساسي وسعر العرض:
        // إذا كان "السعر الحالي" أقل من "السعر الأصلي" => الأصلي = regular_price والحالي = sale_price
        $current = $get('current_price');
        $regular = $get('regular_price');
        $sale = $get('sale_price');

        if ($regular === null && $current !== null) {
            $regular = $current;
        }
        if ($sale === null && $current !== null && $regular !== null && (float) $current < (float) $regular) {
            $sale = $current;
        }
        if ($sale !== null && (float) $sale <= 0) {
            $sale = null;
        }

        // روابط الصور (مفصولة بـ |)
        $imagesRaw = $get('images') ?? $get('main_image');
        $images = $imagesRaw
            ? array_values(array_filter(array_map('trim', explode('|', (string) $imagesRaw))))
            : [];

        return [
            'sku'               => $toCode($sku),
            'barcode'           => $toCode($get('barcode')),
            'brand'             => $get('brand'),
            'name'              => (string) $name,
            'name_en'           => $get('name_en'),
            'description'       => $get('description'),
            'description_en'    => $get('description_en'),
            'short_description' => $get('short_description'),
            'short_description_en' => $get('short_description_en'),
            'categories'        => $get('categories'),
            'regular_price'     => $regular !== null ? round((float) $regular, 2) : 0,
            'sale_price'        => $sale !== null ? round((float) $sale, 2) : null,
            'in_stock'          => $get('in_stock'),
            'stock_quantity'    => $get('stock_quantity'),
            'sort_order'        => $get('sort_order'),
            'is_featured'       => $get('is_featured'),
            'images'            => $images,
            'categories_en'     => $get('categories_en'),
            'external_id'       => $toCode($get('external_id')),
            'item_number'       => $toCode($get('item_number')),
            'external_category_ids' => $get('external_category_ids'),
            'category_slugs'    => $get('category_slugs'),
            'discount_percent'  => $get('discount_percent'),
            'show_arrival_time' => $get('show_arrival_time'),
            'display_tags'      => $get('display_tags'),
            'source_url'        => $get('source_url'),
            'extra_data'        => $extra,
        ];
    }

    /** حفظ المنتج (إنشاء أو تحديث حسب SKU) */
    private function saveProduct(array $data, ?int $sheetParentId = null): void
    {
        $product = Product::firstOrNew(['sku' => $data['sku']]);
        $isNew = ! $product->exists;

        $product->name = $data['name'];
        if ($isNew && empty($product->slug)) {
            $product->slug = Product::generateUniqueSlug($data['name']);
        }
        $product->regular_price = $data['regular_price'];
        $product->sale_price = $data['sale_price'];

        // الحقول الاختيارية: لا تُحدّث إلا إذا كانت لها قيمة في الملف
        foreach (['name_en', 'barcode', 'description', 'description_en', 'short_description', 'short_description_en'] as $f) {
            if ($data[$f] !== null) {
                $product->{$f} = (string) $data[$f];
            }
        }

        if ($data['stock_quantity'] !== null) {
            $product->stock_quantity = max(0, (int) $data['stock_quantity']);
        }
        if ($data['in_stock'] !== null) {
            $product->stock_status = $this->toBool($data['in_stock']) ? 'instock' : 'outofstock';
        } elseif ($isNew) {
            $product->stock_status = 'instock';
        }
        if ($data['sort_order'] !== null) {
            $product->sort_order = (int) $data['sort_order'];
        }
        if ($data['is_featured'] !== null) {
            $product->is_featured = $this->toBool($data['is_featured']);
        }
        if ($isNew) {
            $product->type = 'simple';
            $product->is_active = true;
        }

        if ($data['brand'] !== null) {
            $product->brand_id = $this->resolveBrandId((string) $data['brand']);
        }

        // حفظ بقية أعمدة الإكسل في الحقول الجديدة
        foreach (['external_id', 'item_number', 'external_category_ids', 'category_slugs', 'display_tags', 'source_url'] as $f) {
            if ($data[$f] !== null) {
                $product->{$f} = (string) $data[$f];
            }
        }
        if ($data['discount_percent'] !== null) {
            $product->discount_percent = round((float) $data['discount_percent'], 2);
        }
        if ($data['show_arrival_time'] !== null) {
            $product->show_arrival_time = $this->toBool($data['show_arrival_time']);
        }
        if (! empty($data['extra_data'])) {
            $product->extra_data = array_merge($product->extra_data ?? [], $data['extra_data']);
        }

        // حفظ الصور: إما كروابط خارجية مباشرة (الأسرع) أو تحميلها إلى التخزين المحلي عند الطلب
        if (! empty($data['images'])) {
            if ($this->downloadImages) {
                $stored = $this->storeImages($data['images'], $data['sku']);
                if ($stored) {
                    $product->images = $stored;
                }
            } else {
                $product->images = array_values(array_unique(array_filter($data['images'])));
            }
        }

        // saveQuietly لتجنب إغراق activity_log وأحداث الموديل لكل صف أثناء الاستيراد الجماعي
        $product->saveQuietly();

        // ربط التصنيفات (مفصولة بفاصلة) تحت القسم الرئيسي التلقائي (عمود القسم الرئيسي -> اسم الورقة -> اسم الملف)
        $rowParentId = $sheetParentId ?? $this->parentCategoryId;
        if (! empty($data['parent_category'])) {
            $cleanParent = $this->cleanCategoryName((string) $data['parent_category']);
            if ($cleanParent !== '') {
                $rowParentId = $this->categoryCache['root:' . $cleanParent] ??= Category::firstOrCreate([
                    'name'      => $cleanParent,
                    'parent_id' => null,
                ])->id;
            }
        }
        $activeParentId = $rowParentId;
        if ($data['categories'] !== null) {
            $hasExplicitPath = str_contains((string) $data['categories'], '←');
            $ids = collect(preg_split('/[,،]/u', (string) $data['categories']))
                ->map(fn ($n) => trim($n))
                ->filter()
                ->map(fn ($n) => $this->resolveCategoryId($n, $activeParentId))
                ->filter()
                ->unique()
                ->values()
                ->all();
            // ربط المنتج بالأقسام الفرعية + القسم الرئيسي للورقة (إن وُجد ولم يكن المسار محدداً بالكامل بـ ←)
            if ($activeParentId && ! $hasExplicitPath) {
                $ids[] = $activeParentId;
                $ids = array_values(array_unique($ids));
            }
            if ($ids) {
                $product->categories()->syncWithoutDetaching($ids);
            }

            // حفظ الاسم الإنجليزي للقسم مرة واحدة فقط لكل قسم
            if ($data['categories_en'] !== null) {
                $namesAr = array_values(array_filter(array_map('trim', preg_split('/[,،]/u', (string) $data['categories']))));
                $namesEn = array_values(array_filter(array_map('trim', preg_split('/[,،]/u', (string) $data['categories_en']))));
                foreach ($namesAr as $i => $ar) {
                    if (isset($namesEn[$i]) && ($catId = $this->resolveCategoryId($ar, $activeParentId)) && ! isset($this->categoryEnUpdated[$catId])) {
                        $this->categoryEnUpdated[$catId] = true;
                        Category::whereKey($catId)->where(fn ($q) => $q->whereNull('name_en')->orWhere('name_en', ''))
                            ->update(['name_en' => $namesEn[$i]]);
                    }
                }
            }
        } elseif ($activeParentId) {
            $product->categories()->syncWithoutDetaching([$activeParentId]);
        }

        $this->stats[$isNew ? 'created' : 'updated']++;
    }

    private function resolveBrandId(string $name): int
    {
        $name = trim($name);
        return $this->brandCache[$name] ??= Brand::firstOrCreate(['name' => $name])->id;
    }

    private function cleanCategoryName(string $name): string
    {
        $name = str_replace(['_', '-'], ' ', $name);
        $name = preg_replace('/^\s*(منتجات|قسم|قائمة|أصناف)\s+/u', '', $name);
        $name = preg_replace('/\s*(نينجا|ninja|excel|xlsx)\s*$/iu', '', (string) $name);
        return trim(preg_replace('/\s+/u', ' ', (string) $name));
    }

    private function resolveCategoryId(string $name, ?int $parentId = null): ?int
    {
        $name = trim($name);
        if (str_contains($name, '←')) {
            return $this->categoryCache['path:' . $name] ??= Category::resolveByNameOrPath($name)?->id;
        }
        $effectiveParentId = $parentId ?? $this->parentCategoryId;
        $cacheKey = ($effectiveParentId ?? 0) . ':' . $name;
        if ($effectiveParentId) {
            // إنشاء أو جلب القسم الفرعي تحت القسم الرئيسي المحدد
            return $this->categoryCache[$cacheKey] ??= Category::firstOrCreate([
                'name'      => $name,
                'parent_id' => $effectiveParentId,
            ])->id;
        }

        return $this->categoryCache[$cacheKey] ??= Category::resolveByNameOrPath($name)?->id;
    }

    private function toBool($v): bool
    {
        if (is_bool($v)) {
            return $v;
        }
        $v = mb_strtolower(trim((string) $v));
        return in_array($v, ['نعم', 'yes', 'true', '1', 'instock', 'متوفر', 'y'], true);
    }

    /** تنزيل جميع روابط الصور وحفظها في storage/app/public/products */
    private function storeImages(array $urls, string $sku): array
    {
        $paths = [];
        foreach (array_values(array_unique($urls)) as $i => $url) {
            if (! filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }
            try {
                $res = Http::timeout(20)->get($url);
                if (! $res->successful() || $res->body() === '') {
                    continue;
                }
                $ext = $this->guessExtension($res->header('Content-Type'), $url);
                $path = 'products/' . Str::slug($sku) . '-' . ($i + 1) . '-' . Str::random(6) . '.' . $ext;
                Storage::disk('public')->put($path, $res->body());
                $paths[] = $path;
            } catch (\Throwable $e) {
                Log::info('Excel import: image download failed', ['url' => $url, 'error' => $e->getMessage()]);
            }
        }
        return $paths;
    }

    private function guessExtension(?string $contentType, string $url): string
    {
        $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        $ct = strtolower(trim(explode(';', (string) $contentType)[0]));
        if (isset($map[$ct])) {
            return $map[$ct];
        }
        $ext = strtolower(pathinfo(parse_url($url, PHP_URL_PATH) ?? '', PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true) ? $ext : 'jpg';
    }
}
