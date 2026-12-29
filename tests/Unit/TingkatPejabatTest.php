<?php

namespace Tests\Unit;

use App\Models\HistoryPejabat;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Penentuan tingkat SVP/VP/SPM/PM dari teks jabatan.
 *
 * Aturannya dulu memakai stripos() — potongan huruf, bukan kata. Tes ini
 * mengunci tiga hal yang pernah salah:
 *   1. "VP" tidak boleh ikut terbaca di dalam "AVP";
 *   2. "PM" tidak boleh ikut terbaca di dalam "develoPMent" / "huPMas";
 *   3. tingkat hanya berlaku bila ada di AWAL jabatan — "Staf SVP X" itu
 *      stafnya SVP, bukan SVP; begitu pula "Expert DKU Penugasan sebagai SVP
 *      ... PT Pupuk Indonesia" — pokoknya Expert, SVP-nya di perusahaan lain.
 */
class TingkatPejabatTest extends TestCase
{
    public static function contohJabatan(): array
    {
        return [
            // ── Pejabat sungguhan ──
            'SVP lengkap'          => ['Senior Vice President Produksi', 'SVP'],
            'SVP singkatan'        => ['SVP Produksi', 'SVP'],
            'SVP dari master'      => ['Senior Vice President (SVP)', 'SVP'],
            'VP lengkap'           => ['Vice President Hukum', 'VP'],
            'VP dari master'       => ['Vice President (VP)', 'VP'],
            'PM lengkap'           => ['Project Manager Green Ammonia', 'PM'],
            'PM dari master'       => ['Project Manager (PM)', 'PM'],
            'SPM dari master'      => ['Senior Project Manager (SPM)', 'SPM'],
            'pelaksana sementara'  => ['Pjs. Senior Vice President Keuangan', 'SVP'],
            'plt tanpa titik'      => ['Plt Vice President Keamanan', 'VP'],

            // ── AVP bukan VP ──
            'AVP lengkap'          => ['Assistant Vice President Operasi', null],
            'AVP master'           => ['Assistant Vice President (AVP)', null],
            'AVP singkatan'        => ['AVP Operasi Distribusi', null],
            'junior AVP'           => ['Junior Assistant Vice President', null],

            // ── "pm" di dalam kata lain ──
            'development'          => ['Officer Learning Development', null],
            'equipment'            => ['Officer Equipment Reliability', null],
            'hupmas'               => ['Lakma Calon Pekerja, Biro Hupmas', null],

            // ── Staf/officer DI BAWAH pejabat, bukan pejabatnya ──
            'staf SVP'             => ['Staf SVP Produksi Bidang Operasi', null],
            'staf SVP lengkap'     => ['Staf Senior Vice President SDM', null],
            'officer di bawah SVP' => ['Officer Senior Vice President SDM Bidang Operasional', null],

            // ── Penugasan: yang berlaku jabatan POKOK, bukan penugasannya ──
            // Expert PIM yang menjalankan tugas SVP di Pupuk Indonesia tetap
            // Expert di daftar Pejabat Definitif PIM.
            'expert ditugaskan SVP' => ['Expert DKU Penugasan sebagai SVP Manajemen Operasi, Kompartemen Manajemen Operasi, PT Pupuk Indonesia (Persero), Lokasi Tugas Jakarta, Status Penugasan: Non Mutasi', null],
            'staf ditugaskan VP'   => ['Staf Senior Vice President SDM, ditugaskan sebagai Vice President Development & Organization, PT Rekayasa Industri', null],
            'penugasan jadi Plt'   => ['Staf SVP Produksi (Penugasan sebagai Plt. VP Pengendalian Proses)', null],
            'penugasan jadi AVP'   => ['Officer DKU Penugasan Sebagai AVP Operasi Distribusi', null],
            'penugasan non-pejabat'=> ['Staf SVP Keuangan ditugaskan sebagai Sales Kalbar', null],
            // Sebaliknya: pejabat yang merangkap Plt. tetap pejabat.
            'VP merangkap Plt VP'  => ['Vice President Pengembangan SDM & Organisasi (Penugasan sebagai Plt. VP Remunerasi & HI)', 'VP'],

            // ── Bukan pejabat sama sekali ──
            'operator'             => ['Senior Operator Shift Amoniak', null],
            'kosong'               => ['', null],
            'strip'                => ['-', null],
        ];
    }

    #[DataProvider('contohJabatan')]
    public function test_tingkat_jabatan_dibaca_benar(string $teks, ?string $harapan): void
    {
        $this->assertSame($harapan, HistoryPejabat::ekstrakTipe($teks),
            'Jabatan: ' . $teks);
    }

    public function test_is_dipantau_sejalan_dengan_ekstrak_tipe(): void
    {
        foreach (self::contohJabatan() as [$teks, $harapan]) {
            $this->assertSame($harapan !== null, HistoryPejabat::isDipantau($teks),
                'Jabatan: ' . $teks);
        }
    }
}
