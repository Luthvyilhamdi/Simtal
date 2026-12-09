<?php

namespace App\Exports;

use App\Models\SuksesiJabatan;
use App\Support\PenilaianSuksesor;
use App\Support\ProfilKandidatSuksesor;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;

class SuksesorReportSheet implements FromArray, WithTitle, WithColumnWidths, WithEvents, WithStrictNullComparison
{
    private const BARIS_DATA = 3;

    public function __construct(private int $periode)
    {
    }

    public function title(): string
    {
        return 'Report';
    }

    public function array(): array
    {
        $baris = [
            ['Succession Readiness Key Position BoD-1 dan BoD-2 Managerial · Periode ' . $this->periode],
            ['No', 'Level Jabatan', 'Nama Posisi', 'Jumlah Suksesor', 'Ready', 'Ready with Development', '%'],
        ];

        $no    = 0;
        $nomor = self::BARIS_DATA;

        foreach ($this->jabatans() as $jabatan) {
            $no++;

            $readiness = $jabatan->suksesors
                ->filter(fn ($s) => $s->karyawan !== null)
                ->map(fn ($s) => ProfilKandidatSuksesor::untuk($s->karyawan)['readiness']);

            $jumlah = $readiness->count();
            $ready  = $readiness->filter(fn ($r) => $r === PenilaianSuksesor::READY)->count();
            $rwd    = $readiness->filter(fn ($r) => $r === PenilaianSuksesor::READY_DEV)->count();

            $baris[] = [
                $no,
                SuksesorDetailSheet::jobLevel($jabatan->band),
                $jabatan->nama_jabatan,
                $jumlah,
                $ready,
                $rwd,
                "=IF(D{$nomor}=0,\"\",(E{$nomor}+F{$nomor})/D{$nomor})",
            ];

            $nomor++;
        }

        return $baris;
    }

    /**
     * Semua jabatan aktif (termasuk yang belum punya suksesor).
     * Urutan: SVP (Band 1 / BoD-1) di atas, VP (Band 2 / BoD-2) di bawahnya.
     *
     * @return \Illuminate\Support\Collection<int,SuksesiJabatan>
     */
    private function jabatans()
    {
        return SuksesiJabatan::aktif()
            ->with([
                'suksesors' => fn ($q) => $q->where('periode', $this->periode)->with('karyawan'),
            ])
            ->get()
            ->sortBy([
                fn ($a, $b) => $this->urutBand($a->band) <=> $this->urutBand($b->band),
                fn ($a, $b) => $a->urutan <=> $b->urutan,
                fn ($a, $b) => strcmp((string) $a->nama_jabatan, (string) $b->nama_jabatan),
            ])
            ->values();
    }

    private function urutBand($band): int
    {
        // "Band 1" → 1 (SVP), "Band 2" → 2 (VP); kosong/tidak valid → paling bawah
        $angka = (int) preg_replace('/\D/', '', (string) $band);

        return $angka > 0 ? $angka : 99;
    }

    public function columnWidths(): array
    {
        return ['A' => 5, 'B' => 14, 'C' => 52, 'D' => 16, 'E' => 9, 'F' => 24, 'G' => 9];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $akhir = max($sheet->getHighestRow(), self::BARIS_DATA);

                $sheet->mergeCells('A1:G1');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

                $sheet->getStyle('A2:G2')->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 10],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                        'wrapText'   => true,
                    ],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E8F0E9']],
                ]);

                $sheet->getStyle("A2:G{$akhir}")->applyFromArray([
                    'borders' => ['allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'D4D9DF'],
                    ]],
                ]);

                $sheet->getStyle('A' . self::BARIS_DATA . ":B{$akhir}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle('D' . self::BARIS_DATA . ":G{$akhir}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

                $sheet->getStyle('G' . self::BARIS_DATA . ":G{$akhir}")
                    ->getNumberFormat()->setFormatCode('0%');

                $sheet->freezePane('A' . self::BARIS_DATA);
            },
        ];
    }
}