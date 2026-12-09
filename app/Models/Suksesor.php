<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Seorang calon pengganti untuk satu jabatan SVP/VP.
 *
 * @property int         $id
 * @property int         $suksesi_jabatan_id
 * @property int         $karyawan_id
 * @property int         $periode
 * @property string      $kesiapan  siap_sekarang|siap_1_2|siap_3_5
 * @property int         $urutan
 * @property string|null $catatan
 * @property int|null    $created_by
 */
class Suksesor extends Model
{
    protected $fillable = [
        'suksesi_jabatan_id', 'karyawan_id', 'periode',
        'urutan', 'catatan', 'created_by',
    ];

    protected $casts = [
        'periode' => 'integer',
        'urutan'  => 'integer',
    ];

    public const PROMOSI = 'Promosi';
    public const ROTASI  = 'Rotasi';
    public const DEMOSI  = 'Demosi';

    public static function jenisOtomatis(?string $bandKandidat, ?string $bandJabatan): ?string
    {
        if (! $bandKandidat || ! $bandJabatan) {
            return null;
        }

        $urutan = array_keys(Karyawan::bandConfig());

        $iKandidat = array_search($bandKandidat, $urutan, true);
        $iJabatan  = array_search($bandJabatan, $urutan, true);

        if ($iKandidat === false || $iJabatan === false) {
            return null;
        }

        if ($iJabatan < $iKandidat) {
            return self::PROMOSI;
        }

        return $iJabatan === $iKandidat ? self::ROTASI : self::DEMOSI;
    }

    /** Warna lencana jenis — promosi naik (hijau), rotasi menyamping (biru). */
    public static function warnaJenis(?string $jenis): array
    {
        return match ($jenis) {
            self::PROMOSI => ['bg' => '#dcfce7', 'text' => '#15803d'],
            self::ROTASI  => ['bg' => '#eff6ff', 'text' => '#1d4ed8'],
            self::DEMOSI  => ['bg' => '#fee2e2', 'text' => '#dc2626'],
            default       => ['bg' => '#f3f4f6', 'text' => '#9ca3af'],
        };
    }

    public const JUMLAH_RIWAYAT_BAWAAN = 3;

    public function jabatan(): BelongsTo
    {
        return $this->belongsTo(SuksesiJabatan::class, 'suksesi_jabatan_id');
    }

    public function riwayatDipilih(): BelongsToMany
    {
        return $this->belongsToMany(
            HistoryJabatan::class,
            'suksesor_history_jabatan',
            'suksesor_id',
            'history_jabatan_id'
        )->withPivot('grup');
    }

    /**
     * Pilihan riwayat yang TERAKHIR pernah diatur untuk seorang karyawan, di
     * jabatan mana pun.
     *
     * Dipakai agar orang yang sudah diatur di satu jabatan tidak perlu
     * dicentang ulang ketika dicalonkan ke jabatan lain — riwayat kariernya
     * sama saja, yang berbeda hanya jabatan yang dituju.
     *
     * Hasilnya dipakai sebagai TITIK AWAL, bukan ikatan: begitu tersimpan,
     * tiap suksesor punya pilihannya sendiri dan bisa disesuaikan.
     *
     * @return array{dipilih: array<int,int>, grup: array<int,int>}
     */
    public static function pilihanRiwayatTerakhir(int $karyawanId, ?int $kecualiSuksesorId = null): array
    {
        $kosong = ['dipilih' => [], 'grup' => []];

        $sumber = static::where('karyawan_id', $karyawanId)
            ->when($kecualiSuksesorId, fn ($q) => $q->whereKeyNot($kecualiSuksesorId))
            ->whereHas('riwayatDipilih')
            ->with('riwayatDipilih')
            // `updated_at` saja tidak cukup: sync() pada tabel penghubung TIDAK
            // menyentuh baris induknya, jadi dua suksesor bisa punya cap waktu
            // sama persis. Id dipakai sebagai pemutus — yang dibuat belakangan
            // dianggap lebih baru.
            ->latest('updated_at')
            ->latest('id')
            ->first();

        if (! $sumber) {
            return $kosong;
        }

        return [
            'dipilih' => $sumber->riwayatDipilih->pluck('id')->all(),
            'grup'    => $sumber->riwayatDipilih
                ->filter(fn ($r) => $r->pivot->grup !== null)
                ->mapWithKeys(fn ($r) => [$r->id => (int) $r->pivot->grup])
                ->all(),
        ];
    }

