<?php

namespace App\Http\Controllers;

use App\Exports\NilaiKknTemplateExport;
use App\Imports\NilaiKknImport;
use App\Services\NilaiKknService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Menu Laporan › Import Nilai KKN: daftar peserta KKN (kontrak MK KKN) per tahun akademik,
 * unduh template berisi peserta, lalu unggah kembali → pratinjau perbandingan nilai → simpan.
 */
class NilaiKknController extends Controller
{
    private const SESI = 'import_nilai_kkn';

    private const MENIT_PRATINJAU = 60;

    public function __construct(protected NilaiKknService $kkn) {}

    public function index(Request $request)
    {
        $daftarTahunAkademik = DB::table('master_tahun_akademik')
            ->select('kode_tahun_akademik', 'nama_tahun_akademik', 'status')
            ->orderByDesc('kode_tahun_akademik')
            ->get()
            ->unique('kode_tahun_akademik')
            ->values();

        $pratinjau = $this->ambilPratinjau();
        $tahunAkademik = $pratinjau['tahun_akademik'] ?? $this->tahunAkademik($request, $daftarTahunAkademik);
        $prodi = $request->query('prodi') ?: null;
        $statusNilai = in_array($request->query('nilai'), ['sudah', 'belum'], true) ? $request->query('nilai') : null;
        $cari = trim((string) $request->query('cari', ''));
        $perHalaman = in_array((int) $request->query('per_halaman'), [10, 20, 50, 100], true) ? (int) $request->query('per_halaman') : 10;

        $hasil = $this->kkn->query($tahunAkademik, $prodi, $statusNilai, $cari)
            ->orderBy('ps.nama_program_studi_idn')
            ->orderBy('m.npm')
            ->paginate($perHalaman)
            ->withQueryString();

        // Jumlah peserta per opsi filter (select() mengganti kolom bawaan query)
        // (mengikuti filter lain yang aktif)
        $jumlahProdi = $this->kkn->query($tahunAkademik, null, $statusNilai)
            ->select(DB::raw('m.kode_program_studi, ps.nama_program_studi_idn, count(*) as jumlah'))
            ->groupBy('m.kode_program_studi', 'ps.nama_program_studi_idn')
            ->orderBy('ps.nama_program_studi_idn')
            ->get();
        $jumlahNilai = $this->kkn->query($tahunAkademik, $prodi)
            ->select(DB::raw('sum(coalesce(k.nilai_huruf, \'\') <> \'\') as sudah, sum(coalesce(k.nilai_huruf, \'\') = \'\') as belum'))
            ->first();

        return view('kkn.import-nilai', [
            'daftar_tahun_akademik' => $daftarTahunAkademik,
            'tahun_akademik' => $tahunAkademik,
            'prodi' => $prodi,
            'nilai' => $statusNilai,
            'cari' => $cari,
            'per_halaman' => $perHalaman,
            'hasil' => $hasil,
            'jumlah_prodi' => $jumlahProdi,
            'pratinjau' => $pratinjau,
            'jumlah_nilai' => ['sudah' => (int) $jumlahNilai->sudah, 'belum' => (int) $jumlahNilai->belum],
        ]);
    }

    /**
     * Unduh template Excel berisi peserta KKN tahun akademik (dan prodi) terpilih.
     */
    public function template(Request $request)
    {
        $request->validate([
            'tahun_akademik' => 'required|exists:master_tahun_akademik,kode_tahun_akademik',
            'prodi' => 'nullable|string',
        ]);

        $nama = 'template-nilai-kkn-' . $request->tahun_akademik . ($request->prodi ? '-' . $request->prodi : '') . '.xlsx';

        return Excel::download(new NilaiKknTemplateExport($request->tahun_akademik, $request->prodi ?: null), $nama);
    }

