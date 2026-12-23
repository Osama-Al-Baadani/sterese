<?php

namespace App\Services;

use App\Models\Brand;
use App\Models\Category;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ProductAiService
{
    private const BASE_URL = 'https://generativelanguage.googleapis.com/v1beta/models';

    private const ALLOWED_UNITS = [
        'piece',
        'box',
        'pack',
        'bag',
        'kg',
        'g',
        'l',
        'ml',
        'dozen',
    ];

    /**
     * يتحقق من وجود المفتاح ومن عدم تجاوز الحد اليومي بشكل ذري (Atomic) لمنع سباق الطلبات.
     */
    private function guardQuota(): string
    {
        $key = (string) config('services.gemini.key');
        if ($key === '') {
            throw new RuntimeException('مفتاح GEMINI_API_KEY غير مضبوط في ملف .env');
        }

        $limit = (int) config('services.gemini.daily_limit', 300);
        if ($limit > 0) {
            $cacheKey = 'ai_admin_calls:' . now()->toDateString();
            Cache::add($cacheKey, 0, now()->endOfDay());
            $count = (int) Cache::increment($cacheKey);

            if ($count > $limit) {
                Cache::decrement($cacheKey);
                throw new RuntimeException("تم الوصول للحد اليومي لطلبات الذكاء الاصطناعي ({$limit} طلب/يوم).");
            }
        }

        return $key;
    }

    /**
     * يرسل الطلب إلى سلسلة نماذج متتالية عبر الهيدر x-goog-api-key (بدلاً من الرابط)
     * مع تجنب إعادة تجربة نموذج غير موجود (404) ومعالجة انقطاع المهلة.
     */
    private function postWithFallback(
        string $primaryModel,
        ?string $fallbackModel,
        string $key,
        array $payload,
        int $timeout = 35,
        bool $allowRetry = true,
    ): Response {
        @set_time_limit(120);

        $chain = [$primaryModel];
        if ($allowRetry && $fallbackModel && $fallbackModel !== $primaryModel) {
            $chain[] = $fallbackModel;
            $chain[] = $primaryModel;
        }

        $lastResponse = null;
        $notFoundModels = [];

        foreach ($chain as $idx => $model) {
            if (in_array($model, $notFoundModels, true)) {
                continue;
            }

            if ($idx > 0) {
                usleep(1_000_000); // انتظار ثانية واحدة قبل المحاولة البديلة
            }

            try {
                $response = Http::withHeaders(['x-goog-api-key' => $key])
                    ->connectTimeout(10)
                    ->timeout($timeout)
                    ->post(self::BASE_URL . "/{$model}:generateContent", $payload);

                if ($response->successful()) {
                    return $response;
                }

                $lastResponse = $response;

                if ($response->status() === 404) {
                    $notFoundModels[] = $model;
                }

                if (!in_array($response->status(), [404, 429, 500, 502, 503, 504], true)) {
                    return $response;
                }

                Log::info("ProductAiService retrying next model after HTTP {$response->status()}", [
                    'failed_model' => $model,
                    'attempt' => $idx + 1,
                ]);
            } catch (\Throwable $e) {
                Log::warning("ProductAiService connection/timeout on {$model}", [
                    'attempt' => $idx + 1,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($lastResponse !== null) {
            return $lastResponse;
        }

        throw new RuntimeException('انتهت مهلة الاتصال بخدمة الذكاء الاصطناعي، يرجى المحاولة مرة أخرى.');
    }

    /**
     * يقلّص أبعاد الصورة في الذاكرة فقط (حد أقصى 1800px JPEG بجودة 92) للحفاظ على وضوح
     * الأرقام الدقيقة تحت الباركود مع تقليل حجم الرفع، وتبقى الصورة الأصلية على القرص كما هي.
     *
     * @return array{0: string, 1: string} [mime, base64]
     */
    private function encodeImageForVision(string $fullPath, int $maxSide = 1800): array
    {
        $raw = (string) file_get_contents($fullPath);
        $mime = mime_content_type($fullPath) ?: 'image/jpeg';

        return $this->encodeRawImage($raw, $mime, $maxSide);
    }

    /**
     * يقلّص أبعاد صورة خام (من القرص أو من رابط خارجي) في الذاكرة.
     *
     * @return array{0: string, 1: string} [mime, base64]
     */
    private function encodeRawImage(string $raw, string $mime, int $maxSide = 1800): array
    {
        if (function_exists('imagecreatefromstring')) {
            $img = @imagecreatefromstring($raw);
            if ($img !== false) {
                $w = imagesx($img);
                $h = imagesy($img);

                if ($w > $maxSide || $h > $maxSide || strlen($raw) > 1_200_000) {
                    $scale = min($maxSide / max($w, 1), $maxSide / max($h, 1), 1.0);
                    $nw = max(1, (int) round($w * $scale));
                    $nh = max(1, (int) round($h * $scale));

                    $canvas = imagecreatetruecolor($nw, $nh);
                    $white = imagecolorallocate($canvas, 255, 255, 255);
                    imagefilledrectangle($canvas, 0, 0, $nw, $nh, $white);
                    imagecopyresampled($canvas, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);

                    ob_start();
                    imagejpeg($canvas, null, 92);
                    $jpegBytes = (string) ob_get_clean();
                    unset($img, $canvas);

                    if ($jpegBytes !== '') {
                        return ['image/jpeg', base64_encode($jpegBytes)];
                    }
                } else {
                    unset($img);
                }
            }
        }

        return [$mime, base64_encode($raw)];
    }

    /**
     * التحقق من أمان الرابط الخارجي لمنع ثغرات SSRF (رفض العناوين الداخلية والخاصة).
     */
    private function assertSafePublicUrl(string $url): void
    {
        $parts = parse_url($url);
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = (string) ($parts['host'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true) || $host === '') {
            throw new RuntimeException('رابط الصورة غير صالح.');
        }

        $ip = gethostbyname($host);
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new RuntimeException('رابط الصورة غير مسموح به.');
        }
    }

    /**
     * 1) توليد اسم تسويقي + وصف مختصر وكامل + ترجمة إنجليزية (مخرجات JSON منظمة)
     * يملأ الحقول الـ 6 الموجودة أصلاً في جدول products (والتي يستخدمها الواجهة للـ SEO تلقائياً).
     */
    public function generateCopyAndTranslate(array $input): array
    {
        $key = $this->guardQuota();
        $model = (string) config('services.gemini.text_model', 'gemini-3.5-flash-lite');
        $fallback = (string) config('services.gemini.fallback_text_model', 'gemini-3.1-flash-lite');

        $prompt = implode("\n", [
            'أنت خبير تسويق إلكتروني وSEO لمتجر "المخازن الاقتصادية" (storeseco.com) في الرياض - السعودية، شعاره "أسعار أوفر لحياة أفضل".',
            'المتجر متعدد الأقسام: الخضروات والفواكه الطازجة، المقاضي والمواد الغذائية، لوازم الرحلات والتخييم، العناية الشخصية، العناية المنزلية، المفروشات، الأجهزة، الألعاب، القرطاسية، التحف والهدايا، ومستلزمات الحيوانات الأليفة.',
            '',
            'المطلوب منك بناءً على بيانات المنتج المُدخلة توليد 6 حقول احترافية بالعربية والإنجليزية:',
            '',
            '1. الاسم العربي (name) والاسم الإنجليزي (name_en):',
            '   - اتبع أسلوب تسمية المتجر الفعلي الواضح لمحركات البحث:',
            '     • للمقاضي والعناية: [العلامة التجارية] + [اسم المنتج والمواصفة] + [الوزن أو العدد مثل: 170 جم، 1 كجم، 20 × 200 مل، 1 لتر].',
            '     • للخضار والفواكه: [التعبئة/المنتج] + [طازج/فاخر] + [الوزن أو العبوة مثل: صحن مغلف، ربطة، كيس، فلين، 1 كجم].',
            '     • للرحلات والأجهزة والمفروشات والألعاب والقرطاسية والتحف: [اسم المنتج] + [أهم ميزة/اللون/المقاس/المنشأ].',
            '   - لا تضع عبارات مبالغ فيها مثل "الأفضل في العالم" أو "عرض ناري" داخل اسم المنتج.',
            '',
            '2. الوصف المختصر (short_description / short_description_en):',
            '   - يُستخدم تلقائياً كـ Meta Description لمحركات البحث (Google SEO)، لذا اجعله بين 110 و 160 حرفاً (حد أقصى 240 حرفاً).',
            '   - جملة أو جملتان واضحتان تذكر فائدة المنتج وتناسب أسلوب التسوق السعودي اليومي.',
            '',
            '3. الوصف الكامل (description / description_en):',
            '   - اجعله وصفاً تفصيلياً غنياً ومقنعاً بطول لا يقل عن 120 إلى 200 كلمة (وليس سطرين فقط)، بدون أي وسوم HTML، ومقسماً بوضوح إلى:',
            '     1) فقرة تعريفية افتتاحية جذابة (2–3 جمل) تشرح فائدة المنتج ولماذا يختاره العميل.',
            '     2) عنوان «أهم المميزات:» (وبالإنجليزية «Key Features:») يتبعه 5 إلى 7 نقاط تفصيلية تبدأ بـ (•) تغطي الجودة، الاستخدام اليومي، حجم العبوة، والقيمة الاقتصادية.',
            '     3) سطر ختامي قصير لنصيحة الاستخدام أو التخزين المناسب.',
            '   - كيّف أسلوب الوصف حسب قسم المنتج تلقائياً:',
            '     • مقاضي/أغذية: الاستخدامات، القوام/الطعم، حجم العبوة، ومناسبة للتخزين أو الاستخدام اليومي.',
            '     • خضار وفواكه: الطزاجة، الانتقاء اليومي، والاستخدامات بالمطبخ.',
            '     • رحلات وتخييم: العملية، سهولة الحمل والتخزين، وملاءمته للكشتات والطلعات.',
            '     • عناية شخصية/منزلية: الفعالية، الاستخدام اليومي، والنتيجة.',
            '     • مفروشات/أجهزة/ألعاب/قرطاسية/تحف: العملية، الاستخدام، والانطباع الجمالي أو الوظيفي.',
            '',
            'قواعد صارمة (ممنوع مخالفتها):',
            '- التزم حرفياً بالبيانات المُدخلة: لا تخترع أوزاناً أو أحجاماً أو نكهات أو ألواناً أو بلد منشأ أو ضماناً غير مذكور.',
            '- حافظ بدقة على المسميات الغذائية النظامية السعودية: إذا كان المنتج "شبيه قشطة" أو "شبيه جبن" أو "نكتار" أو "شراب"، لا تحوّله أبداً إلى "قشطة طبيعية" أو "عصير طبيعي".',
            '- لا تذكر السعر داخل الوصف لأن الأسعار تتغير بالعروض.',
            '- اجعل الترجمة الإنجليزية طبيعية وسلسة ومألوفة في المتاجر السعودية (مثال: 20 x 200ml, 170g, 1kg).',
            '',
            'بيانات المنتج الحالية:',
            json_encode($input, JSON_UNESCAPED_UNICODE),
        ]);

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'name' => ['type' => 'STRING'],
                'name_en' => ['type' => 'STRING'],
                'short_description' => ['type' => 'STRING'],
                'short_description_en' => ['type' => 'STRING'],
                'description' => ['type' => 'STRING'],
                'description_en' => ['type' => 'STRING'],
            ],
            'required' => [
                'name',
                'name_en',
                'short_description',
                'short_description_en',
                'description',
                'description_en',
            ],
        ];

        $response = $this->postWithFallback($model, $fallback, $key, [
            'contents' => [
                ['parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature' => 0.3,
                'responseMimeType' => 'application/json',
                'responseSchema' => $schema,
            ],
        ], 35);

        if (!$response->successful()) {
            Log::warning('ProductAiService::generateCopyAndTranslate failed', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);
            throw new RuntimeException('تعذّر الاتصال بخدمة الذكاء الاصطناعي، حاول مرة أخرى.');
        }

        $raw = $response->json('candidates.0.content.parts.0.text', '{}');
        $decoded = json_decode((string) $raw, true) ?: [];

        return [
            'name' => Str::limit(trim((string) ($decoded['name'] ?? '')), 200, ''),
            'name_en' => Str::limit(trim((string) ($decoded['name_en'] ?? '')), 200, ''),
            'short_description' => Str::limit(trim((string) ($decoded['short_description'] ?? '')), 300, ''),
            'short_description_en' => Str::limit(trim((string) ($decoded['short_description_en'] ?? '')), 300, ''),
            'description' => trim((string) ($decoded['description'] ?? '')),
            'description_en' => trim((string) ($decoded['description_en'] ?? '')),
        ];
    }

    /**
     * 2) تحليل صورة المنتج/العبوة واستخراج الاسم والباركود والوحدة والتصنيف والعلامة والوصف (Vision AI).
     */
    public function analyzeProductImage(string $relativePublicPath): array
    {
        if (!Storage::disk('public')->exists($relativePublicPath)) {
            throw new RuntimeException('ملف الصورة غير موجود على القرص.');
        }

        $key = $this->guardQuota();
        $model = (string) config('services.gemini.text_model', 'gemini-3.5-flash-lite');
        $fallback = (string) config('services.gemini.fallback_text_model', 'gemini-3.1-flash-lite');

        $fullPath = Storage::disk('public')->path($relativePublicPath);
        [$mime, $base64] = $this->encodeImageForVision($fullPath, 1800);

        $categoriesMap = Category::treeOptions();
        $brandsMap = Brand::orderBy('name')->pluck('name', 'id')->all();

        $prompt = implode("\n", [
            'أنت نظام رؤية حاسوبية متخصص في إدخال منتجات متجر "المخازن الاقتصادية" (storeseco.com) بالسعودية.',
            'الأقسام تشمل: خضار وفواكه طازجة، مقاضي، لوازم رحلات وتخييم، عناية شخصية، عناية منزلية، مفروشات، أجهزة، ألعاب، قرطاسية، تحف وهدايا، وحيوانات أليفة.',
            '',
            'افحص الصورة بدقة واستخرج البيانات التالية بدون تخمين غير مؤكد:',
            '1. الاسم العربي (name) والإنجليزي (name_en):',
            '   - اقرأ النص المطبوع على العبوة (العلامة التجارية + النوع + الوزن/الحجم/العدد إن ظهر مثل 170 جم أو 20 × 200 مل).',
            '   - حافظ على المسميات الغذائية الحرفية الظاهرة على العبوة (مثل "شبيه قشطة"، "خالي الدسم"، "زيت نباتي").',
            '   - إن كان المنتج بدون عبوة مطبوعة (خضار/فواكه، لوازم رحلات، مفروشات، تحف، ألعاب)، صفه بدقة حسب الشكل واللون والتعبئة الظاهرة (مثل: صحن، ربطة، كيس، فلين).',
            '2. الباركود (barcode):',
            '   - افحص جميع زوايا وأطراف العبوة بعناية (حتى لو كان الباركود صغيراً أو مائلاً أو عمودياً بزاوية 90 درجة أو مقلوباً).',
            '   - اقرأ كافة الأرقام المكتوبة تحت أو بجانب خطوط الباركود كاملة شاملة الرقم الصغير الخارجي في أقصى اليسار (مثل 6 في 628...) والرقم الصغير في أقصى اليمين (عادة 13 رقماً لـ EAN-13 أو 12 رقماً لـ UPC-A أو 8 أرقام لـ EAN-8).',
            '   - أعد الأرقام الإنجليزية فقط بدون مسافات أو شرطات، ولا تُعد null إلا إذا لم يظهر أي باركود في الصورة نهائياً.',
            '3. الوحدة (unit): اختر قيمة واحدة فقط من: ' . implode(', ', self::ALLOWED_UNITS),
            '   - استخدم box للكرتون/الفلين، pack للشدّة/العبوة المتعددة، bag للكيس، kg/g للوزن الظاهر بالصورة، l/ml للسوائل إن كان البيع بالحجم، و piece للقطعة/العلبة المفردة.',
            '4. التصنيفات (category_ids): اختر 1 إلى 2 من الأرقام (IDs) الموجودة في هذه القائمة فقط ولا تخترع أي رقم خارجها:',
            json_encode($categoriesMap, JSON_UNESCAPED_UNICODE),
            '5. العلامة التجارية (brand_id / detected_brand_ar / detected_brand_en):',
            '   - إذا كان المنتج خاصاً بمتجرنا ("المخازن الاقتصادية" / Storeseco) أو منتجاً سائباً/بدون ماركة تجارية معروفة (مثل خضار، فواكه، تحف عامة): اترك العلامة فارغة تماماً (brand_id = null و detected_brand_ar = null).',
            '   - انتبه: لا تضع اسم المورّد أو المستورد أو الوكيل أو الموزّع أو اسم المصنع القانوني المكتوب بخط صغير في الخلف (مثل "استيراد شركة..." أو "توزيع مؤسسة..." أو "مصنع...")؛ استخرج فقط العلامة التجارية التسويقية المعروفة للمنتج المكتوبة كشعار رئيسي على الواجهة (مثل: المراعي، كمفورت، تايد، فيري، نادك، بوني).',
            '   - إذا كانت هذه العلامة التجارية موجودة في القائمة التالية ضع رقمها في brand_id، وإذا كانت علامة تجارية حقيقية ومعروفة للمنتج لكنها غير موجودة في القائمة ضع brand_id = null واكتب اسمها في detected_brand_ar و detected_brand_en ليتم إنشاؤها تلقائياً:',
            json_encode($brandsMap, JSON_UNESCAPED_UNICODE),
            '6. الأوصاف (short_description / short_description_en / description / description_en):',
            '   - الوصف المختصر (short_description / short_description_en): مناسب للـ SEO بطول 110–160 حرفاً.',
            '   - الوصف الكامل (description / description_en): وصف تفصيلي غني بطول 120–200 كلمة (وليس سطرين مختصرين) بدون HTML، يتكون من: فقرة تعريفية (2–3 جمل) + عنوان «أهم المميزات:» (Key Features:) يتبعه 5 إلى 7 نقاط تفصيلية تبدأ بـ (•) + سطر ختامي للاستخدام أو التخزين، مع الالتزام بما يظهر في الصورة دون اختراع مواصفات غير موجودة.',
        ]);

        $schema = [
            'type' => 'OBJECT',
            'properties' => [
                'name' => ['type' => 'STRING'],
                'name_en' => ['type' => 'STRING'],
                'barcode' => ['type' => 'STRING', 'nullable' => true],
                'unit' => ['type' => 'STRING'],
                'brand_id' => ['type' => 'INTEGER', 'nullable' => true],
                'detected_brand_ar' => ['type' => 'STRING', 'nullable' => true],
                'detected_brand_en' => ['type' => 'STRING', 'nullable' => true],
                'category_ids' => ['type' => 'ARRAY', 'items' => ['type' => 'INTEGER']],
                'short_description' => ['type' => 'STRING'],
                'short_description_en' => ['type' => 'STRING'],
                'description' => ['type' => 'STRING'],
                'description_en' => ['type' => 'STRING'],
            ],
            'required' => [
                'name',
                'name_en',
                'unit',
                'short_description',
                'short_description_en',
                'description',
                'description_en',
            ],
        ];

        $response = $this->postWithFallback($model, $fallback, $key, [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt],
                        ['inline_data' => ['mime_type' => $mime, 'data' => $base64]],
                    ],
                ],
            ],
            'generationConfig' => [
                'temperature' => 0.2,
                'responseMimeType' => 'application/json',
                'responseSchema' => $schema,
            ],
        ], 45);

        if (!$response->successful()) {
            Log::warning('ProductAiService::analyzeProductImage failed', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);
            throw new RuntimeException('تعذّر تحليل الصورة عبر الذكاء الاصطناعي.');
        }

        $decoded = json_decode((string) $response->json('candidates.0.content.parts.0.text', '{}'), true) ?: [];

        $unit = in_array($decoded['unit'] ?? '', self::ALLOWED_UNITS, true) ? $decoded['unit'] : 'piece';

        $validCategoryIds = array_values(array_intersect(
            array_map('intval', (array) ($decoded['category_ids'] ?? [])),
            array_map('intval', array_keys($categoriesMap))
        ));

        $brandId = isset($decoded['brand_id']) && array_key_exists((int) $decoded['brand_id'], $brandsMap)
            ? (int) $decoded['brand_id']
            : null;

        $isStoreOrSupplierName = static function (string $label): bool {
            $norm = mb_strtolower(trim($label));
            if ($norm === '') {
                return true;
            }
            $blockedKeywords = [
                'المخازن الاقتصادية',
                'المخازن الإقتصادية',
                'storeseco',
                'al makhazen',
                'استيراد',
                'المستورد',
                'مورد',
                'المورد',
                'توزيع',
                'الموزع',
                'وكيل',
                'للتجارة',
                'للاستيراد',
                'مؤسسة ',
                'شركة ',
                'imported by',
                'distributed by',
                'trading est',
                'trading co',
            ];
            foreach ($blockedKeywords as $kw) {
                if (str_contains($norm, $kw)) {
                    return true;
                }
            }
            return false;
        };

        if ($brandId !== null && $isStoreOrSupplierName((string) ($brandsMap[$brandId] ?? ''))) {
            $brandId = null;
        }

        if ($brandId === null) {
            $detAr = Str::limit(trim((string) ($decoded['detected_brand_ar'] ?? '')), 80, '');
            $detEn = Str::limit(trim((string) ($decoded['detected_brand_en'] ?? '')), 80, '');
            $primaryBrandName = $detAr !== '' ? $detAr : $detEn;

            if (
                $primaryBrandName !== ''
                && !$isStoreOrSupplierName($detAr)
                && ($detEn === '' || !$isStoreOrSupplierName($detEn))
            ) {
                $existingBrand = Brand::query()
                    ->where('name', $primaryBrandName)
                    ->when($detEn !== '', fn($q) => $q->orWhere('name_en', $detEn)->orWhere('name', $detEn))
                    ->first();

                if ($existingBrand) {
                    $brandId = $existingBrand->id;
                } else {
                    try {
                        $createdBrand = Brand::create([
                            'name' => $primaryBrandName,
                            'name_en' => $detEn !== '' ? $detEn : null,
                            'slug' => Brand::generateUniqueSlug($detEn !== '' ? $detEn : $primaryBrandName),
                            'is_active' => true,
                        ]);
                        $brandId = $createdBrand->id;
                    } catch (\Throwable) {
                        $brandId = Brand::query()->where('name', $primaryBrandName)->value('id');
                    }
                }
            }
        }

        $arabicDigits = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $latinDigits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $normalizedRaw = isset($decoded['barcode'])
            ? str_replace($arabicDigits, $latinDigits, (string) $decoded['barcode'])
            : '';
        $rawBarcode = preg_replace('/\D+/', '', $normalizedRaw) ?? '';

        $cleanName = Str::limit(trim((string) ($decoded['name'] ?? '')), 200, '');
        $cleanNameEn = Str::limit(trim((string) ($decoded['name_en'] ?? '')), 200, '');

        $barcode = null;
        if ($rawBarcode !== '' && $this->isValidGtin($rawBarcode)) {
            $barcode = $rawBarcode;
        } else {
            if ($cleanName !== '' || $cleanNameEn !== '') {
                $barcode = $this->lookupSaudiBarcode($cleanName, $cleanNameEn);
            }
            if ($barcode === null && strlen($rawBarcode) >= 6 && strlen($rawBarcode) <= 14) {
                $barcode = $rawBarcode;
            }
        }

        return [
            'name' => $cleanName,
            'name_en' => $cleanNameEn,
            'barcode' => $barcode,
            'unit' => $unit,
            'brand_id' => $brandId,
            'category_ids' => $validCategoryIds,
            'short_description' => Str::limit(trim((string) ($decoded['short_description'] ?? '')), 300, ''),
            'short_description_en' => Str::limit(trim((string) ($decoded['short_description_en'] ?? '')), 300, ''),
            'description' => trim((string) ($decoded['description'] ?? '')),
            'description_en' => trim((string) ($decoded['description_en'] ?? '')),
        ];
    }

    /**
     * 3) إزالة الخلفية (remove_bg) أو توليد صورة إعلانية احترافية (ad_banner)
     * يحفظ النتيجة داخل Storage::disk('public') في مجلد products/ ليتعرف عليها FileUpload و ImageThumb تلقائياً.
     */
    public function transformProductImage(string $sourcePathOrUrl, string $mode = 'remove_bg'): string
    {
        if (str_starts_with($sourcePathOrUrl, 'http://') || str_starts_with($sourcePathOrUrl, 'https://')) {
            $this->assertSafePublicUrl($sourcePathOrUrl);

            $imgRes = Http::timeout(20)->get($sourcePathOrUrl);
            if (!$imgRes->successful() || $imgRes->body() === '') {
                throw new RuntimeException('تعذّر تحميل صورة المنتج من الرابط الخارجي.');
            }
            $contentType = (string) $imgRes->header('Content-Type');
            $rawMime = trim(explode(';', $contentType)[0]) ?: 'image/jpeg';
            [$mime, $base64] = $this->encodeRawImage($imgRes->body(), $rawMime, 1600);
        } else {
            if (!Storage::disk('public')->exists($sourcePathOrUrl)) {
                throw new RuntimeException('الصورة المحددة غير موجودة محلياً.');
            }
            $fullPath = Storage::disk('public')->path($sourcePathOrUrl);
            [$mime, $base64] = $this->encodeImageForVision($fullPath, 1600);
        }

        $key = $this->guardQuota();
        $model = (string) config('services.gemini.image_model', 'gemini-3.1-flash-lite-image');
        $fallback = (string) config('services.gemini.fallback_image_model', 'gemini-2.5-flash-image');

        $instruction = match ($mode) {
            'ad_banner' => implode(' ', [
                'Act as a commercial e-commerce product photographer for a modern Saudi retail store (Storeseco).',
                'CRITICAL: Preserve the exact product from the input image with 100% fidelity — keep its exact shape, proportions, colors, packaging, logos, and all Arabic/English text completely intact and sharp without distorting or inventing any letters.',
                'Place the product as the clear centered hero in a bright, clean, high-end commercial studio scene that naturally matches the product category:',
                '- If food, grocery, or fresh produce: clean bright kitchen countertop or light marble surface with soft daylight.',
                '- If camping/outdoor gear: tidy, realistic sunlit outdoor/desert-camp lifestyle setting softly blurred in the background.',
                '- If personal care or home cleaning: sleek bright minimalist bathroom/stone pedestal with crisp clean studio lighting.',
                '- If home decor, textiles, appliances, toys, or stationery: clean modern minimalist home/studio backdrop with subtle neutral tones (#f4f6fa) and soft warm lighting.',
                'Use soft natural shadows, crisp focus on the product, high commercial polish, and NO added text, NO price tags, NO badges, and NO watermarks.',
            ]),
            default => implode(' ', [
                'Professional e-commerce catalog packshot retouching.',
                'CRITICAL: Keep the exact product from the input image completely unchanged — preserve every detail of its shape, colors, label, logo, and Arabic/English text with zero alteration.',
                'Cleanly remove the entire original background and place the product centered with balanced padding on a pure solid white (#FFFFFF) background, adding only a very subtle, realistic soft contact shadow directly underneath the base so it looks grounded.',
                'Slightly balance lighting and sharpness for a crisp catalog look. No extra objects, no text, no borders, no watermarks.',
            ]),
        };

        $response = $this->postWithFallback($model, $fallback, $key, [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $instruction],
                        ['inline_data' => ['mime_type' => $mime, 'data' => $base64]],
                    ],
                ],
            ],
            'generationConfig' => [
                'responseModalities' => ['IMAGE'],
            ],
        ], 60);

        if (!$response->successful()) {
            Log::warning('ProductAiService::transformProductImage failed', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);
            throw new RuntimeException('تعذّر معالجة الصورة بالذكاء الاصطناعي.');
        }

        $parts = $response->json('candidates.0.content.parts', []);
        foreach ($parts as $part) {
            $inline = $part['inlineData'] ?? $part['inline_data'] ?? null;
            if (!empty($inline['data'])) {
                $outMime = $inline['mimeType'] ?? $inline['mime_type'] ?? 'image/png';
                $ext = str_contains($outMime, 'jpeg') ? 'jpg' : (str_contains($outMime, 'webp') ? 'webp' : 'png');
                $newPath = 'products/ai-' . $mode . '-' . Str::uuid() . '.' . $ext;

                Storage::disk('public')->put($newPath, base64_decode($inline['data']));
                return $newPath;
            }
        }

        throw new RuntimeException('لم يُعد النموذج صورة صالحة، حاول بصورة أوضح.');
    }

    /**
     * فحص رياضي لرقم الباركود (GS1 Check-Digit) للأطوال القياسية (EAN-8, UPC-A 12, EAN-13, GTIN-14).
     */
    public function isValidGtin(string $code): bool
    {
        if (!preg_match('/^\d{8,14}$/', $code)) {
            return false;
        }
        $len = strlen($code);
        if (!in_array($len, [8, 12, 13, 14], true)) {
            return false;
        }

        $digits = array_map('intval', str_split($code));
        $check = array_pop($digits);
        $sum = 0;
        foreach (array_reverse($digits) as $i => $d) {
            $sum += $d * ($i % 2 === 0 ? 3 : 1);
        }

        return ((10 - ($sum % 10)) % 10) === $check;
    }

    /**
     * البحث المتوازي عن الباركود الحقيقي للمنتج عبر قواعد البيانات المفتوحة،
     * ثم استخدام Gemini للمطابقة فقط ضمن النتائج المسترجعة (منعاً لتخمين أرقام خاطئة).
     */
    public function lookupSaudiBarcode(string $nameAr, ?string $nameEn = null): ?string
    {
        $nameAr = trim($nameAr);
        $nameEn = trim((string) $nameEn);
        if ($nameAr === '' && $nameEn === '') {
            return null;
        }

        $stripSizes = static function (string $s): string {
            $cleaned = preg_replace('/\b\d+(?:[.,]\d+)?\s*(?:ml|l|ltr|liter|litre|g|gr|gm|kg|pcs|pack|مل|لتر|جم|جرام|غ|كجم|كيلو|حبة|حبه|قطع|قطعة|علبة|كيس|رول)\b/iu', ' ', $s);
            $cleaned = trim((string) preg_replace('/\s+/u', ' ', (string) $cleaned));
            $words = preg_split('/\s+/u', $cleaned) ?: [];
            return implode(' ', array_slice($words, 0, 2));
        };

        $searchTerms = array_values(array_unique(array_filter([
            $nameEn !== '' ? $stripSizes($nameEn) : null,
            $nameAr !== '' ? $stripSizes($nameAr) : null,
        ])));

        if (empty($searchTerms)) {
            return null;
        }

        $openApis = [
            'https://world.openfoodfacts.org/cgi/search.pl',
            'https://world.openproductsfacts.org/cgi/search.pl',
            'https://world.openbeautyfacts.org/cgi/search.pl',
        ];

        $candidates = [];

        try {
            $responses = Http::pool(function (Pool $pool) use ($openApis, $searchTerms) {
                $reqs = [];
                foreach ($openApis as $apiUrl) {
                    foreach ($searchTerms as $term) {
                        $reqs[] = $pool->withHeaders(['User-Agent' => 'StoresecoPanel/1.0'])
                            ->connectTimeout(3)
                            ->timeout(5)
                            ->get($apiUrl, [
                                'search_terms' => $term,
                                'search_simple' => 1,
                                'action' => 'process',
                                'json' => 1,
                                'page_size' => 15,
                                'fields' => 'code,product_name,product_name_ar,quantity,brands',
                            ]);
                    }
                }
                return $reqs;
            });

            foreach ($responses as $off) {
                if (!$off instanceof Response || !$off->successful()) {
                    continue;
                }
                foreach ($off->json('products', []) as $p) {
                    $code = preg_replace('/\D+/', '', (string) ($p['code'] ?? ''));
                    if ($this->isValidGtin($code)) {
                        $title = trim(implode(' | ', array_filter([
                            $p['brands'] ?? '',
                            $p['product_name_ar'] ?? '',
                            $p['product_name'] ?? '',
                            $p['quantity'] ?? '',
                        ])));
                        if ($title !== '') {
                            $candidates[$code] = $title;
                            if (count($candidates) >= 25) {
                                break 2;
                            }
                        }
                    }
                }
            }
        } catch (\Throwable) {
            // تجاهل أخطاء الشبكة المؤقتة في قواعد البيانات المفتوحة
        }

        // لا نطلب من Gemini تخمين باركود من ذاكرته إذا لم توجد نتائج حقيقية
        if (empty($candidates)) {
            return null;
        }

        try {
            $key = $this->guardQuota();
            $model = (string) config('services.gemini.text_model', 'gemini-3.5-flash-lite');

            $promptLines = [
                'اختر رقم الباركود المطابق تماماً لهذا المنتج وحجمه من القائمة التالية فقط:',
                "الاسم العربي: {$nameAr}",
                "الاسم الإنجليزي: {$nameEn}",
                'النتائج المتاحة:',
            ];

            foreach ($candidates as $code => $title) {
                $promptLines[] = "- {$code}: {$title}";
            }
            $promptLines[] = 'أعد الرقم المطابق من القائمة أعلاه فقط، أو أعد null إذا لم يكن أي منها يطابق نفس المنتج والحجم بدقة.';

            $res = $this->postWithFallback($model, null, $key, [
                'contents' => [['parts' => [['text' => implode("\n", $promptLines)]]]],
                'generationConfig' => [
                    'temperature' => 0.0,
                    'responseMimeType' => 'application/json',
                    'responseSchema' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'barcode' => ['type' => 'STRING', 'nullable' => true],
                        ],
                    ],
                ],
            ], 12, false);

            if ($res->successful()) {
                $decoded = json_decode((string) $res->json('candidates.0.content.parts.0.text', '{}'), true) ?: [];
                $picked = preg_replace('/\D+/', '', (string) ($decoded['barcode'] ?? ''));
                if ($picked !== '' && isset($candidates[$picked])) {
                    return $picked;
                }
            }
        } catch (\Throwable $e) {
            Log::info('ProductAiService::lookupSaudiBarcode skipped', ['error' => $e->getMessage()]);
        }

        return null;
    }
}