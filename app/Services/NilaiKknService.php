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

    /**
     * Simpan hasil pratinjau import (lihat NilaiKknImport).
     *  - Baris KRS KKN yang belum dinilai selalu diisi.
     *  - Baris KRS KKN yang sudah dinilai hanya ditimpa bila NPM-nya ada di $npmTimpa (dicentang pengguna).
     * Hanya id KRS KKN hasil pratinjau yang disentuh. Bila nilainya berubah sejak pratinjau dibuat
     * (mis. dinilai dosen), baris itu dilewati agar tidak menimpa perubahan orang lain.
     *
     * @return array{diisi:int, ditimpa:int, dilewati:int, berubah:string[]}
     */
    public function simpan(array $pratinjau, array $npmTimpa): array
    {
        $npmTimpa = array_flip($npmTimpa);
        $hasil = ['diisi' => 0, 'ditimpa' => 0, 'dilewati' => 0, 'berubah' => []];

        DB::transaction(function () use ($pratinjau, $npmTimpa, &$hasil) {
            foreach (['baru', 'beda', 'sama'] as $kelompok) {
                foreach ($pratinjau[$kelompok] as $item) {
                    $nilai = [
                        'nilai_angka' => $item['baru']['angka'],
                        'nilai_huruf' => $item['baru']['huruf'],
                        'nilai_bobot' => $item['baru']['bobot'],
                        'lulus' => $item['baru']['lulus'],
                        'updated_at' => now(),
                    ];

                    $diisi = $item['id_kosong'] ? DB::table('tbl_mahasiswa_krs')
                        ->whereIn('id', $item['id_kosong'])
                        ->where(fn ($q) => $q->whereNull('nilai_huruf')->orWhere('nilai_huruf', ''))
                        ->update($nilai) : 0;

                    $ditimpa = 0;
                    if ($kelompok === 'beda' && isset($npmTimpa[$item['npm']])) {
                        // Timpa hanya bila nilai lama masih sama seperti saat pratinjau
                        $ditimpa = DB::table('tbl_mahasiswa_krs')
                            ->whereIn('id', $item['id_terisi'])
                            ->where('nilai_huruf', $item['lama']['huruf'])
                            ->where('nilai_angka', $item['lama']['angka'])
                            ->update($nilai);
                        if ($ditimpa < count($item['id_terisi'])) {
                            $hasil['berubah'][] = $item['npm'];
                        }
                    } elseif ($kelompok === 'beda') {
                        $hasil['dilewati']++;
                    }

                    if ($item['id_kosong'] && $diisi < count($item['id_kosong'])) {
                        $hasil['berubah'][] = $item['npm'];
                    }

                    if ($ditimpa) {
                        $hasil['ditimpa']++;
                    } elseif ($diisi) {
                        $hasil['diisi']++;
                    }
                }
            }
        });

        $hasil['berubah'] = array_values(array_unique($hasil['berubah']));

        return $hasil;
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
