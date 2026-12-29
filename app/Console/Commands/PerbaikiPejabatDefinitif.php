<?php

namespace App\Console\Commands;

use App\Models\HistoryJabatan;
use App\Models\HistoryPejabat;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Menyelaraskan ulang Pejabat Definitif dengan Riwayat Jabatan.
 *
 * Latar: HistoryPejabat::ekstrakTipe() dulu mencocokkan singkatan dengan
 * stripos() — potongan huruf, bukan kata. Akibatnya "VP" ikut cocok di dalam
 * "(AVP)" dan "PM" di dalam "develoPMent" / "huPMas", sehingga Assistant Vice
 * President tercatat VP dan Officer Learning Development tercatat PM.
 *
 * Perintah ini menghitung ulang tingkat setiap baris memakai aturan yang sudah
 * diperbaiki. Secara bawaan hanya MELAPOR; pakai --terapkan untuk menyimpan.
 *
 * Yang disentuh HANYA baris yang dibuat otomatis dari Riwayat Jabatan (punya
 * history_jabatan_id). Baris yang diinput manual — misalnya "Sekretaris
 * Perusahaan" dan "Kepala Satuan Pengawasan Intern" yang memang setara SVP —
 * tidak pernah diubah, cuma dilaporkan bila aturan baru tidak setuju.
 */
class PerbaikiPejabatDefinitif extends Command
{
    protected $signature = 'pejabat:perbaiki
                            {--terapkan : Simpan perubahan (tanpa ini hanya melapor)}';

    protected $description = 'Hitung ulang tingkat SVP/VP/SPM/PM di Pejabat Definitif';

