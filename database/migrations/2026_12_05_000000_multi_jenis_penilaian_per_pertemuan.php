<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Satu pertemuan boleh punya lebih dari satu jenis penilaian (contoh RPS: pertemuan 16 = UAS 22% + Proyek 16%).
 *
 * 1. master_kurikulum_matakuliah_pertemuan: unik (mata_kuliah_id, pertemuan) → (mata_kuliah_id, pertemuan, jenis_penilaian).
 * 2. tbl_mahasiswa_nilai_pertemuan: tambah kolom jenis_penilaian agar nilai tiap jenis tersimpan terpisah;
 *    unik (jadwal_id, npm, pertemuan) → (jadwal_id, npm, pertemuan, jenis_penilaian).
 *    Nilai lama diisi jenisnya dari setting bobot mata kuliah (saat ini tiap pertemuan baru punya satu jenis).
 *
 * Unik baru dibuat SEBELUM unik lama dihapus: index lama berawalan mata_kuliah_id dipakai foreign key,
 * MySQL menolak drop bila tidak ada index pengganti.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_kurikulum_matakuliah_pertemuan', function (Blueprint $table) {
            $table->unique(['mata_kuliah_id', 'pertemuan', 'jenis_penilaian'], 'mk_pertemuan_jenis_unique');
        });
        Schema::table('master_kurikulum_matakuliah_pertemuan', function (Blueprint $table) {
            $table->dropUnique('mk_pertemuan_unique');
        });

        Schema::table('tbl_mahasiswa_nilai_pertemuan', function (Blueprint $table) {
            $table->string('jenis_penilaian', 20)->default('')->after('pertemuan')
                ->comment('Jenis penilaian (TUGAS, KUIS, UTS, UAS, PROYEK, ...) sesuai setting bobot MK');
        });

        // Isi jenis nilai lama dari setting bobot MK jadwal tersebut
        DB::statement("
            UPDATE tbl_mahasiswa_nilai_pertemuan n
            JOIN tbl_jadwal_perkuliahan j ON j.id = n.jadwal_id
            JOIN master_kurikulum_matakuliah_pertemuan mp
                ON mp.mata_kuliah_id = j.mata_kuliah_id AND mp.pertemuan = n.pertemuan
            SET n.jenis_penilaian = mp.jenis_penilaian
            WHERE n.jenis_penilaian = ''
        ");

        Schema::table('tbl_mahasiswa_nilai_pertemuan', function (Blueprint $table) {
            $table->unique(['jadwal_id', 'npm', 'pertemuan', 'jenis_penilaian'], 'nilai_pertemuan_jenis_unique');
        });
        Schema::table('tbl_mahasiswa_nilai_pertemuan', function (Blueprint $table) {
            $table->dropUnique('nilai_pertemuan_unique');
        });
    }

    /**
     * Gagal bila sudah ada pertemuan dengan lebih dari satu jenis (data akan bentrok dengan unik lama).
     * Hapus dulu baris tambahan tersebut sebelum rollback.
     */
    public function down(): void
    {
        Schema::table('tbl_mahasiswa_nilai_pertemuan', function (Blueprint $table) {
            $table->unique(['jadwal_id', 'npm', 'pertemuan'], 'nilai_pertemuan_unique');
        });
        Schema::table('tbl_mahasiswa_nilai_pertemuan', function (Blueprint $table) {
            $table->dropUnique('nilai_pertemuan_jenis_unique');
            $table->dropColumn('jenis_penilaian');
        });

        Schema::table('master_kurikulum_matakuliah_pertemuan', function (Blueprint $table) {
            $table->unique(['mata_kuliah_id', 'pertemuan'], 'mk_pertemuan_unique');
        });
        Schema::table('master_kurikulum_matakuliah_pertemuan', function (Blueprint $table) {
            $table->dropUnique('mk_pertemuan_jenis_unique');
        });
    }
};
