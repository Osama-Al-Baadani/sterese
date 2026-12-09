<?php

namespace App\Filament\Imports;

use App\Models\BrandSetting;
use App\Models\Category;
use App\Models\Product;
use App\Models\Tag;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

class CsvProductImporter extends Importer
{
    protected static ?string $model = Product::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('sku')
                ->label('SKU')
                ->requiredMapping()
                ->rules(['required', 'max:100']),

            ImportColumn::make('name')
                ->label('الاسم')
                ->requiredMapping()
                ->rules(['required', 'max:300']),

            ImportColumn::make('name_en')
                ->label('الاسم (إنجليزي)')
                ->rules(['nullable', 'max:300']),

            ImportColumn::make('barcode')
                ->label('الباركود')
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('type')
                ->label('النوع')
                ->rules(['nullable', 'in:simple,variable,grouped,external']),

            ImportColumn::make('unit')
                ->label('الوحدة')
                ->rules(['nullable', 'max:50']),

            ImportColumn::make('regular_price')
                ->label('السعر الأساسي')
                ->numeric()
                ->requiredMapping()
                ->rules(['required', 'numeric', 'min:0']),

            ImportColumn::make('sale_price')
                ->label('سعر التخفيض')
                ->numeric()
                ->rules(['nullable', 'numeric', 'min:0']),

            ImportColumn::make('stock_status')
                ->label('حالة المخزون')
                ->rules(['nullable', 'in:instock,outofstock,onbackorder']),

            ImportColumn::make('stock_quantity')
                ->label('كمية المخزون')
                ->integer()
                ->rules(['nullable', 'integer', 'min:0']),

            ImportColumn::make('security_stock')
                ->label('حد التنبيه للمخزون')
                ->integer()
                ->rules(['nullable', 'integer', 'min:0']),

            ImportColumn::make('featured')
                ->label('مميز')
                ->boolean()
                ->rules(['nullable', 'boolean']),

            ImportColumn::make('status')
                ->label('الحالة (publish/draft)')
                ->rules(['nullable', 'in:publish,draft,private']),

            ImportColumn::make('brand')
                ->label('العلامة التجارية')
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
        return Product::firstOrNew([
            'sku' => $this->data['sku'],
        ]);
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'اكتمل استيراد المنتجات (CSV) — تم استيراد ' . Number::format($import->successful_rows) . ' صف.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' فشل استيراد ' . Number::format($failedRowsCount) . ' صف.';
        }

        return $body;
    }
}