    /**
     * Riwayat yang benar-benar ditampilkan: yang dipilih, atau — kalau belum
     * ada yang dipilih — tiga yang terbaru.
     *
     * Menerima daftar riwayat yang sudah dirakit ProfilKandidatSuksesor
     * (terurut terbaru dulu) supaya tidak menembak query ulang per suksesor.
     *
     * @param  array<int,array{id:int}>  $riwayatProfil
     * @return array<int,array>
     */
    public function riwayatDitampilkan(array $riwayatProfil): array
    {
        $dipilih = $this->relationLoaded('riwayatDipilih')
            ? $this->riwayatDipilih
            : $this->riwayatDipilih()->get();

        if ($dipilih->isEmpty()) {
            // Belum dipilih apa pun — tampilkan beberapa yang terbaru.
            return array_map(
                fn ($h) => $h + ['gabungan' => null],
                array_slice($riwayatProfil, 0, self::JUMLAH_RIWAYAT_BAWAAN)
            );
        }

        // id => nomor grup (null bila berdiri sendiri)
        $grup = [];
        foreach ($dipilih as $r) {
            $grup[$r->id] = $r->pivot->grup !== null ? (int) $r->pivot->grup : null;
        }

        // Urutannya tetap mengikuti riwayat (terbaru dulu), bukan urutan
        // centang — supaya dua suksesor tidak tampil dengan logika beda.
        $terpilih = array_values(array_filter(
            $riwayatProfil,
            fn ($h) => array_key_exists($h['id'], $grup)
        ));

        $hasil = [];
        $sudah = [];

        foreach ($terpilih as $h) {
            $g = $grup[$h['id']] ?? null;

            if ($g === null) {
                $hasil[] = $h + ['gabungan' => null];
                continue;
            }

            // Satu grup hanya menghasilkan satu baris, diletakkan di posisi
            // anggotanya yang TERBARU supaya urutan waktunya tetap benar.
            if (isset($sudah[$g])) {
                continue;
            }
            $sudah[$g] = true;

            $anggota = array_values(array_filter(
                $terpilih,
                fn ($x) => ($grup[$x['id']] ?? null) === $g
            ));

            // $h adalah anggota terbaru (judul, grade, tipe, tanggal selesai
            // diambil dari sini); tanggal mulainya dari anggota tertua.
            $tertua = $anggota[count($anggota) - 1];

            $gabung          = $h;
            $gabung['mulai'] = $tertua['mulai'];
            // Penanda "N periode digabung" hanya bermakna bila anggotanya
            // lebih dari satu; grup beranggota satu tampil biasa saja.
            $gabung['gabungan'] = count($anggota) > 1 ? count($anggota) : null;

            $hasil[] = $gabung;
        }

        return $hasil;
    }

    public function karyawan(): BelongsTo
    {
        return $this->belongsTo(Karyawan::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function periodeAcuan(): int
    {
        return (int) (static::where('periode', '<=', now()->year)->max('periode') ?? now()->year);
    }

    public function getJenisAttribute(): ?string
    {
        return self::jenisOtomatis(
            $this->karyawan?->band !== '-' ? $this->karyawan?->band : null,
            $this->jabatan?->band
        );
    }

    public function getProfilAttribute(): array
    {
        return \App\Support\ProfilKandidatSuksesor::untuk($this->karyawan);
    }

    public function getUrutanLabelAttribute(): string
    {
        return $this->urutan <= 1 ? 'Calon Utama' : 'Cadangan ' . ($this->urutan - 1);
    }
}
