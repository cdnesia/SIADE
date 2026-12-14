<?php

namespace App\Http\Controllers;

use App\Models\PengaturanSimawa;
use Illuminate\Http\Request;

/**
 * Menu Pengaturan › Pengaturan SIMAWA: buka/tutup fitur portal mahasiswa (APP-SIMAWA).
 * Perubahan berlaku seketika — REST-API-SIMAWA membaca tabel ini di setiap request.
 */
class PengaturanSimawaController extends Controller
{
    public function index()
    {
        try {
            $transkrip = PengaturanSimawa::with('pengubah:id,name')->firstWhere('kunci', 'transkrip_tampil');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('dashboard')->with('error', '✕ Gagal memuat data. Periksa koneksi Anda.');
        }

        return view('pengaturan-simawa.index', [
            'transkrip_tampil' => ($transkrip->nilai ?? PengaturanSimawa::BAWAAN['transkrip_tampil']) === '1',
            'transkrip' => $transkrip,
        ]);
    }

    public function update(Request $request)
    {
        $valid = $request->validate(['transkrip_tampil' => 'required|in:0,1']);

        try {
            PengaturanSimawa::updateOrCreate(
                ['kunci' => 'transkrip_tampil'],
                ['nilai' => $valid['transkrip_tampil'], 'diubah_oleh' => $request->user()?->id],
            );
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', '✕ Gagal memperbarui data. Coba lagi.');
        }

        return redirect()->route('pengaturan-simawa.index')->with('success', '✓ Data berhasil diperbarui');
    }
}
