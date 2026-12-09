<?php

namespace App\Http\Controllers;

use App\Models\HistoryJabatan;
use App\Models\Karyawan;
use App\Models\SuksesiJabatan;
use App\Models\Suksesor;
use App\Models\TalentPool;
use App\Support\PenilaianSuksesor;
use App\Exports\SuksesorExport;
use App\Support\ProfilKandidatSuksesor;
use App\Traits\LogsActivity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;

class SuksesorController extends Controller
{
    use LogsActivity;

    /** Daftar jabatan SVP/VP beserta ringkasan suksesornya, dikelompokkan per Band. */
    public function index(Request $request)
    {
        
        if (SuksesiJabatan::count() === 0) {
            SuksesiJabatan::sinkronDariStruktur();
        }

        $periode     = (int) ($request->periode ?? Suksesor::periodeAcuan());
        $periodeList = $this->daftarPeriode($periode);

        
        $jabatans = SuksesiJabatan::aktif()
            ->with(['suksesors' => fn ($q) => $q->where('periode', $periode)->with('karyawan')])
            ->orderBy('urutan')
            ->orderBy('nama_jabatan')
            ->get();

        $pejabat = SuksesiJabatan::petaPejabat();

        $readiness = ProfilKandidatSuksesor::readinessMassal(
            $jabatans->flatMap->suksesors->pluck('karyawan_id')->all()
        );

        $kelompok = $jabatans->groupBy(fn ($j) => $j->band ?? 'Tanpa Band')->sortKeys();

        $stats = [
            'jabatan'   => $jabatans->count(),
            'belum_ada' => $jabatans->filter(fn ($j) => $j->suksesors->isEmpty())->count(),
            'suksesor'  => $jabatans->sum(fn ($j) => $j->suksesors->count()),
            'ready'     => collect($readiness)
                ->where('readiness', PenilaianSuksesor::READY)
                ->count(),
        ];

        return view('suksesor.index', compact(
            'kelompok', 'pejabat', 'periode', 'periodeList', 'stats', 'readiness'
        ));
    }

    public function show(Request $request, SuksesiJabatan $suksesiJabatan)
    {
        $periode     = (int) ($request->periode ?? Suksesor::periodeAcuan());
        $periodeList = $this->daftarPeriode($periode);

        $suksesors = $suksesiJabatan->suksesors()
            ->where('periode', $periode)
            ->with(['karyawan.jobGrade', 'createdBy', 'riwayatDipilih'])
            ->get();

        $pejabat = SuksesiJabatan::petaPejabat()->get($suksesiJabatan->nama_jabatan);

        $sudahJadiSuksesor = $suksesors->pluck('karyawan_id')->all();

        $kandidat = Karyawan::where('status', 'aktif')
            ->whereNotIn('id', $sudahJadiSuksesor)
            ->orderBy('nama')
            ->get(['id', 'nik', 'nama'])
            ->map(fn ($k) => [
                'id'   => $k->id,
                'nik'  => (string) $k->nik,
                'nama' => $k->nama,
            ])
            ->values();

        $profil = $suksesors
            ->filter(fn ($s) => $s->karyawan !== null)
            ->mapWithKeys(fn ($s) => [$s->id => ProfilKandidatSuksesor::untuk($s->karyawan)]);

        $riwayatSuksesor = $suksesors->mapWithKeys(fn ($s) => [$s->id => [
            'daftar'  => $profil[$s->id]['history_jabatan'] ?? [],
            'dipilih' => $s->riwayatDipilih->pluck('id')->all(),
            'grup'    => $s->riwayatDipilih
                ->filter(fn ($r) => $r->pivot->grup !== null)
                ->mapWithKeys(fn ($r) => [$r->id => (int) $r->pivot->grup])
                ->all() ?: new \stdClass,   
        ]]);

        return view('suksesor.show', compact(
            'suksesiJabatan', 'suksesors', 'pejabat', 'kandidat',
            'profil', 'riwayatSuksesor', 'periode', 'periodeList'
        ));
    }

