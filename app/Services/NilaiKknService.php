<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Peserta KKN = mahasiswa yang punya KRS mata kuliah KKN pada tahun akademik tertentu.
 *
 * Mata kuliah dianggap KKN bila jenis_matakuliah_id = 9 (KKN / Pengabdian Masyarakat).
 * Karena belum semua kurikulum mengisi jenis MK, nama/kode MK juga dipakai sebagai cadangan.
 * KRS belum dinilai ditandai nilai_huruf kosong (nilai_angka biasanya 0, bukan NULL).
 * Hanya KRS yang sudah disetujui PA. KRS terhubung ke MK lewat mata_kuliah_id (KRS tanpa jadwal) atau lewat jadwal perkuliahan.
 */
class NilaiKknService
{
    public const JENIS_MK_KKN = 9;

    public function query(string $kodeTahunAkademik, ?string $prodi = null, ?string $statusNilai = null, string $cari = ''): Builder
    {
        return DB::table('tbl_mahasiswa_krs as k')
            ->leftJoin('tbl_jadwal_perkuliahan as j', 'k.jadwal_id', '=', 'j.id')
            ->join('master_kurikulum_matakuliah as mk', 'mk.id', '=', DB::raw('COALESCE(NULLIF(k.mata_kuliah_id, 0), j.mata_kuliah_id)'))
            ->join('master_mahasiswa as m', 'm.npm', '=', 'k.npm')
            ->leftJoin('master_program_studi as ps', 'ps.kode_program_studi', '=', 'm.kode_program_studi')
            ->where('k.kode_tahun_akademik', $kodeTahunAkademik)
            ->where('k.persetujuan_pa', 'Y') // hanya KRS yang sudah disetujui PA yang dihitung kontrak
            ->where(fn ($q) => $this->filterMkKkn($q))
            ->when($prodi, fn ($q) => $q->where('m.kode_program_studi', $prodi))
            ->when($statusNilai === 'sudah', fn ($q) => $q->where('k.nilai_huruf', '<>', ''))
            ->when($statusNilai === 'belum', fn ($q) => $q->where(fn ($w) => $w->whereNull('k.nilai_huruf')->orWhere('k.nilai_huruf', '')))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('m.npm', 'like', "%{$cari}%")
                ->orWhere('m.nama_mahasiswa', 'like', "%{$cari}%")))
            ->select(
                'k.id', 'k.npm', 'k.kode_tahun_akademik', 'k.nilai_angka', 'k.nilai_huruf', 'k.nilai_bobot', 'k.lulus',
                'k.persetujuan_pa', 'm.nama_mahasiswa', 'm.kode_program_studi', 'm.tahun_angkatan', 'ps.nama_program_studi_idn',
                'mk.kode_mata_kuliah', 'mk.nama_mata_kuliah_idn', 'mk.sks_mata_kuliah', 'j.kelompok'
            );
    }

    /** Kondisi "mata kuliah ini KKN" pada alias tabel mk. */
    public function filterMkKkn($q)
    {
        return $q->where('mk.jenis_matakuliah_id', self::JENIS_MK_KKN)
            ->orWhere('mk.kode_mata_kuliah', 'like', 'KKN%')
            ->orWhere('mk.nama_mata_kuliah_idn', 'like', '%kuliah kerja nyata%')
            ->orWhere('mk.nama_mata_kuliah_idn', 'KKN');
    }
}
