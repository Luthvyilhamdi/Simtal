<?php

namespace App\Exports;

use App\Models\SuksesiJabatan;
use App\Models\Suksesor;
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


class SuksesorDetailSheet implements FromArray, WithTitle, WithColumnWidths, WithEvents, WithStrictNullComparison
{
    private const BARIS_DATA = 4;

    private const WARNA_KEPALA = 'FFDFEBF7';
    private const FONT         = 'Arial Narrow';
    private const UKURAN_FONT  = 12;

    private array $rentangJabatan = [];

    public function __construct(private int $periode)
    {
    }

    public function title(): string
    {
        return 'Suksesor';
    }

    public function array(): array
    {
        $baris = [
            [
                'No', 'Job Level', 'JG', 'Job Tittle',
                'Suksesor', '', '', '', '', '', '', '', '',
                'Kalibrasi', '',
                'Performance', '',
                'Talent Category ' . $this->periode,
                'Assessment Recommendation',
                'Pembobotan', 'Readiness Level', '(Promosi/Rotasi)', 'Pengganti/ Suksesor',
            ],
            [
                '', '', '', '',
                'Employee Name', 'NIK', 'Position', 'PG', 'Age', 'MDG',
                'Tingkat Pendidikan', 'Education Background', 'Career History',
                (string) ($this->periode - 2), (string) ($this->periode - 1),
                (string) ($this->periode - 2), (string) ($this->periode - 1),
                '', '', '', '', '', '',
            ],
        ];

        $no    = 0;
        $nomor = self::BARIS_DATA;

        foreach ($this->jabatans() as $jabatan) {
            $no++;
            $awal = $nomor;

            foreach ($jabatan->suksesors as $i => $s) {
                $baris[] = array_merge(
                    $i === 0
                        ? [$no, self::jobLevel($jabatan->band), $jabatan->job_grade, $jabatan->nama_jabatan]
                        : ['', '', '', ''],
                    $this->barisSuksesor($s)
                );
                $nomor++;
            }

            $this->rentangJabatan[] = [$awal, $nomor - 1];
        }

        return $baris;
    }

    /** @return array<int,mixed> kolom E..W untuk satu suksesor */
    private function barisSuksesor(Suksesor $s): array
    {
        if (! $s->karyawan) {
            return array_fill(0, 19, '');
        }

        $p = ProfilKandidatSuksesor::untuk($s->karyawan);

        $kalibrasi = collect($p['kalibrasi'])->pluck('nilai', 'tahun');
        $kpi       = collect($p['kpi'])->pluck('nilai', 'tahun');

        return [
            $p['nama'],
            $p['nik'],
            $p['jabatan_saat_ini'],
            $p['person_grade'],
            $p['usia'],
            $p['mdg_band'],
            $p['jenjang_pendidikan'],
            $p['jurusan'],
            $this->careerHistory($s, $p),
            $kalibrasi[$this->periode - 2] ?? '',
            $kalibrasi[$this->periode - 1] ?? '',
            $kpi[$this->periode - 2] ?? '',
            $kpi[$this->periode - 1] ?? '',
            $p['talent_pool_label'],
            $p['assessment_label'],
            $p['skor'],
            $p['readiness'],
            $s->jenis ?? '',
            $s->catatan ?? '',
        ];
    }

    private function careerHistory(Suksesor $s, array $p): string
    {
        return collect($s->riwayatDitampilkan($p['history_jabatan']))
            ->values()
            ->map(fn ($h, $i) => ($i + 1) . '. ' . $h['jabatan']
                . ' (' . ($h['mulai'] ?? '—') . ' - ' . ($h['selesai'] ?? 'Sekarang') . ')')
            ->implode("\n");
    }

    /** Band 1/2 di SiMental = BoD-1/BoD-2 di laporan PIM. */
    public static function jobLevel(?string $band): string
    {
        return match ($band) {
            'Band 1' => 'BoD-1',
            'Band 2' => 'BoD-2',
            null     => '-',
            default  => $band,
        };
    }