    /**
     * Langkah 1: baca file dan susun pratinjau (belum menyimpan apa pun).
     */
    public function pratinjau(Request $request)
    {
        $validator = validator($request->all(), [
            'tahun_akademik' => 'required|exists:master_tahun_akademik,kode_tahun_akademik',
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file.required' => 'Pilih file Excel terlebih dahulu.',
            'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
            'file.max' => 'Ukuran file maksimal 5 MB.',
        ]);
        if ($validator->fails()) {
            return back()->withErrors($validator)->with('error', '⚠ Periksa kembali isian form Anda.');
        }

        $kembali = redirect()->route('laporan-kkn.import-nilai', ['tahun_akademik' => $request->tahun_akademik]);
        $import = new NilaiKknImport($request->tahun_akademik);

        try {
            Excel::import($import, $request->file('file'));
        } catch (\Throwable $e) {
            report($e);

            return $kembali->with('error', '✕ File tidak dapat dibaca. Pastikan memakai template yang disediakan.');
        }

        if ($import->total > NilaiKknImport::MAKS_BARIS) {
            return $kembali->with('error', "✕ File berisi {$import->total} baris, maksimal " . NilaiKknImport::MAKS_BARIS . ' baris sekali import.');
        }

        if (!$import->baru && !$import->beda && !$import->sama) {
            return $kembali
                ->with('error', '✕ Tidak ada nilai yang bisa diimport dari file ini.')
                ->with('import_errors', $import->errors);
        }

        $this->hapusPratinjau();
        $kunci = 'import-nilai-kkn:' . Str::uuid();
        Cache::put($kunci, [
            'tahun_akademik' => $request->tahun_akademik,
            'nama_file' => $request->file('file')->getClientOriginalName(),
            'baru' => $import->baru,
            'beda' => $import->beda,
            'sama' => $import->sama,
            'errors' => $import->errors,
            'kosong' => $import->kosong,
        ], now()->addMinutes(self::MENIT_PRATINJAU));
        session([self::SESI => $kunci]);

        return $kembali->with('success', 'File terbaca. Periksa pratinjau, centang nilai yang ingin ditimpa, lalu klik Simpan.');
    }

    /**
     * Langkah 2: simpan pratinjau. Nilai yang sudah ada hanya ditimpa bila NPM-nya dicentang.
     */
    public function simpan(Request $request)
    {
        $pratinjau = $this->ambilPratinjau();
        if (!$pratinjau) {
            return redirect()->route('laporan-kkn.import-nilai')
                ->with('error', '✕ Pratinjau sudah kedaluwarsa. Silakan unggah ulang file.');
        }

        $kembali = redirect()->route('laporan-kkn.import-nilai', ['tahun_akademik' => $pratinjau['tahun_akademik']]);
        $npmTimpa = array_values(array_filter((array) $request->input('timpa', []), 'is_string'));

        try {
            $hasil = $this->kkn->simpan($pratinjau, $npmTimpa);
        } catch (\Throwable $e) {
            report($e);

            return $kembali->with('error', '✕ Gagal memperbarui data. Coba lagi.');
        }

        $this->hapusPratinjau();

        $ringkasan = array_filter([
            $hasil['diisi'] ? "{$hasil['diisi']} nilai baru diisi" : null,
            $hasil['ditimpa'] ? "{$hasil['ditimpa']} nilai ditimpa" : null,
            $hasil['dilewati'] ? "{$hasil['dilewati']} nilai lama dipertahankan" : null,
            count($pratinjau['sama']) ? count($pratinjau['sama']) . ' nilai sama dilewati' : null,
        ]);
        $berubah = $hasil['berubah']
            ? ['NPM berikut dilewati karena nilainya berubah sejak pratinjau dibuat: ' . implode(', ', $hasil['berubah'])]
            : [];

        if (!$hasil['diisi'] && !$hasil['ditimpa']) {
            return $kembali->with('error', '✕ Tidak ada nilai yang diubah' . ($ringkasan ? ': ' . implode(', ', $ringkasan) : '') . '.')
                ->with('import_errors', $berubah);
        }

        return $kembali->with('success', '✓ Data berhasil diperbarui: ' . implode(', ', $ringkasan) . '.')
            ->with('import_errors', $berubah);
    }

    public function batal()
    {
        $tahunAkademik = $this->ambilPratinjau()['tahun_akademik'] ?? null;
        $this->hapusPratinjau();

        return redirect()->route('laporan-kkn.import-nilai', array_filter(['tahun_akademik' => $tahunAkademik]));
    }

    private function ambilPratinjau(): ?array
    {
        $kunci = session(self::SESI);

        return $kunci ? Cache::get($kunci) : null;
    }

    private function hapusPratinjau(): void
    {
        if ($kunci = session()->pull(self::SESI)) {
            Cache::forget($kunci);
        }
    }

    /** Tahun akademik terpilih; bawaan = yang aktif, lalu yang terbaru. */
    private function tahunAkademik(Request $request, $daftar): string
    {
        $diminta = (string) $request->query('tahun_akademik', '');
        if ($diminta !== '' && $daftar->contains('kode_tahun_akademik', $diminta)) {
            return $diminta;
        }

        return (string) ($daftar->firstWhere('status', 'A')->kode_tahun_akademik ?? $daftar->first()->kode_tahun_akademik ?? '');
    }
}
