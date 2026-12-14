<?php

namespace App\Filament\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Arr;
use Spatie\Activitylog\Models\Activity;

// Shared across every resource that logs activity (Product, Order, Category,
// Brand, Tag, Banner, HomeSection) — the relationship name ('activities') and
// display shape are identical everywhere, so one class does for all of them
// rather than a near-duplicate per resource.
class ActivityLogRelationManager extends RelationManager
{
    protected static string $relationship = 'activities';

    protected static ?string $title = 'السجل';

    protected static string|\BackedEnum|null $icon = 'heroicon-o-clock';

    // Rode along with whatever resource it's attached to (Order, Product,
    // etc.) with no authorization of its own — anyone who could view a
    // record could see its full change history too, found while testing
    // the new narrow driver/product-checker roles. Gated on the same
    // ViewAny:Activity permission the standalone Activity resource already
    // uses, so "can this role see change logs" is one answer everywhere
    // instead of accidentally riding along with View on any resource.
    public static function canViewForRecord(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): bool
    {
        return auth()->user()?->can('ViewAny:Activity') ?? false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('description')
            ->columns([
                Tables\Columns\TextColumn::make('event')
                    ->label('الإجراء')
                    ->badge()
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'created' => 'إنشاء',
                        'updated' => 'تعديل',
                        'deleted' => 'حذف',
                        default => $state ?? '—',
                    })
                    ->color(fn (?string $state) => match ($state) {
                        'created' => 'success',
                        'deleted' => 'danger',
                        default => 'warning',
                    }),

                Tables\Columns\TextColumn::make('causer.name')
                    ->label('بواسطة')
                    ->default('مزامنة ووكومرس تلقائية')
                    ->badge()
                    ->color(fn (?string $state) => $state === null ? 'gray' : 'primary'),

                Tables\Columns\TextColumn::make('changes')
                    ->label('التغييرات')
                    ->state(function (Activity $record): string {
                        $old = Arr::get($record->properties, 'old', []);
                        $new = Arr::get($record->properties, 'attributes', []);

                        if (empty($new)) {
                            return e($record->description);
                        }

                        $isCreated = $record->event === 'created';
                        $ignoredOnCreate = [
                            'extra_data',
                            'category_slugs',
                            'external_category_ids',
                            'source_url',
                            'display_tags',
                            'show_arrival_time',
                            'slug',
                            'external_id',
                            'item_number',
                            'average_rating',
                            'rating_count',
                            'total_sales',
                            'sort_order',
                        ];

                        $rows = [];

                        foreach ($new as $field => $newValue) {
                            $oldValue = $old[$field] ?? null;

                            // Skip empty/unset fields
                            $newEmpty = $newValue === null || $newValue === '' || $newValue === [];
                            $oldEmpty = $oldValue === null || $oldValue === '' || $oldValue === [];
                            if ($newEmpty && $oldEmpty) {
                                continue;
                            }

                            // Hide noisy internal/technical fields on initial creation
                            if ($isCreated && in_array($field, $ignoredOnCreate, true)) {
                                continue;
                            }

                            $label = e(self::fieldLabel($field));
                            $newText = e(self::displayValue($newValue, $field));

                            if ($isCreated) {
                                $rows[] = '<tr>'
                                    . '<td style="padding:4px 10px;font-weight:600;color:#9ca3af;white-space:nowrap;border-bottom:1px solid rgba(255,255,255,0.06);">' . $label . '</td>'
                                    . '<td style="padding:4px 10px;color:#f3f4f6;border-bottom:1px solid rgba(255,255,255,0.06);"><bdi>' . $newText . '</bdi></td>'
                                    . '</tr>';
                            } else {
                                $oldText = e(self::displayValue($oldValue, $field));
                                $rows[] = '<tr>'
                                    . '<td style="padding:4px 10px;font-weight:600;color:#9ca3af;white-space:nowrap;border-bottom:1px solid rgba(255,255,255,0.06);">' . $label . '</td>'
                                    . '<td style="padding:4px 10px;border-bottom:1px solid rgba(255,255,255,0.06);">'
                                    . '<bdi style="color:#9ca3af;text-decoration:line-through;">' . $oldText . '</bdi>'
                                    . ' <span style="color:#f59e0b;margin:0 6px;">←</span> '
                                    . '<bdi style="color:#34d399;font-weight:600;">' . $newText . '</bdi>'
                                    . '</td>'
                                    . '</tr>';
                            }
                        }

                        if (empty($rows)) {
                            return e($record->description);
                        }

                        return '<div dir="rtl" style="margin:4px 0;border:1px solid rgba(255,255,255,0.08);border-radius:8px;overflow:hidden;background:rgba(255,255,255,0.02);">'
                            . '<table style="width:100%;border-collapse:collapse;font-size:12px;line-height:1.5;text-align:right;">'
                            . '<tbody>' . implode('', $rows) . '</tbody>'
                            . '</table>'
                            . '</div>';
                    })
                    ->html(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('التاريخ')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }

    private static function fieldLabel(string $field): string
    {
        // Falls back to the raw column name for anything not in this map —
        // covers the fields customers/staff actually care to see named in
        // Arabic; the rest are self-explanatory enough as-is.
        return [
            'name' => 'الاسم',
            'name_en' => 'الاسم بالإنجليزية',
            'slug' => 'الرابط المختصر',
            'sku' => 'رمز المنتج (SKU)',
            'barcode' => 'الباركود',
            'unit' => 'الوحدة',
            'type' => 'النوع',
            'brand_id' => 'العلامة التجارية',
            'parent_id' => 'القسم الرئيسي',
            'regular_price' => 'السعر الأساسي',
            'sale_price' => 'سعر العرض',
            'price' => 'السعر',
            'discount_percent' => 'نسبة الخصم',
            'stock_status' => 'حالة المخزون',
            'stock_quantity' => 'الكمية',
            'low_stock_threshold' => 'حد المخزون المنخفض',
            'bundle_qty' => 'كمية العرض',
            'is_active' => 'مفعّل',
            'is_featured' => 'مميز',
            'status' => 'الحالة',
            'delivery_status' => 'حالة التوصيل',
            'total' => 'الإجمالي',
            'sort_order' => 'الترتيب',
            'description' => 'الوصف',
            'description_en' => 'الوصف بالإنجليزية',
            'short_description' => 'وصف مختصر',
            'short_description_en' => 'وصف مختصر بالإنجليزية',
            'images' => 'الصور',
            'average_rating' => 'متوسط التقييم',
            'rating_count' => 'عدد التقييمات',
            'total_sales' => 'إجمالي المبيعات',
            'woo_product_id' => 'معرف ووكومرس',
            'item_number' => 'رقم الصنف',
            'external_id' => 'المعرف الخارجي',
        ][$field] ?? $field;
    }

    private static function displayValue(mixed $value, ?string $field = null): string
    {
        if ($value === null) {
            return '—';
        }
        if (is_bool($value)) {
            return $value ? 'نعم' : 'لا';
        }
        if (is_array($value)) {
            return '(بيانات مركّبة)';
        }
        $str = (string) $value;

        if ($field === 'stock_status') {
            return match ($str) {
                'instock' => 'متوفر',
                'outofstock' => 'نفد المخزون',
                default => $str,
            };
        }
        if ($field === 'type') {
            return match ($str) {
                'simple' => 'بسيط',
                'variable' => 'متعدد الخيارات',
                default => $str,
            };
        }

        return mb_strlen($str) > 60 ? mb_substr($str, 0, 60) . '…' : $str;
    }
}
