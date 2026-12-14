<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Pengaturan fitur portal mahasiswa (APP-SIMAWA) yang dikelola bagian akademik.
 * Satu baris = satu kunci pengaturan. Dibaca REST-API-SIMAWA (mis. `transkrip_tampil`:
 * '1' = menu & endpoint transkrip dibuka, '0' = disembunyikan/ditolak).
 *
 * Permission menu Pengaturan › Pengaturan SIMAWA diberikan otomatis ke role yang
 * sudah boleh membuka Master Data › Tahun Akademik (tahun-akademik.index).
 */
return new class extends Migration
{
    private const PERMISSION = ['pengaturan-simawa.index', 'pengaturan-simawa.update'];

    public function up(): void
    {
        Schema::create('tbl_pengaturan_simawa', function (Blueprint $table) {
            $table->id();
            $table->string('kunci', 50)->unique();
            $table->string('nilai', 255);
            $table->unsignedBigInteger('diubah_oleh')->nullable();
            $table->timestamps();
        });

        // Default tampil = perilaku sebelum pengaturan ini ada.
        DB::table('tbl_pengaturan_simawa')->insert([
            'kunci' => 'transkrip_tampil',
            'nilai' => '1',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (self::PERMISSION as $nama) {
            Permission::firstOrCreate(['name' => $nama, 'guard_name' => 'web']);
        }

        Role::whereHas('permissions', fn ($q) => $q->where('name', 'tahun-akademik.index'))
            ->get()
            ->each(fn (Role $role) => $role->givePermissionTo(self::PERMISSION));

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Permission::whereIn('name', self::PERMISSION)->where('guard_name', 'web')->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        Schema::dropIfExists('tbl_pengaturan_simawa');
    }
};
