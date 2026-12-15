<?php

namespace App\Filament\Resources\Concerns;

use BezhanSalleh\FilamentShield\Facades\FilamentShield;
use Illuminate\Database\Eloquent\Model;

trait HasShieldResourcePermissions
{
    public static function canViewAny(): bool
    {
        return static::hasShieldPermission('viewAny');
    }

    public static function canView(Model $record): bool
    {
        return static::hasShieldPermission('view');
    }

    public static function canCreate(): bool
    {
        return static::hasShieldPermission('create');
    }

    public static function canEdit(Model $record): bool
    {
        return static::hasShieldPermission('update');
    }

    public static function canDelete(Model $record): bool
    {
        return static::hasShieldPermission('delete');
    }

    public static function canDeleteAny(): bool
    {
        return static::hasShieldPermission('deleteAny');
    }

    protected static function hasShieldPermission(string $action): bool
    {
        $permission = FilamentShield::getResourcePolicyActionsWithPermissions(static::class)[$action] ?? null;

        return filled($permission) && (auth()->user()?->can($permission) ?? false);
    }
}
