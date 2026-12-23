<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;

class ProductAiStudio extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-sparkles';

    protected static \UnitEnum|string|null $navigationGroup = 'المنتجات';

    protected static ?string $navigationLabel = 'استوديو المنتجات (AI)';

    protected static ?string $title = 'استوديو المنتجات والصور (AI)';

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.pages.product-ai-studio';

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return ($user?->can('Create:Product') ?? false)
            || ($user?->can('Update:Product') ?? false);
    }
}