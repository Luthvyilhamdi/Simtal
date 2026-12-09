<?php

namespace App\Support;

/**
 * Pembobotan & Readiness Level suksesor — mengikuti rumus yang dipakai PIM di
 * berkas "Succession Usulan Penempatan" (sheet Formula Pembobotan).
 *
 *     Skor = nilai Talent Category + nilai Assessment Recommendation   (maks 100)
 *
 * Dua aspek, bobot 0,5 masing-masing, sudah dikalikan di tabel di bawah supaya
 * angkanya sama persis dengan yang tertulis di berkas (50 / 45 / 37,5 / 12,5)
 * dan tidak perlu dihitung dua kali.
 *
 * Catatan penting soal "Non talent": nilainya 12,5 HANYA tertulis di rumus sel
 * Excel-nya, tidak didokumentasikan di sheet acuan. Yang dipakai di sini adalah
 * rumus selnya, karena itulah yang benar-benar menghasilkan angka di laporan.
 */
class PenilaianSuksesor
{
    /** Talent Category → nilai. Kunci null/'' = tidak masuk Talent Pool. */
    public const NILAI_TALENT = [
        'shortlist' => 50.0,
        'longlist'  => 37.5,
    ];

    public const NILAI_TALENT_NON = 12.5;

    /**
     * Assessment Recommendation → nilai.
     *
     * "strength" ikut didaftarkan karena ada di rumus PIM (tertulis "Strenght"),
     * tetapi SiMental belum punya nilai itu — enum `rekomendasi_final` baru
     * memuat ready / ready_with_development / not_ready. Dibiarkan di sini agar
     * begitu Master-nya ditambah, rumusnya sudah siap tanpa diubah.
     */
    public const NILAI_ASSESSMENT = [
        'strength'               => 50.0,
        'ready'                  => 45.0,
        'ready_with_development' => 37.5,
        'not_ready'              => 12.5,
    ];

    /** Nilai untuk yang belum pernah diassessment — sama dengan "Not Ready Yet". */
    public const NILAI_ASSESSMENT_KOSONG = 12.5;

    public const READY      = 'Ready';
    public const READY_DEV  = 'Ready with Development';
    public const NOT_READY  = 'Not Ready';

    /**
     * Skor gabungan 0–100.
     *
     * @param  string|null  $talent      'shortlist' | 'longlist' | null
     * @param  string|null  $assessment  nilai rekomendasi_final, null bila belum ada
     */
    public static function skor(?string $talent, ?string $assessment): float
    {
        $nilaiTalent = $talent !== null && $talent !== ''
            ? (self::NILAI_TALENT[$talent] ?? self::NILAI_TALENT_NON)
            : self::NILAI_TALENT_NON;

        $nilaiAssessment = $assessment !== null && $assessment !== ''
            ? (self::NILAI_ASSESSMENT[$assessment] ?? self::NILAI_ASSESSMENT_KOSONG)
            : self::NILAI_ASSESSMENT_KOSONG;

        return $nilaiTalent + $nilaiAssessment;
    }

    /**
     * Readiness Level dari skor.
     *
     * Ambangnya persis seperti rumus PIM: >90 Ready, 75–90 Ready with
     * Development, <75 Not Ready. Perhatikan 90 sendiri masuk "Ready with
     * Development" (karena syarat Ready adalah LEBIH dari 90), jadi jangan
     * diubah jadi >= tanpa alasan.
     */
    public static function readiness(float $skor): string
    {
        if ($skor > 90) {
            return self::READY;
        }

        return $skor >= 75 ? self::READY_DEV : self::NOT_READY;
    }

    /** Warna lencana Readiness — hijau siap, kuning menengah, abu belum. */
    public static function warnaReadiness(string $level): array
    {
        return match ($level) {
            self::READY     => ['bg' => '#dcfce7', 'text' => '#15803d'],
            self::READY_DEV => ['bg' => '#fef3c7', 'text' => '#b45309'],
            default         => ['bg' => '#f1f5f9', 'text' => '#475569'],
        };
    }

    /** Label rekomendasi assessment untuk ditampilkan. */
    public static function labelAssessment(?string $nilai): string
    {
        return match ($nilai) {
            'strength'               => 'Strength',
            'ready'                  => 'Ready',
            'ready_with_development' => 'Ready with Development',
            'not_ready'              => 'Not Ready Yet',
            default                  => 'Belum ada',
        };
    }
}
