<?php

namespace App\Imports;

use App\Services\NilaiKknService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Import nilai KKN ke tbl_mahasiswa_krs untuk satu tahun akademik.
 * Hanya mahasiswa yang sudah kontrak (KRS disetujui PA) MK KKN pada tahun akademik itu yang diproses;
 * baris lain dilewati dan dilaporkan. Kolom yang dibaca: npm, nilai_angka (kolom lain hanya informasi).
 *
 * Yang diubah HANYA baris KRS mata kuliah KKN yang belum dinilai (nilai_huruf kosong).
 * Nilai KKN yang sudah ada tidak ditimpa, dan KRS mata kuliah lain tidak pernah disentuh.
 */
class NilaiKknImport implements ToCollection, WithHeadingRow
{
    /** @var string[] */
    public array $errors = [];

    public int $berhasil = 0;

    public int $kosong = 0;

    /** Peserta yang dilewati karena nilai KKN-nya sudah ada. */
    public int $sudahDinilai = 0;

    public function __construct(private string $kodeTahunAkademik) {}

    public function collection(Collection $rows)
    {
        // Peserta KKN tahun akademik ini, dikelompokkan per NPM (bisa >1 baris KRS bila MK KKN dobel)
        $peserta = app(NilaiKknService::class)->query($this->kodeTahunAkademik)->get()->groupBy('npm');

        // Skala nilai per prodi, sekali ambil
        $skala = DB::table('master_skala_nilai')->orderByDesc('nilai_mulai')->get()->groupBy('kode_program_studi');

        $sudahDiproses = [];

        foreach ($rows as $index => $row) {
            $baris = $index + 2; // +1 baris judul, +1 karena index mulai 0

            $npm = $row['npm'] ?? '';
            // NPM yang terbaca sebagai angka (sel Excel bertipe number) jangan jadi notasi ilmiah
            $npm = is_float($npm) ? number_format($npm, 0, '', '') : trim((string) $npm);
            $nilaiAngka = $row['nilai_angka'] ?? null;
            $nilaiAngka = is_string($nilaiAngka) ? str_replace(',', '.', trim($nilaiAngka)) : $nilaiAngka;

            if ($npm === '' && ($nilaiAngka === null || $nilaiAngka === '')) {
                continue; // baris kosong
            }

            if ($npm === '') {
                $this->errors[] = "Baris {$baris}: kolom npm wajib diisi";
                continue;
            }

            if ($nilaiAngka === null || $nilaiAngka === '') {
                $this->kosong++; // nilai belum diisi di template — dilewati tanpa error
                continue;
            }

            if (!is_numeric($nilaiAngka) || $nilaiAngka < 0 || $nilaiAngka > 100) {
                $this->errors[] = "Baris {$baris}: nilai_angka NPM {$npm} harus berupa angka 0-100";
                continue;
            }

            if (isset($sudahDiproses[$npm])) {
                $this->errors[] = "Baris {$baris}: NPM {$npm} sudah ada di baris {$sudahDiproses[$npm]}, baris ini dilewati";
                continue;
            }

            $krs = $peserta->get($npm);
            if (!$krs) {
                $this->errors[] = "Baris {$baris}: NPM {$npm} tidak kontrak KKN pada tahun akademik {$this->kodeTahunAkademik}";
                continue;
            }

            // Hanya KRS KKN yang belum dinilai; yang sudah punya nilai dibiarkan
            $belumDinilai = $krs->filter(fn ($k) => blank($k->nilai_huruf));
            if ($belumDinilai->isEmpty()) {
                $sudahDiproses[$npm] = $baris;
                $this->sudahDinilai++;
                continue;
            }

            $nilaiAngka = round((float) $nilaiAngka, 2);
            $prodi = $krs->first()->kode_program_studi;
            $skalaNilai = ($skala[$prodi] ?? collect())
                ->first(fn ($s) => $nilaiAngka >= (float) $s->nilai_mulai && $nilaiAngka <= (float) $s->nilai_sampai);

            if (!$skalaNilai) {
                $this->errors[] = "Baris {$baris}: skala nilai untuk angka {$nilaiAngka} tidak ditemukan pada prodi NPM {$npm}";
                continue;
            }

            DB::table('tbl_mahasiswa_krs')
                ->whereIn('id', $belumDinilai->pluck('id'))
                // pengaman: jangan timpa bila sementara itu sudah dinilai dari tempat lain
                ->where(fn ($q) => $q->whereNull('nilai_huruf')->orWhere('nilai_huruf', ''))
                ->update([
                    'nilai_angka' => $nilaiAngka,
                    'nilai_huruf' => $skalaNilai->nama,
                    'nilai_bobot' => $skalaNilai->bobot,
                    'lulus' => $skalaNilai->lulus,
                    'updated_at' => now(),
                ]);

            $sudahDiproses[$npm] = $baris;
            $this->berhasil++;
        }
    }
}
