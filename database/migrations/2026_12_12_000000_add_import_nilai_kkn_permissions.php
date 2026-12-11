<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permission menu Laporan › Import Nilai KKN. Diberikan otomatis ke role
 * yang sudah boleh membuka Laporan KKN (laporan-kkn.index).
 */
return new class extends Migration
{
    private const PERMISSION = ['laporan-kkn.import-nilai', 'laporan-kkn.import-nilai.template', 'laporan-kkn.import-nilai.proses'];

    public function up(): void
    {
        foreach (self::PERMISSION as $nama) {
            Permission::firstOrCreate(['name' => $nama, 'guard_name' => 'web']);
        }

        Role::whereHas('permissions', fn ($q) => $q->where('name', 'laporan-kkn.index'))
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo(self::PERMISSION));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', self::PERMISSION)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
