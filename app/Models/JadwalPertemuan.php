<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class JadwalPertemuan extends Model
{
    protected $table = 'tbl_jadwal_pertemuan';

    public function jadwal()
    {
        return $this->belongsTo(JadwalPerkuliahan::class, 'jadwal_id', 'id');
    }

    /**
     * Setting penilaian pertemuan ini (diambil dari mata kuliah jadwal + nomor pertemuan).
     * Satu pertemuan bisa punya beberapa jenis (mis. UAS + Proyek) → koleksi, urut bobot terbesar.
     * Untuk banyak baris, eager load dulu: JadwalPertemuan::with('jadwal.pertemuanNilai').
     */
    public function getSettingNilaiAttribute()
    {
        return ($this->jadwal?->pertemuanNilai ?? collect())
            ->where('pertemuan', (int) $this->pertemuan)->sortByDesc('bobot')->values();
    }

    public function getBobotNilaiAttribute(): float
    {
        return (float) ($this->bobot ?? $this->setting_nilai->sum('bobot'));
    }

    /**
     * Tambahkan kolom bobot (jumlah semua jenis), jenis_penilaian (digabung "UAS,PROYEK") & keterangan
     * lewat join agregat — tetap satu baris per pertemuan (cocok untuk query daftar/laporan).
     * Contoh: JadwalPertemuan::withBobotNilai()->where('tbl_jadwal_pertemuan.jadwal_id', $id)->get()
     */
    public function scopeWithBobotNilai(Builder $query): Builder
    {
        $mp = DB::table('master_kurikulum_matakuliah_pertemuan')
            ->selectRaw("mata_kuliah_id, pertemuan, SUM(bobot) AS bobot,
                GROUP_CONCAT(jenis_penilaian ORDER BY bobot DESC SEPARATOR ',') AS jenis_penilaian,
                GROUP_CONCAT(keterangan ORDER BY bobot DESC SEPARATOR '; ') AS keterangan")
            ->groupBy('mata_kuliah_id', 'pertemuan');

        return $query
            ->select('tbl_jadwal_pertemuan.*', 'mp.bobot', 'mp.jenis_penilaian', 'mp.keterangan as keterangan_penilaian')
            ->leftJoin('tbl_jadwal_perkuliahan as jp', 'jp.id', '=', 'tbl_jadwal_pertemuan.jadwal_id')
            ->leftJoinSub($mp, 'mp', function ($join) {
                $join->on('mp.mata_kuliah_id', '=', 'jp.mata_kuliah_id')
                    ->on('mp.pertemuan', '=', 'tbl_jadwal_pertemuan.pertemuan');
            });
    }
}
