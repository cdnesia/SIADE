@extends('layouts.app')

@push('css')
    <style>
        .badge-titik::before { content: ''; display: inline-block; width: 6px; height: 6px; border-radius: 50%; background: currentColor; margin-right: 5px; vertical-align: middle; }
    </style>
@endpush

@section('content')
    @php
        $labelPeriode = fn ($k) => substr($k, 0, 4) . (substr($k, 4) === '2' ? ' Genap' : (substr($k, 4) === '1' ? ' Ganjil' : ''));
        $warnaStatus = ['A' => 'success', 'L' => 'primary', 'DO' => 'danger', 'MD' => 'secondary'];
        $bolehProses = auth()->user()->can('mahasiswa.sinkron-opac.proses') && $terkonfigurasi;
        $filterAktif = $prodi || $angkatan || $status !== 'A' || $cari !== '';
        $parameter = ['prodi' => $prodi, 'angkatan' => $angkatan, 'status' => $status ?? '', 'cari' => $cari, 'per_halaman' => $per_halaman, 'page' => $hasil->currentPage()];
    @endphp

    <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="mb-0"><i class="bx bx-library me-2"></i>Sinkron OPAC Perpustakaan</h5>
            <small class="text-muted">Kirim data mahasiswa (NIM, nama, jenis kelamin, tanggal lahir, email, HP, prodi) ke OPAC
                sebagai anggota perpustakaan. Data yang sudah ada di OPAC diperbarui berdasarkan NIM.</small>
        </div>
    </div>

    @unless ($terkonfigurasi)
        <div class="alert alert-warning d-flex gap-2 align-items-start">
            <i class="bx bx-error fs-5"></i>
            <div>OPAC belum dikonfigurasi. Isi <code>SLIMS_URL</code> dan <code>SLIMS_KEY</code> di file <code>.env</code>, lalu jalankan
                <code>php artisan config:clear</code>.</div>
        </div>
    @endunless

    <div class="card">
        {{-- Toolbar: jumlah per halaman → filter → pencarian --}}
        <div class="card-header py-3">
            <form action="{{ route('mahasiswa.sinkron-opac') }}" method="get" class="d-flex align-items-center flex-wrap gap-2" id="form-filter">
                <div class="d-flex align-items-center gap-2 small">
                    <label for="per_halaman" class="text-nowrap mb-0">Tampilkan</label>
                    <select name="per_halaman" id="per_halaman" class="form-select form-select-sm kirim-otomatis" style="width: auto">
                        @foreach ([10, 20, 50, 100] as $n)
                            <option value="{{ $n }}" @selected($n == $per_halaman)>{{ $n }}</option>
                        @endforeach
                    </select>
                    <span class="text-nowrap">data</span>
                </div>
                <label for="prodi" class="visually-hidden">Program studi</label>
                <select name="prodi" id="prodi" class="form-select form-select-sm kirim-otomatis" style="width: auto; max-width: 300px">
                    <option value="">Semua prodi ({{ $jumlah_prodi->sum() }})</option>
                    @foreach ($daftar_prodi as $p)
                        <option value="{{ $p->kode_program_studi }}" @selected($p->kode_program_studi == $prodi)>
                            {{ $p->nama_program_studi_idn }} ({{ $jumlah_prodi[$p->kode_program_studi] ?? 0 }})
                        </option>
                    @endforeach
                </select>
                <label for="angkatan" class="visually-hidden">Angkatan</label>
                <select name="angkatan" id="angkatan" class="form-select form-select-sm kirim-otomatis" style="width: auto">
                    <option value="">Semua angkatan ({{ $jumlah_angkatan->sum() }})</option>
                    @foreach ($jumlah_angkatan as $nilai => $jumlah)
                        <option value="{{ $nilai }}" @selected($nilai == $angkatan)>{{ $labelPeriode($nilai) }} ({{ $jumlah }})</option>
                    @endforeach
                </select>
                <label for="status" class="visually-hidden">Status mahasiswa</label>
                <select name="status" id="status" class="form-select form-select-sm kirim-otomatis" style="width: auto">
                    <option value="" @selected($status === null)>Semua status ({{ $jumlah_status->sum() }})</option>
                    @foreach ($daftar_status as $kode => $label)
                        <option value="{{ $kode }}" @selected($kode === $status)>{{ $label }} ({{ $jumlah_status[$kode] ?? 0 }})</option>
                    @endforeach
                </select>
                <div class="ms-md-auto">
                    <label for="cari" class="visually-hidden">Cari mahasiswa</label>
                    <div class="input-group input-group-sm">
                        <input type="search" name="cari" id="cari" value="{{ $cari }}" class="form-control" placeholder="Cari NIM / nama" style="width: 200px">
                        <button type="submit" class="btn btn-outline-secondary" aria-label="Cari"><i class="bx bx-search"></i></button>
                    </div>
                </div>
            </form>
        </div>

        @if ($bolehProses && $hasil->total())
            <div class="d-flex flex-wrap align-items-center gap-2 border-bottom bg-light px-3 py-2">
                <span class="small"><strong id="jumlah-dicentang">0</strong> mahasiswa dicentang</span>
                <form method="post" action="{{ route('mahasiswa.sinkron-opac.proses') }}" id="form-terpilih" class="ms-auto">
                    @csrf
                    <input type="hidden" name="mode" value="terpilih">
                    @foreach ($parameter as $k => $v)
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endforeach
                    <button type="submit" class="btn btn-outline-primary btn-sm" id="btn-terpilih" disabled>
                        <i class="bx bx-check-square"></i> Sinkron yang dicentang
                    </button>
                </form>
                <form method="post" action="{{ route('mahasiswa.sinkron-opac.proses') }}" id="form-filter-semua"
                    data-total="{{ $hasil->total() }}" data-maks="{{ $maks_sekali_proses }}">
                    @csrf
                    <input type="hidden" name="mode" value="filter">
                    @foreach ($parameter as $k => $v)
                        <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                    @endforeach
                    <button type="submit" class="btn btn-primary btn-sm" @disabled($hasil->total() > $maks_sekali_proses)
                        @if ($hasil->total() > $maks_sekali_proses) title="Maksimal {{ $maks_sekali_proses }} mahasiswa sekali proses, persempit filter" @endif>
                        <i class="bx bx-sync"></i> Sinkron semua hasil filter ({{ number_format($hasil->total(), 0, ',', '.') }})
                    </button>
                </form>
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        @if ($bolehProses)
                            <th class="text-center" style="width: 40px">
                                <input type="checkbox" class="form-check-input" id="cek-semua" aria-label="Centang semua di halaman ini">
                            </th>
                        @endif
                        <th class="text-center" style="width: 45px">No</th>
                        <th>Mahasiswa</th>
                        <th>Program Studi</th>
                        <th>Kontak</th>
                        <th class="text-center">L/P</th>
                        <th>Tgl Lahir</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($hasil as $i => $m)
                        <tr>
                            @if ($bolehProses)
                                <td class="text-center">
                                    <input type="checkbox" class="form-check-input cek-npm" value="{{ $m->npm }}" aria-label="Pilih {{ $m->npm }}">
                                </td>
                            @endif
                            <td class="text-center text-muted">{{ $hasil->firstItem() + $i }}</td>
                            <td>
                                <div class="fw-semibold">{{ $m->nama_mahasiswa }}</div>
                                <span class="badge bg-light text-dark border font-monospace">{{ $m->npm }}</span>
                                <span class="small text-muted">angkatan {{ $labelPeriode($m->tahun_angkatan) }}</span>
                            </td>
                            <td class="small">{{ $m->nama_program_studi_idn ?? $m->kode_program_studi }}</td>
                            <td class="small">
                                <div>{{ $m->email ?: '-' }}</div>
                                <div class="text-muted">{{ $m->handphone ?: ($m->telepon ?: '-') }}</div>
                            </td>
                            <td class="text-center small">{{ $m->jenis_kelamin ?? '-' }}</td>
                            <td class="small text-nowrap">{{ $m->tanggal_lahir ? \Carbon\Carbon::parse($m->tanggal_lahir)->translatedFormat('d M Y') : '-' }}</td>
                            <td>
                                @php $w = $warnaStatus[$m->status] ?? 'secondary'; @endphp
                                <span class="badge bg-{{ $w }}-subtle text-{{ $w }}-emphasis badge-titik">{{ $daftar_status[$m->status] ?? $m->status }}</span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $bolehProses ? 8 : 7 }}" class="text-center text-muted py-5">
                                <i class="bx bx-user-x fs-1 d-block mb-1"></i>
                                @if ($filterAktif)
                                    Tidak ada mahasiswa yang cocok dengan filter/pencarian.
                                    <a href="{{ route('mahasiswa.sinkron-opac', ['status' => '']) }}">Tampilkan semua</a>
                                @else
                                    Belum ada data mahasiswa aktif.
                                    <a href="{{ route('mahasiswa.sinkron-opac', ['status' => '']) }}">Tampilkan semua status</a>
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

            const dipilih = new Set();

            function perbaruiCeklis() {
                const semua = $('.cek-npm');
                $('#jumlah-dicentang').text(dipilih.size);
                $('#btn-terpilih').prop('disabled', dipilih.size === 0);
                $('#cek-semua').prop('checked', semua.length > 0 && dipilih.size === semua.length)
                    .prop('indeterminate', dipilih.size > 0 && dipilih.size < semua.length);
            }

            $('.cek-npm').on('change', function() {
                this.checked ? dipilih.add(this.value) : dipilih.delete(this.value);
                perbaruiCeklis();
            });
            $('#cek-semua').on('change', function() {
                const centang = this.checked;
                $('.cek-npm').each(function() {
                    this.checked = centang;
                    centang ? dipilih.add(this.value) : dipilih.delete(this.value);
                });
                perbaruiCeklis();
            });

            function tandaiProses(form) {
                $(form).find('button').prop('disabled', true)
                    .html('<span class="spinner-border spinner-border-sm me-1"></span>Mengirim...');
            }

            $('#form-terpilih').on('submit', function(e) {
                if (!dipilih.size || !confirm(`Kirim ${dipilih.size} mahasiswa ke OPAC?`)) {
                    e.preventDefault();
                    return;
                }
                $(this).find('input[name="npm[]"]').remove();
                dipilih.forEach(n => $(this).append($('<input type="hidden" name="npm[]">').val(n)));
                tandaiProses(this);
            });

            $('#form-filter-semua').on('submit', function(e) {
                const total = Number(this.dataset.total).toLocaleString('id-ID');
                if (!confirm(`Kirim ${total} mahasiswa (semua hasil filter) ke OPAC?\n\nProses bisa memakan waktu beberapa menit.`)) {
                    e.preventDefault();
                    return;
                }
                tandaiProses(this);
            });
        });
    </script>
@endpush
