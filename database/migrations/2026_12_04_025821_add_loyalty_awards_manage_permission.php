<?php

use App\Enums\Permission;
use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission as PermissionModel;
use Spatie\Permission\Models\Role as RoleModel;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the loyalty-awards.manage permission and gives it to the HR Officer
 * role on existing installations; a fresh install gets it from
 * RolesAndPermissionsSeeder as usual.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $permission = PermissionModel::findOrCreate(Permission::ManageLoyaltyAwards->value, 'web');

        RoleModel::query()
            ->where('name', Role::HrOfficer->value)
            ->where('guard_name', 'web')
            ->first()
            ?->givePermissionTo($permission);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        PermissionModel::query()->where('name', Permission::ManageLoyaltyAwards->value)->where('guard_name', 'web')->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
