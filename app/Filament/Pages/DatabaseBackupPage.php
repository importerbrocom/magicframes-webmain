<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;

class DatabaseBackupPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-circle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'Database Backup';

    protected static ?string $title = 'Database Backup';

    protected static ?string $slug = 'database-backup';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.database-backup';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('manage settings') ?? false;
    }
}
