<?php

namespace App\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Kirim data anggota (mahasiswa) SIADE ke OPAC perpustakaan (SLiMS).
 * Endpoint menerima array mahasiswa; OPAC yang menentukan insert/update berdasarkan NIM.
 */
class SinkronOpacService
{
    /** Jumlah mahasiswa per request ke OPAC */
    public const UKURAN_PAKET = 200;

    /** Batas mahasiswa sekali proses "sinkron semua sesuai filter" */
    public const MAKS_SEKALI_PROSES = 5000;

    public const STATUS = ['A' => 'Aktif', 'L' => 'Lulus', 'DO' => 'Drop Out', 'MD' => 'Mengundurkan Diri'];

    public function terkonfigurasi(): bool
    {
        return filled(config('services.slims.url')) && filled(config('services.slims.key'));
    }

    /**
     * Query mahasiswa + nama prodi sesuai filter halaman.
     */
    public function query(?string $prodi, ?string $angkatan, ?string $status, string $cari = ''): Builder
    {
        return DB::table('master_mahasiswa as m')
            ->leftJoin('master_program_studi as p', 'p.kode_program_studi', '=', 'm.kode_program_studi')
            ->select([
                'm.id', 'm.npm', 'm.nama_mahasiswa', 'm.jenis_kelamin', 'm.tanggal_lahir', 'm.email',
                'm.handphone', 'm.telepon', 'm.tahun_angkatan', 'm.status', 'm.kode_program_studi',
                'p.nama_program_studi_idn',
            ])
            ->when($prodi, fn ($q) => $q->where('m.kode_program_studi', $prodi))
            ->when($angkatan, fn ($q) => $q->where('m.tahun_angkatan', $angkatan))
            ->when($status, fn ($q) => $q->where('m.status', $status))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('m.npm', 'like', "%{$cari}%")
                ->orWhere('m.nama_mahasiswa', 'like', "%{$cari}%")));
    }

    /**
     * Kirim mahasiswa ke OPAC per paket. Mengembalikan rekap balasan member_sync.php:
     * ['inserted' => int, 'updated' => int, 'failed' => [['nim' => ..., 'error' => ...], ...]].
     * Melempar exception bila salah satu paket gagal (paket sebelumnya tetap sudah tersimpan di OPAC).
     */
    public function kirim(Collection $mahasiswa): array
    {
        $rekap = ['inserted' => 0, 'updated' => 0, 'failed' => []];

        foreach ($mahasiswa->chunk(self::UKURAN_PAKET) as $paket) {
            $balasan = Http::withHeaders(['X-API-Key' => config('services.slims.key')])
                ->acceptJson()
                ->timeout(120) // member_sync.php meng-hash password tiap baris, 200 baris bisa ±20 detik
                ->post(config('services.slims.url'), $paket->map(fn ($m) => $this->payload($m))->values())
                ->throw();

            if (($balasan->json('status')) !== 'ok') {
                // Contoh: skrip member_sync.php error PHP sehingga yang terkirim HTML, bukan JSON
                $isi = trim(preg_replace('/\s+/', ' ', strip_tags($balasan->body())));
                throw new \RuntimeException('balasan OPAC bukan JSON yang dikenali: ' . mb_substr($isi, 0, 150));
            }
            $balasan = $balasan->json();

            $rekap['inserted'] += (int) ($balasan['inserted'] ?? 0);
            $rekap['updated'] += (int) ($balasan['updated'] ?? 0);
            array_push($rekap['failed'], ...($balasan['failed'] ?? []));
        }

        return $rekap;
    }

    private function payload(object $m): array
    {
        return [
            'nim' => $m->npm,
            'nama' => $m->nama_mahasiswa,
            'jk' => $m->jenis_kelamin,
            'tgl_lahir' => $m->tanggal_lahir ? substr((string) $m->tanggal_lahir, 0, 10) : null,
            'email' => $m->email,
            'hp' => $m->handphone ?: $m->telepon,
            'prodi' => $m->nama_program_studi_idn,
        ];
    }
}
