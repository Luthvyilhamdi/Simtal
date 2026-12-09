<?php

namespace App\Support;

use App\Models\HistoryAssessment;
use App\Models\Karyawan;
use App\Models\TalentPool;

/**
 * Merakit profil seorang calon suksesor dari data yang sudah ada di SiMental.
 *
 * Ini pengganti deretan VLOOKUP di berkas "Succession Usulan Penempatan":
 * di Excel tiap kolom harus ditarik dari workbook lain dengan kunci NIK, di
 * sini cukup karyawannya yang ditunjuk lalu semuanya ikut. Tidak ada yang
 * disimpan ke tabel suksesor — semuanya dibaca segar saat dibutuhkan, supaya
 * tidak ada angka basi ketika kalibrasi atau assessment-nya diperbarui.
 *
 * Padanan kolom Excel → sini:
 *   G Position           → jabatan_saat_ini      P/Q Performance → kpi
 *   H PG                 → person_grade          R Talent Cat    → talent_pool
 *   I Age                → usia                  S Assessment    → assessment
 *   J MDG                → mdg_band              T Pembobotan    → skor
 *   K/L Pendidikan       → jenjang + jurusan     U Readiness     → readiness
 *   M Career History     → history_jabatan
 *   N/O Kalibrasi        → kalibrasi
 */
class ProfilKandidatSuksesor
{
    /** Berapa tahun terakhir yang ditampilkan untuk Kalibrasi & KPI. */
    public const JUMLAH_TAHUN = 2;

    /**
     * @return array<string,mixed>
     */
    public static function untuk(Karyawan $k): array
    {
        $talent     = self::talentPool($k);
        $assessment = self::assessmentTerakhir($k);
        $skor       = PenilaianSuksesor::skor($talent, $assessment?->rekomendasi_final);

        return [
            'karyawan_id'      => $k->id,
            'nik'              => $k->nik,
            'nama'             => $k->nama,

            // --- identitas jabatan & grade ---
            'jabatan_saat_ini' => $k->jabatan_saat_ini ?: '—',
            'person_grade'     => $k->personGrade->person_grade ?? '—',
            'job_grade'        => $k->jobGrade->job_grade ?? '—',
            'band'             => $k->band !== '-' ? $k->band : '—',

            // --- usia & masa dinas ---
            'usia'             => $k->usia_lengkap,
            // MDG Band baru terisi untuk sebagian karyawan (celah data TMT),
            // jadi '—' di sini berarti tanggal mulai band/JG-nya belum diisi,
            // bukan berarti orangnya baru masuk band.
            'mdg_band'         => ($k->tanggal_mulai_band || $k->tanggal_mulai_jg)
                                    ? $k->mdg_band_lengkap
                                    : '—',

            // --- pendidikan terakhir (sudah diturunkan otomatis di Master) ---
            'jenjang_pendidikan' => $k->jenjang_pendidikan ?: '—',
            'jurusan'            => $k->jurusan ?: '—',

            // --- riwayat & penilaian ---
            'history_jabatan'  => self::historyJabatan($k),
            'kalibrasi'        => self::kalibrasi($k),
            'kpi'              => self::kpi($k),

            // --- bahan pembobotan ---
            'talent_pool'       => $talent,
            'talent_pool_label' => $talent ? ucfirst($talent) : 'Non talent',
            'assessment'        => $assessment?->rekomendasi_final,
            'assessment_label'  => PenilaianSuksesor::labelAssessment($assessment?->rekomendasi_final),
            'assessment_tanggal' => $assessment?->tanggal_pelaksanaan?->translatedFormat('M Y'),

            // Pilihan riwayat yang pernah diatur untuk orang ini di jabatan
            // lain, sebagai titik awal supaya tidak perlu dicentang ulang.
            // Lihat Suksesor::pilihanRiwayatTerakhir().
            'riwayat_tersimpan' => \App\Models\Suksesor::pilihanRiwayatTerakhir($k->id),

            // --- hasil hitung ---
            'skor'            => $skor,
            'readiness'       => $readiness = PenilaianSuksesor::readiness($skor),
            // Warnanya ikut dikirim supaya modal (yang merakit HTML di sisi
            // browser) memakai aturan warna yang sama dengan halaman Blade,
            // bukan salinan yang gampang melenceng sendiri.
            'readiness_warna' => PenilaianSuksesor::warnaReadiness($readiness),
        ];
    }

