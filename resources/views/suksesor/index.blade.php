@extends('layouts.app')
@section('title', 'Rencana Suksesi')
@section('breadcrumb-parent', 'Manajemen Talenta')
@section('breadcrumb', 'Rencana Suksesi')

@push('styles')
<style>
    .page-header { display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;gap:12px;flex-wrap:wrap; }
    .page-title { font-size:20px;font-weight:700;color:#111827; }
    .head-actions { display:flex;align-items:center;gap:10px;flex-wrap:wrap; }

    .btn-primary { display:inline-flex;align-items:center;gap:8px;background:#15803d;color:white;padding:8px 16px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;border:none;font-family:inherit;cursor:pointer;transition:background .15s;white-space:nowrap; }
    .btn-primary:hover { background:#166534; }
    .btn-primary svg { width:13px;height:13px;stroke:white;fill:none;stroke-width:2.5; }

    .btn-ekspor { display:inline-flex;align-items:center;gap:8px;background:white;color:#15803d;padding:8px 16px;border-radius:8px;border:1px solid #bbf7d0;font-size:12px;font-weight:600;text-decoration:none;transition:background .15s;white-space:nowrap; }
    .btn-ekspor:hover { background:#f0fdf4; }
    .btn-ekspor svg { width:13px;height:13px;stroke:#15803d;fill:none;stroke-width:2.2; }

    .filter-select { border:1.5px solid #e5e7eb;border-radius:9px;padding:7px 14px;font-size:13px;font-family:inherit;color:#111827;background:white;outline:none;cursor:pointer;appearance:none;padding-right:28px; }
    .filter-select:focus { border-color:#15803d; }
    .select-wrap { position:relative; }
    .select-wrap::after { content:'';position:absolute;right:10px;top:50%;transform:translateY(-50%);width:0;height:0;border-left:4px solid transparent;border-right:4px solid transparent;border-top:5px solid #9ca3af;pointer-events:none; }

    .stats-row { display:grid;grid-template-columns:repeat(4,1fr);gap:12px;margin-bottom:20px; }
    .stat-card { background:white;border-radius:var(--radius);border:1px solid var(--card-border);box-shadow:var(--card-shadow);padding:16px 20px;display:flex;align-items:center;gap:14px; }
    .stat-icon { width:40px;height:40px;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0; }
    .stat-icon svg { width:20px;height:20px;fill:none;stroke-width:1.8; }
    .stat-num { font-size:24px;font-weight:800;color:#111827;line-height:1.1; }
    .stat-label { font-size:12px;color:#6b7280;margin-top:2px; }

    .band-card { background:white;border-radius:var(--radius);border:1px solid var(--card-border);box-shadow:var(--card-shadow);overflow:hidden;margin-bottom:18px; }
    .band-head { display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 18px;background:#f9fafb;border-bottom:1px solid #e5e7eb;flex-wrap:wrap; }
    .band-name { font-size:14px;font-weight:700;color:#111827;display:flex;align-items:center;gap:9px; }
    .band-dot { width:9px;height:9px;border-radius:50%;flex-shrink:0; }
    .band-meta { font-size:12px;color:#6b7280; }

    .table-wrap { overflow-x:auto; }
    table { width:100%;border-collapse:collapse; }
    thead th { background:white;padding:10px 18px;font-size:11px;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.5px;text-align:left;border-bottom:1px solid #e5e7eb;white-space:nowrap; }
    tbody tr { border-bottom:1px solid #f3f4f6;transition:background .1s; }
    tbody tr:last-child { border-bottom:none; }
    tbody tr:hover { background:#fafafa; }
    tbody td { padding:12px 18px;font-size:13px;color:#374151;vertical-align:top; }

    .td-jabatan { font-weight:600;color:#111827;min-width:230px;line-height:1.4; }
    .jg-chip { display:inline-flex;align-items:center;justify-content:center;min-width:30px;padding:2px 7px;border-radius:6px;background:#eef2ff;color:#4338ca;font-size:11px;font-weight:700; }
    .jg-chip.kosong { background:#f3f4f6;color:#9ca3af; }

    .pejabat-nama { font-weight:600;color:#111827;font-size:13px; }
    .pejabat-kosong { display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:#b45309; }
    .pejabat-kosong svg { width:13px;height:13px;stroke:#b45309;fill:none;stroke-width:2.2; }
    .pensiun-tgl { font-size:12px;color:#6b7280;margin-top:2px;white-space:nowrap; }
    .pensiun-tgl.dekat { color:#dc2626;font-weight:600; }

    .suk-list { display:flex;flex-direction:column;gap:5px;min-width:210px; }
    .suk-item { display:flex;align-items:center;gap:7px;font-size:12px;color:#374151;line-height:1.35; }
    .suk-no { width:16px;height:16px;border-radius:4px;background:#f1f5f9;color:#475569;font-size:10px;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0; }
    .suk-nama { font-weight:600;color:#111827; }
    .badge-siap { display:inline-flex;align-items:center;padding:1px 7px;border-radius:20px;font-size:10px;font-weight:700;white-space:nowrap; }
    .belum-ada { display:inline-flex;align-items:center;gap:6px;font-size:12px;font-weight:700;color:#dc2626;background:#fef2f2;border:1px solid #fecaca;padding:4px 10px;border-radius:20px; }
    .belum-ada svg { width:12px;height:12px;stroke:#dc2626;fill:none;stroke-width:2.4; }

    .btn-kelola { display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:8px;border:1px solid #e5e7eb;background:white;color:#15803d;font-size:12px;font-weight:600;text-decoration:none;white-space:nowrap;transition:all .12s; }
    .btn-kelola:hover { background:#f0fdf4;border-color:#bbf7d0; }
    .btn-kelola svg { width:12px;height:12px;stroke:#15803d;fill:none;stroke-width:2.4; }

    .empty-state { text-align:center;padding:60px 20px; }
    .empty-state svg { width:48px;height:48px;margin:0 auto 12px;display:block;stroke:#d1d5db;fill:none;stroke-width:1.5; }
    .empty-state p { font-size:14px;font-weight:600;color:#6b7280;margin-bottom:4px; }
    .empty-state span { font-size:12.5px;color:#9ca3af; }

    .toast-wrap { position:fixed;top:20px;right:20px;z-index:9999;pointer-events:none; }
    .toast { display:flex;align-items:center;gap:10px;background:white;border:1px solid #bbf7d0;border-left:4px solid #16a34a;border-radius:12px;padding:14px 16px;box-shadow:0 8px 32px rgba(0,0,0,.12);font-size:13px;color:#15803d;font-weight:500;min-width:280px;max-width:420px;position:relative;overflow:hidden;pointer-events:all;animation:toastIn .35s cubic-bezier(.4,0,.2,1) forwards; }
    .toast.hiding { animation:toastOut .3s forwards; }
    .toast-icon { width:22px;height:22px;background:#dcfce7;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0; }
    .toast-icon svg { width:12px;height:12px;stroke:#16a34a;fill:none;stroke-width:2.5; }
    .toast-close { border:none;background:transparent;color:#9ca3af;cursor:pointer;font-size:18px;padding:0;margin-left:auto; }
    .toast-progress { position:absolute;bottom:0;left:0;height:3px;background:#16a34a;animation:toastProgress 4s linear forwards; }
    .toast.error { border-color:#fecaca;border-left-color:#dc2626;color:#dc2626; }
    .toast.error .toast-icon { background:#fee2e2; }
    .toast.error .toast-icon svg { stroke:#dc2626; }
    .toast.error .toast-progress { background:#dc2626; }
    @keyframes toastIn { from{opacity:0;transform:translateX(110%);}to{opacity:1;transform:translateX(0);} }
    @keyframes toastOut { from{opacity:1;}to{opacity:0;transform:translateX(110%);} }
    @keyframes toastProgress { from{width:100%;}to{width:0%;} }

    @media (max-width:900px) { .stats-row { grid-template-columns:repeat(2,1fr); } }
    @media (max-width:560px) { .stats-row { grid-template-columns:1fr; } }
</style>
@endpush

@section('content')

@if(session('success'))
<div class="toast-wrap" id="toastWrap">
    <div class="toast" id="toast">
        <div class="toast-icon"><svg viewBox="0 0 24 24"><polyline points="20 6 9 17 4 12"/></svg></div>
        <div>{{ session('success') }}</div>
        <button class="toast-close" onclick="closeToast()">×</button>
        <div class="toast-progress"></div>
    </div>
</div>
@endif

@if(session('error') || $errors->any())
<div class="toast-wrap" id="toastWrapError">
    <div class="toast error" id="toastError">
        <div class="toast-icon"><svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg></div>
        <div>{{ session('error') ?: $errors->first() }}</div>
        <button class="toast-close" onclick="closeToastError()">×</button>
        <div class="toast-progress"></div>
    </div>
</div>
@endif

<div class="page-header">
    <div>
        <div class="page-title">Rencana Suksesi</div>
    </div>
    <div class="head-actions">
        <form method="GET" action="{{ route('suksesor.index') }}">
            <div class="select-wrap">
                <select name="periode" class="filter-select" onchange="this.form.submit()">
                    @foreach($periodeList as $t)
                        <option value="{{ $t }}" {{ $periode == $t ? 'selected' : '' }}>Periode {{ $t }}</option>
                    @endforeach
                </select>
            </div>
        </form>
        <a href="{{ route('suksesor.export', ['periode' => $periode]) }}" class="btn-ekspor">
            <svg viewBox="0 0 24 24"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Export Excel
        </a>
        <form method="POST" action="{{ route('suksesor.sinkron') }}">
            @csrf
            <button type="submit" class="btn-primary">
                <svg viewBox="0 0 24 24"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>
                Sinkron Jabatan
            </button>
        </form>
    </div>
</div>

<div class="stats-row">
    <div class="stat-card">
        <div class="stat-icon" style="background:#eef2ff;"><svg viewBox="0 0 24 24" stroke="#4338ca"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg></div>
        <div>
            <div class="stat-num">{{ $stats['jabatan'] }}</div>
            <div class="stat-label">Jabatan Disuksesi</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#fef2f2;"><svg viewBox="0 0 24 24" stroke="#dc2626"><path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg></div>
        <div>
            <div class="stat-num" style="color:{{ $stats['belum_ada'] > 0 ? '#dc2626' : '#111827' }}">{{ $stats['belum_ada'] }}</div>
            <div class="stat-label">Belum Ada Suksesor</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#f0f9ff;"><svg viewBox="0 0 24 24" stroke="#0369a1"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
        <div>
            <div class="stat-num">{{ $stats['suksesor'] }}</div>
            <div class="stat-label">Total Suksesor</div>
        </div>
    </div>
    <div class="stat-card">
        <div class="stat-icon" style="background:#f0fdf4;"><svg viewBox="0 0 24 24" stroke="#15803d"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg></div>
        <div>
            <div class="stat-num">{{ $stats['ready'] }}</div>
            <div class="stat-label">Ready</div>
        </div>
    </div>
</div>

@if($stats['jabatan'] === 0)
    <div class="band-card">
        <div class="empty-state">
            <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg>
            <p>Belum ada jabatan yang terdaftar</p>
            <span>Tekan <strong>Sinkron Jabatan</strong> untuk mengambilnya dari Struktur Organisasi.</span>
        </div>
    </div>
@else
    @foreach($kelompok as $namaBand => $daftar)
    @php
        $warnaBand = match($namaBand) {
            'Band 1' => '#7c3aed',
            'Band 2' => '#0369a1',
            'Band 3' => '#15803d',
            default  => '#9ca3af',
        };
        $belumBand = $daftar->filter(fn($j) => $j->suksesors->isEmpty())->count();
    @endphp
    <div class="band-card">
        <div class="band-head">
            <div class="band-name">
                <span class="band-dot" style="background:{{ $warnaBand }}"></span>
                {{ $namaBand }}
            </div>
            <div class="band-meta">
                {{ $daftar->count() }} jabatan
                @if($belumBand > 0) · <span style="color:#dc2626;font-weight:600;">{{ $belumBand }} belum ada suksesor</span> @endif
            </div>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Jabatan</th>
                        <th>JG</th>
                        <th>Pejabat Saat Ini</th>
                        <th>Suksesor</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                @foreach($daftar as $j)
                    @php $p = $pejabat->get($j->nama_jabatan); @endphp
                    <tr>
                        <td class="td-jabatan">{{ $j->nama_jabatan }}</td>
                        <td>
                            <span class="jg-chip {{ $j->job_grade ? '' : 'kosong' }}">
                                {{ $j->job_grade ?: '—' }}
                            </span>
                        </td>
                        <td>
                            @if($p)
                                <div class="pejabat-nama">{{ $p->nama }}</div>
                                @if($p->tanggal_pensiun)
                                    @php
                                        // Disorot merah bila pensiun dalam 24 bulan — ambang
                                        // yang sama dipakai di keterangan bawah tabel.
                                        $dekat = $p->tanggal_pensiun->lessThanOrEqualTo(now()->addMonths(24));
                                    @endphp
                                    <div class="pensiun-tgl {{ $dekat ? 'dekat' : '' }}">
                                        Pensiun {{ $p->tanggal_pensiun->translatedFormat('M Y') }}
                                        @if($dekat) · {{ $p->sisa_pensiun_label }} @endif
                                    </div>
                                @endif
                            @else
                                <span class="pejabat-kosong">
                                    <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                                    Kosong
                                </span>
                            @endif
                        </td>
                        <td>
                            @if($j->suksesors->isEmpty())
                                <span class="belum-ada">
                                    <svg viewBox="0 0 24 24"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                    Belum ada
                                </span>
                            @else
                                <div class="suk-list">
                                    @foreach($j->suksesors as $s)
                                    @php
                                        // Readiness dihitung, bukan disimpan — sudah disiapkan
                                        // sekaligus untuk seluruh halaman oleh controller.
                                        $r = $readiness[$s->karyawan_id] ?? null;
                                        $w = $r ? \App\Support\PenilaianSuksesor::warnaReadiness($r['readiness']) : null;
                                        // Promosi/Rotasi disimpulkan dari band kandidat
                                        // vs band jabatan ini — tidak diketik.
                                        $jn = \App\Models\Suksesor::jenisOtomatis($r['band'] ?? null, $j->band);
                                        $wJ = \App\Models\Suksesor::warnaJenis($jn);
                                    @endphp
                                    <div class="suk-item">
                                        <span class="suk-no">{{ $s->urutan }}</span>
                                        <span class="suk-nama">{{ $s->karyawan->nama ?? '—' }}</span>
                                        @if($jn)
                                        <span class="badge-siap" style="background:{{ $wJ['bg'] }};color:{{ $wJ['text'] }}">{{ $jn }}</span>
                                        @endif
                                        @if($r)
                                        <span class="badge-siap" style="background:{{ $w['bg'] }};color:{{ $w['text'] }}">
                                            {{ $r['readiness'] }}
                                        </span>
                                        @endif
                                    </div>
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td style="text-align:right;">
                            <a href="{{ route('suksesor.show', ['suksesiJabatan' => $j->id, 'periode' => $periode]) }}" class="btn-kelola">
                                <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                                Kelola
                            </a>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endforeach
@endif

@endsection

@push('scripts')
<script>
    function sembunyikan(idToast, idWrap) {
        const t = document.getElementById(idToast);
        if (!t) return;
        t.classList.add('hiding');
        setTimeout(() => document.getElementById(idWrap)?.remove(), 300);
    }
    function closeToast()      { sembunyikan('toast', 'toastWrap'); }
    function closeToastError() { sembunyikan('toastError', 'toastWrapError'); }
    setTimeout(closeToast, 4000);
    setTimeout(closeToastError, 4000);
</script>
@endpush
