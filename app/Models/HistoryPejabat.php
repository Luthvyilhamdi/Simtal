<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HistoryPejabat extends Model
{
    // Jabatan yang dipantau
    const JABATAN_DIPANTAU = ['SVP', 'VP', 'SPM', 'PM'];

    /**
     * Bentuk penulisan tiap tingkat: singkatan DAN bentuk panjangnya, karena
     * di data nyata keduanya dipakai — master jabatan menulis "Vice President
     * (VP)", sedangkan teks mutasi sering hanya "Vice President".
     *
     * Urutannya penting: SVP sebelum VP, SPM sebelum PM, karena bentuk panjang
     * yang pendek terkandung di dalam yang panjang.
     */
    const POLA_TINGKAT = [
        'SVP' => ['SVP', 'Senior Vice President'],
        // AVP ikut didaftar supaya "Assistant Vice President" kena duluan dan
        // tidak jatuh ke VP. Tingkat ini TIDAK dipantau — hasilnya null.
        'AVP' => ['AVP', 'Assistant Vice President', 'Asisten Vice President'],
        'VP'  => ['VP',  'Vice President'],
        'SPM' => ['SPM', 'Senior Project Manager'],
        'PM'  => ['PM',  'Project Manager'],
    ];

    /** Tingkat yang dikenali tapi tidak dicatat sebagai Pejabat Definitif. */
    const BUKAN_DIPANTAU = ['AVP'];

    /** Awalan pelaksana sementara — dilewati, yang dibaca jabatan sesudahnya. */
    const AWALAN_SEMENTARA = '/^(?:pjs|plt|pj)\.?\s+/iu';

    /**
     * Master jabatan yang TIDAK membawa informasi apa pun. Hanya untuk baris
     * seperti ini tingkatnya ditebak dari teks bebas; master lain yang terisi
     * (Expert, Officer, Staff, Supervisor, AVP, ...) sudah menjawab sendiri.
     */
    const MASTER_KOSONG = ['', '-', '--', '?', 'belum ditentukan', 'tbd', 'n/a'];

    protected $fillable = [
        'karyawan_id', 'history_jabatan_id',
        'jabatan', 'jabatan_saat_ini',
        'direktorat', 'kompartemen', 'departemen',
        'job_grade', 'person_grade',
        'no_sk', 'tanggal_sk',
        'tanggal_mulai', 'tanggal_selesai',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_mulai'   => 'date',
        'tanggal_selesai' => 'date',
        'tanggal_sk'      => 'date',
    ];

    public function karyawan()
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function historyJabatan()
    {
        return $this->belongsTo(HistoryJabatan::class);
    }

    // Cek apakah masih aktif
    public function getIsAktifAttribute()
    {
        return is_null($this->tanggal_selesai);
    }

    // Durasi menjabat
    public function getDurasiAttribute()
    {
        $end = $this->tanggal_selesai ?? now();
        $diff = $this->tanggal_mulai->diff($end);
        $result = '';
        if ($diff->y > 0) $result .= $diff->y . ' thn ';
        if ($diff->m > 0) $result .= $diff->m . ' bln';
        if ($diff->y == 0 && $diff->m == 0) $result = $diff->d . ' hari';
        return trim($result);
    }

    // Warna badge jabatan
    public function getWarnaJabatanAttribute()
    {
        return match(strtoupper($this->jabatan)) {
            'SVP' => ['bg' => '#fef3c7', 'text' => '#d97706'],
            'VP'  => ['bg' => '#eff6ff', 'text' => '#1d4ed8'],
            'SPM' => ['bg' => '#f5f3ff', 'text' => '#7c3aed'],
            'PM'  => ['bg' => '#f0fdf4', 'text' => '#15803d'],
            default => ['bg' => '#f3f4f6', 'text' => '#6b7280'],
        };
    }

    /**
     * Resolusi tingkat pejabat dari sebuah jabatan.
     * Prioritas: kolom level_pejabat (master jabatan) → parsing nama_jabatan → parsing label teks.
     * Mengembalikan SVP/VP/SPM/PM atau null jika bukan pejabat.
     */
    public static function resolveTier(?Jabatan $jabatan, ?string $labelText = null): ?string
    {
        // 1) Sumber paling akurat: kolom level_pejabat di master jabatan.
        //    CATATAN: kolom ini BELUM ADA di tabel `jabatan` (tidak ada
        //    migration-nya), jadi untuk sekarang langkah ini selalu dilewati
        //    dan semua tingkat ditentukan oleh langkah 2 & 3.
        if ($jabatan && !empty($jabatan->level_pejabat)) {
            return strtoupper($jabatan->level_pejabat);
        }
        // 2) Master jabatan. Kalau kolom ini terisi dengan pangkat yang jelas,
        //    dia yang berlaku dan perkaranya selesai — termasuk bila pangkat itu
        //    BUKAN pejabat (Expert, Officer, Staff, Supervisor, AVP, ...).
        //    Master dipilih dari daftar oleh HR, jadi lebih dipercaya daripada
        //    tebakan atas teks bebas. Tanpa aturan ini, "Expert" bisa naik jadi
        //    SVP cuma karena teksnya menyebut penugasan sebagai SVP.
        if ($jabatan && !self::masterKosong($jabatan->nama_jabatan)) {
            return self::ekstrakTipe($jabatan->nama_jabatan);
        }
        // 3) Master kosong atau diisi "-" (mayoritas baris lama): barulah
        //    tingkatnya dibaca dari teks jabatan.
        if (!empty($labelText)) {
            if ($t = self::ekstrakTipe($labelText)) {
                return $t;
            }
        }
        return null;
    }

    /** Master jabatan ini tidak membawa informasi pangkat apa pun. */
    public static function masterKosong(?string $namaMaster): bool
    {
        $bersih = mb_strtolower(trim((string) $namaMaster));

        return in_array($bersih, self::MASTER_KOSONG, true);
    }

    // Cek apakah jabatan ini dipantau (berbasis teks — dipertahankan untuk kompatibilitas)
    public static function isDipantau(string $namaJabatan): bool
    {
        return self::ekstrakTipe($namaJabatan) !== null;
    }

    /**
     * Cocok sebagai KATA UTUH, bukan potongan huruf.
     *
     * Dulu dipakai stripos() dan itu salah besar: "VP" ikut cocok di dalam
     * "(AVP)", "PM" di dalam "develoPMent", "equiPMent" dan "huPMas". Akibatnya
     * Assistant Vice President tercatat VP, dan Officer Learning Development
     * tercatat Project Manager.
     */
    protected static function adaKata(string $teks, string $kata): bool
    {
        return (bool) preg_match(
            '/(?<![\p{L}\p{N}])' . preg_quote($kata, '/') . '(?![\p{L}\p{N}])/iu',
            $teks
        );
    }

    /**
     * Tingkat hanya diakui bila ada di AWAL nama jabatan.
     *
     * "Senior Vice President Produksi" memang SVP, tapi "Staf Senior Vice
     * President SDM" dan "Officer Senior Vice President SDM Bidang ..." adalah
     * staf/officer DI BAWAH SVP — bukan SVP. Keduanya memuat kata yang sama,
     * yang membedakan cuma posisinya.
     */
    protected static function diAwal(string $teks, string $kata): bool
    {
        $teks = ltrim($teks, " \t\r\n-,.");
        $teks = preg_replace(self::AWALAN_SEMENTARA, '', $teks);

        return (bool) preg_match(
            '/^' . preg_quote($kata, '/') . '(?![\p{L}\p{N}])/iu',
            $teks
        );
    }

    /**
     * Tingkat apa pun yang terbaca, termasuk yang tidak dipantau (AVP).
     *
     * Yang dibaca selalu jabatan POKOK di awal teks, bukan penugasannya.
     * "Expert DKU Penugasan sebagai SVP Manajemen Operasi, PT Pupuk Indonesia"
     * berarti orangnya Expert di PIM dan menjalankan tugas SVP di perusahaan
     * lain — di daftar Pejabat Definitif PIM dia bukan SVP. Begitu juga "Staf
     * Senior Vice President SDM, ditugaskan sebagai Vice President ... PT
     * Rekayasa Industri": dia staf, bukan VP PIM.
     *
     * Penugasan internal pun tidak menaikkan tingkat, karena bentuknya selalu
     * "Penugasan sebagai Plt. VP ..." — pelaksana tugas, bukan definitif.
     */
    protected static function bacaTingkat(string $teks): ?string
    {
        foreach (self::POLA_TINGKAT as $tingkat => $daftarPola) {
            foreach ($daftarPola as $pola) {
                if (self::diAwal($teks, $pola)) {
                    return $tingkat;
                }
            }
        }

        return null;
    }

    /** Teks ini tegas BUKAN pejabat dipantau (keluarga AVP). */
    public static function dikecualikan(string $teks): bool
    {
        return in_array(self::bacaTingkat($teks), self::BUKAN_DIPANTAU, true);
    }

    // Ekstrak tipe jabatan (SVP/VP/SPM/PM) dari teks
    public static function ekstrakTipe(string $namaJabatan): ?string
    {
        $tingkat = self::bacaTingkat($namaJabatan);

        return ($tingkat === null || in_array($tingkat, self::BUKAN_DIPANTAU, true))
            ? null
            : $tingkat;
    }
}