    /**
     * Readiness Level untuk BANYAK karyawan sekaligus, cukup dua query.
     *
     * Dipakai halaman daftar yang perlu menghitung puluhan–ratusan suksesor:
     * memanggil untuk() satu per satu akan menembak dua query per orang.
     *
     * @param  array<int,int>  $karyawanIds
     * @return array<int,array{skor:float, readiness:string}>  karyawan_id => hasil
     */
    public static function readinessMassal(array $karyawanIds): array
    {
        $karyawanIds = array_values(array_unique(array_filter($karyawanIds)));

        if (! $karyawanIds) {
            return [];
        }

        $periode = TalentPool::periodeAcuan();

        $talent = $periode
            ? TalentPool::whereIn('karyawan_id', $karyawanIds)
                ->where('periode', $periode)
                ->pluck('klasifikasi', 'karyawan_id')
            : collect();

        // Assessment TERAKHIR per karyawan. Diambil semua lalu disaring di PHP
        // karena "baris terbaru per grup" di MySQL 5.x/MariaDB butuh subquery
        // yang jauh lebih berat daripada menyaring beberapa ratus baris di sini.
        $assessment = HistoryAssessment::whereIn('karyawan_id', $karyawanIds)
            ->orderBy('tanggal_pelaksanaan')
            ->orderBy('id')
            ->get(['karyawan_id', 'rekomendasi_final'])
            ->keyBy('karyawan_id'); // yang terakhir menimpa, jadi tersisa yang terbaru

        // Band tiap karyawan ikut dibawa supaya halaman daftar bisa menyimpulkan
        // Promosi/Rotasi tanpa memuat ulang model Karyawan satu per satu.
        $band = Karyawan::whereIn('karyawans.id', $karyawanIds)
            ->leftJoin('job_grade as jg', 'jg.id', '=', 'karyawans.job_grade_id')
            ->pluck('jg.job_grade', 'karyawans.id');

        $hasil = [];
        foreach ($karyawanIds as $id) {
            $skor = PenilaianSuksesor::skor(
                $talent[$id] ?? null,
                $assessment[$id]->rekomendasi_final ?? null
            );

            $b = Karyawan::getBandFromGrade((int) ($band[$id] ?? 0));

            $hasil[$id] = [
                'skor'      => $skor,
                'readiness' => PenilaianSuksesor::readiness($skor),
                'band'      => $b === '-' ? null : $b,
            ];
        }

        return $hasil;
    }

    /**
     * Klasifikasi Talent Pool pada periode acuan, null bila tidak masuk pool.
     * Memakai periode acuan yang sama dengan menu Data Talent supaya dua menu
     * ini tidak pernah menyebut tahun yang berbeda.
     */
    public static function talentPool(Karyawan $k): ?string
    {
        $periode = TalentPool::periodeAcuan();

        if (! $periode) {
            return null;
        }

        return TalentPool::where('karyawan_id', $k->id)
            ->where('periode', $periode)
            ->value('klasifikasi');
    }

