<?php

namespace App\Filament\Resources\ProductResource\Pages;

use App\Filament\Exports\ProductExporter;
use App\Filament\Imports\ProductImporter;
use App\Filament\Imports\ProductUpdateImporter;
use App\Filament\Resources\ProductResource;
use App\Models\Category;
use App\Models\Product;
use App\Services\ExcelProductImportService;
use Filament\Actions;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Illuminate\Support\Facades\Storage;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use App\Filament\Pages\ProductAiStudio;
class ListProducts extends ListRecords
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('scanBarcode')
                ->label('مسح الباركود')
                ->icon('heroicon-o-camera')
                ->color('gray')
                ->modalHeading('امسح باركود المنتج')
                ->modalContent(fn() => view('filament.barcode-scanner-modal'))
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('إغلاق'),
            Actions\ImportAction::make()
                ->label('استيراد')
                ->importer(ProductImporter::class)
                ->visible(fn() => auth()->user()?->can('Import:Product') ?? false),
            Actions\ImportAction::make('updateProducts')
                ->label('تحديث المنتجات')
                ->color('warning')
                ->icon('heroicon-o-arrow-path')
                ->importer(ProductUpdateImporter::class)
                ->visible(fn() => auth()->user()?->can('Import:Product') ?? false),
            Actions\Action::make('aiStudio')
                ->label('استوديو AI')
                ->icon('heroicon-o-sparkles')
                ->color('info')
                ->url(fn() => ProductAiStudio::getUrl())
                ->visible(fn() => ProductAiStudio::canAccess()),
            // زر منفصل لاستيراد المنتجات من ملف إكسل (.xlsx) مباشرة بدون تحويله إلى CSV
            Actions\Action::make('importExcel')
                ->label('استيراد إكسل')
                ->icon('heroicon-o-table-cells')
                ->color('success')
                ->modalHeading('استيراد المنتجات من ملف إكسل')
                ->modalDescription('يتم مطابقة المنتجات عبر SKU (تحديث الموجود وإنشاء الجديد)، ويتم حفظ جميع أعمدة ملف الإكسل بالكامل في قاعدة البيانات.')
                ->modalSubmitActionLabel('بدء الاستيراد')
                ->schema([
                    FileUpload::make('file')
                        ->label('ملف الإكسل')
                        ->disk('local')
                        ->directory('excel-imports')
                        ->storeFileNamesIn('original_file_name')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->maxSize(51200)
                        ->required(),
                    Select::make('parent_category_id')
                        ->label('القسم الرئيسي (اختياري)')
                        ->helperText('إذا تركته فارغاً سيتم استخدام اسم ملف الإكسل تلقائياً كقسم رئيسي.')
                        ->options(fn() => Category::whereNull('parent_id')->pluck('name', 'id')->all())
                        ->searchable()
                        ->nullable(),
                    TextInput::make('new_parent_category')
                        ->label('أو إنشاء قسم رئيسي جديد')
                        ->placeholder('مثال: المنظفات والعناية بالمنزل')
                        ->helperText('اختياري: إذا تركته فارغاً سيُنشأ القسم الرئيسي تلقائياً من اسم ملف الإكسل.'),
                    Toggle::make('download_images')
                        ->label('تحميل صور المنتجات محلياً على السيرفر')
                        ->helperText('اتركه مطفأً (الأسرع) لحفظ روابط الصور مباشرة بدون تحميل. فعّله فقط إذا أردت نسخ الصور إلى السيرفر.')
                        ->default(false),
                    Toggle::make('clear_existing')
                        ->label('مسح المنتجات والأقسام القديمة قبل الاستيراد')
                        ->helperText('تنبيه: سيحذف جميع المنتجات والأقسام الحالية قبل إدخال بيانات ملف الإكسل.')
                        ->default(false),
                ])
                ->action(function (array $data) {
                    $path = Storage::disk('local')->path($data['file']);

                    $parentCategoryId = !empty($data['parent_category_id']) ? (int) $data['parent_category_id'] : null;
                    $newParentName = trim((string) ($data['new_parent_category'] ?? ''));

                    if ($parentCategoryId === null && $newParentName === '' && !empty($data['original_file_name'])) {
                        $newParentName = trim(pathinfo((string) $data['original_file_name'], PATHINFO_FILENAME));
                    }

                    if ($newParentName !== '') {
                        $parentCategoryId = Category::firstOrCreate([
                            'name' => $newParentName,
                            'parent_id' => null,
                        ])->id;
                    }

                    try {
                        $stats = (new ExcelProductImportService(
                            downloadImages: (bool) ($data['download_images'] ?? false),
                            parentCategoryId: $parentCategoryId,
                            clearExisting: (bool) ($data['clear_existing'] ?? false),
                        ))->import($path);
                    } finally {
                        Storage::disk('local')->delete($data['file']);
                    }

                    $body = "تم إنشاء {$stats['created']} منتج، وتحديث {$stats['updated']} منتج.";
                    if ($stats['skipped']) {
                        $body .= " تم تجاهل {$stats['skipped']} صف (بدون SKU أو اسم).";
                    }
                    if ($stats['failed']) {
                        $body .= " فشل {$stats['failed']} صف:\n" . implode("\n", $stats['errors']);
                    }

                    Notification::make()
                                ->title('اكتمل استيراد ملف الإكسل')
                                ->body($body)
                        ->{$stats['failed'] ? 'warning' : 'success'}()
                            ->persistent()
                            ->send();
                })
                ->visible(fn() => auth()->user()?->can('Import:Product') ?? false),
            Actions\ExportAction::make()
                ->label('تصدير')
                ->exporter(ProductExporter::class)
                ->visible(fn() => auth()->user()?->can('Export:Product') ?? false),
            Actions\CreateAction::make()->label('إضافة منتج'),
        ];
    }

    /** Called from the barcode scanner modal's JS once a code is decoded. */
    public function searchByBarcode(string $code): void
    {
        $code = trim($code);

        $product = Product::findByAnyCode($code);

        if (!$product) {
            Notification::make()
                ->title("ما لقيت منتج بهذا الباركود: {$code}")
                ->warning()
                ->send();
            return;
        }

        // A role that can only view products (e.g. a stock/warehouse
        // checker scanning barcodes, no Update:Product) would otherwise
        // get redirected into an edit form Filament then blocks them from
        // — land on the read-only view page instead. Staff who can
        // actually edit keep the existing scan-to-edit shortcut.
        $url = auth()->user()?->can('Update:Product')
            ? ProductResource::getUrl('edit', ['record' => $product])
            : ProductResource::getUrl('view', ['record' => $product]);
        $this->redirect($url);
    }
}
