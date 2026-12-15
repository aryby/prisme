<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private array $roles = ['admin', 'author', 'reviewer'];

    public function up(): void
    {
        $guard = config('auth.defaults.guard', 'web');

        foreach ($this->roles as $name) {
            Role::findOrCreate($name, $guard);
        }

        User::query()
            ->whereIn('role', $this->roles)
            ->each(function (User $user): void {
                $user->syncRoles($user->role);
            });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        $guard = config('auth.defaults.guard', 'web');

        Role::query()
            ->where('guard_name', $guard)
            ->whereIn('name', $this->roles)
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