    /** Assessment terakhir berdasarkan tanggal pelaksanaan. */
    public static function assessmentTerakhir(Karyawan $k): ?HistoryAssessment
    {
        return HistoryAssessment::where('karyawan_id', $k->id)
            ->orderByDesc('tanggal_pelaksanaan')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Riwayat jabatan, terbaru dulu — "Career History" di berkas PIM.
     *
     * Nama jabatannya diambil dari kolom SNAPSHOT `jabatan_saat_ini`, bukan
     * dari relasi `jabatan()`. Relasi itu menunjuk Master Jabatan lewat
     * `jabatan_id` yang pada sebagian besar baris riwayat kosong — dan kalau
     * terisi, yang kembali adalah objek Jabatan, bukan teks. Snapshot teksnya
     * yang jadi pegangan; lihat catatan pola snapshot di History Jabatan.
     *
     * Unit dan Job Grade ikut dibawa karena itulah yang membuat riwayat ini
     * terbaca sebagai perjalanan karier, bukan sekadar daftar nama jabatan.
     *
     * @return array<int,array{id:int,jabatan:string,unit:?string,jg:?string,pg:?string,mulai:?string,selesai:?string,tipe:?string}>
     */
    public static function historyJabatan(Karyawan $k): array
    {
        // Master memakai '' dan '-' sebagai penanda kosong, bukan hanya NULL.
        $bersih = function ($nilai): ?string {
            $t = trim((string) ($nilai ?? ''));

            return ($t === '' || $t === '-') ? null : $t;
        };

        return $k->historyJabatan()
            ->orderByDesc('tanggal_mulai')
            ->orderByDesc('id')
            ->get()
            ->map(fn ($h) => [
                'id'      => $h->id,
                'jabatan' => $bersih($h->jabatan_saat_ini) ?? '—',
                // Judul jabatan di PIM biasanya SUDAH memuat nama departemennya
                // — "Associate Officer Manajemen Talenta & Kinerja, Departemen
                // Manajemen & Pengembangan SDM". Pada 505 dari 652 baris (77,5%)
                // nama unitnya persis terkandung di judul, jadi menampilkannya
                // lagi di baris bawah hanya menambah tinggi tanpa info baru.
                'unit'    => self::unitBilaBeda($bersih($h->departemen_nama), $bersih($h->jabatan_saat_ini)),
                'jg'      => $bersih($h->job_grade_nama),
                // PG baru terisi di sebagian baris (851 dari 1.813) dan bisa
                // BERBEDA dari JG pada orang yang sama — mis. JG 2A / PG 2B —
                // jadi keduanya ditampilkan, bukan salah satu saja.
                'pg'      => $bersih($h->person_grade_nama),
                // Tanggal penuh: pergantian jabatan sering terjadi di tengah
                // bulan, dan "Mar 2026" menyembunyikan tanggal persisnya.
                'mulai'   => $h->tanggal_mulai?->translatedFormat('d M Y'),
                'selesai' => $h->tanggal_selesai?->translatedFormat('d M Y'),
                'tipe'    => $h->tipe,
            ])
            ->all();
    }

    /**
     * Nama unit, atau null bila judul jabatannya sudah menyebut unit itu.
     *
     * Dua tahap, keduanya tanpa peduli besar-kecil huruf:
     *   1. nama unit utuh terkandung di judul      → 505 dari 652 baris
     *   2. nama unit tanpa awalan "Departemen"/"Dept." terkandung di judul
     *      → 54 baris lagi, mis. judul "Vice President Inspeksi Teknik &
     *        Keandalan" dengan unit "Departemen Inspeksi Teknik & Keandalan";
     *        yang ditambahkan unit itu cuma kata "Departemen".
     *
     * Sisanya (93 baris) unitnya memang berbeda dari judulnya dan tetap
     * ditampilkan — mis. "Associate Engineer Rendal Produksi NPK" di
     * "Departemen Pengendalian Proses & Energi".
     *
     * Sisa nama setelah awalan dipotong harus cukup panjang (>= 8 huruf) agar
     * potongan pendek tidak kebetulan cocok lalu menyembunyikan unit yang
     * sebenarnya lain.
     */
    private static function unitBilaBeda(?string $unit, ?string $jabatan): ?string
    {
        if ($unit === null || $jabatan === null) {
            return $unit;
        }

        if (stripos($jabatan, $unit) !== false) {
            return null;
        }

        $inti = preg_replace('/^(departemen|dept\.?)\s+/i', '', $unit);

        if ($inti !== $unit && mb_strlen($inti) >= 8 && stripos($jabatan, $inti) !== false) {
            return null;
        }

        return $unit;
    }

    /**
     * Kalibrasi dua tahun terakhir yang DIMILIKI karyawan ini.
     *
     * Tahunnya diambil dari data orangnya, bukan dari tahun berjalan: kalibrasi
     * tahun ini biasanya belum keluar, dan kalau dipatok ke tahun berjalan
     * kolomnya akan kosong untuk semua orang.
     *
     * @return array<int,array{tahun:int,nilai:string}>
     */
    public static function kalibrasi(Karyawan $k): array
    {
        return $k->kalibrasis()
            ->orderByDesc('tahun')
            ->limit(self::JUMLAH_TAHUN)
            ->get()
            ->map(fn ($x) => ['tahun' => (int) $x->tahun, 'nilai' => $x->nilai])
            ->sortBy('tahun')
            ->values()
            ->all();
    }

    /**
     * KPI dua tahun terakhir — hanya nilai TAHUNAN, bukan triwulan, karena
     * itulah yang sebanding dengan kolom Performance di berkas PIM.
     *
     * @return array<int,array{tahun:int,nilai:float}>
     */
    public static function kpi(Karyawan $k): array
    {
        return $k->penilaians()
            ->where('tipe', 'KPI')
            ->where('periode', 'tahunan')
            ->orderByDesc('tahun')
            ->limit(self::JUMLAH_TAHUN)
            ->get()
            // Dibulatkan 2 angka: kolomnya decimal(5,2), tapi tanpa round()
            // nilai float-nya tertulis 97.23999999999999 di berkas Excel.
            ->map(fn ($x) => ['tahun' => (int) $x->tahun, 'nilai' => round((float) $x->nilai, 2)])
            ->sortBy('tahun')
            ->values()
            ->all();
    }
}
