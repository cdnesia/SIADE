@extends('layouts.app')

@push('css')
    <style>
        .badge-titik::before { content: ''; display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: currentColor; margin-right: 5px; vertical-align: middle; }
    </style>
@endpush

@section('content')
    @php
        $taTerpilih = $daftar_tahun_akademik->firstWhere('kode_tahun_akademik', $tahun_akademik);
        $namaTa = $taTerpilih->nama_tahun_akademik ?? $tahun_akademik;
        $totalPeserta = $jumlah_nilai['sudah'] + $jumlah_nilai['belum'];
        $bolehImport = auth()->user()->can('laporan-kkn.import-nilai.pratinjau') && auth()->user()->can('laporan-kkn.import-nilai.proses');
        $bolehTemplate = auth()->user()->can('laporan-kkn.import-nilai.template');
        $filterAktif = $prodi || $nilai || $cari !== '';
    @endphp

    <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="mb-0"><i class="bx bx-upload me-2"></i>Import Nilai KKN</h5>
            <small class="text-muted">Isi nilai mata kuliah KKN untuk mahasiswa yang kontrak KKN (KRS disetujui PA) pada tahun akademik terpilih.</small>
        </div>
        <a href="{{ route('laporan-kkn.index') }}" class="btn btn-sm btn-outline-secondary ms-auto">
            <i class="bx bx-arrow-back me-1"></i> Laporan KKN
        </a>
    </div>

    @if ($pratinjau)
        @include('kkn._pratinjau-nilai')
    @else
    <div class="row g-3 mb-3">
        {{-- Langkah import --}}
        <div class="col-lg-7">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <h6 class="mb-3">Cara import</h6>
                    <ol class="small ps-3 mb-3">
                        <li>Unduh template — isinya sudah daftar peserta KKN <strong>{{ $namaTa }}</strong>
                            @if ($prodi) (prodi terfilter) @endif.</li>
                        <li>Isi kolom <code>nilai_angka</code> (0–100, desimal boleh). Baris yang nilainya kosong dilewati.</li>
                        <li>Unggah file. Nilai huruf, bobot, dan status lulus dihitung otomatis dari skala nilai prodi mahasiswa.</li>
                        <li>Periksa pratinjau. Untuk peserta yang sudah punya nilai, centang yang ingin ditimpa, lalu klik Simpan.</li>
                    </ol>
                    <p class="small text-muted mb-3">Kolom yang dibaca hanya <code>npm</code> dan <code>nilai_angka</code>; kolom lain sekadar informasi.
                        NPM yang tidak kontrak KKN pada tahun akademik ini akan dilewati dan dilaporkan.</p>
                    <div class="alert alert-info small py-2 mb-3">
                        <i class="bx bx-shield-quarter me-1"></i>
                        Nilai KKN yang sudah ada <strong>hanya ditimpa bila Anda centang</strong> di pratinjau.
                        Import hanya mengubah nilai mata kuliah KKN; nilai mata kuliah lain tidak tersentuh.
                    </div>
                    @if ($bolehTemplate)
                        <a href="{{ route('laporan-kkn.import-nilai.template', ['tahun_akademik' => $tahun_akademik, 'prodi' => $prodi]) }}"
                            class="btn btn-outline-primary btn-sm @if (!$totalPeserta) disabled @endif">
                            <i class="bx bx-download me-1"></i> Download Template
                        </a>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100 mb-0">
                <div class="card-body">
                    <h6 class="mb-3">Unggah nilai — {{ $namaTa }}</h6>
                    @if ($bolehImport)
                        <form action="{{ route('laporan-kkn.import-nilai.pratinjau') }}" method="post" enctype="multipart/form-data" id="form-import">
                            @csrf
                            <input type="hidden" name="tahun_akademik" value="{{ $tahun_akademik }}">
                            <div class="mb-3">
                                <label for="file" class="form-label">File Excel/CSV</label>
                                <input type="file" name="file" id="file" class="form-control @error('file') is-invalid @enderror"
                                    accept=".xlsx,.xls,.csv" required>
                                @error('file')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Format .xlsx, .xls, atau .csv, maks. 5 MB.</div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm" @disabled(!$totalPeserta)>
                                <i class="bx bx-upload me-1"></i> Unggah &amp; Pratinjau
                            </button>
                        </form>
                    @else
                        <p class="small text-muted mb-0">Anda tidak memiliki akses untuk mengimport nilai.</p>
                    @endif
                </div>
            </div>
        </div>
    </div>
    @endif

    @if (session('import_errors') && count(session('import_errors')) > 0)
        <div class="alert alert-warning">
            <strong><i class="bx bx-error me-1"></i>Perlu diperhatikan:</strong>
            <ul class="mb-0 mt-2 small" style="max-height: 220px; overflow-y: auto">
                @foreach (session('import_errors') as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card">
        {{-- Toolbar: jumlah per halaman → filter → pencarian --}}
        <div class="card-header py-3">
            <form action="{{ route('laporan-kkn.import-nilai') }}" method="get" class="d-flex align-items-center flex-wrap gap-2" id="form-filter">
                <div class="d-flex align-items-center gap-2 small">
                    <label for="per_halaman" class="text-nowrap mb-0">Tampilkan</label>
                    <select name="per_halaman" id="per_halaman" class="form-select form-select-sm kirim-otomatis" style="width: auto">
                        @foreach ([10, 20, 50, 100] as $n)
                            <option value="{{ $n }}" @selected($n == $per_halaman)>{{ $n }}</option>
                        @endforeach
                    </select>
                    <span class="text-nowrap">data</span>
                </div>
                <label for="tahun_akademik" class="visually-hidden">Tahun akademik</label>
                <select name="tahun_akademik" id="tahun_akademik" class="form-select form-select-sm kirim-otomatis" style="width: auto"
                    @disabled($pratinjau) @if ($pratinjau) title="Selesaikan atau batalkan pratinjau untuk ganti tahun akademik" @endif>
                    @foreach ($daftar_tahun_akademik as $ta)
                        <option value="{{ $ta->kode_tahun_akademik }}" @selected($ta->kode_tahun_akademik == $tahun_akademik)>
                            {{ $ta->nama_tahun_akademik }}{{ $ta->status === 'A' ? ' (aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                <label for="prodi" class="visually-hidden">Program studi</label>
                <select name="prodi" id="prodi" class="form-select form-select-sm kirim-otomatis" style="width: auto; max-width: 300px">
                    <option value="">Semua prodi ({{ $jumlah_prodi->sum('jumlah') }})</option>
                    @foreach ($jumlah_prodi as $p)
                        <option value="{{ $p->kode_program_studi }}" @selected($p->kode_program_studi == $prodi)>
                            {{ $p->nama_program_studi_idn ?? $p->kode_program_studi }} ({{ $p->jumlah }})
                        </option>
                    @endforeach
                </select>
                <label for="nilai" class="visually-hidden">Status nilai</label>
                <select name="nilai" id="nilai" class="form-select form-select-sm kirim-otomatis" style="width: auto">
                    <option value="">Semua status nilai ({{ $totalPeserta }})</option>
                    <option value="sudah" @selected($nilai === 'sudah')>Sudah dinilai ({{ $jumlah_nilai['sudah'] }})</option>
                    <option value="belum" @selected($nilai === 'belum')>Belum dinilai ({{ $jumlah_nilai['belum'] }})</option>
                </select>
                <div class="ms-md-auto">
                    <label for="cari" class="visually-hidden">Cari peserta</label>
                    <div class="input-group input-group-sm">
                        <input type="search" name="cari" id="cari" value="{{ $cari }}" class="form-control" placeholder="Cari NPM / nama" style="width: 200px">
                        <button type="submit" class="btn btn-outline-secondary" aria-label="Cari"><i class="bx bx-search"></i></button>
                    </div>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 45px">No</th>
                        <th>Mahasiswa</th>
                        <th>Program Studi</th>
                        <th>Mata Kuliah</th>
                        <th class="text-center">Nilai Angka</th>
                        <th class="text-center">Huruf</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($hasil as $i => $p)
                        <tr>
                            <td class="text-center text-muted">{{ $hasil->firstItem() + $i }}</td>
                            <td>
                                <div class="fw-semibold">{{ $p->nama_mahasiswa }}</div>
                                <span class="badge bg-light text-dark border font-monospace">{{ $p->npm }}</span>
                            </td>
                            <td class="small">{{ $p->nama_program_studi_idn ?? $p->kode_program_studi }}</td>
                            <td class="small">
                                <div>{{ $p->nama_mata_kuliah_idn }}</div>
                                <div class="text-muted">
                                    <span class="font-monospace">{{ $p->kode_mata_kuliah }}</span> · {{ $p->sks_mata_kuliah }} SKS
                                    @if ($p->kelompok) · {{ $p->kelompok }} @endif
                                </div>
                            </td>
                            @php $dinilai = filled($p->nilai_huruf); @endphp
                            <td class="text-center">{{ $dinilai ? number_format($p->nilai_angka, 2, ',', '.') : '-' }}</td>
                            <td class="text-center fw-semibold">{{ $dinilai ? $p->nilai_huruf : '-' }}</td>
                            <td>
                                @if (!$dinilai)
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis badge-titik">Belum dinilai</span>
                                @elseif ($p->lulus === 'Y')
                                    <span class="badge bg-success-subtle text-success-emphasis badge-titik">Lulus</span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger-emphasis badge-titik">Tidak lulus</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bx bx-user-x fs-1 d-block mb-1"></i>
                                @if ($filterAktif)
                                    Tidak ada peserta yang cocok dengan filter/pencarian.
                                    <a href="{{ route('laporan-kkn.import-nilai', ['tahun_akademik' => $tahun_akademik]) }}">Hapus filter</a>
                                @else
                                    Belum ada mahasiswa yang kontrak KKN pada {{ $namaTa }}. Pilih tahun akademik lain di atas.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer d-flex align-items-center flex-wrap gap-2">
            <div class="small text-muted me-auto">
                @if ($hasil->total())
                    Menampilkan {{ $hasil->firstItem() }}–{{ $hasil->lastItem() }} dari {{ $hasil->total() }} data
                @else
                    Menampilkan 0 dari 0 data
                @endif
            </div>
            {{ $hasil->onEachSide(1)->links('pagination::bootstrap-5') }}
        </div>
    </div>
@endsection

@push('js')
    <script>
        $(function() {
            $('.kirim-otomatis').on('change', function() {
                $('#form-filter').submit();
            });

            $('#form-import').on('submit', function() {
                $(this).find('button').prop('disabled', true)
                    .html('<span class="spinner-border spinner-border-sm me-1"></span>Membaca file...');
            });

            // Pratinjau: centang nilai yang ditimpa
            function perbaruiTimpa() {
                const semua = $('.cek-timpa'), dicentang = semua.filter(':checked').length;
                const baru = Number($('#form-simpan').data('baru'));
                $('#jumlah-timpa').text(dicentang);
                $('#btn-simpan').prop('disabled', baru + dicentang === 0);
                $('#timpa-semua').prop('checked', semua.length > 0 && dicentang === semua.length)
                    .prop('indeterminate', dicentang > 0 && dicentang < semua.length);
            }
            $('.cek-timpa').on('change', perbaruiTimpa);
            $('#timpa-semua').on('change', function() {
                $('.cek-timpa').prop('checked', this.checked);
                perbaruiTimpa();
            });
            perbaruiTimpa();

            $('#form-simpan').on('submit', function(e) {
                const baru = Number($(this).data('baru')), timpa = $('.cek-timpa:checked').length;
                const bagian = [];
                if (baru) bagian.push(`mengisi ${baru} nilai baru`);
                if (timpa) bagian.push(`menimpa ${timpa} nilai yang sudah ada`);
                if (!confirm(`Simpan import nilai KKN {{ $namaTa }}: ${bagian.join(' dan ')}?`)) {
                    e.preventDefault();
                    return;
                }
                $('#btn-simpan').prop('disabled', true)
                    .html('<span class="spinner-border spinner-border-sm me-1"></span>Menyimpan...');
            });
        });
    </script>
@endpush