    /**
     * Jabatan yang SUDAH punya suksesor pada periode ini saja.
     * Urutan: SVP (Band 1 / BoD-1) di atas, VP (Band 2 / BoD-2) di bawahnya.
     *
     * `whereHas` memakai syarat periode yang sama dengan relasi yang dimuat —
     * kalau berbeda, jabatan bisa lolos saring tapi baris suksesornya kosong.
     *
     * @return \Illuminate\Support\Collection<int,SuksesiJabatan>
     */
    private function jabatans()
    {
        return SuksesiJabatan::aktif()
            ->whereHas('suksesors', fn ($q) => $q->where('periode', $this->periode))
            ->with([
                'suksesors' => fn ($q) => $q->where('periode', $this->periode)
                    ->with(['karyawan.jobGrade', 'karyawan.personGrade', 'riwayatDipilih']),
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
        return [
            'A' => 5,    'B' => 11.2, 'C' => 13.3, 'D' => 47.8,
            'E' => 24.1, 'F' => 15.3, 'G' => 59.6, 'H' => 5.4, 'I' => 6.1, 'J' => 25.4,
            'K' => 11.6, 'L' => 41.6, 'M' => 126,
            'N' => 5.4,  'O' => 5.4,  'P' => 7.7,  'Q' => 9.9,
            'R' => 20.9, 'S' => 29.3, 'T' => 13.2, 'U' => 25.1, 'V' => 23.3, 'W' => 29.7,
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->insertNewRowBefore(1, 1);
                $sheet->getRowDimension(1)->setRowHeight(16.2);

                $akhir = max($sheet->getHighestRow(), self::BARIS_DATA);

                // --- gaya dasar seluruh tabel ---
                $sheet->getStyle("A2:W{$akhir}")->applyFromArray([
                    'font'      => ['name' => self::FONT, 'size' => self::UKURAN_FONT],
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical'   => Alignment::VERTICAL_CENTER,
                        'wrapText'   => true,
                    ],
                    'borders' => ['allBorders' => [
                        'borderStyle' => Border::BORDER_DOUBLE,
                        'color'       => ['rgb' => '000000'],
                    ]],
                ]);

                // --- kepala ---
                foreach (['E2:M2', 'N2:O2', 'P2:Q2'] as $rentang) {
                    $sheet->mergeCells($rentang);
                }
                foreach (['A', 'B', 'C', 'D', 'R', 'S', 'T', 'U', 'V', 'W'] as $k) {
                    $sheet->mergeCells("{$k}2:{$k}3");
                }

                $sheet->getStyle('A2:W3')->applyFromArray([
                    'font' => ['bold' => true],
                    'fill' => [
                        'fillType'   => Fill::FILL_SOLID,
                        'startColor' => ['argb' => self::WARNA_KEPALA],
                    ],
                ]);

                $sheet->getRowDimension(2)->setRowHeight(16.8);
                $sheet->getRowDimension(3)->setRowHeight(32.4);

                // --- kolom A–D digabung menurun sepanjang baris satu jabatan ---
                foreach ($this->rentangJabatan as [$awal, $akhirJabatan]) {
                    if ($akhirJabatan <= $awal) {
                        continue;   // satu suksesor saja, tidak perlu digabung
                    }
                    foreach (['A', 'B', 'C', 'D'] as $k) {
                        $sheet->mergeCells("{$k}{$awal}:{$k}{$akhirJabatan}");
                    }
                }

                // Kolom bebas teks dibiarkan rata kiri agar terbaca.
                foreach (['D', 'G', 'L', 'M', 'W'] as $k) {
                    $sheet->getStyle("{$k}" . self::BARIS_DATA . ":{$k}{$akhir}")
                        ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
                }

                $sheet->getStyle("M" . self::BARIS_DATA . ":M{$akhir}")
                    ->getAlignment()->setVertical(Alignment::VERTICAL_TOP);

                $sheet->freezePane('E' . self::BARIS_DATA);
            },
        ];
    }
}