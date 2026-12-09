<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * Jabatan SVP/VP yang punya rencana suksesi.
 *
 * @property int         $id
 * @property string      $nama_jabatan
 * @property string|null $job_grade
 * @property string|null $band
 * @property bool        $aktif
 */
class SuksesiJabatan extends Model
{
    protected $fillable = ['nama_jabatan', 'job_grade', 'band', 'urutan', 'aktif'];

    protected $casts = ['aktif' => 'boolean'];

    public const POLA_SVP_VP = [
        'Senior Vice President%',
        'Vice President%',
        'SVP %',
        'VP %',
        'Sekretaris Perusahaan',
        'Kepala Satuan Pengawasan Intern',
    ];

    public const DIKECUALIKAN = [
        'Vice President IT Services Business Partner PT PIM',
    ];

    public function suksesors(): HasMany
    {
        return $this->hasMany(Suksesor::class)->orderBy('urutan');
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    /**
     * Periode (bulan+tahun) struktur organisasi terbaru.
     *
     * @return array{bulan:int, tahun:int}|null
     */
    public static function periodeStrukturTerakhir(): ?array
    {
        $baris = DB::table('struktur_organisasi')
            ->select('bulan', 'tahun')
            ->orderByDesc('tahun')->orderByDesc('bulan')
            ->first();

        return $baris ? ['bulan' => (int) $baris->bulan, 'tahun' => (int) $baris->tahun] : null;
    }

    /**
     * Salin daftar jabatan SVP/VP dari Struktur Organisasi periode terakhir.
     *
     * Aman dijalankan berulang kali:
     *   - jabatan baru  → ditambahkan
     *   - jabatan lama  → job_grade & band-nya disegarkan
     *   - jabatan yang sudah tidak ada di struktur → aktif = false, TIDAK
     *     dihapus, supaya suksesor yang sudah didaftarkan tetap tersimpan
     *
     * @return array{baru:int, diperbarui:int, dimatikan:int, dibuang:int, periode:?array}
     */
    public static function sinkronDariStruktur(): array
    {
        $periode = self::periodeStrukturTerakhir();

        if (! $periode) {
            return ['baru' => 0, 'diperbarui' => 0, 'dimatikan' => 0, 'dibuang' => 0, 'periode' => null];
        }

        $query = DB::table('struktur_organisasi')
            ->where('bulan', $periode['bulan'])
            ->where('tahun', $periode['tahun'])
            ->where('posisi', '!=', '-')
            ->where(function ($q) {
                foreach (self::POLA_SVP_VP as $pola) {
                    $q->orWhere('posisi', 'like', $pola);
                }
            });

        $baris = $query->orderBy('id')->get(['posisi', 'job_grade']);

        $dariStruktur = [];
        foreach ($baris as $b) {
            $nama = trim($b->posisi);
            if ($nama === '' || in_array($nama, self::DIKECUALIKAN, true)) {
                continue;
            }
            if (! isset($dariStruktur[$nama])) {
                $dariStruktur[$nama] = $b->job_grade;
                continue;
            }
            if ($dariStruktur[$nama] === null && $b->job_grade !== null) {
                $dariStruktur[$nama] = $b->job_grade;
            }
        }

        $baru = $diperbarui = 0;
        $urutan = 0;

        foreach ($dariStruktur as $nama => $jobGrade) {
            $jg   = $jobGrade !== null ? trim((string) $jobGrade) : null;
            $band = self::bandDariGrade($jg);
            $urutan++;

            $lama = static::where('nama_jabatan', $nama)->first();

            if ($lama) {
                $lama->fill([
                    'job_grade' => $jg,
                    'band'      => $band,
                    'urutan'    => $urutan,
                    'aktif'     => true,
                ]);
                if ($lama->isDirty()) {
                    $lama->save();
                    $diperbarui++;
                }
                continue;
            }

            static::create([
                'nama_jabatan' => $nama,
                'job_grade'    => $jg,
                'band'         => $band,
                'urutan'       => $urutan,
                'aktif'        => true,
            ]);
            $baru++;
        }

        $dibuang = static::whereIn('nama_jabatan', self::DIKECUALIKAN)
            ->whereDoesntHave('suksesors')
            ->delete();

        $dimatikan = static::where('aktif', true)
            ->whereNotIn('nama_jabatan', array_keys($dariStruktur))
            ->update(['aktif' => false]);

        return [
            'baru'       => $baru,
            'diperbarui' => $diperbarui,
            'dimatikan'  => $dimatikan,
            'dibuang'    => $dibuang,
            'periode'    => $periode,
        ];
    }

    public static function bandDariGrade(?string $jobGrade): ?string
    {
        $jg = (int) $jobGrade;

        if ($jg <= 0) {
            return null;
        }

        $band = Karyawan::getBandFromGrade($jg);

        return $band === '-' ? null : $band;
    }

    /**
     * Pejabat yang sedang menduduki jabatan ini pada periode struktur
     * terakhir, dipetakan nama_jabatan => Karyawan.
     *
     * Dibuat sebagai peta sekali jalan (bukan relasi per baris) supaya
     * halaman daftar tidak menembak satu query per jabatan.
     *
     * @return \Illuminate\Support\Collection<string, Karyawan>
     */
    public static function petaPejabat(): \Illuminate\Support\Collection
    {
        $periode = self::periodeStrukturTerakhir();

        if (! $periode) {
            return collect();
        }

        $pasangan = DB::table('struktur_organisasi')
            ->where('bulan', $periode['bulan'])
            ->where('tahun', $periode['tahun'])
            ->where('posisi', '!=', '-')
            ->whereNotNull('karyawan_id')
            ->pluck('karyawan_id', 'posisi');

        if ($pasangan->isEmpty()) {
            return collect();
        }

        $karyawan = Karyawan::with('jobGrade')
            ->whereIn('id', $pasangan->values()->unique())
            ->get()
            ->keyBy('id');

        return $pasangan
            ->map(fn ($karyawanId) => $karyawan->get($karyawanId))
            ->filter();
    }
}
