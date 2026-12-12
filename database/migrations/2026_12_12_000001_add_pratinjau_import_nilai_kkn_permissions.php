<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Permission langkah pratinjau & batal pada Import Nilai KKN. Diberikan otomatis ke role
 * yang sudah boleh menyimpan import nilai KKN (laporan-kkn.import-nilai.proses).
 */
return new class extends Migration
{
    private const PERMISSION = ['laporan-kkn.import-nilai.pratinjau', 'laporan-kkn.import-nilai.batal'];

    public function up(): void
    {
        foreach (self::PERMISSION as $nama) {
            Permission::firstOrCreate(['name' => $nama, 'guard_name' => 'web']);
        }

        Role::whereHas('permissions', fn ($q) => $q->where('name', 'laporan-kkn.import-nilai.proses'))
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
