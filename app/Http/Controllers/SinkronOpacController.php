<?php

namespace App\Http\Controllers;

use App\Models\Prodi;
use App\Services\SinkronOpacService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Menu Data Mahasiswa › Sinkron OPAC: kirim data mahasiswa ke OPAC perpustakaan (SLiMS)
 * sebagai anggota, bisa per mahasiswa yang dicentang atau semua sesuai filter.
 */
class SinkronOpacController extends Controller
{
    public function __construct(protected SinkronOpacService $opac) {}

    public function index(Request $request)
    {
        $f = $this->filter($request);
        $perHalaman = in_array((int) $request->query('per_halaman'), [10, 20, 50, 100], true) ? (int) $request->query('per_halaman') : 10;

        $hasil = $this->opac->query($f['prodi'], $f['angkatan'], $f['status'], $f['cari'])
            ->orderByDesc('m.tahun_angkatan')
            ->orderBy('m.npm')
            ->paginate($perHalaman)
            ->withQueryString();

        // Jumlah mahasiswa per opsi filter (mengikuti filter lain yang aktif)
        $jumlah = fn (string $kolom, array $kecuali) => DB::table('master_mahasiswa')
            ->when(!in_array('prodi', $kecuali) && $f['prodi'], fn ($q) => $q->where('kode_program_studi', $f['prodi']))
            ->when(!in_array('angkatan', $kecuali) && $f['angkatan'], fn ($q) => $q->where('tahun_angkatan', $f['angkatan']))
            ->when(!in_array('status', $kecuali) && $f['status'], fn ($q) => $q->where('status', $f['status']))
            ->selectRaw("{$kolom}, count(*) as jumlah")
            ->groupBy($kolom)
            ->pluck('jumlah', $kolom);

        return view('mahasiswa.sinkron-opac', [
            ...$f,
            'hasil' => $hasil,
            'per_halaman' => $perHalaman,
            'daftar_prodi' => Prodi::orderBy('nama_program_studi_idn')->get(['kode_program_studi', 'nama_program_studi_idn']),
            'jumlah_prodi' => $jumlah('kode_program_studi', ['prodi']),
            'jumlah_angkatan' => $jumlah('tahun_angkatan', ['angkatan'])->sortKeysDesc(),
            'jumlah_status' => $jumlah('status', ['status']),
            'daftar_status' => SinkronOpacService::STATUS,
            'terkonfigurasi' => $this->opac->terkonfigurasi(),
            'maks_sekali_proses' => SinkronOpacService::MAKS_SEKALI_PROSES,
        ]);
    }

    /**
     * mode=terpilih → kirim npm[] yang dicentang; mode=filter → kirim semua hasil filter.
     */
    public function sinkron(Request $request)
    {
        $kembali = redirect()->route('mahasiswa.sinkron-opac', $request->only('prodi', 'angkatan', 'status', 'cari', 'per_halaman', 'page'));

        if (!$this->opac->terkonfigurasi()) {
            return $kembali->with('error', '✕ OPAC belum dikonfigurasi (SLIMS_URL / SLIMS_KEY di .env).');
        }

        $validator = validator($request->all(), [
            'mode' => 'required|in:terpilih,filter',
            'npm' => 'required_if:mode,terpilih|array|max:100',
            'npm.*' => 'string|max:20',
        ], ['npm.required_if' => 'Pilih minimal satu mahasiswa.']);
        if ($validator->fails()) {
            return $kembali->with('error', '⚠ ' . $validator->errors()->first());
        }

        $f = $this->filter($request);
        $query = $this->opac->query($f['prodi'], $f['angkatan'], $f['status'], $f['cari']);
        if ($request->input('mode') === 'terpilih') {
            $query = $this->opac->query(null, null, null)->whereIn('m.npm', array_unique($request->input('npm')));
        }

        $total = (clone $query)->count();
        if ($total === 0) {
            return $kembali->with('error', '⚠ Tidak ada mahasiswa yang bisa dikirim.');
        }
        if ($total > SinkronOpacService::MAKS_SEKALI_PROSES) {
            return $kembali->with('error', '⚠ Maksimal ' . number_format(SinkronOpacService::MAKS_SEKALI_PROSES, 0, ',', '.')
                . " mahasiswa sekali proses ({$total} hasil filter). Persempit filter prodi/angkatan.");
        }

        @set_time_limit(300);
        try {
            $rekap = $this->opac->kirim($query->orderBy('m.npm')->get());
        } catch (\Illuminate\Http\Client\RequestException $e) {
            report($e);
            $kode = $e->response->status();
            $alasan = match (true) {
                $kode === 404 => 'endpoint OPAC tidak ditemukan, periksa SLIMS_URL',
                in_array($kode, [401, 403]) => 'API key ditolak OPAC, periksa SLIMS_KEY',
                default => "OPAC membalas HTTP {$kode}",
            };

            return $kembali->with('error', "✕ Gagal sinkron ke OPAC ({$alasan}).");
        } catch (\RuntimeException $e) {
            report($e);

            return $kembali->with('error', "✕ Gagal sinkron ke OPAC ({$e->getMessage()}).");
        } catch (\Throwable $e) {
            report($e);

            return $kembali->with('error', '✕ Gagal sinkron ke OPAC. Periksa koneksi Anda.');
        }

        $berhasil = $rekap['inserted'] + $rekap['updated'];
        $gagal = collect($rekap['failed'])->map(fn ($f) => ($f['nim'] ?? '?') . ' (' . ($f['error'] ?? 'gagal') . ')');
        $rincianGagal = $gagal->take(3)->implode(', ') . ($gagal->count() > 3 ? ', ...' : '');

        if ($berhasil === 0 && $gagal->isNotEmpty()) {
            return $kembali->with('error', "✕ Gagal sinkron ke OPAC: {$rincianGagal}");
        }

        $pesan = "✓ {$berhasil} mahasiswa berhasil disinkron ke OPAC ({$rekap['inserted']} baru, {$rekap['updated']} diperbarui)";
        if ($gagal->isNotEmpty()) {
            $pesan .= ", {$gagal->count()} gagal: {$rincianGagal}";
        }

        return $kembali->with('success', $pesan);
    }

    private function filter(Request $request): array
    {
        $status = $request->has('status') ? (string) $request->input('status') : 'A';

        return [
            'prodi' => $request->filled('prodi') ? (string) $request->input('prodi') : null,
            'angkatan' => $request->filled('angkatan') ? (string) $request->input('angkatan') : null,
            'status' => array_key_exists($status, SinkronOpacService::STATUS) ? $status : null,
            'cari' => trim((string) $request->input('cari', '')),
        ];
    }
}