    public function handle(): int
    {
        $ubah = $hapus = $tambah = $tinjau = [];

        // ── 1. Baris yang dibuat otomatis: hitung ulang tingkatnya ──
        HistoryPejabat::with(['historyJabatan.jabatan', 'karyawan'])
            ->whereNotNull('history_jabatan_id')
            ->chunkById(200, function ($baris) use (&$ubah, &$hapus) {
                foreach ($baris as $p) {
                    $hj = $p->historyJabatan;
                    if (! $hj) {
                        continue;   // history-nya sudah hilang; biarkan apa adanya
                    }

                    $baru = HistoryPejabat::resolveTier($hj->jabatan, $hj->jabatan_saat_ini);

                    if ($baru === $p->jabatan) {
                        continue;
                    }
                    if ($baru === null) {
                        $hapus[] = $p;
                    } else {
                        $ubah[] = [$p, $baru];
                    }
                }
            });

        // ── 2. Riwayat Jabatan yang seharusnya pejabat tapi belum tercatat ──
        HistoryJabatan::with(['jabatan', 'karyawan', 'direktorat', 'kompartemen', 'departemen', 'jobGrade', 'personGrade'])
            ->whereDoesntHave('historyPejabat')
            ->chunkById(200, function ($baris) use (&$tambah) {
                foreach ($baris as $h) {
                    if ($tier = HistoryPejabat::resolveTier($h->jabatan, $h->jabatan_saat_ini)) {
                        $tambah[] = [$h, $tier];
                    }
                }
            });

        // ── 3. Baris input manual yang tidak disetujui aturan baru: lapor saja ──
        foreach (HistoryPejabat::with('karyawan')->whereNull('history_jabatan_id')->get() as $p) {
            $baru = HistoryPejabat::resolveTier(null, $p->jabatan_saat_ini);
            if ($baru !== $p->jabatan) {
                $tinjau[] = [$p, $baru];
            }
        }

        // ── Laporan ──
        $this->baris('TINGKAT DIPERBAIKI', array_map(fn ($x) => [
            $x[0]->karyawan->nama ?? '?', $x[0]->jabatan . ' → ' . $x[1], $x[0]->jabatan_saat_ini,
        ], $ubah));

        $this->baris('DICABUT (bukan pejabat dipantau)', array_map(fn ($p) => [
            $p->karyawan->nama ?? '?', $p->jabatan . ' → —', $p->jabatan_saat_ini,
        ], $hapus));

        $this->baris('DITAMBAHKAN (belum pernah tercatat)', array_map(fn ($x) => [
            $x[0]->karyawan->nama ?? '?', '— → ' . $x[1], $x[0]->jabatan_saat_ini,
        ], $tambah));

        $this->baris('PERLU DITINJAU MANUAL (tidak disentuh)', array_map(fn ($x) => [
            $x[0]->karyawan->nama ?? '?', $x[0]->jabatan . ' vs ' . ($x[1] ?? '—'), $x[0]->jabatan_saat_ini,
        ], $tinjau));

        if (! $this->option('terapkan')) {
            $this->newLine();
            $this->warn('Belum ada yang disimpan. Jalankan ulang dengan --terapkan bila daftarnya sudah benar.');
            return self::SUCCESS;
        }

        // ── Terapkan ──
        $cadangan = 'pejabat-sebelum-perbaikan-' . now()->format('Ymd-His') . '.json';
        Storage::put($cadangan, json_encode([
            'ubah'  => array_map(fn ($x) => $x[0]->toArray(), $ubah),
            'hapus' => array_map(fn ($p) => $p->toArray(), $hapus),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        $this->line('Cadangan baris lama: storage/app/' . $cadangan);

        DB::transaction(function () use ($ubah, $hapus, $tambah) {
            foreach ($ubah as [$p, $baru]) {
                $p->update(['jabatan' => $baru]);
            }
            foreach ($hapus as $p) {
                $p->delete();
            }
            foreach ($tambah as [$h, $tier]) {
                HistoryPejabat::create([
                    'karyawan_id'        => $h->karyawan_id,
                    'history_jabatan_id' => $h->id,
                    'jabatan'            => $tier,
                    'jabatan_saat_ini'   => $h->jabatan_saat_ini,
                    'direktorat'         => $h->direktorat_label,
                    'kompartemen'        => $h->kompartemen_label,
                    'departemen'         => $h->departemen_label,
                    'job_grade'          => $h->job_grade_label,
                    'person_grade'       => $h->person_grade_label,
                    'no_sk'              => $h->no_sk,
                    'tanggal_sk'         => $h->tanggal_sk,
                    'tanggal_mulai'      => $h->tanggal_mulai,
                    'tanggal_selesai'    => $h->tanggal_selesai,
                    'keterangan'         => $h->keterangan,
                ]);
            }
        });

        $this->info(sprintf('Selesai: %d diperbaiki, %d dicabut, %d ditambahkan.',
            count($ubah), count($hapus), count($tambah)));

        // Peringatan bila ada karyawan dengan lebih dari satu jabatan terbuka.
        $ganda = HistoryPejabat::whereNull('tanggal_selesai')
            ->selectRaw('karyawan_id, COUNT(*) n')->groupBy('karyawan_id')
            ->havingRaw('COUNT(*) > 1')->pluck('n', 'karyawan_id');

        if ($ganda->isNotEmpty()) {
            $this->warn($ganda->count() . ' karyawan punya lebih dari satu jabatan yang masih terbuka — perlu dicek manual:');
            foreach ($ganda as $kid => $n) {
                $this->line('   karyawan_id ' . $kid . ' → ' . $n . ' baris terbuka');
            }
        }

        return self::SUCCESS;
    }

    /** @param array<int,array{0:string,1:string,2:?string}> $isi */
    private function baris(string $judul, array $isi): void
    {
        $this->newLine();
        $this->info($judul . ' (' . count($isi) . ')');
        if (! $isi) {
            return;
        }
        $this->table(['Karyawan', 'Tingkat', 'Jabatan'], array_map(fn ($r) => [
            mb_strimwidth((string) $r[0], 0, 24, '…'),
            $r[1],
            mb_strimwidth(str_replace("\n", ' ', (string) $r[2]), 0, 70, '…'),
        ], $isi));
    }
}