    /**
     * Susun pasangan untuk sync(): id riwayat => ['grup' => n|null].
     *
     * Id-nya datang dari centang di browser, jadi tidak boleh dipercaya apa
     * adanya: tanpa saringan ini, riwayat jabatan milik ORANG LAIN bisa
     * ditempelkan ke seorang suksesor hanya dengan mengubah nilai di form.
     *
     * Grup beranggota SATU tetap disimpan: tiap penggabungan membentuk satu
     * baris Career History, termasuk yang isinya hanya satu periode. Penanda
     * "N periode digabung" baru muncul bila anggotanya lebih dari satu —
     * lihat Suksesor::riwayatDitampilkan().
     *
     * @param  array<int,int|string>        $ids
     * @param  array<int|string,int|string> $grup  id riwayat => nomor grup
     * @return array<int,array{grup:int|null}>
     */
    private function pasanganRiwayat(array $ids, array $grup, int $karyawanId): array
    {
        if (! $ids) {
            return [];
        }

        $sah = HistoryJabatan::whereIn('id', $ids)
            ->where('karyawan_id', $karyawanId)
            ->pluck('id')
            ->all();

        $nomor = [];
        foreach ($sah as $id) {
            $g = $grup[$id] ?? null;
            $nomor[$id] = ($g === null || $g === '') ? null : (int) $g;
        }

        $pasangan = [];
        foreach ($nomor as $id => $g) {
            $pasangan[$id] = ['grup' => $g];
        }

        return $pasangan;
    }

    public function profilKandidat(Karyawan $karyawan)
    {
        return response()->json(ProfilKandidatSuksesor::untuk($karyawan));
    }

