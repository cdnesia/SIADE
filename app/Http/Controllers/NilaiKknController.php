<?php

namespace App\Http\Controllers;

use App\Exports\NilaiKknTemplateExport;
use App\Imports\NilaiKknImport;
use App\Services\NilaiKknService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Menu Laporan › Import Nilai KKN: daftar peserta KKN (kontrak MK KKN) per tahun akademik,
 * unduh template berisi peserta, lalu unggah kembali untuk mengisi nilai KRS-nya.
 */
class NilaiKknController extends Controller
{
    public function __construct(protected NilaiKknService $kkn) {}

    public function index(Request $request)
    {
        $daftarTahunAkademik = DB::table('master_tahun_akademik')
            ->select('kode_tahun_akademik', 'nama_tahun_akademik', 'status')
            ->orderByDesc('kode_tahun_akademik')
            ->get()
            ->unique('kode_tahun_akademik')
            ->values();

        $tahunAkademik = $this->tahunAkademik($request, $daftarTahunAkademik);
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
     * Proses unggah nilai KKN ke KRS peserta pada tahun akademik terpilih.
     */
    public function import(Request $request)
    {
        $request->validate([
            'tahun_akademik' => 'required|exists:master_tahun_akademik,kode_tahun_akademik',
            'file' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ], [
            'file.required' => 'File Excel wajib dipilih.',
            'file.mimes' => 'File harus berformat .xlsx, .xls, atau .csv.',
        ]);

        $kembali = redirect()->route('laporan-kkn.import-nilai', ['tahun_akademik' => $request->tahun_akademik]);
        $import = new NilaiKknImport($request->tahun_akademik);

        try {
            DB::transaction(fn () => Excel::import($import, $request->file('file')));
        } catch (\Throwable $e) {
            report($e);

            return $kembali->with('error', '✕ Gagal memperbarui data. Coba lagi.');
        }

        $ringkasan = array_filter([
            $import->berhasil ? "{$import->berhasil} nilai diperbarui" : null,
            $import->sudahDinilai ? "{$import->sudahDinilai} peserta dilewati karena sudah punya nilai" : null,
            $import->kosong ? "{$import->kosong} baris nilainya kosong" : null,
            $import->errors ? count($import->errors) . ' baris dilewati' : null,
        ]);

        return $kembali
            ->with($import->berhasil ? 'success' : 'error', $import->berhasil
                ? '✓ Data berhasil diperbarui: ' . implode(', ', $ringkasan) . '.'
                : '✕ Tidak ada nilai yang diimport' . ($ringkasan ? ': ' . implode(', ', $ringkasan) : '') . '.')
            ->with('import_errors', $import->errors);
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
