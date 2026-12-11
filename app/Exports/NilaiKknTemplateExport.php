<?php

namespace App\Exports;

use App\Services\NilaiKknService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Template import nilai KKN: sudah berisi seluruh peserta KKN (kontrak MK KKN) pada tahun akademik
 * yang dipilih. Pengguna cukup mengisi kolom nilai_angka lalu mengunggah kembali file ini.
 */
class NilaiKknTemplateExport extends DefaultValueBinder implements FromArray, WithHeadings, ShouldAutoSize, WithColumnFormatting, WithStyles, WithCustomValueBinder, WithStrictNullComparison
{
    public function __construct(private string $kodeTahunAkademik, private ?string $prodi = null) {}

    public function array(): array
    {
        return app(NilaiKknService::class)->query($this->kodeTahunAkademik, $this->prodi)
            ->orderBy('ps.nama_program_studi_idn')
            ->orderBy('m.npm')
            ->get()
            ->unique('npm')
            ->map(fn ($p) => [
                $p->npm,
                $p->nama_mahasiswa,
                $p->nama_program_studi_idn ?? $p->kode_program_studi,
                $p->kode_mata_kuliah,
                filled($p->nilai_huruf) ? (float) $p->nilai_angka : null, // belum dinilai → dikosongkan
                $p->nilai_huruf,
            ])
            ->values()
            ->all();
    }

    public function headings(): array
    {
        return ['npm', 'nama_mahasiswa', 'program_studi', 'kode_mata_kuliah', 'nilai_angka', 'nilai_huruf_saat_ini'];
    }

    public function columnFormats(): array
    {
        // NPM sebagai teks agar angka panjang tidak berubah jadi notasi ilmiah
        return ['A' => NumberFormat::FORMAT_TEXT, 'E' => '0.00'];
    }

    /** Kolom NPM disimpan sebagai teks (bukan angka). */
    public function bindValue(Cell $cell, $value): bool
    {
        if ($cell->getColumn() === 'A') {
            $cell->setValueExplicit((string) $value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('E1')->getFill()->setFillType('solid')->getStartColor()->setRGB('FFF2CC');

        return [1 => ['font' => ['bold' => true]]];
    }
}
