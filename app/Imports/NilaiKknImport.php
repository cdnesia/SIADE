<?php

namespace App\Imports;

use App\Services\NilaiKknService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

/**
 * Membaca file nilai KKN satu tahun akademik dan menyusun pratinjau, TANPA menulis ke database.
 * Kolom yang dibaca: npm, nilai_angka (kolom lain hanya informasi).
 *
 * Hasil per peserta:
 *  - baru : nilai KKN belum ada → akan diisi
 *  - beda : nilai KKN sudah ada dan berbeda → hanya ditimpa bila dicentang pengguna
 *  - sama : nilai KKN sudah ada dan sama → dilewati
 * Penyimpanan dilakukan NilaiKknService::simpan(), hanya pada baris KRS mata kuliah KKN.
 */
class NilaiKknImport implements ToCollection, WithHeadingRow
{
    public const MAKS_BARIS = 3000;

    /** @var array<int, array> */
    public array $baru = [];

    /** @var array<int, array> */
    public array $beda = [];

    /** @var array<int, array> */
    public array $sama = [];

    /** @var string[] */
    public array $errors = [];

    public int $kosong = 0;

    public int $total = 0;

    public function __construct(private string $kodeTahunAkademik) {}

    public function collection(Collection $rows)
    {
        $this->total = $rows->count();
        if ($this->total > self::MAKS_BARIS) {
            return;
        }

        // Peserta KKN tahun akademik ini, per NPM (bisa >1 baris KRS bila MK KKN dobel)
        $peserta = app(NilaiKknService::class)->query($this->kodeTahunAkademik)->get()->groupBy('npm');

        // Skala nilai per prodi, sekali ambil
        $skala = DB::table('master_skala_nilai')->orderByDesc('nilai_mulai')->get()->groupBy('kode_program_studi');

        $sudahDibaca = [];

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
                $this->kosong++; // nilai belum diisi di template, dilewati tanpa error
                continue;
            }

            if (!is_numeric($nilaiAngka) || $nilaiAngka < 0 || $nilaiAngka > 100) {
                $this->errors[] = "Baris {$baris}: nilai_angka NPM {$npm} harus berupa angka 0-100";
                continue;
            }

            if (isset($sudahDibaca[$npm])) {
                $this->errors[] = "Baris {$baris}: NPM {$npm} sudah ada di baris {$sudahDibaca[$npm]}, baris ini dilewati";
                continue;
            }

            $krs = $peserta->get($npm);
            if (!$krs) {
                $this->errors[] = "Baris {$baris}: NPM {$npm} tidak kontrak KKN pada tahun akademik {$this->kodeTahunAkademik}";
                continue;
            }

            $nilaiAngka = round((float) $nilaiAngka, 2);
            $pertama = $krs->first();
            $skalaNilai = ($skala[$pertama->kode_program_studi] ?? collect())
                ->first(fn ($s) => $nilaiAngka >= (float) $s->nilai_mulai && $nilaiAngka <= (float) $s->nilai_sampai);

            if (!$skalaNilai) {
                $this->errors[] = "Baris {$baris}: skala nilai untuk angka {$nilaiAngka} tidak ditemukan pada prodi NPM {$npm}";
                continue;
            }

            $sudahDibaca[$npm] = $baris;
            $terisi = $krs->filter(fn ($k) => filled($k->nilai_huruf));
            $lama = $terisi->first();

            $item = [
                'baris' => $baris,
                'npm' => $npm,
                'nama' => $pertama->nama_mahasiswa,
                'prodi' => $pertama->nama_program_studi_idn ?? $pertama->kode_program_studi,
                // baris KRS KKN yang belum dinilai (selalu diisi) dan yang sudah dinilai (hanya bila dicentang)
                'id_kosong' => $krs->filter(fn ($k) => blank($k->nilai_huruf))->pluck('id')->values()->all(),
                'id_terisi' => $terisi->pluck('id')->values()->all(),
                'lama' => $lama ? [
                    'angka' => (float) $lama->nilai_angka,
                    'huruf' => $lama->nilai_huruf,
                    'lulus' => $lama->lulus,
                ] : null,
                'baru' => [
                    'angka' => $nilaiAngka,
                    'huruf' => $skalaNilai->nama,
                    'bobot' => (float) $skalaNilai->bobot,
                    'lulus' => $skalaNilai->lulus,
                ],
            ];

            if (!$lama) {
                $this->baru[] = $item;
            } elseif ($terisi->every(fn ($k) => (float) $k->nilai_angka === $nilaiAngka && $k->nilai_huruf === $skalaNilai->nama)) {
                $this->sama[] = $item;
            } else {
                $this->beda[] = $item;
            }
        }
    }
}
