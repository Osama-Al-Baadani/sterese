<?php

namespace App\Filament\Imports;

use App\Models\BrandSetting;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Update-only CSV importer — matches an existing product by SKU and updates
 * only the non-blank columns present in the sheet (except sale_price and
 * bundle_qty, where blank clears the active offer). Any row whose SKU isn't
 * found fails with a clear Arabic reason instead of creating a new product.
 */
class ProductUpdateImporter extends Importer
{
    protected static ?string $model = Product::class;

    private const TYPE_LABELS = [
        'simple'   => 'بسيط',
        'variable' => 'متعدد',
    ];

    private const UNIT_LABELS = [
        'piece' => 'حبة',
        'box'   => 'كرتون',
        'pack'  => 'عبوة',
        'bag'   => 'كيس',
        'kg'    => 'كيلو',
        'g'     => 'جرام',
        'l'     => 'لتر',
        'ml'    => 'مل',
        'dozen' => 'درزن',
    ];

    private const STOCK_STATUS_LABELS = [
        'instock'     => 'متوفر',
        'outofstock'  => 'نفذت الكمية',
        'onbackorder' => 'طلب مسبق',
    ];

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('sku')
                ->label('SKU')
                ->requiredMapping()
                ->rules(['required', 'string']),

            ImportColumn::make('name')
                ->label('الاسم')
                ->rules(['nullable', 'string'])
                ->ignoreBlankState(),

            ImportColumn::make('name_en')
                ->label('الاسم (إنجليزي)')
                ->rules(['nullable', 'string'])
                ->ignoreBlankState(),

            ImportColumn::make('type')
                ->label('النوع')
                ->castStateUsing(fn (?string $state) => self::normalizeEnum($state, self::TYPE_LABELS))
                ->rules(['nullable', Rule::in(['simple', 'variable'])])
                ->ignoreBlankState(),

            ImportColumn::make('barcode')
                ->label('الباركود')
                ->rules(['nullable', 'string'])
                ->ignoreBlankState(),

            ImportColumn::make('unit')
                ->label('وحدة القياس')
                ->castStateUsing(fn (?string $state) => self::normalizeEnum($state, self::UNIT_LABELS))
                ->rules(['nullable', Rule::in(['piece', 'box', 'pack', 'bag', 'kg', 'g', 'l', 'ml', 'dozen'])])
                ->ignoreBlankState(),

            ImportColumn::make('short_description')
                ->label('وصف مختصر')
                ->ignoreBlankState(),

            ImportColumn::make('short_description_en')
                ->label('وصف مختصر (إنجليزي)')
                ->ignoreBlankState(),

            ImportColumn::make('description')
                ->label('الوصف الكامل')
                ->ignoreBlankState(),

            ImportColumn::make('description_en')
                ->label('الوصف الكامل (إنجليزي)')
                ->ignoreBlankState(),

            ImportColumn::make('regular_price')
                ->label('السعر الأساسي')
                ->numeric()
                ->rules(['nullable', 'numeric', 'min:0', 'max:99999999.99'])
                ->ignoreBlankState(),

            // Blank sale_price actively clears the offer
            ImportColumn::make('sale_price')
                ->label('سعر العرض')
                ->numeric()
                ->rules(['nullable', 'numeric', 'min:0', 'max:99999999.99']),

            ImportColumn::make('stock_status')
                ->label('حالة المخزون')
                ->castStateUsing(fn (?string $state) => self::normalizeEnum($state, self::STOCK_STATUS_LABELS))
                ->rules(['nullable', Rule::in(['instock', 'outofstock', 'onbackorder'])])
                ->ignoreBlankState(),

            ImportColumn::make('stock_quantity')
                ->label('الكمية بالمخزون')
                ->numeric()
                ->rules(['nullable', 'integer', 'min:0'])
                ->ignoreBlankState(),

            ImportColumn::make('security_stock')
                ->label('تنبيه انخفاض المخزون')
                ->numeric()
                ->rules(['nullable', 'integer', 'min:0'])
                ->ignoreBlankState(),

            // Blank bundle_qty actively clears the bundle offer
            ImportColumn::make('bundle_qty')
                ->label('عرض البندل')
                ->numeric()
                ->rules(['nullable', 'integer', 'min:2']),

            ImportColumn::make('featured')
                ->label('مميز')
                ->boolean()
                ->ignoreBlankState(),

            ImportColumn::make('status')
                ->label('الحالة (publish/draft)')
                ->rules(['nullable', Rule::in(['publish', 'draft', 'private'])])
                ->ignoreBlankState(),

            ImportColumn::make('sort_order')
                ->label('الترتيب')
                ->numeric()
                ->rules(['nullable', 'integer'])
                ->ignoreBlankState(),

            ImportColumn::make('brand')
                ->label('العلامة التجارية')
                ->ignoreBlankState()
                ->fillRecordUsing(function () {
                    // Handled via saveRelationshipsUsing below
                })
                ->saveRelationshipsUsing(function (Product $record, ?string $state) {
                    $name = trim((string) $state);
                    if ($name === '') {
                        return;
                    }
                    $brand = BrandSetting::firstOrCreate(
                        ['name' => $name],
                        ['slug' => Str::slug($name) ?: Str::random(8), 'is_active' => true]
                    );
                    $record->updateQuietly(['brand_id' => $brand->id]);
                }),

            ImportColumn::make('categories')
                ->label('التصنيفات')
                ->multiple()
                ->fillRecordUsing(function () {
                    // Synced via saveRelationshipsUsing below
                })
                ->saveRelationshipsUsing(function (Product $record, array $state) {
                    if (empty($state)) {
                        return;
                    }
                    $ids = collect($state)
                        ->map(fn ($name) => trim((string) $name))
                        ->filter()
                        ->map(fn ($name) => Category::firstOrCreate(
                            ['name' => $name],
                            ['slug' => Str::slug($name) ?: Str::random(8), 'is_active' => true]
                        )->id);
                    $record->categories()->sync($ids);
                }),

            ImportColumn::make('tags')
                ->label('الوسوم')
                ->multiple()
                ->fillRecordUsing(function () {
                    // Synced via saveRelationshipsUsing below
                })
                ->saveRelationshipsUsing(function (Product $record, array $state) {
                    if (empty($state)) {
                        return;
                    }
                    $ids = collect($state)
                        ->map(fn ($name) => trim((string) $name))
                        ->filter()
                        ->map(fn ($name) => Tag::firstOrCreate(
                            ['name' => $name],
                            ['slug' => Str::slug($name) ?: Str::random(8)]
                        )->id);
                    $record->tags()->sync($ids);
                }),
        ];
    }

    public function resolveRecord(): Product
    {
        $sku = trim((string) ($this->data['sku'] ?? ''));

        $product = Product::where('sku', $sku)->first();

        if (! $product) {
            throw new RowImportFailedException("SKU غير موجود: \"{$sku}\" — لا يوجد منتج بهذا الرقم، لم يتم إنشاء منتج جديد.");
        }

        return $product;
    }

    private static function normalizeEnum(?string $state, array $labels): ?string
    {
        if ($state === null) {
            return null;
        }
        $trimmed = trim($state);
        $englishValue = array_search($trimmed, $labels, true);

        return $englishValue !== false ? $englishValue : $trimmed;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'اكتمل تحديث المنتجات — تم تحديث ' . Number::format($import->successful_rows) . ' منتج.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' تعذّر تحديث ' . Number::format($failedRowsCount) . ' صف — نزّل ملف الصفوف الفاشلة لمعرفة السبب (غالباً SKU غير موجود).';
        }

        return $body;
    }
}
