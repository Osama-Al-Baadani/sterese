<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Actions\ExcelImportAction;
use App\Filament\Exports\ProductExporter;
use App\Filament\Imports\CsvProductImporter;
use App\Filament\Imports\ProductImporter;
use App\Filament\Imports\ProductUpdateImporter;
use App\Filament\Resources\ProductResource;
use App\Filament\Resources\ProductResource\Widgets\ProductStats;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\ImportAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    public static function getCachedProductStats(): array
    {
        return Cache::remember('products_list_stats_v1', 30, function (): array {
            $agg = Product::query()
                ->selectRaw("
                    COUNT(*) as total_count,
                    COALESCE(SUM(CASE WHEN status = 'publish' THEN 1 ELSE 0 END), 0) as published_count,
                    COALESCE(SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END), 0) as draft_count,
                    COALESCE(SUM(CASE WHEN stock_status = 'instock' THEN 1 ELSE 0 END), 0) as instock_count,
                    COALESCE(SUM(CASE WHEN stock_status = 'outofstock' THEN 1 ELSE 0 END), 0) as outofstock_count,
                    COALESCE(SUM(CASE WHEN on_sale = 1 THEN 1 ELSE 0 END), 0) as on_sale_count,
                    COALESCE(SUM(CASE WHEN stock_quantity IS NOT NULL THEN stock_quantity ELSE 0 END), 0) as total_inventory,
                    COALESCE(AVG(price), 0) as avg_price
                ")
                ->first();

            return [
                'total'      => (int) ($agg->total_count ?? 0),
                'published'  => (int) ($agg->published_count ?? 0),
                'draft'      => (int) ($agg->draft_count ?? 0),
                'instock'    => (int) ($agg->instock_count ?? 0),
                'outofstock' => (int) ($agg->outofstock_count ?? 0),
                'on_sale'    => (int) ($agg->on_sale_count ?? 0),
                'inventory'  => (int) ($agg->total_inventory ?? 0),
                'avg_price'  => (float) ($agg->avg_price ?? 0),
            ];
        });
    }

    public static function clearProductStatsCache(): void
    {
        Cache::forget('products_list_stats_v1');
        Cache::forget('nav_badge_products_count');
        Cache::forget('dashboard_stats_overview_v1');
    }

    protected function getHeaderActions(): array
    {
        return [
            ExcelImportAction::make('importExcel')
                ->label('استيراد (Excel)')
                ->modalHeading('استيراد المنتجات دفعة واحدة من ملف Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->importer(ProductImporter::class),

            ImportAction::make('importCsv')
                ->label('استيراد (CSV)')
                ->modalHeading('استيراد المنتجات من ملف CSV')
                ->icon('heroicon-o-document-arrow-up')
                ->color('info')
                ->importer(CsvProductImporter::class),

            ImportAction::make('updateProductsCsv')
                ->label('تحديث المنتجات (CSV)')
                ->modalHeading('تحديث المنتجات الموجودة عبر SKU من ملف CSV')
                ->icon('heroicon-o-arrow-path')
                ->color('warning')
                ->importer(ProductUpdateImporter::class),

            ExportAction::make('exportExcel')
                ->label('تصدير (Excel)')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('success')
                ->formats([ExportFormat::Xlsx])
                ->exporter(ProductExporter::class),

            ExportAction::make('exportCsv')
                ->label('تصدير (CSV)')
                ->icon('heroicon-o-document-arrow-down')
                ->color('gray')
                ->formats([ExportFormat::Csv])
                ->exporter(ProductExporter::class),

            Action::make('deleteAllProducts')
                ->label('إفراغ كل المنتجات')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('تأكيد إفراغ جميع المنتجات')
                ->modalDescription('تحذير: سيتم حذف جميع المنتجات وروابطها نهائياً ولا يمكن التراجع عن هذه العملية.')
                ->modalSubmitActionLabel('نعم، احذف كل المنتجات')
                ->action(function (): void {
                    $count = Product::count();

                    DB::transaction(function (): void {
                        DB::table('product_category')->delete();
                        DB::table('product_tag')->delete();
                        DB::table('product_variations')->delete();
                        DB::table('products')->delete();
                    });

                    self::clearProductStatsCache();

                    if (class_exists(\App\Support\StorefrontCache::class)) {
                        \App\Support\StorefrontCache::bump();
                    }

                    Notification::make()
                        ->title("تم إفراغ جميع المنتجات بنجاح ({$count} منتج)")
                        ->success()
                        ->send();
                }),

            CreateAction::make()
                ->label('+ إضافة منتج جديد')
                ->icon('heroicon-o-plus'),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return ProductResource::getWidgets();
    }

    public function getTabs(): array
    {
        $counts = self::getCachedProductStats();

        return [
            'all' => Tab::make('الكل')
                ->badge($counts['total']),

            'published' => Tab::make('منشور')
                ->icon('heroicon-m-check-circle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'publish'))
                ->badge($counts['published'])
                ->badgeColor('success'),

            'instock' => Tab::make('متوفر بالمخزون')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stock_status', 'instock'))
                ->badge($counts['instock'])
                ->badgeColor('info'),

            'outofstock' => Tab::make('نفدت الكمية')
                ->icon('heroicon-m-exclamation-triangle')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('stock_status', 'outofstock'))
                ->badge($counts['outofstock'])
                ->badgeColor('danger'),

            'on_sale' => Tab::make('عروض وخصومات')
                ->icon('heroicon-m-fire')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('on_sale', true))
                ->badge($counts['on_sale'])
                ->badgeColor('warning'),

            'draft' => Tab::make('مسودات')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'draft'))
                ->badge($counts['draft'])
                ->badgeColor('gray'),
        ];
    }
}
