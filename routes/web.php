<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\Feeder\BiodataMahasiswaController;
use App\Http\Controllers\Feeder\CekMahasiswaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ImportMahasiswaBaruController;
use App\Http\Controllers\JadwalDosenController;
use App\Http\Controllers\KalenderAkademikController;
use App\Http\Controllers\KegiatanMahasiswaController;
use App\Http\Controllers\kipk\CekKhsMahasiswa;
use App\Http\Controllers\KurikulumController;
use App\Http\Controllers\KurikulumMataKuliahController;
use App\Http\Controllers\LaporanKKN;
use App\Http\Controllers\LaporanKKNController;
use App\Http\Controllers\NilaiKknController;
use App\Http\Controllers\LaporanPenerimaBeasiswaController;
use App\Http\Controllers\LembagaBeasiswaController;
use App\Http\Controllers\MahasiswaBaruController;
use App\Http\Controllers\MahasiswaController;
use App\Http\Controllers\MahasiswaPTRPLController;
use App\Http\Controllers\MatakuliahDobelController;
use App\Http\Controllers\PencarianPendaftarController;
use App\Http\Controllers\PengaturanSimawaController;
use App\Http\Controllers\PenerimaBeasiswaController;
use App\Http\Controllers\PermissionsController;
use App\Http\Controllers\RolesController;
use App\Http\Controllers\SinkronOpacController;
use App\Http\Controllers\SinkronPembayaranController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\SyncMahasiswaController;
use App\Http\Controllers\TahunAkademikController;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\VerifikasiBeasiswaController;
use App\Http\Controllers\WisudaRekapController;
use App\Http\Controllers\WisudaRplController;
use App\Http\Controllers\WisudaTranskripController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/login', 301);
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'checkPermission'])->group(function () {
    Route::get('/dashboard', [HomeController::class, 'index'])->name('dashboard');

    Route::get('mahasiswa/sync', [SyncMahasiswaController::class, 'index'])->name('mahasiswa.sync');
    Route::post('mahasiswa/sync/import', [SyncMahasiswaController::class, 'import'])->name('mahasiswa.sync.import');
    Route::put('mahasiswa/sync/{nomor}', [SyncMahasiswaController::class, 'update'])->name('mahasiswa.sync.update');
    Route::post('mahasiswa/sync/{nomor}/generate-nim', [SyncMahasiswaController::class, 'generateNim'])->name('mahasiswa.sync.generate-nim');
    Route::get('mahasiswa/sinkron-opac', [SinkronOpacController::class, 'index'])->name('mahasiswa.sinkron-opac');
    Route::post('mahasiswa/sinkron-opac', [SinkronOpacController::class, 'sinkron'])->name('mahasiswa.sinkron-opac.proses');
    Route::post('mahasiswa/krs/{npm}/create', [MahasiswaController::class, 'krsCreate'])->name('mahasiswa.krs.create');
    Route::post('mahasiswa/detail/krs/{id}', [MahasiswaController::class, 'krs'])->name('mahasiswa.detail.krs');
    Route::post('mahasiswa/detail/krs/{id}/edit', [MahasiswaController::class, 'krsEdit'])->name('mahasiswa.detail.krs.edit');
    Route::delete('mahasiswa/detail/krs/{id}/destroy', [MahasiswaController::class, 'krsDestroy'])->name('mahasiswa.detail.krs.destroy');
    Route::post('mahasiswa/khs/{id}/update-nilai', [MahasiswaController::class, 'khsUpdateNilai'])->name('mahasiswa.khs.update-nilai');
    Route::post('mahasiswa/detail/akm/{npm}/update', [MahasiswaController::class, 'akmUpdateStatus'])->name('mahasiswa.detail.akm.update');
    Route::get('mahasiswa/detail/khs/{id}', [MahasiswaController::class, 'khs'])->name('mahasiswa.detail.khs');
    Route::get('mahasiswa/khs/{npm}/{periode}/cetak', [MahasiswaController::class, 'cetakKhs'])->name('mahasiswa.khs.cetak');
    Route::get('mahasiswa/krs/{npm}/{periode}/cetak', [MahasiswaController::class, 'cetakKrs'])->name('mahasiswa.krs.cetak');
    Route::put('mahasiswa/{id}/pa', [MahasiswaController::class, 'updatePa'])->name('mahasiswa.pa.update');
    Route::put('mahasiswa/{id}/kelas', [MahasiswaController::class, 'updateKelas'])->name('mahasiswa.kelas.update');
    Route::resource('mahasiswa', MahasiswaController::class);
    Route::resource('mahasiswa-ptrpl', MahasiswaPTRPLController::class)->only('index');
    Route::get('mahasiswa-ptrpl/import', [MahasiswaPTRPLController::class, 'importForm'])->name('mahasiswa-ptrpl.import');
    Route::post('mahasiswa-ptrpl/import', [MahasiswaPTRPLController::class, 'importStore'])->name('mahasiswa-ptrpl.import.store');
    Route::get('mahasiswa-ptrpl/import/template', [MahasiswaPTRPLController::class, 'downloadTemplate'])->name('mahasiswa-ptrpl.import.template');

    Route::resource('tahun-akademik', TahunAkademikController::class)->except('show');
    Route::resource('kalender-akademik', KalenderAkademikController::class)->except('show');
    Route::resource('kegiatan-mahasiswa', KegiatanMahasiswaController::class)->except('show');
    Route::resource('jadwal-dosen', JadwalDosenController::class)->only('index');
    Route::prefix('perkuliahan/mk-dobel')->name('mk-dobel.')->group(function () {
        Route::get('/', [MatakuliahDobelController::class, 'index'])->name('index');
        Route::put('/{krs}', [MatakuliahDobelController::class, 'update'])->whereNumber('krs')->name('update');
        Route::delete('/{krs}', [MatakuliahDobelController::class, 'destroy'])->whereNumber('krs')->name('destroy');
    });

    Route::resource('lembaga-beasiswa', LembagaBeasiswaController::class)->except('show');
    Route::resource('penerima-beasiswa', PenerimaBeasiswaController::class)->except('show');
    Route::get('penerima-beasiswa/import', [PenerimaBeasiswaController::class, 'importForm'])->name('penerima-beasiswa.import');
    Route::post('penerima-beasiswa/import', [PenerimaBeasiswaController::class, 'importStore'])->name('penerima-beasiswa.import.store');
    Route::get('penerima-beasiswa/import/template', [PenerimaBeasiswaController::class, 'downloadTemplate'])->name('penerima-beasiswa.import.template');
    Route::resource('verifikasi-beasiswa', VerifikasiBeasiswaController::class)->only('index', 'store');
    Route::resource('laporan-penerima-beasiswa', LaporanPenerimaBeasiswaController::class)->only('index');

    Route::get('pengaturan-simawa', [PengaturanSimawaController::class, 'index'])->name('pengaturan-simawa.index');
    Route::put('pengaturan-simawa', [PengaturanSimawaController::class, 'update'])->name('pengaturan-simawa.update');

    Route::resource('users', UsersController::class)->except('show');
    Route::resource('roles', RolesController::class)->except('show');
    Route::resource('permissions', PermissionsController::class)->only('index', 'create', 'store', 'destroy');

    Route::get('/master/sync/index', [SyncController::class, 'index'])->name('master.sync.index');
    Route::get('/master/sync/prodi', [SyncController::class, 'prodi'])->name('master.sync.prodi');
    Route::get('/master/sync/fakultas', [SyncController::class, 'fakultas'])->name('master.sync.fakultas');
    Route::get('/master/sync/jenis-matakuliah', [SyncController::class, 'jenisMataKuliah'])->name('master.sync.jenis-matakuliah');
    Route::get('/master/sync/kurikulum', [SyncController::class, 'kurikulum'])->name('master.sync.kurikulum');
    Route::get('/master/sync/kurikulum-prodi', [SyncController::class, 'kurikulumProdi'])->name('master.sync.kurikulum-prodi');
    Route::get('/master/sync/kurikulum-mata-kuliah', [SyncController::class, 'kurikulumMataKuliah'])->name('master.sync.kurikulum-mata-kuliah');
    Route::get('/master/sync/skala-nilai', [SyncController::class, 'skalaNilai'])->name('master.sync.skala-nilai');
    Route::get('/master/sync/krs', [SyncController::class, 'krs'])->name('master.sync.krs');
    Route::get('/master/sync/tahun-akademik', [SyncController::class, 'tahunAkademik'])->name('master.sync.tahun-akademik');
    Route::get('/master/sync/jadwal-perkuliahan', [SyncController::class, 'jadwalPerkuliahan'])->name('master.sync.jadwal-perkuliahan');
    Route::get('/master/sync/penerima-beasiswa', [SyncController::class, 'penerimaBeasiswa'])->name('master.sync.penerima-beasiswa');
    Route::get('/master/sync/jadwal-pertemuan', [SyncController::class, 'jadwalPertemuan'])->name('master.sync.jadwal-pertemuan');
    Route::get('/master/sync/jadwal-pertemuan-absensi', [SyncController::class, 'jadwalPertemuanAbsensi'])->name('master.sync.jadwal-pertemuan-absensi');

    Route::prefix('kipk')->name('kipk.')->group(function () {
        Route::get('/', [CekKhsMahasiswa::class, 'index'])->name('index');
        Route::post('/', [CekKhsMahasiswa::class, 'store'])->name('store');
        Route::get('/{npm}', [CekKhsMahasiswa::class, 'show'])->name('show');
        Route::get('/{npm}/cetak/{periode}', [CekKhsMahasiswa::class, 'khsCetak'])->name('khs-cetak');
    });

    Route::prefix('laporan-kkn')->name('laporan-kkn.')->group(function () {
        Route::get('/', [LaporanKKNController::class, 'index'])->name('index');
        Route::get('/import-nilai', [NilaiKknController::class, 'index'])->name('import-nilai');
        Route::get('/import-nilai/template', [NilaiKknController::class, 'template'])->name('import-nilai.template');
        Route::post('/import-nilai/pratinjau', [NilaiKknController::class, 'pratinjau'])->name('import-nilai.pratinjau');
        Route::post('/import-nilai', [NilaiKknController::class, 'simpan'])->name('import-nilai.proses');
        Route::post('/import-nilai/batal', [NilaiKknController::class, 'batal'])->name('import-nilai.batal');
        Route::get('/{id}/edit', [LaporanKKNController::class, 'edit'])->name('edit');
        Route::put('/{id}', [LaporanKKNController::class, 'update'])->name('update');
    });

    Route::prefix('mahasiswa-baru')->name('mahasiswa-baru.')->group(function () {
        Route::get('/', [MahasiswaBaruController::class, 'index'])->name('index');
        Route::get('/export', [MahasiswaBaruController::class, 'export'])->name('export');
        Route::get('/pencarian', [PencarianPendaftarController::class, 'index'])->name('pencarian');
        Route::post('/pencarian/generate-nim', [PencarianPendaftarController::class, 'generateNim'])->name('pencarian.generate-nim');
        Route::get('/sinkron-pembayaran', [SinkronPembayaranController::class, 'index'])->name('sinkron-pembayaran');
        Route::post('/sinkron-pembayaran', [SinkronPembayaranController::class, 'sinkron'])->name('sinkron-pembayaran.proses');
        Route::get('/import', [ImportMahasiswaBaruController::class, 'index'])->name('import');
        Route::get('/import/template', [ImportMahasiswaBaruController::class, 'template'])->name('import.template');
        Route::post('/import/preview', [ImportMahasiswaBaruController::class, 'preview'])->name('import.preview');
        Route::post('/import/simpan', [ImportMahasiswaBaruController::class, 'simpan'])->name('import.simpan');
        Route::post('/import/batal', [ImportMahasiswaBaruController::class, 'batal'])->name('import.batal');
    });

    Route::get('wisuda/rekap', [WisudaRekapController::class, 'index'])->name('wisuda.rekap.index');
    Route::post('wisuda/rekap/simpan', [WisudaRekapController::class, 'simpan'])->name('wisuda.rekap.simpan');
    Route::get('wisuda/rekap/export', [WisudaRekapController::class, 'export'])->name('wisuda.rekap.export');
    Route::get('wisuda/rpl', [WisudaRplController::class, 'index'])->name('wisuda.rpl.index');
    Route::get('wisuda/rpl/export', [WisudaRplController::class, 'export'])->name('wisuda.rpl.export');
    Route::prefix('wisuda/transkrip')->name('wisuda.transkrip.')->group(function () {
        Route::get('/', [WisudaTranskripController::class, 'index'])->name('index');
        Route::post('/pilih', [WisudaTranskripController::class, 'pilih'])->name('pilih');
        Route::post('/reset', [WisudaTranskripController::class, 'reset'])->name('reset');
        Route::delete('/hapus', [WisudaTranskripController::class, 'hapus'])->name('hapus');
        Route::post('/nilai', [WisudaTranskripController::class, 'nilai'])->name('nilai');
        Route::post('/krs', [WisudaTranskripController::class, 'krs'])->name('krs');
        Route::get('/pddikti', [WisudaTranskripController::class, 'pddikti'])->name('pddikti');
        Route::post('/pddikti', [WisudaTranskripController::class, 'pddiktiSimpan'])->name('pddikti.simpan');
    });

    Route::resource('kurikulum', KurikulumController::class)->except('show');
    Route::resource('kurikulum.matakuliah', KurikulumMataKuliahController::class)->except('show');
    Route::get('kurikulum/{kurikulum}/matakuliah/{matakuliah}/bobot', [KurikulumMataKuliahController::class, 'bobot'])->name('kurikulum.matakuliah.bobot');
    Route::put('kurikulum/{kurikulum}/matakuliah/{matakuliah}/bobot', [KurikulumMataKuliahController::class, 'bobotUpdate'])->name('kurikulum.matakuliah.bobot.update');
});


Route::prefix('neo-feeder')->name('neo-feeder.')->group(function () {
    Route::get('cek-krs', [CekMahasiswaController::class, 'cekKrs'])->name('cekkrs');
    Route::get('biodata-mahasiswa', [BiodataMahasiswaController::class, 'index'])->name('biodata-mahasiswa.index');
});
