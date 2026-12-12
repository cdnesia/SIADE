{{-- Pratinjau import nilai KKN: perbandingan nilai lama vs nilai dari file, belum disimpan --}}
@php
    $jBaru = count($pratinjau['baru']);
    $jBeda = count($pratinjau['beda']);
    $jSama = count($pratinjau['sama']);
    $jError = count($pratinjau['errors']);
    $angka = fn ($n) => number_format($n, 2, ',', '.');
    $lulus = fn ($l) => $l === 'Y'
        ? '<span class="badge bg-success-subtle text-success-emphasis badge-titik">Lulus</span>'
        : '<span class="badge bg-danger-subtle text-danger-emphasis badge-titik">Tidak lulus</span>';
@endphp

<div class="card mb-3 border-primary">
    <div class="card-header d-flex align-items-center flex-wrap gap-2 py-3">
        <div>
            <h6 class="mb-0"><i class="bx bx-show me-1"></i>Pratinjau import — {{ $namaTa }}</h6>
            <small class="text-muted">{{ $pratinjau['nama_file'] }} · belum ada yang disimpan</small>
        </div>
        <form action="{{ route('laporan-kkn.import-nilai.batal') }}" method="post" class="ms-auto">
            @csrf
            <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bx bx-x me-1"></i> Batal</button>
        </form>
    </div>

    <form action="{{ route('laporan-kkn.import-nilai.proses') }}" method="post" id="form-simpan"
        data-baru="{{ $jBaru }}">
        @csrf
        <div class="card-body">
            {{-- Ringkasan --}}
            <div class="row g-2 mb-3 small">
                <div class="col-6 col-md">
                    <div class="border rounded-3 p-2 h-100">
                        <div class="text-muted">Nilai baru (diisi)</div>
                        <div class="fs-5 fw-semibold text-success">{{ $jBaru }}</div>
                    </div>
                </div>
                <div class="col-6 col-md">
                    <div class="border rounded-3 p-2 h-100">
                        <div class="text-muted">Sudah ada &amp; berbeda</div>
                        <div class="fs-5 fw-semibold text-warning">{{ $jBeda }}</div>
                    </div>
                </div>
                <div class="col-6 col-md">
                    <div class="border rounded-3 p-2 h-100">
                        <div class="text-muted">Sudah ada &amp; sama (dilewati)</div>
                        <div class="fs-5 fw-semibold">{{ $jSama }}</div>
                    </div>
                </div>
                <div class="col-6 col-md">
                    <div class="border rounded-3 p-2 h-100">
                        <div class="text-muted">Baris bermasalah</div>
                        <div class="fs-5 fw-semibold {{ $jError ? 'text-danger' : '' }}">{{ $jError }}</div>
                    </div>
                </div>
                @if ($pratinjau['kosong'])
                    <div class="col-6 col-md">
                        <div class="border rounded-3 p-2 h-100">
                            <div class="text-muted">Nilai kosong (dilewati)</div>
                            <div class="fs-5 fw-semibold">{{ $pratinjau['kosong'] }}</div>
                        </div>
                    </div>
                @endif
            </div>

            {{-- Nilai sudah ada dan berbeda: pilih yang ditimpa --}}
            @if ($jBeda)
                <h6 class="mb-1">Nilai sudah ada dan berbeda</h6>
                <p class="small text-muted mb-2">Centang peserta yang nilainya ingin <strong>ditimpa</strong> dengan nilai dari file.
                    Yang tidak dicentang dilewati, jadi nilai lamanya tetap.</p>
                <div class="table-responsive border rounded-3 mb-4" style="max-height: 420px">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead class="table-light" style="position: sticky; top: 0; z-index: 1">
                            <tr>
                                <th class="text-center" style="width: 40px">
                                    <input type="checkbox" class="form-check-input" id="timpa-semua" aria-label="Centang semua untuk ditimpa">
                                </th>
                                <th>Mahasiswa</th>
                                <th>Program Studi</th>
                                <th class="text-center">Nilai lama</th>
                                <th class="text-center" aria-hidden="true"></th>
                                <th class="text-center">Nilai baru</th>
                                <th class="text-center">Selisih</th>
                                <th>Status lulus</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($pratinjau['beda'] as $b)
                                @php $selisih = $b['baru']['angka'] - $b['lama']['angka']; @endphp
                                <tr>
                                    <td class="text-center">
                                        <input type="checkbox" name="timpa[]" value="{{ $b['npm'] }}" id="timpa-{{ $b['npm'] }}"
                                            class="form-check-input cek-timpa">
                                    </td>
                                    <td>
                                        <label for="timpa-{{ $b['npm'] }}" class="mb-0">
                                            <span class="fw-semibold d-block">{{ $b['nama'] }}</span>
                                            <span class="badge bg-light text-dark border font-monospace">{{ $b['npm'] }}</span>
                                            <span class="small text-muted">baris {{ $b['baris'] }}</span>
                                        </label>
                                    </td>
                                    <td class="small">{{ $b['prodi'] }}</td>
                                    <td class="text-center text-nowrap">
                                        {{ $angka($b['lama']['angka']) }} <span class="fw-semibold">{{ $b['lama']['huruf'] }}</span>
                                    </td>
                                    <td class="text-center text-muted"><i class="bx bx-right-arrow-alt"></i></td>
                                    <td class="text-center text-nowrap">
                                        {{ $angka($b['baru']['angka']) }} <span class="fw-semibold">{{ $b['baru']['huruf'] }}</span>
                                    </td>
                                    <td class="text-center text-nowrap">
                                        <span class="badge {{ $selisih > 0 ? 'bg-success-subtle text-success-emphasis' : ($selisih < 0 ? 'bg-danger-subtle text-danger-emphasis' : 'bg-secondary-subtle text-secondary-emphasis') }}">
                                            {{ $selisih > 0 ? '+' : '' }}{{ $angka($selisih) }}
                                        </span>
                                    </td>
                                    <td class="small text-nowrap">
                                        @if ($b['lama']['lulus'] === $b['baru']['lulus'])
                                            {!! $lulus($b['baru']['lulus']) !!}
                                        @else
                                            {!! $lulus($b['lama']['lulus']) !!} <i class="bx bx-right-arrow-alt text-muted"></i> {!! $lulus($b['baru']['lulus']) !!}
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            {{-- Nilai baru --}}
            @if ($jBaru)
                <details class="mb-3" @if (!$jBeda) open @endif>
                    <summary class="fw-semibold mb-2">Nilai baru yang akan diisi ({{ $jBaru }})</summary>
                    <div class="table-responsive border rounded-3" style="max-height: 320px">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light" style="position: sticky; top: 0">
                                <tr>
                                    <th>Mahasiswa</th>
                                    <th>Program Studi</th>
                                    <th class="text-center">Nilai</th>
                                    <th>Status lulus</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($pratinjau['baru'] as $b)
                                    <tr>
                                        <td>
                                            <span class="fw-semibold">{{ $b['nama'] }}</span>
                                            <span class="badge bg-light text-dark border font-monospace">{{ $b['npm'] }}</span>
                                        </td>
                                        <td class="small">{{ $b['prodi'] }}</td>
                                        <td class="text-center text-nowrap">{{ $angka($b['baru']['angka']) }} <span class="fw-semibold">{{ $b['baru']['huruf'] }}</span></td>
                                        <td class="small">{!! $lulus($b['baru']['lulus']) !!}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            @endif

            {{-- Nilai sama --}}
            @if ($jSama)
                <details class="mb-3">
                    <summary class="fw-semibold mb-2">Nilai sama dengan yang sudah ada, dilewati ({{ $jSama }})</summary>
                    <p class="small text-muted mb-0">
                        @foreach ($pratinjau['sama'] as $b)
                            <span class="font-monospace">{{ $b['npm'] }}</span> ({{ $b['baru']['huruf'] }}){{ $loop->last ? '' : ',' }}
                        @endforeach
                    </p>
                </details>
            @endif

            {{-- Baris bermasalah --}}
            @if ($jError)
                <details class="mb-0" open>
                    <summary class="fw-semibold mb-2 text-danger">Baris bermasalah, tidak diimport ({{ $jError }})</summary>
                    <ul class="small mb-0" style="max-height: 200px; overflow-y: auto">
                        @foreach ($pratinjau['errors'] as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </details>
            @endif
        </div>

        <div class="card-footer d-flex align-items-center flex-wrap gap-2">
            <span class="small text-muted me-auto">
                Akan disimpan: <strong>{{ $jBaru }}</strong> nilai baru
                @if ($jBeda) + <strong id="jumlah-timpa">0</strong> dari {{ $jBeda }} nilai ditimpa @endif
            </span>
            <button type="submit" class="btn btn-primary btn-sm" id="btn-simpan" @disabled(!$jBaru)>
                <i class="bx bx-save me-1"></i> Simpan
            </button>
        </div>
    </form>
</div>
