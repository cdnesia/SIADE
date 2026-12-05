@extends('layouts.app')
@section('content')
    @php
        $kurikulumId = Crypt::encrypt($kurikulum->id);
        $tidakDinilai = \App\Models\KurikulumMataKuliahPertemuan::TIDAK_DINILAI;
    @endphp
    <div class="card">
        <div class="card-header d-flex align-items-center flex-wrap gap-2 py-3">
            <div>
                <h6 class="mb-0">Bobot Nilai per Pertemuan</h6>
                <small class="text-muted">
                    {{ $data->kode_mata_kuliah }} &mdash; {{ $data->nama_mata_kuliah_idn }}
                    &middot; {{ $data->sks_mata_kuliah }} SKS &middot; Semester {{ $data->semester }}
                    &middot; Kurikulum {{ $kurikulum->nama_kurikulum }}
                </small>
            </div>
            <div class="ms-auto">
                <a href="{{ route($modul . '.index', [$kurikulumId, 'prodi' => $data->kode_program_studi]) }}"
                    class="btn btn-sm btn-outline-secondary"><i class='bx bx-arrow-back'></i> Kembali</a>
            </div>
        </div>

        <form method="POST" action="{{ route($modul . '.bobot.update', [$kurikulumId, Crypt::encrypt($data->id)]) }}"
            id="form-bobot">
            @csrf
            @method('PUT')

            <div class="card-body">
                <div class="alert alert-info small mb-3">
                    <i class='bx bx-info-circle'></i>
                    Setting ini berlaku untuk semua jadwal/kelas mata kuliah ini
                    (<strong>{{ $jumlah_jadwal }}</strong> jadwal). Total bobot harus <strong>100%</strong>.
                    Kosongkan semua bobot (0%) untuk menghapus setting.
                </div>

                @if ($errors->any())
                    <div class="alert alert-danger small">
                        <ul class="mb-0 ps-3">
                            @foreach ($errors->all() as $pesan)
                                <li>{{ $pesan }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="border rounded-3 p-3 mb-3 @error('is_penilaian_obe') border-danger @enderror">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_penilaian_obe"
                            name="is_penilaian_obe" value="1"
                            {{ old('is_penilaian_obe', $data->is_penilaian_obe) ? 'checked' : '' }}>
                        <label class="form-check-label fw-semibold" for="is_penilaian_obe">
                            Gunakan Penilaian OBE untuk mata kuliah ini
                        </label>
                    </div>
                    <div class="small text-muted mt-1">
                        Jika dicentang, nilai akhir di SIKAP (template, import, dan rekap nilai dosen) dihitung dari
                        bobot per pertemuan di bawah. Jika tidak dicentang, tetap memakai komponen lama:
                        Sikap 15%, Kuis 10%, UTS 10%, KU 20%, KH 20%, UAS 25%.
                    </div>
                    @error('is_penilaian_obe')
                        <div class="small text-danger mt-1">{{ $message }}</div>
                    @enderror
                </div>

                <div class="d-flex flex-wrap gap-2 mb-3">
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btn-bagi-rata"
                        title="Bagi 100% secara merata ke semua pertemuan yang dinilai">
                        <i class='bx bx-git-merge'></i> Bagi Rata
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="btn-template"
                        title="Isi contoh: Tugas tiap pertemuan, UTS pertemuan 8, UAS pertemuan terakhir">
                        <i class='bx bx-layout'></i> Isi Template Standar
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-danger" id="btn-reset">
                        <i class='bx bx-reset'></i> Kosongkan
                    </button>
                </div>

                <div class="table-responsive border rounded-3">
                    <table class="table align-middle mb-0">
                        <thead class="small text-muted bg-light">
                            <tr>
                                <th style="width:90px">Pertemuan</th>
                                <th style="min-width:180px">Jenis Penilaian</th>
                                <th style="width:150px">Bobot (%)</th>
                                <th style="min-width:200px">Keterangan</th>
                                <th style="width:60px"><span class="visually-hidden">Aksi</span></th>
                            </tr>
                        </thead>
                        <tbody id="tbody-bobot">
                            @php $noSebelum = null; @endphp
                            @foreach ($baris as $i => $b)
                                @php
                                    $no = (int) $b['pertemuan'];
                                    $utama = $no !== $noSebelum;
                                    $noSebelum = $no;
                                @endphp
                                <tr class="baris-pertemuan{{ $utama ? '' : ' baris-tambahan' }}" data-no="{{ $no }}">
                                    <td class="fw-semibold">
                                        <input type="hidden" name="pertemuan[{{ $i }}][pertemuan]" value="{{ $no }}">
                                        @if ($utama)
                                            <label for="jenis-{{ $i }}" class="mb-0">Ke-{{ $no }}</label>
                                        @else
                                            <span class="text-muted ps-2" title="Jenis penilaian tambahan pertemuan {{ $no }}">&#8627;</span>
                                        @endif
                                    </td>
                                    <td>
                                        <select name="pertemuan[{{ $i }}][jenis_penilaian]" id="jenis-{{ $i }}"
                                            aria-label="Jenis penilaian pertemuan {{ $no }}"
                                            class="form-select form-select-sm input-jenis @error("pertemuan.$i.jenis_penilaian") is-invalid @enderror">
                                            @foreach ($jenis as $kode => $label)
                                                <option value="{{ $kode }}" {{ ($b['jenis_penilaian'] ?? '') == $kode ? 'selected' : '' }}>
                                                    {{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td>
                                        <div class="input-group input-group-sm">
                                            <input type="number" name="pertemuan[{{ $i }}][bobot]"
                                                class="form-control input-bobot @error("pertemuan.$i.bobot") is-invalid @enderror"
                                                min="0" max="100" step="0.01" value="{{ $b['bobot'] ?? 0 }}"
                                                aria-label="Bobot pertemuan {{ $no }}">
                                            <span class="input-group-text">%</span>
                                        </div>
                                    </td>
                                    <td>
                                        <input type="text" name="pertemuan[{{ $i }}][keterangan]" maxlength="255"
                                            class="form-control form-control-sm input-keterangan"
                                            value="{{ $b['keterangan'] ?? '' }}"
                                            placeholder="Contoh: Tugas makalah bab 1" aria-label="Keterangan pertemuan {{ $no }}">
                                    </td>
                                    <td class="text-end">
                                        @if ($utama)
                                            <button type="button" class="btn btn-sm btn-outline-primary btn-tambah-jenis"
                                                title="Tambah jenis penilaian di pertemuan {{ $no }}" aria-label="Tambah jenis penilaian pertemuan {{ $no }}">
                                                <i class='bx bx-plus'></i></button>
                                        @else
                                            <button type="button" class="btn btn-sm btn-outline-danger btn-hapus-jenis"
                                                title="Hapus jenis penilaian ini" aria-label="Hapus jenis penilaian pertemuan {{ $no }}">
                                                <i class='bx bx-x'></i></button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="small text-muted mt-2">
                    <i class='bx bx-plus'></i> Satu pertemuan bisa memiliki lebih dari satu jenis penilaian
                    (contoh: UAS dan Proyek di pertemuan 16). Nilai tiap jenis diinput terpisah oleh dosen.
                </div>
            </div>

            <div class="card-footer bg-white d-flex flex-wrap align-items-center gap-3 py-3 position-sticky bottom-0">
                <div>
                    <div class="small text-muted">Total Bobot</div>
                    <div class="fs-5 fw-bold"><span id="total-bobot">0</span>%
                        <span id="status-bobot" class="badge ms-1"></span>
                    </div>
                </div>
                <div id="rekap-jenis" class="small text-muted"></div>
                <div id="peringatan-obe" class="small text-danger d-none">
                    Penilaian OBE butuh total bobot tepat 100%.
                </div>
                <div id="peringatan-ganda" class="small text-danger d-none">
                    Ada jenis penilaian yang dipilih lebih dari sekali dalam satu pertemuan.
                </div>
                <div class="ms-auto">
                    <button type="submit" class="btn btn-primary" id="btn-simpan">
                        <i class='bx bx-save'></i> Simpan
                    </button>
                </div>
            </div>
        </form>
    </div>
@endsection
@push('js')
    <script>
        $(function() {
            const TIDAK_DINILAI = @json($tidakDinilai);
            const labelJenis = @json($jenis);
            const $tbody = $('#tbody-bobot');
            const baris = () => $tbody.find('.baris-pertemuan');
            const bulat = n => Math.round(n * 100) / 100;
            // Indeks nama input untuk baris baru: lanjut dari indeks terbesar yang ada (harus unik)
            let indeks = 1 + Math.max(-1, ...$tbody.find('input[name$="[pertemuan]"]').map((_, el) => parseInt(el.name.match(/\[(\d+)\]/)[1], 10)).get());

            function notifikasi(tipe, pesan) {
                Lobibox.notify(tipe, {size: 'mini', rounded: true, position: 'top right', sound: false, msg: pesan});
            }

            // Hitung ulang total, rekap per jenis, dan cek jenis ganda dalam satu pertemuan
            function hitung() {
                let total = 0;
                const rekap = {}, dipakai = {};
                let ganda = false;
                baris().each(function() {
                    const no = $(this).data('no');
                    const $jenis = $(this).find('.input-jenis');
                    const jenis = $jenis.val();
                    const bobot = parseFloat($(this).find('.input-bobot').val()) || 0;
                    total += bobot;
                    if (jenis !== TIDAK_DINILAI && bobot > 0) rekap[jenis] = (rekap[jenis] || 0) + bobot;
                    // Bobot dikunci 0 jika tidak dinilai
                    $(this).find('.input-bobot').prop('readonly', jenis === TIDAK_DINILAI);

                    const kunci = no + '|' + jenis;
                    const dobel = jenis !== TIDAK_DINILAI && dipakai[kunci];
                    $jenis.toggleClass('is-invalid', !!dobel);
                    ganda = ganda || !!dobel;
                    dipakai[kunci] = true;
                });
                total = bulat(total);

                $('#total-bobot').text(total);
                const pas = total === 100, kosong = total === 0;
                $('#status-bobot')
                    .attr('class', 'badge ms-1 ' + (pas ? 'bg-success' : (kosong ? 'bg-secondary' : 'bg-warning text-dark')))
                    .text(pas ? 'Sesuai' : (kosong ? 'Kosong' : (total > 100 ? 'Lebih ' + bulat(total - 100) + '%' : 'Kurang ' + bulat(100 - total) + '%')));
                const obe = $('#is_penilaian_obe').is(':checked');
                $('#btn-simpan').prop('disabled', ganda || !(pas || (kosong && !obe)));
                $('#peringatan-obe').toggleClass('d-none', !(obe && !pas));
                $('#peringatan-ganda').toggleClass('d-none', !ganda);

                $('#rekap-jenis').html(Object.entries(rekap)
                    .map(([k, v]) => `${labelJenis[k]}: <strong>${bulat(v)}%</strong>`).join(' &middot; '));
            }

            // Baris jenis tambahan untuk pertemuan `no`, disisipkan setelah baris terakhir pertemuan itu
            function tambahBaris(no, jenis, bobot, keterangan) {
                const i = indeks++;
                const opsi = Object.entries(labelJenis).filter(([k]) => k !== TIDAK_DINILAI)
                    .map(([k, v]) => `<option value="${k}">${v}</option>`).join('');
                const $tr = $(`
                    <tr class="baris-pertemuan baris-tambahan" data-no="${no}">
                        <td class="fw-semibold">
                            <input type="hidden" name="pertemuan[${i}][pertemuan]" value="${no}">
                            <span class="text-muted ps-2" title="Jenis penilaian tambahan pertemuan ${no}">&#8627;</span>
                        </td>
                        <td><select name="pertemuan[${i}][jenis_penilaian]" class="form-select form-select-sm input-jenis"
                            aria-label="Jenis penilaian pertemuan ${no}">${opsi}</select></td>
                        <td><div class="input-group input-group-sm">
                            <input type="number" name="pertemuan[${i}][bobot]" class="form-control input-bobot"
                                min="0" max="100" step="0.01" aria-label="Bobot pertemuan ${no}">
                            <span class="input-group-text">%</span></div></td>
                        <td><input type="text" name="pertemuan[${i}][keterangan]" maxlength="255"
                            class="form-control form-control-sm input-keterangan" aria-label="Keterangan pertemuan ${no}"></td>
                        <td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger btn-hapus-jenis"
                            title="Hapus jenis penilaian ini" aria-label="Hapus jenis penilaian pertemuan ${no}">
                            <i class='bx bx-x'></i></button></td>
                    </tr>`);
                $tr.find('.input-jenis').val(jenis);
                $tr.find('.input-bobot').val(bobot);
                $tr.find('.input-keterangan').val(keterangan || '');
                baris().filter(`[data-no="${no}"]`).last().after($tr);
                return $tr;
            }

            function hapusTambahan() {
                $tbody.find('.baris-tambahan').remove();
            }

            $tbody.on('click', '.btn-tambah-jenis', function() {
                const no = $(this).closest('tr').data('no');
                const dipakai = baris().filter(`[data-no="${no}"]`).map((_, el) => $(el).find('.input-jenis').val()).get();
                const jenis = Object.keys(labelJenis).find(k => k !== TIDAK_DINILAI && !dipakai.includes(k));
                tambahBaris(no, jenis, '', '').find('.input-bobot').trigger('focus');
                hitung();
            });
            $tbody.on('click', '.btn-hapus-jenis', function() {
                $(this).closest('tr').remove();
                hitung();
            });

            // Bagi 100% merata ke baris yang dinilai; sisa pembulatan masuk ke baris terakhir
            $('#btn-bagi-rata').on('click', function() {
                const $dinilai = baris().filter((_, el) => $(el).find('.input-jenis').val() !== TIDAK_DINILAI);
                if (!$dinilai.length) {
                    notifikasi('warning', 'Pilih jenis penilaian minimal pada satu pertemuan.');
                    return;
                }
                const per = Math.floor(10000 / $dinilai.length) / 100;
                $dinilai.each(function(i) {
                    $(this).find('.input-bobot').val(i === $dinilai.length - 1 ? bulat(100 - per * ($dinilai.length - 1)) : per);
                });
                hitung();
            });

            // Template: Tugas 30% dibagi rata, UTS 30% (pertemuan 8), UAS 40% (pertemuan terakhir)
            $('#btn-template').on('click', function() {
                hapusTambahan();
                const $utama = baris();
                const akhir = $utama.length;
                const uts = Math.min(8, akhir - 1);
                const tugas = $utama.filter((_, el) => ![uts, akhir].includes($(el).data('no')));
                if (!tugas.length) {
                    notifikasi('warning', 'Jumlah pertemuan terlalu sedikit untuk template standar.');
                    return;
                }
                const perTugas = Math.floor(3000 / tugas.length) / 100;
                $utama.each(function() {
                    const no = $(this).data('no');
                    let jenis = 'TUGAS', bobot = perTugas;
                    if (no === uts) { jenis = 'UTS'; bobot = 30; }
                    if (no === akhir) { jenis = 'UAS'; bobot = 40; }
                    $(this).find('.input-jenis').val(jenis);
                    $(this).find('.input-bobot').val(bobot);
                });
                const $last = tugas.last().find('.input-bobot');
                $last.val(bulat(parseFloat($last.val()) + bulat(30 - perTugas * tugas.length)));
                hitung();
            });

            $('#btn-reset').on('click', function() {
                if (!confirm('Kosongkan semua setting bobot pertemuan?')) return;
                hapusTambahan();
                baris().find('.input-jenis').val(TIDAK_DINILAI);
                baris().find('.input-bobot').val(0);
                hitung();
            });

            $('#is_penilaian_obe').on('change', hitung);
            $tbody.on('change input', '.input-jenis, .input-bobot', function() {
                const $tr = $(this).closest('tr');
                if ($tr.find('.input-jenis').val() === TIDAK_DINILAI) $tr.find('.input-bobot').val(0);
                hitung();
            });
            $('#form-bobot').on('submit', function() {
                $('#btn-simpan').prop('disabled', true).html('<span class="spinner-border spinner-border-sm"></span> Menyimpan…');
            });

            hitung();
        });
    </script>
@endpush