    public function store(Request $request, SuksesiJabatan $suksesiJabatan)
    {
        $data = $request->validate([
            'karyawan_id' => ['required', 'exists:karyawans,id'],
            'periode'     => ['required', 'integer', 'min:2000', 'max:2100'],
            'urutan'      => ['nullable', 'integer', 'min:1', 'max:20'],
            'catatan'     => ['nullable', 'string', 'max:500'],
            'riwayat'     => ['nullable', 'array'],
            'riwayat.*'   => ['integer'],
            'grup'        => ['nullable', 'array'],
            'grup.*'      => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $riwayat = $this->pasanganRiwayat(
            $data['riwayat'] ?? [], $request->input('grup', []), (int) $data['karyawan_id']
        );
        unset($data['riwayat'], $data['grup']);

        $sudahAda = Suksesor::where('suksesi_jabatan_id', $suksesiJabatan->id)
            ->where('karyawan_id', $data['karyawan_id'])
            ->where('periode', $data['periode'])
            ->exists();

        if ($sudahAda) {
            return back()
                ->withErrors(['karyawan_id' => 'Karyawan ini sudah terdaftar sebagai suksesor jabatan tersebut pada periode ' . $data['periode'] . '.'])
                ->withInput();
        }

        $data['urutan'] ??= (int) Suksesor::where('suksesi_jabatan_id', $suksesiJabatan->id)
            ->where('periode', $data['periode'])
            ->max('urutan') + 1;

        $suksesor = Suksesor::create($data + [
            'suksesi_jabatan_id' => $suksesiJabatan->id,
            'created_by'         => Auth::id(),
        ]);

        $suksesor->riwayatDipilih()->sync($riwayat);

        $nama = Karyawan::find($data['karyawan_id'])?->nama ?? '-';

        $this->log('tambah', 'Rencana Suksesi', $nama,
            $suksesiJabatan->nama_jabatan . ' | Periode: ' . $data['periode']
            . ' | ' . ($suksesor->jenis ?? 'jenis belum bisa ditentukan'),
            $suksesor);

        return redirect()
            ->route('suksesor.show', ['suksesiJabatan' => $suksesiJabatan->id, 'periode' => $data['periode']])
            ->with('success', $nama . ' ditambahkan sebagai suksesor ' . $suksesiJabatan->nama_jabatan . '.');
    }

    public function update(Request $request, Suksesor $suksesor)
    {
        $data = $request->validate([
            'urutan'    => ['required', 'integer', 'min:1', 'max:20'],
            'catatan'   => ['nullable', 'string', 'max:500'],
            'riwayat'   => ['nullable', 'array'],
            'riwayat.*' => ['integer'],
            'grup'      => ['nullable', 'array'],
            'grup.*'    => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        $riwayat = $this->pasanganRiwayat(
            $data['riwayat'] ?? [], $request->input('grup', []), $suksesor->karyawan_id
        );
        unset($data['riwayat'], $data['grup']);

        $suksesor->update($data);
        $suksesor->riwayatDipilih()->sync($riwayat);
        $suksesor->touch();

        $this->log('edit', 'Rencana Suksesi', $suksesor->karyawan->nama ?? '-',
            ($suksesor->jabatan->nama_jabatan ?? '-') . ' | Periode: ' . $suksesor->periode
            . ' | urutan: ' . $suksesor->urutan,
            $suksesor);

        return redirect()
            ->route('suksesor.show', ['suksesiJabatan' => $suksesor->suksesi_jabatan_id, 'periode' => $suksesor->periode])
            ->with('success', 'Data suksesor berhasil diperbarui.');
    }

    public function destroy(Suksesor $suksesor)
    {
        $jabatanId = $suksesor->suksesi_jabatan_id;
        $periode   = $suksesor->periode;
        $nama      = $suksesor->karyawan->nama ?? '-';
        $jabatan   = $suksesor->jabatan->nama_jabatan ?? '-';

        $suksesor->delete();

        $this->log('hapus', 'Rencana Suksesi', $nama, $jabatan . ' | Periode: ' . $periode);

        return redirect()
            ->route('suksesor.show', ['suksesiJabatan' => $jabatanId, 'periode' => $periode])
            ->with('success', $nama . ' dihapus dari daftar suksesor.');
    }
    public function export(Request $request)
    {
        $periode = (int) ($request->periode ?? Suksesor::periodeAcuan());

        $this->log('ekspor', 'Rencana Suksesi', 'Periode ' . $periode,
            'Unduh Excel (sheet Suksesor + Report)');

        $nama = 'Succession Usulan Penempatan ' . $periode . ' - '
              . now()->translatedFormat('d M Y') . '.xlsx';

        return Excel::download(new SuksesorExport($periode), $nama);
    }
    public function sinkron()
    {
        $hasil = SuksesiJabatan::sinkronDariStruktur();

        if (! $hasil['periode']) {
            return back()->with('error', 'Struktur Organisasi masih kosong, daftar jabatan belum bisa diambil.');
        }

        $bulanTahun = \Carbon\Carbon::create($hasil['periode']['tahun'], $hasil['periode']['bulan'], 1)
            ->translatedFormat('F Y');

        $this->log('sinkron', 'Rencana Suksesi', 'Daftar Jabatan',
            'Periode struktur: ' . $bulanTahun . " | baru: {$hasil['baru']}, diperbarui: {$hasil['diperbarui']}"
            . ", dimatikan: {$hasil['dimatikan']}, dibuang: {$hasil['dibuang']}");

        $pesan = "Jabatan disinkronkan dari Struktur Organisasi {$bulanTahun} — "
            . "{$hasil['baru']} baru, {$hasil['diperbarui']} diperbarui";

        if ($hasil['dimatikan'] > 0) {
            $pesan .= ", {$hasil['dimatikan']} tidak lagi ada di struktur";
        }

        if ($hasil['dibuang'] > 0) {
            $pesan .= ", {$hasil['dibuang']} dikecualikan";
        }

        return back()->with('success', $pesan . '.');
    }

    /**
     * Pilihan tahun: tahun yang sudah ada datanya, ditambah tahun berjalan
     * dan tahun depan supaya rencana bisa dibuat lebih awal.
     *
     * @return array<int,int>  menurun, tahun terbaru di atas
     */
    private function daftarPeriode(int $periodeDipilih): array
    {
        $tahun = Suksesor::query()->distinct()->pluck('periode')
            ->push(now()->year)
            ->push(now()->year + 1)
            ->push($periodeDipilih)
            ->map(fn ($t) => (int) $t)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return $tahun;
    }
}
