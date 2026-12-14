@extends('layouts.app')

@section('content')
    @php $bolehUbah = auth()->user()->can('pengaturan-simawa.update'); @endphp

    <div class="d-flex align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="mb-0"><i class="bx bx-slider-alt me-2"></i>Pengaturan SIMAWA</h5>
            <small class="text-muted">Atur fitur yang terbuka untuk mahasiswa di portal SIMAWA. Perubahan berlaku seketika.</small>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form action="{{ route('pengaturan-simawa.update') }}" method="post">
                @csrf
                @method('PUT')
                <input type="hidden" name="transkrip_tampil" value="0">

                <div class="d-flex align-items-start gap-3">
                    <div class="form-check form-switch mb-0 pt-1">
                        <input class="form-check-input" type="checkbox" role="switch" id="transkrip_tampil" name="transkrip_tampil"
                            value="1" style="cursor: pointer" @checked(old('transkrip_tampil', $transkrip_tampil ? '1' : '0') === '1') @disabled(! $bolehUbah)>
                    </div>
                    <div class="flex-grow-1">
                        <label for="transkrip_tampil" class="form-label fw-semibold mb-0" style="cursor: pointer">Tampilkan Transkrip Nilai</label>
                        <div class="small text-muted">
                            Bila dimatikan, menu <strong>Transkrip Nilai</strong> hilang dari SIMAWA dan mahasiswa tidak dapat
                            melihat maupun mencetak transkrip sementara.
                        </div>
                        <div class="small mt-2">
                            Status saat ini:
                            @if ($transkrip_tampil)
                                <span class="badge bg-success-subtle text-success">● Ditampilkan</span>
                            @else
                                <span class="badge bg-secondary-subtle text-secondary">● Disembunyikan</span>
                            @endif
                            @if ($transkrip?->updated_at)
                                <span class="text-muted ms-1">— diubah {{ $transkrip->updated_at->translatedFormat('d M Y H:i') }}{{ $transkrip->pengubah ? ' oleh ' . $transkrip->pengubah->name : '' }}</span>
                            @endif
                        </div>
                        @error('transkrip_tampil')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                @if ($bolehUbah)
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                    </div>
                @endif
            </form>
        </div>
    </div>
@endsection
