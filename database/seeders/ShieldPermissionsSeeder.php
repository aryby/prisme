<?php

namespace Database\Seeders;

use BezhanSalleh\FilamentShield\Support\Utils;
use Filament\Facades\Filament;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class ShieldPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $shield = app('filament-shield');

        foreach ($shield->getResources() ?? [] as $resource) {
            Utils::generateForResource($resource['resourceFqcn']);
        }

        foreach ([$shield->getPages(), $shield->getWidgets()] as $entities) {
            foreach ($entities ?? [] as $entity) {
                Utils::generateForPageOrWidget(array_key_first($entity['permissions']));
            }
        }

        Utils::generateForExtraPermissions();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
