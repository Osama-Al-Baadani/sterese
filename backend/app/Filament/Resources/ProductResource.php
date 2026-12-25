<?php

namespace App\Filament\Resources;

use App\Filament\Exports\ProductExporter;
use App\Filament\Pages\ProductAiStudio;
use App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource\RelationManagers\VariationsRelationManager;
use App\Filament\RelationManagers\ActivityLogRelationManager;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Category;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Actions\ExportBulkAction;
use Filament\Actions\ReplicateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\HtmlString;
use App\Jobs\EnrichProductWithAiJob;
use App\Services\ProductAiService;
use Filament\Actions\Action;
use Illuminate\Support\Facades\Storage;
use Filament\Infolists\Components\TextEntry;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-cube';
    protected static \UnitEnum|string|null $navigationGroup = 'المنتجات';
    protected static ?string $navigationLabel = 'المنتجات';
    protected static ?string $modelLabel = 'منتج';
    protected static ?string $pluralModelLabel = 'المنتجات';
    protected static ?int $navigationSort = 0;

    public static function form(Schema $form): Schema
    {
        return $form->components([
            Section::make('بيانات أساسية')

                // =========================================================================
                // [بداية جزء الذكاء الاصطناعي] — هذه هي الإضافة الجديدة فقط
                // =========================================================================
                ->headerActions([
                    Action::make('aiGenerateCopy')
                        ->label('توليد الوصف والترجمة بالذكاء الاصطناعي')
                        ->icon('heroicon-o-sparkles')
                        ->color('warning')
                        ->visible(fn() => auth()->user()?->can('Update:Product') || auth()->user()?->can('Create:Product'))
                        ->action(function (callable $get, callable $set, ?Product $record) {
                            $name = $get('name') ?: $get('name_en');
                            if (!$name) {
                                Notification::make()
                                    ->title('اكتب اسم المنتج أولاً ليتمكن الذكاء الاصطناعي من التوليد')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            try {
                                $generated = app(ProductAiService::class)->generateCopyAndTranslate([
                                    'name' => $get('name'),
                                    'name_en' => $get('name_en'),
                                    'unit' => $get('unit'),
                                    'regular_price' => $get('regular_price'),
                                    'short_description' => $get('short_description'),
                                    'description' => $get('description'),
                                ]);

                                foreach ($generated as $field => $value) {
                                    if ($value !== '') {
                                        $set($field, $value);
                                    }
                                }

                                if (!$record && !empty($generated['name'])) {
                                    $set('slug', Product::generateUniqueSlug($generated['name']));
                                }

                                Notification::make()
                                    ->title('تم توليد الاسم والوصف والترجمة — راجعها ثم اضغط حفظ')
                                    ->success()
                                    ->send();
                            } catch (\Throwable $e) {
                                Notification::make()
                                    ->title('تعذّر التوليد')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                ])
                // =========================================================================
                // [نهاية جزء الذكاء الاصطناعي]
                // =========================================================================

                // =========================================================================
                // [بداية الكود الأساسي الأصلي في مشروعك] — لم يتغير فيه أي حرف
                // =========================================================================
                ->schema([
                    TextInput::make('name')
                        ->label('اسم المنتج')
                        ->required()
                        ->maxLength(200)
                        ->live(onBlur: true)
                        ->afterStateUpdated(function ($state, callable $set, ?Product $record) {
                            if (!$record) {
                                $set('slug', Product::generateUniqueSlug($state ?? ''));
                            }
                        })
                        ->columnSpanFull(),

                    TextInput::make('name_en')
                        ->label('الاسم بالإنجليزية (اختياري)')
                        ->maxLength(200)
                        ->helperText('يظهر لعملاء الموقع/التطبيق عند اختيار الإنجليزية — يبقى الاسم العربي إذا تُرك فارغاً')
                        ->columnSpanFull(),

                    TextInput::make('slug')
                        ->label('الرابط (Slug)')
                        ->required()
                        ->maxLength(200)
                        ->unique(ignoreRecord: true),

                    TextInput::make('sku')
                        ->label('SKU')
                        ->maxLength(100)
                        ->unique(ignoreRecord: true),

                    TextInput::make('barcode')
                        ->label('الباركود (اختياري)')
                        ->maxLength(100)
                        ->unique(ignoreRecord: true)
                        ->suffixAction(
                            Action::make('lookupSaudiBarcode')
                                ->label('جلب الباركود من المتاجر السعودية')
                                ->icon('heroicon-o-magnifying-glass')
                                ->color('info')
                                ->action(function (callable $get, callable $set, ?Product $record) {
                                    $nameAr = trim((string) ($get('name') ?? ''));
                                    $nameEn = trim((string) ($get('name_en') ?? ''));
                                    if ($nameAr === '' && $nameEn === '') {
                                        Notification::make()
                                            ->title('اكتب اسم المنتج أولاً للبحث عن الباركود')
                                            ->warning()
                                            ->send();
                                        return;
                                    }

                                    $found = app(ProductAiService::class)->lookupSaudiBarcode($nameAr, $nameEn);
                                    if (!$found) {
                                        Notification::make()
                                            ->title('لم يتم العثور على باركود مؤكد لهذا المنتج في المتاجر السعودية')
                                            ->warning()
                                            ->send();
                                        return;
                                    }

                                    $belongsToCurrent = $record
                                        && Product::whereKey($record->id)->where('barcode', $found)->exists();
                                    if (!$belongsToCurrent && Product::barcodeIsTaken($found)) {
                                        Notification::make()
                                            ->title("تم العثور على الباركود {$found} لكنه مستخدم مسبقاً لمنتج آخر")
                                            ->warning()
                                            ->send();
                                        return;
                                    }

                                    $set('barcode', $found);
                                    if (blank($get('sku'))) {
                                        $skuTaken = Product::where('sku', $found)
                                            ->when($record, fn($q) => $q->where('id', '!=', $record->id))
                                            ->exists();
                                        if (!$skuTaken) {
                                            $set('sku', $found);
                                        }
                                    }

                                    Notification::make()
                                        ->title("تم استخراج الباركود ({$found}) وتعبئته في الباركود والـ SKU")
                                        ->success()
                                        ->send();
                                })
                        )
                        ->rules([
                            fn(?Product $record): \Closure => function (string $attribute, $value, \Closure $fail) use ($record) {
                                if (blank($value)) {
                                    return;
                                }
                                $query = \App\Models\ProductBarcode::where('barcode', $value);
                                if ($record) {
                                    $query->where('product_id', '!=', $record->id);
                                }
                                if ($query->exists()) {
                                    $fail('هذا الباركود مسجّل كباركود بديل لمنتج آخر.');
                                }
                            },
                        ]),

                    Select::make('unit')
                        ->label('وحدة القياس (اختياري)')
                        ->options([
                            'piece' => 'قطعة',
                            'box' => 'كرتون',
                            'pack' => 'علبة',
                            'bag' => 'كيس',
                            'kg' => 'كيلوجرام',
                            'g' => 'جرام',
                            'l' => 'لتر',
                            'ml' => 'مليلتر',
                            'dozen' => 'دستة',
                        ])
                        ->native(false),

                    Select::make('type')
                        ->label('نوع المنتج')
                        ->options([
                            'simple' => 'منتج بسيط',
                            'variable' => 'منتج متغير (له خيارات مثل لون/مقاس)',
                        ])
                        ->default('simple')
                        ->required()
                        ->live()
                        ->columnSpanFull(),

                    Textarea::make('short_description')
                        ->label('وصف مختصر')
                        ->maxLength(300)
                        ->columnSpanFull(),

                    Textarea::make('short_description_en')
                        ->label('وصف مختصر بالإنجليزية (اختياري)')
                        ->maxLength(300)
                        ->helperText('يظهر لعملاء الموقع/التطبيق عند اختيار الإنجليزية — يبقى الوصف العربي إذا تُرك فارغاً')
                        ->columnSpanFull(),

                    Textarea::make('description')
                        ->label('الوصف الكامل')
                        ->rows(5)
                        ->columnSpanFull(),

                    Textarea::make('description_en')
                        ->label('الوصف الكامل بالإنجليزية (اختياري)')
                        ->rows(5)
                        ->helperText('يظهر لعملاء الموقع/التطبيق عند اختيار الإنجليزية — يبقى الوصف العربي إذا تُرك فارغاً')
                        ->columnSpanFull(),
                ])->columns(2),
            // =========================================================================
            // [نهاية الكود الأساسي الأصلي]
            // =========================================================================
            Section::make('التسعير والمخزون')
                ->schema([
                    TextInput::make('regular_price')
                        ->label('السعر الأساسي (ر.س)')
                        ->numeric()
                        ->minValue(0)
                        ->required(),
                    TextInput::make('sale_price')
                        ->label('سعر العرض (اختياري)')
                        ->numeric()
                        ->minValue(0),
                    Select::make('stock_status')
                        ->label('حالة المخزون')
                        ->options([
                            'instock' => 'متوفر',
                            'outofstock' => 'غير متوفر',
                            'onbackorder' => 'متوفر عند الطلب',
                        ])
                        ->default('instock')
                        ->required(),
                    TextInput::make('stock_quantity')
                        ->label('الكمية بالمخزون')
                        ->numeric()
                        ->minValue(0),
                    TextInput::make('low_stock_threshold')
                        ->label('تنبيه انخفاض المخزون عند (اختياري)')
                        ->numeric()
                        ->minValue(0)
                        ->helperText('يظهر تنبيه بالجدول لو الكمية وصلت هذا الرقم أو أقل — اتركه فارغاً لتجاهل التنبيه'),
                ])
                ->columns(2)
                ->visible(fn($get) => $get('type') === 'simple'),

            Section::make('حد الكمية لكل عميل')->schema([
                TextInput::make('max_qty_per_customer')
                    ->label('الحد الأقصى للكمية لكل عميل (اختياري)')
                    ->numeric()
                    ->minValue(1)
                    ->helperText('اتركه فارغاً ليطبَّق الحد العام فقط من "إعدادات المتجر". لو حطيت رقم هنا، يصير الحد الفعلي لهذا المنتج هو الأصغر بين هذا الرقم والحد العام (ما يقدر يتجاوزه).'),
            ]),

            Section::make('السمات (لتوليد المتغيرات)')
                ->schema([
                    Repeater::make('selected_attributes')
                        ->label('')
                        ->schema([
                            Select::make('attribute_id')
                                ->label('السمة')
                                ->options(Attribute::query()->pluck('name', 'id'))
                                ->required()
                                ->live()
                                ->searchable(),
                            Select::make('value_ids')
                                ->label('القيم')
                                ->multiple()
                                ->required()
                                ->options(fn($get) => AttributeValue::query()
                                    ->where('attribute_id', $get('attribute_id'))
                                    ->pluck('value', 'id')),
                        ])
                        ->columns(2)
                        ->addActionLabel('إضافة سمة')
                        ->helperText('اختر السمات وقيمها المتاحة لهذا المنتج، ثم من تبويب "المتغيرات" بالأسفل بعد الحفظ اضغط "توليد المتغيرات تلقائياً"')
                        ->dehydrated()
                        ->columnSpanFull(),
                ])
                ->visible(fn($get) => $get('type') === 'variable'),

            Section::make('التصنيف والعلامة التجارية')->schema([
                Select::make('categories')
                    ->relationship('categories', 'name')
                    ->getOptionLabelFromRecordUsing(fn(Category $record) => $record->pathLabel())
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->label('التصنيفات'),

                Select::make('brand_id')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload()
                    ->label('العلامة التجارية'),

                Select::make('tags')
                    ->relationship('tags', 'name')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->label('الوسوم (اختياري)')
                    ->createOptionForm([
                        TextInput::make('name')->label('اسم الوسم')->required(),
                    ])
                    ->createOptionUsing(fn(array $data) => \App\Models\Tag::create($data)->id)
                    ->columnSpanFull(),
            ])->columns(2),

            Section::make('منتجات ذات صلة (اختياري)')->schema([
                Select::make('relatedProducts')
                    ->relationship('relatedProducts', 'name', fn($query, ?Product $record) => $record ? $query->whereKeyNot($record->id) : $query)
                    ->multiple()
                    ->searchable()
                    ->label('يظهر كـ "قد يعجبك أيضاً" مع هذا المنتج')
                    ->columnSpanFull(),
            ]),
            Section::make('الصور')

                // =========================================================================
                // [بداية جزء الذكاء الاصطناعي] — هذه هي الإضافة الجديدة فقط
                // =========================================================================
                ->headerActions([
                    Action::make('aiTransformImage')
                        ->label('إزالة الخلفية / صورة إعلانية')
                        ->icon('heroicon-o-photo')
                        ->color('success')
                        ->visible(fn() => auth()->user()?->can('Update:Product') || auth()->user()?->can('Create:Product'))
                        ->modalHeading('معالجة صورة المنتج بالذكاء الاصطناعي')
                        ->schema([
                            Radio::make('mode')
                                ->label('نوع المعالجة')
                                ->options([
                                    'remove_bg' => 'إزالة الخلفية (خلفية بيضاء نظيفة للمتجر)',
                                    'ad_banner' => 'توليد صورة إعلانية (مشهد استوديو احترافي)',
                                ])
                                ->default('remove_bg')
                                ->required(),
                        ])
                        ->action(function (array $data, callable $get, callable $set, ?Product $record) {
                            $images = array_values(array_filter((array) ($get('images') ?? [])));

                            // نختار أول صورة محلية، وإن لم توجد نستخدم أول رابط خارجي محفوظ في المنتج
                            $source = collect($images)->first(
                                fn($img) => is_string($img) && !str_starts_with($img, 'http://') && !str_starts_with($img, 'https://')
                            ) ?? collect($record?->images ?? [])->first(
                                fn($img) => is_string($img) && trim($img) !== ''
                            );

                            if (!$source) {
                                Notification::make()
                                    ->title('ارفع صورة للمنتج أولاً ثم اضغط المعالجة')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            try {
                                $newPath = app(ProductAiService::class)->transformProductImage($source, $data['mode']);

                                // نضع الصورة الجديدة أول صورة (الصورة الرئيسية) مع الاحتفاظ بالأصلية
                                $set('images', array_values(array_unique(array_merge([$newPath], $images))));

                                Notification::make()
                                    ->title('تمت معالجة الصورة وإضافتها كصورة رئيسية — اضغط حفظ للاعتماد')
                                    ->success()
                                    ->send();
                            } catch (\Throwable $e) {
                                Notification::make()
                                    ->title('فشلت معالجة الصورة')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        }),
                ])
                // =========================================================================
                // [نهاية جزء الذكاء الاصطناعي]
                // =========================================================================

                // =========================================================================
                // [بداية الكود الأساسي الأصلي في مشروعك] — لم يتغير فيه أي حرف
                // =========================================================================
                ->schema([
                    TextEntry::make('external_images_preview')
                        ->label('الصور المرتبطة بروابط خارجية')
                        ->visible(fn(?Product $record): bool => collect($record?->images ?? [])
                            ->contains(fn($u) => is_string($u) && (str_starts_with($u, 'http://') || str_starts_with($u, 'https://'))))
                        ->state(function (?Product $record): \Illuminate\Support\HtmlString {
                            $urls = collect($record?->images ?? [])
                                ->filter(fn($u) => is_string($u) && (str_starts_with($u, 'http://') || str_starts_with($u, 'https://')))
                                ->values();
                            $imgs = $urls->map(fn($u) => '<a href="' . e($u) . '" target="_blank" style="display:inline-block;border:1px solid rgba(255,255,255,0.12);border-radius:10px;padding:6px;background:#fff;">'
                                . '<img src="' . e($u) . '" alt="" style="width:90px;height:90px;object-fit:contain;display:block;" />'
                                . '</a>')->implode('');
                            return new HtmlString('<div style="display:flex;flex-wrap:wrap;gap:10px;">' . $imgs . '</div>');
                        })
                        ->html()
                        ->columnSpanFull(),
                    FileUpload::make('images')
                        ->label('صور المنتج (رفع محلي)')
                        ->multiple()
                        ->reorderable()
                        ->image()
                        ->disk('public')
                        ->directory('products')
                        ->maxSize(2048)
                        ->formatStateUsing(fn($state) => collect($state ?? [])
                            ->filter(fn($u) => is_string($u) && !str_starts_with($u, 'http://') && !str_starts_with($u, 'https://'))
                            ->values()
                            ->all())
                        ->dehydrateStateUsing(function ($state, ?Product $record) {
                            $local = collect($state ?? [])->filter()->values()->all();
                            $external = collect($record?->images ?? [])
                                ->filter(fn($u) => is_string($u) && (str_starts_with($u, 'http://') || str_starts_with($u, 'https://')))
                                ->values()
                                ->all();
                            return array_values(array_unique(array_merge($local, $external)));
                        })
                        ->hintAction(MediaLibraryResource::pickerAction('images', multiple: true))
                        ->columnSpanFull(),
                ]),
            // =========================================================================
            // [نهاية الكود الأساسي الأصلي]
            // =========================================================================

            Section::make('التقييم والمبيعات')->schema([
                TextInput::make('average_rating')
                    ->label('متوسط التقييم (من 5)')
                    ->numeric()
                    ->step(0.1)
                    ->minValue(0)
                    ->maxValue(5)
                    ->default(0),
                TextInput::make('rating_count')
                    ->label('عدد المراجعات')
                    ->numeric()
                    ->minValue(0)
                    ->default(0),
                TextInput::make('total_sales')
                    ->label('عدد المبيعات')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->helperText('التطبيق يظهر شارة "الأكثر مبيعاً" لو 10 فأكثر'),
            ])->columns(3),

            Section::make('الربط بـ WooCommerce (اختياري)')->schema([
                TextInput::make('woo_product_id')
                    ->label('رقم المنتج بـ WooCommerce')
                    ->numeric()
                    ->helperText('اربطه فقط لو نفس المنتج موجود بووكومرس أيضاً — يلزم لتفعيل "حدود الكميات" على هذا المنتج بالتطبيق حالياً، لأن التطبيق لسه يقرأ من ووكومرس مباشرة'),
            ]),

            Section::make('خيارات إضافية')->schema([
                Toggle::make('is_featured')
                    ->label('منتج مميز'),
                Toggle::make('is_active')
                    ->label('مفعّل')
                    ->default(true),
                TextInput::make('bundle_qty')
                    ->label('عرض البندل (اختياري)')
                    ->numeric()
                    ->minValue(2)
                    ->helperText('مثال: 2 يعني عرض "اشترِ 1 واحصل على 2" — اتركه فارغاً لو لا يوجد عرض'),
                TextInput::make('sort_order')
                    ->label('الترتيب')
                    ->numeric()
                    ->default(0),
            ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        // Computed once per table render (Order::productSalesSummary() is
        // itself cached 5 minutes app-wide), not per row — reused by every
        // row's column closure below via the captured $salesByProduct var.
        $salesByProduct = Order::productSalesSummary()->keyBy('product_id');

        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('main_image_url')
                    ->label('الصورة')
                    ->height(45)
                    ->width(45),

                Tables\Columns\TextColumn::make('name')
                    ->label('الاسم')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                Tables\Columns\TextColumn::make('sku')->label('SKU')->searchable(),

                Tables\Columns\TextColumn::make('type')
                    ->label('النوع')
                    ->formatStateUsing(fn($state) => $state === 'variable' ? 'متغير' : 'بسيط')
                    ->badge()
                    ->color(fn($state) => $state === 'variable' ? 'warning' : 'info'),

                Tables\Columns\TextColumn::make('regular_price')
                    ->label('السعر')
                    ->formatStateUsing(fn($state, Product $record) => $record->sale_price !== null
                        ? number_format($record->sale_price, 2) . ' ر.س'
                        : number_format($state, 2) . ' ر.س')
                    ->description(fn(Product $record) => $record->sale_price !== null
                        ? 'بدلاً من ' . number_format($record->regular_price, 2) . ' ر.س'
                        : null)
                    ->color(fn(Product $record) => $record->sale_price !== null ? 'success' : null)
                    ->weight(fn(Product $record) => $record->sale_price !== null ? 'bold' : null)
                    ->sortable(),

                Tables\Columns\TextColumn::make('stock_status')
                    ->label('المخزون')
                    ->formatStateUsing(fn($state) => match ($state) {
                        'instock' => 'متوفر',
                        'outofstock' => 'غير متوفر',
                        default => 'عند الطلب',
                    })
                    ->badge()
                    ->color(fn($state) => match ($state) {
                        'instock' => 'success',
                        'outofstock' => 'danger',
                        default => 'warning',
                    }),

                Tables\Columns\IconColumn::make('is_low_stock')
                    ->label('منخفض')
                    ->icon(fn(Product $record) => $record->is_low_stock ? 'heroicon-o-exclamation-triangle' : null)
                    ->color('warning')
                    ->tooltip(fn(Product $record) => $record->is_low_stock ? 'المخزون وصل حد التنبيه' : null),

                Tables\Columns\TextColumn::make('categories')
                    ->label('التصنيفات')
                    // Full ancestor path per category, same as the picker/filter
                    // dropdowns above (pathLabel()) — was plain "categories.name"
                    // (leaf only), inconsistent with everywhere else a category
                    // shows in this panel.
                    ->state(fn(Product $record) => $record->categories->map(fn($category) => $category->pathLabel())->all())
                    ->badge(),

                Tables\Columns\IconColumn::make('is_active')->label('مفعّل')->boolean(),
                Tables\Columns\TextColumn::make('updated_at')->label('آخر تعديل')->dateTime('d/m/Y H:i')->sortable(),

                // Not sortable — this is a derived, substitution-aware value
                // from effective_items (see Order::productSalesSummary()),
                // not a plain database column a query can order by.
                Tables\Columns\TextColumn::make('qty_sold')
                    ->label('المبيعات')
                    ->getStateUsing(fn(Product $record) => $salesByProduct[$record->id]['qty_sold'] ?? 0)
                    ->badge()
                    ->color(fn($state) => $state > 0 ? 'success' : 'gray'),
            ])
            // Newest-added first — id (not created_at) since the bulk
            // WooCommerce import stamped ~12,800 products with the same
            // created_at date, useless for ordering within that batch.
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->label('النوع')
                    ->options(['simple' => 'بسيط', 'variable' => 'متغير']),
                Tables\Filters\SelectFilter::make('stock_status')
                    ->label('حالة المخزون')
                    ->options(['instock' => 'متوفر', 'outofstock' => 'غير متوفر', 'onbackorder' => 'عند الطلب']),
                Tables\Filters\Filter::make('low_stock')
                    ->label('المخزون منخفض فقط')
                    ->query(fn($query) => $query->whereNotNull('low_stock_threshold')
                        ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')),
                Tables\Filters\SelectFilter::make('categories')
                    ->label('التصنيف')
                    ->relationship('categories', 'name')
                    ->getOptionLabelFromRecordUsing(fn(Category $record) => $record->pathLabel())
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('brand_id')
                    ->label('العلامة التجارية')
                    ->relationship('brand', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\TernaryFilter::make('is_featured')
                    ->label('مميز'),
                Tables\Filters\Filter::make('on_sale')
                    ->label('فيه خصم فقط')
                    ->query(fn($query) => $query->whereNotNull('sale_price')),
            ])
            ->actions([
                Action::make('aiStudio')
                    ->label('تحسين بالـ AI')
                    ->icon('heroicon-o-sparkles')
                    ->color('info')
                    ->url(fn (Product $record): string => ProductAiStudio::getUrl(['product_id' => $record->id]))
                    ->visible(fn (): bool => ProductAiStudio::canAccess()),
                EditAction::make()->label('تعديل'),
                ReplicateAction::make()
                    ->label('نسخ')
                    ->excludeAttributes(['slug', 'sku', 'barcode', 'woo_product_id', 'created_at', 'updated_at'])
                    ->beforeReplicaSaved(function (Product $replica, Product $record) {
                        $replica->name = $record->name . ' (نسخة)';
                        $replica->slug = Product::generateUniqueSlug($replica->name);
                        $replica->is_active = false;
                    })
                    ->after(function (Product $replica, Product $record) {
                        $replica->categories()->sync($record->categories->pluck('id'));
                        $replica->tags()->sync($record->tags->pluck('id'));
                        Notification::make()
                            ->title('تم نسخ المنتج — عدّل الاسم/SKU وفعّله عند الجاهزية')
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()->label('حذف'),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    ExportBulkAction::make()->label('تصدير المحدد')->exporter(ProductExporter::class)
                        ->visible(fn() => auth()->user()?->can('Export:Product') ?? false),
                    BulkAction::make('activate')
                        ->label('تفعيل المحدد')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn(Collection $records) => $records->each->update(['is_active' => true]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('deactivate')
                        ->label('تعطيل المحدد')
                        ->icon('heroicon-o-x-circle')
                        ->color('gray')
                        ->action(fn(Collection $records) => $records->each->update(['is_active' => false]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('assignCategory')
                        ->label('إضافة لتصنيف')
                        ->icon('heroicon-o-tag')
                        ->schema([
                            Select::make('category_id')
                                ->label('التصنيف')
                                ->options(Category::treeOptions())
                                ->searchable()
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            foreach ($records as $record) {
                                $record->categories()->syncWithoutDetaching([$data['category_id']]);
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('adjustPrice')
                        ->label('تعديل السعر بنسبة %')
                        ->icon('heroicon-o-currency-dollar')
                        ->schema([
                            Radio::make('direction')
                                ->label('نوع التعديل')
                                ->options(['increase' => 'زيادة', 'decrease' => 'تخفيض'])
                                ->default('decrease')
                                ->required(),
                            TextInput::make('percent')
                                ->label('النسبة %')
                                ->numeric()
                                ->minValue(0.01)
                                ->maxValue(100)
                                ->required(),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $factor = $data['direction'] === 'increase'
                                ? 1 + ((float) $data['percent'] / 100)
                                : 1 - ((float) $data['percent'] / 100);
                            foreach ($records as $record) {
                                $record->update([
                                    'regular_price' => round($record->regular_price * $factor, 2),
                                    'sale_price' => $record->sale_price !== null
                                        ? round($record->sale_price * $factor, 2)
                                        : null,
                                ]);
                            }
                            Notification::make()
                                ->title('تم تعديل أسعار ' . $records->count() . ' منتج')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    // =========================================================================
                    // [بداية جزء الذكاء الاصطناعي] — هذه هي الإضافة الجديدة فقط
                    // =========================================================================
                    BulkAction::make('aiEnrichBulk')
                        ->label('توليد الوصف والترجمة بالذكاء الاصطناعي (بالخلفية)')
                        ->icon('heroicon-o-sparkles')
                        ->color('warning')
                        ->visible(fn() => auth()->user()?->can('Update:Product') ?? false)
                        ->requiresConfirmation()
                        ->modalDescription('سيتم إرسال المنتجات المحددة إلى الطابور (Queue) لتعبئة الأسماء الإنجليزية والأوصاف الناقصة فقط دون استبدال ما كتبته يدوياً.')
                        ->action(function (\Illuminate\Support\Collection $records) {
                            foreach ($records as $record) {
                                EnrichProductWithAiJob::dispatch($record->id);
                            }

                            Notification::make()
                                ->title('تم جدولة ' . $records->count() . ' منتج للمعالجة في الخلفية')
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    // =========================================================================
                    // [نهاية جزء الذكاء الاصطناعي]
                    // =========================================================================

                    // [الكود الأساسي الأصلي]
                    DeleteBulkAction::make()->label('حذف المحدد'),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            VariationsRelationManager::class,
            ActivityLogRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProducts::route('/'),
            'create' => Pages\CreateProduct::route('/create'),
            'view' => Pages\ViewProduct::route('/{record}'),
            'edit' => Pages\EditProduct::route('/{record}/edit'),
        ];
    }

    /**
     * Replace a product's selected attribute/value pivot rows from the "selected_attributes"
     * repeater state: [['attribute_id' => 1, 'value_ids' => [3, 4]], ...]
     */
    public static function syncAttributeValues(Product $product, array $selectedAttributes): void
    {
        $sync = [];
        foreach ($selectedAttributes as $row) {
            $attributeId = $row['attribute_id'] ?? null;
            foreach ($row['value_ids'] ?? [] as $valueId) {
                $sync[$valueId] = ['attribute_id' => $attributeId];
            }
        }
        $product->attributeValues()->sync($sync);
    }

    /** Convert a product's current attribute/value pivot rows back into repeater state for editing. */
    public static function attributesToRepeaterState(Product $product): array
    {
        return collect($product->selectedAttributeValueIdsByAttribute())
            ->map(fn($valueIds, $attributeId) => [
                'attribute_id' => (int) $attributeId,
                'value_ids' => $valueIds,
            ])
            ->values()
            ->all();
    }

    /**
     * Create/update/remove this product's per-customer quantity limit row from the
     * "max_qty_per_customer" form field — a convenience wrapper around the same
     * product_qty_limits table managed by ProductQtyLimitResource.
     */
    public static function syncQtyLimit(Product $product, ?int $maxQty): void
    {
        if ($maxQty === null) {
            $product->qtyLimit()->delete();
            \Illuminate\Support\Facades\Cache::forget('app_config');
            return;
        }

        $data = ProductQtyLimitResource::denormalizeFromProduct([
            'product_id' => $product->id,
            'max_qty' => $maxQty,
        ]);

        \App\Models\ProductQtyLimit::updateOrCreate(['product_id' => $product->id], $data);
        \Illuminate\Support\Facades\Cache::forget('app_config');
    }
    public static function aiScanImageAction(): Action
    {
        return Action::make('aiScanImage')
            ->label('تعبئة تلقائية من صورة المنتج')
            ->icon('heroicon-o-camera')
            ->color('info')
            ->visible(fn() => auth()->user()?->can('Update:Product') || auth()->user()?->can('Create:Product'))
            ->modalHeading('تحليل صورة المنتج والباركود بالذكاء الاصطناعي')
            ->modalDescription('ارفع صورة واضحة للمنتج (أو للعبوة والباركود) لاستخراج الاسم والوصف والتصنيف والعلامة التجارية تلقائياً.')
            ->schema([
                FileUpload::make('scan_image')
                    ->label('صورة المنتج')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->maxSize(4096)
                    ->required(),
            ])
            ->action(function (array $data, $livewire) {
                try {
                    $result = app(ProductAiService::class)->analyzeProductImage($data['scan_image']);

                    $state = $livewire->form->getRawState();
                    $currentRecordId = $livewire->record?->id;

                    // إضافة الصورة المرفوعة نفسها إلى صور المنتج
                    $existingImages = array_values(array_filter((array) ($state['images'] ?? [])));
                    $images = array_values(array_unique(array_merge([$data['scan_image']], $existingImages)));

                    // فحص الباركود ضد جدول products وجدول product_barcodes معاً
                    $barcode = $result['barcode'] ?? null;
                    if ($barcode) {
                        $belongsToCurrent = $currentRecordId
                            && Product::whereKey($currentRecordId)->where('barcode', $barcode)->exists();

                        if (!$belongsToCurrent && Product::barcodeIsTaken($barcode)) {
                            Notification::make()
                                ->title("الباركود {$barcode} مستخدم مسبقاً لمنتج آخر — لم يتم إدراجه")
                                ->warning()
                                ->send();
                            $barcode = null;
                        }
                    }

                    $newName = $result['name'] ?: ($state['name'] ?? '');
                    $existingSku = trim((string) ($state['sku'] ?? ''));
                    $nextSku = $existingSku;
                    if ($nextSku === '' && $barcode) {
                        $skuTaken = Product::where('sku', $barcode)
                            ->when($currentRecordId, fn($q) => $q->where('id', '!=', $currentRecordId))
                            ->exists();
                        if (!$skuTaken) {
                            $nextSku = $barcode;
                        }
                    }

                    $livewire->form->fill(array_merge($state, [
                        'name' => $newName,
                        'name_en' => $result['name_en'] ?: ($state['name_en'] ?? null),
                        'slug' => !$currentRecordId && $newName !== ''
                            ? Product::generateUniqueSlug($newName)
                            : ($state['slug'] ?? ''),
                        'sku' => $nextSku !== '' ? $nextSku : ($state['sku'] ?? null),
                        'barcode' => $barcode ?: ($state['barcode'] ?? null),
                        'unit' => $result['unit'] ?: ($state['unit'] ?? 'piece'),
                        'brand_id' => $result['brand_id'] ?? ($state['brand_id'] ?? null),
                        'categories' => !empty($result['category_ids'])
                            ? $result['category_ids']
                            : ($state['categories'] ?? []),
                        'short_description' => $result['short_description'] ?: ($state['short_description'] ?? null),
                        'short_description_en' => $result['short_description_en'] ?: ($state['short_description_en'] ?? null),
                        'description' => $result['description'] ?: ($state['description'] ?? null),
                        'description_en' => $result['description_en'] ?: ($state['description_en'] ?? null),
                        'images' => $images,
                    ]));

                    Notification::make()
                        ->title('تم استخراج بيانات المنتج من الصورة — راجعها ثم اضغط حفظ')
                        ->success()
                        ->send();
                } catch (\Throwable $e) {
                    Notification::make()
                        ->title('فشل تحليل الصورة')
                        ->body($e->getMessage())
                        ->danger()
                        ->send();
                }
            });
    }
} // <--- القوس الأخير الموجود أصلاً في الملف

