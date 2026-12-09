@extends('layouts.app')
@section('title', 'Suksesor — ' . $suksesiJabatan->nama_jabatan)
@section('breadcrumb-parent', 'Manajemen Talenta')
@section('breadcrumb', 'Rencana Suksesi')

@push('styles')
<style>
    .back-link { display:inline-flex;align-items:center;gap:6px;font-size:12.5px;font-weight:600;color:#6b7280;text-decoration:none;margin-bottom:12px; }
    .back-link:hover { color:#15803d; }
    .back-link svg { width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2.2; }

    .page-header { display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:20px;gap:12px;flex-wrap:wrap; }
    .page-title { font-size:20px;font-weight:700;color:#111827;line-height:1.3;max-width:620px; }
    .title-chips { display:flex;align-items:center;gap:8px;margin-top:8px;flex-wrap:wrap; }
    .chip { display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700; }
    .chip-jg { background:#eef2ff;color:#4338ca; }
    .chip-band { background:#faf5ff;color:#7c3aed; }
    .chip-mati { background:#fef2f2;color:#dc2626; }
    .head-actions { display:flex;align-items:center;gap:10px;flex-wrap:wrap; }

    .btn-primary { display:inline-flex;align-items:center;gap:8px;background:#15803d;color:white;padding:8px 16px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;border:none;font-family:inherit;cursor:pointer;transition:background .15s;white-space:nowrap; }
    .btn-primary:hover { background:#166534; }
    .btn-primary svg { width:13px;height:13px;stroke:white;fill:none;stroke-width:2.5; }

    .filter-select { border:1.5px solid #e5e7eb;border-radius:9px;padding:7px 14px;font-size:13px;font-family:inherit;color:#111827;background:white;outline:none;cursor:pointer;appearance:none;padding-right:28px; }
    .filter-select:focus { border-color:#15803d; }
    .select-wrap { position:relative; }
    .select-wrap::after { content:'';position:absolute;right:10px;top:50%;transform:translateY(-50%);width:0;height:0;border-left:4px solid transparent;border-right:4px solid transparent;border-top:5px solid #9ca3af;pointer-events:none; }

    .card { background:white;border-radius:var(--radius);border:1px solid var(--card-border);box-shadow:var(--card-shadow);overflow:hidden;margin-bottom:18px; }
    .card-head { display:flex;align-items:center;justify-content:space-between;gap:12px;padding:13px 18px;background:#f9fafb;border-bottom:1px solid #e5e7eb;flex-wrap:wrap; }
    .card-title { font-size:13px;font-weight:700;color:#111827;text-transform:uppercase;letter-spacing:.4px; }
    .card-body { padding:18px; }

    /* Pejabat saat ini */
    .pej-grid { display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:16px; }
    .pej-cell .k { font-size:11px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.5px;margin-bottom:3px; }
    .pej-cell .v { font-size:13.5px;font-weight:600;color:#111827;line-height:1.4; }
    .pej-cell .v.merah { color:#dc2626; }
    .pej-nama { font-size:16px;font-weight:700;color:#111827; }
    .pej-nama a { color:inherit;text-decoration:none; }
    .pej-nama a:hover { color:#15803d;text-decoration:underline; }
    .td-sub { font-size:11.5px;color:#9ca3af;margin-top:2px; }
    .kosong-box { display:flex;align-items:center;gap:11px;background:#fffbeb;border:1px solid #fde68a;border-radius:10px;padding:14px 16px; }
    .kosong-box svg { width:20px;height:20px;stroke:#b45309;fill:none;stroke-width:2;flex-shrink:0; }
    .kosong-box strong { color:#92400e;font-size:13.5px; }
    .kosong-box div { font-size:12.5px;color:#92400e;line-height:1.5; }

    .suk { border:1px solid #e5e7eb;border-radius:12px;overflow:hidden;margin-bottom:12px;background:white; }
    .suk:last-child { margin-bottom:0; }
    .suk-head { display:flex;align-items:center;gap:12px;padding:12px 16px;background:#fafafa;border-bottom:1px solid #f3f4f6;flex-wrap:wrap; }
    .suk-no { width:26px;height:26px;border-radius:8px;background:#f1f5f9;color:#475569;font-size:12px;font-weight:800;display:flex;align-items:center;justify-content:center;flex-shrink:0; }
    .suk-no.utama { background:#15803d;color:white; }
    .suk-id { flex:1;min-width:190px; }
    .suk-nama { font-size:14.5px;font-weight:700;color:#111827;line-height:1.3; }
    .suk-nama a { color:inherit;text-decoration:none; }
    .suk-nama a:hover { color:#15803d;text-decoration:underline; }
    .suk-jab { font-size:11.5px;color:#9ca3af;margin-top:2px; }
    .suk-skor { display:flex;align-items:center;gap:8px;flex-shrink:0; }
    .skor-angka { font-size:17px;font-weight:800;color:#111827;line-height:1; }
    .skor-ket { font-size:9.5px;color:#9ca3af;text-transform:uppercase;letter-spacing:.4px;margin-top:2px; }

    .badge { display:inline-flex;align-items:center;padding:3px 10px;border-radius:20px;font-size:11px;font-weight:700;white-space:nowrap; }
    .badge-longlist  { background:#dbeafe;color:#1d4ed8; }
    .badge-shortlist { background:#dcfce7;color:#15803d; }

    .suk-body { padding:14px 16px;display:grid;grid-template-columns:.8fr 1fr 1.35fr 1.1fr .95fr 1fr .9fr 1.45fr;gap:14px 18px; }
    @media (max-width:1280px) { .suk-body { grid-template-columns:repeat(4,minmax(0,1fr)); } }
    @media (max-width:820px)  { .suk-body { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    .f .k { font-size:10px;font-weight:700;color:#9ca3af;text-transform:uppercase;letter-spacing:.45px;margin-bottom:3px; }
    .f .v { font-size:12.5px;font-weight:600;color:#374151;line-height:1.45; }
    .f .v.kosong { color:#d1d5db;font-weight:500; }
    .thn { display:inline-flex;align-items:baseline;gap:4px;margin-right:9px; }
    .thn em { font-style:normal;font-size:10px;color:#9ca3af;font-weight:700; }

    .suk-kaki { padding:0 16px 14px;display:flex;align-items:flex-start;gap:14px;flex-wrap:wrap; }
    .suk-catatan { flex:1;min-width:220px;font-size:12px;color:#6b7280;line-height:1.55;background:#f9fafb;border:1px solid #f3f4f6;border-radius:8px;padding:8px 11px; }

    /* Riwayat jabatan — hanya yang dipilih, jadi tidak perlu dilipat lagi */
    .riwayat { margin:0 16px 14px;border:1px solid #f3f4f6;border-radius:9px;overflow:hidden; }
    .riwayat-judul { padding:9px 12px;background:#f9fafb;font-size:12px;font-weight:700;color:#374151;display:flex;align-items:baseline;gap:8px;flex-wrap:wrap; }
    .riwayat-ket { font-size:10.5px;font-weight:600;color:#9ca3af;text-transform:none;letter-spacing:0; }
    .riwayat-kepala { display:grid;grid-template-columns:172px minmax(240px,1fr) 86px 104px;gap:4px 14px;padding:7px 12px;background:#fcfcfd;border-top:1px solid #f3f4f6;font-size:9.5px;font-weight:700;color:#b6bcc6;text-transform:uppercase;letter-spacing:.5px; }
    .riwayat-list { max-height:286px;overflow-y:auto; }
    .riwayat-item { display:grid;grid-template-columns:172px minmax(240px,1fr) 86px 104px;justify-content:start;align-items:start;gap:4px 14px;padding:8px 12px;border-top:1px solid #f3f4f6;font-size:12px; }
    .riwayat-thn { font-size:10.5px;color:#6b7280;font-weight:700;white-space:nowrap;line-height:1.5; }
    .riwayat-thn em { font-style:normal;color:#c4c8cf;margin:0 3px; }
    .riwayat-jab { color:#374151;line-height:1.45;min-width:0; }
    .riwayat-nama { display:block; }
    .riwayat-grade { display:flex;flex-direction:column;gap:3px;align-items:flex-start; }
    .riwayat-jg { display:inline-block;padding:1px 6px;border-radius:5px;background:#eef2ff;color:#4338ca;font-size:10px;font-weight:700;white-space:nowrap; }
    .riwayat-jg.pg { background:#fdf4ff;color:#a21caf; }
    .riwayat-tipe { display:inline-block;padding:2px 8px;border-radius:20px;font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:.3px;background:#f1f5f9;color:#475569;white-space:nowrap;justify-self:start; }
    .riwayat-tipe.t-promosi    { background:#dcfce7;color:#15803d; }
    .riwayat-tipe.t-demosi     { background:#fee2e2;color:#dc2626; }
    .riwayat-tipe.t-mutasi     { background:#faf5ff;color:#7c3aed; }
    .riwayat-tipe.t-rotasi     { background:#eff6ff;color:#1d4ed8; }
    .riwayat-unit { display:block;font-size:10.5px;color:#9ca3af;margin-top:2px;line-height:1.4; }
    .riwayat-kosong { color:#d1d5db;font-weight:600;font-size:10px; }
    .riwayat-gabung { display:inline-block;margin-top:4px;padding:1px 7px;border-radius:20px;background:#eef2ff;color:#4338ca;font-size:9.5px;font-weight:700; }

    .riwayat-alat { display:flex;align-items:center;gap:9px;padding:8px 12px;background:#f9fafb;border-top:1px solid #f3f4f6;flex-wrap:wrap; }
    .btn-gabung { display:inline-flex;align-items:center;gap:6px;padding:5px 11px;border-radius:7px;border:1px solid #c7d2fe;background:#eef2ff;color:#4338ca;font-size:11.5px;font-weight:700;font-family:inherit;cursor:pointer;transition:all .12s; }
    .btn-gabung:hover:not(:disabled) { background:#e0e7ff; }
    .btn-gabung:disabled { opacity:.45;cursor:not-allowed; }
    .btn-pisah { padding:5px 11px;border-radius:7px;border:1px solid #e5e7eb;background:white;color:#6b7280;font-size:11.5px;font-weight:600;font-family:inherit;cursor:pointer; }
    .btn-pisah:hover:not(:disabled) { background:#f9fafb;color:#374151; }
    .btn-pisah:disabled { opacity:.45;cursor:not-allowed; }
    .alat-ket { font-size:11px;color:#9ca3af;line-height:1.45; }

    .riwayat-pilih.grup { box-shadow:inset 3px 0 0 #9ca3af; }
    .grup-tanda { display:inline-block;margin-top:3px;padding:1px 7px;border-radius:20px;background:#f3f4f6;color:#6b7280;font-size:9.5px;font-weight:700; }

    .riwayat-pilih.g1 { box-shadow:inset 3px 0 0 #4338ca; }
    .riwayat-pilih.g1 .grup-tanda { background:#eef2ff;color:#4338ca; }
    .riwayat-pilih.g2 { box-shadow:inset 3px 0 0 #b45309; }
    .riwayat-pilih.g2 .grup-tanda { background:#fef3c7;color:#b45309; }
    .riwayat-pilih.g3 { box-shadow:inset 3px 0 0 #0e7490; }
    .riwayat-pilih.g3 .grup-tanda { background:#cffafe;color:#0e7490; }
    .riwayat-pilih.g4 { box-shadow:inset 3px 0 0 #be185d; }
    .riwayat-pilih.g4 .grup-tanda { background:#fce7f3;color:#be185d; }
    .riwayat-pilih.g5 { box-shadow:inset 3px 0 0 #15803d; }
    .riwayat-pilih.g5 .grup-tanda { background:#dcfce7;color:#15803d; }
    .riwayat-pilih.g6 { box-shadow:inset 3px 0 0 #7c3aed; }
    .riwayat-pilih.g6 .grup-tanda { background:#f5f3ff;color:#7c3aed; }

    .riwayat-pilih { display:grid;grid-template-columns:18px 166px minmax(240px,620px) 84px 100px;justify-content:start;align-items:start;gap:4px 14px;padding:9px 12px;border-top:1px solid #f3f4f6;font-size:12px;cursor:pointer;transition:background .1s; }
    .riwayat-pilih:hover { background:#f9fafb; }
    .riwayat-pilih.sel { background:#f0fdf4; }
    .riwayat-pilih input { margin:0;accent-color:#15803d;cursor:pointer;margin-top:1px; }

    .suk-aksi { display:flex;align-items:center;gap:6px;flex-shrink:0; }
    .btn-act { width:28px;height:28px;border-radius:7px;border:1px solid #e5e7eb;background:white;display:flex;align-items:center;justify-content:center;cursor:pointer;transition:all .12s;padding:0; }
    .btn-act.edit:hover { background:#eff6ff;border-color:#bfdbfe; }
    .btn-act.edit svg { stroke:#3b82f6; }
    .btn-act.del:hover { background:#fef2f2;border-color:#fecaca; }
    .btn-act.del svg { stroke:#ef4444; }
    .btn-act svg { width:13px;height:13px;fill:none;stroke-width:2; }

    .empty-state { text-align:center;padding:54px 20px; }
    .empty-state svg { width:46px;height:46px;margin:0 auto 12px;display:block;stroke:#d1d5db;fill:none;stroke-width:1.5; }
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

    .modal-backdrop { position:fixed;inset:0;background:rgba(0,0,0,.45);backdrop-filter:blur(3px);z-index:1000;display:none;align-items:center;justify-content:center; }
    .modal-backdrop.show { display:flex; }
    .modal-box { background:white;border-radius:16px;padding:28px 30px;width:100%;max-width:1000px;margin:16px;box-shadow:0 20px 60px rgba(0,0,0,.2);animation:modalIn .25s cubic-bezier(.4,0,.2,1);max-height:92vh;overflow-y:auto; }
    .modal-box.sedang { max-width:820px; }
    .modal-box.kecil { max-width:400px;text-align:center; }
    @keyframes modalIn { from{opacity:0;transform:scale(.92);}to{opacity:1;transform:scale(1);} }
    .modal-title { font-size:16px;font-weight:700;color:#111827;margin-bottom:4px; }
    .modal-sub { font-size:12.5px;color:#6b7280;margin-bottom:18px;line-height:1.5; }
    .modal-icon-wrap { width:56px;height:56px;border-radius:50%;background:#fef2f2;display:flex;align-items:center;justify-content:center;margin:0 auto 16px; }
    .modal-icon-wrap svg { width:26px;height:26px;stroke:#ef4444;fill:none;stroke-width:1.8; }
    .modal-desc { font-size:13px;color:#6b7280;line-height:1.6;margin-bottom:22px; }
    .modal-actions { display:flex;gap:10px;margin-top:20px; }
    .modal-btn { flex:1;padding:11px;border-radius:10px;font-size:13px;font-weight:600;font-family:inherit;cursor:pointer;border:none;transition:all .15s; }
    .modal-btn.cancel { background:#f9fafb;color:#374151;border:1px solid #e5e7eb; }
    .modal-btn.green { background:#15803d;color:white; }
    .modal-btn.green:hover { background:#166534; }
    .modal-btn.danger { background:#ef4444;color:white; }
    .modal-btn.danger:hover { background:#dc2626; }

    .form-group { display:flex;flex-direction:column;gap:6px;margin-bottom:14px; }
    .form-label { font-size:11px;font-weight:700;color:#374151;text-transform:uppercase;letter-spacing:.5px; }
    .form-input { padding:10px 14px;border:1.5px solid #e5e7eb;border-radius:9px;font-size:13px;font-family:inherit;color:#111827;background:#fafafa;outline:none;transition:all .15s;width:100%;box-sizing:border-box; }
    .form-input:focus { border-color:#16a34a;background:white; }
    .form-hint { font-size:11.5px;color:#9ca3af;line-height:1.5; }
    textarea.form-input { resize:vertical;min-height:58px; }

    .cari-wrap { position:relative; }
    .cari-kotak { display:flex;align-items:center;gap:9px;border:1.5px solid #e5e7eb;border-radius:9px;padding:10px 13px;background:#fafafa;transition:all .15s; }
    .cari-kotak:focus-within { border-color:#16a34a;background:white; }
    .cari-kotak > svg { width:15px;height:15px;stroke:#9ca3af;fill:none;stroke-width:2;flex-shrink:0; }
    .cari-kotak input { border:none;background:none;outline:none;font-size:13px;font-family:inherit;color:#111827;width:100%; }
    .cari-hapus { cursor:pointer;color:#9ca3af;font-size:19px;line-height:1;display:none;flex-shrink:0;padding:0 2px; }
    .cari-hapus.tampil { display:block; }

    .cari-dropdown { display:none;position:absolute;left:0;right:0;top:100%;margin-top:5px;background:white;border:1px solid #e5e7eb;border-radius:9px;box-shadow:0 8px 24px rgba(0,0,0,.12);z-index:100;max-height:246px;overflow-y:auto; }
    .cari-dropdown.tampil { display:block; }
    .cari-item { display:flex;align-items:center;gap:11px;padding:9px 13px;cursor:pointer;border-bottom:1px solid #f3f4f6; }
    .cari-item:last-child { border-bottom:none; }
    .cari-item:hover, .cari-item.sorot { background:#f0fdf4; }
    .cari-ava { width:30px;height:30px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:10px;font-weight:700;flex-shrink:0; }
    .cari-isi { flex:1;min-width:0; }
    .cari-nama { font-size:13px;font-weight:600;color:#111827;white-space:nowrap;overflow:hidden;text-overflow:ellipsis; }
    .cari-nik { font-size:11px;color:#9ca3af;margin-top:1px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis; }
    .cari-nihil { padding:13px 14px;font-size:13px;color:#9ca3af; }
    .cari-lagi { padding:8px 14px;font-size:11px;color:#9ca3af;background:#f9fafb;border-top:1px solid #f3f4f6;font-weight:600; }

    .profil { display:none;margin-top:12px;border:1px solid #e5e7eb;border-radius:10px;overflow:hidden; }
    .profil.tampil { display:block; }
    .profil-head { display:flex;align-items:center;justify-content:space-between;gap:10px;padding:10px 13px;background:#f0fdf4;border-bottom:1px solid #dcfce7;flex-wrap:wrap; }
    .profil-nama { font-size:13.5px;font-weight:700;color:#111827; }
    .profil-grid { padding:14px 16px;display:grid;grid-template-columns:repeat(auto-fit,minmax(142px,1fr));gap:14px 18px; }
    .profil-memuat { padding:18px;text-align:center;font-size:12.5px;color:#9ca3af; }
    
    .petak-sub { display:block;font-weight:500;color:#9ca3af;font-size:11.5px;margin-top:1px;line-height:1.35; }
    .profil-galat { padding:14px;font-size:12.5px;color:#dc2626;background:#fef2f2; }


    @media (max-width:640px) { .suk-body, .profil-grid { grid-template-columns:repeat(auto-fit,minmax(118px,1fr)); } }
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

<a href="{{ route('suksesor.index', ['periode' => $periode]) }}" class="back-link">
    <svg viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
    Kembali ke Rencana Suksesi
</a>

<div class="page-header">
    <div>
        <div class="page-title">{{ $suksesiJabatan->nama_jabatan }}</div>
        <div class="title-chips">
            @if($suksesiJabatan->job_grade)<span class="chip chip-jg">JG {{ $suksesiJabatan->job_grade }}</span>@endif
            @if($suksesiJabatan->band)<span class="chip chip-band">{{ $suksesiJabatan->band }}</span>@endif
            @unless($suksesiJabatan->aktif)<span class="chip chip-mati">Tidak ada di struktur terakhir</span>@endunless
        </div>
    </div>
    <div class="head-actions">
        <form method="GET" action="{{ route('suksesor.show', $suksesiJabatan->id) }}">
            <div class="select-wrap">
                <select name="periode" class="filter-select" onchange="this.form.submit()">
                    @foreach($periodeList as $t)
                        <option value="{{ $t }}" {{ $periode == $t ? 'selected' : '' }}>Periode {{ $t }}</option>
                    @endforeach
                </select>
            </div>
        </form>
        <button type="button" class="btn-primary" onclick="bukaTambah()">
            <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Tambah Suksesor
        </button>
    </div>
</div>

{{-- Pejabat saat ini --}}
<div class="card">
    <div class="card-head"><div class="card-title">Pejabat Saat Ini</div></div>
    <div class="card-body">
        @if($pejabat)
        <div class="pej-grid">
            <div class="pej-cell">
                <div class="k">Nama</div>
                <div class="pej-nama"><a href="{{ route('karyawan.show', $pejabat->nik) }}">{{ $pejabat->nama }}</a></div>
                <div class="td-sub">NIK {{ $pejabat->nik }}</div>
            </div>
            <div class="pej-cell">
                <div class="k">Job Grade</div>
                <div class="v">{{ $pejabat->jobGrade->job_grade ?? '—' }} <span style="color:#9ca3af;font-weight:500;">· {{ $pejabat->band }}</span></div>
            </div>
            <div class="pej-cell">
                <div class="k">Usia</div>
                <div class="v">{{ $pejabat->usia_lengkap }}</div>
            </div>
            <div class="pej-cell">
                <div class="k">Tanggal Pensiun</div>
                <div class="v">{{ $pejabat->tanggal_pensiun?->translatedFormat('d F Y') ?? '—' }}</div>
            </div>
            <div class="pej-cell">
                <div class="k">Sisa Masa Kerja</div>
                @php $urgen = $pejabat->tanggal_pensiun && $pejabat->tanggal_pensiun->lessThanOrEqualTo(now()->addMonths(24)); @endphp
                <div class="v {{ $urgen ? 'merah' : '' }}">{{ $pejabat->sisa_pensiun_label }}</div>
            </div>
        </div>
        @else
        <div class="kosong-box">
            <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            <div>
                <strong>Jabatan ini sedang kosong</strong><br>
                Tidak ada pejabat yang menduduki posisi ini pada periode struktur terakhir.
            </div>
        </div>
        @endif
    </div>
</div>

{{-- Daftar suksesor --}}
<div class="card">
    <div class="card-head">
        <div class="card-title">Daftar Suksesor · Periode {{ $periode }}</div>
        <div style="font-size:12px;color:#6b7280;">{{ $suksesors->count() }} calon</div>
    </div>

    @if($suksesors->isEmpty())
        <div class="empty-state">
            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6M22 11h-6"/></svg>
            <p>Belum ada suksesor untuk jabatan ini</p>
            <span>Tekan <strong>Tambah Suksesor</strong> untuk mendaftarkan calon pengganti.</span>
        </div>
    @else
    <div class="card-body">
        @foreach($suksesors as $s)
        @php
            $p      = $profil[$s->id] ?? null;
            $warnaR = $p ? \App\Support\PenilaianSuksesor::warnaReadiness($p['readiness']) : null;
            // Promosi/Rotasi disimpulkan dari band — lihat Suksesor::jenisOtomatis().
            $jenis  = $s->jenis;
            $wJ     = \App\Models\Suksesor::warnaJenis($jenis);
        @endphp
        <div class="suk">
            <div class="suk-head">
                <div class="suk-no {{ $s->urutan <= 1 ? 'utama' : '' }}">{{ $s->urutan }}</div>
                <div class="suk-id">
                    <div class="suk-nama">
                        @if($s->karyawan)
                            <a href="{{ route('karyawan.show', $s->karyawan->nik) }}">{{ $s->karyawan->nama }}</a>
                        @else — @endif
                    </div>
                    <div class="suk-jab">{{ $p['jabatan_saat_ini'] ?? '—' }}@if($p) · NIK {{ $p['nik'] }}@endif</div>
                </div>

                @if($jenis)
                <span class="badge" style="background:{{ $wJ['bg'] }};color:{{ $wJ['text'] }}">{{ $jenis }}</span>
                @endif

                @if($p)
                <div class="suk-skor">
                    <div style="text-align:right;">
                        <div class="skor-angka">{{ rtrim(rtrim(number_format($p['skor'], 1, ',', ''), '0'), ',') }}</div>
                        <div class="skor-ket">Bobot</div>
                    </div>
                    <span class="badge" style="background:{{ $warnaR['bg'] }};color:{{ $warnaR['text'] }}">{{ $p['readiness'] }}</span>
                </div>
                @endif

                <div class="suk-aksi">
                    <button type="button" class="btn-act edit" title="Ubah"
                        onclick="bukaEdit({{ $s->id }}, {{ Illuminate\Support\Js::from($s->karyawan->nama ?? '-') }}, {{ $s->urutan }}, {{ Illuminate\Support\Js::from($s->catatan ?? '') }})">
                        <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4Z"/></svg>
                    </button>
                    <button type="button" class="btn-act del" title="Hapus"
                        onclick="bukaHapus({{ $s->id }}, {{ Illuminate\Support\Js::from($s->karyawan->nama ?? '-') }})">
                        <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m5 0V4a2 2 0 0 1 2-2h0a2 2 0 0 1 2 2v2"/></svg>
                    </button>
                </div>
            </div>

            @if($p)
            <div class="suk-body">
                <div class="f"><div class="k">Person Grade</div><div class="v">{{ $p['person_grade'] }}</div></div>
                <div class="f"><div class="k">Usia</div><div class="v">{{ $p['usia'] }}</div></div>
                <div class="f">
                    <div class="k">MDG Band</div>
                    <div class="v {{ $p['mdg_band'] === '—' ? 'kosong' : '' }}">{{ $p['mdg_band'] }}</div>
                </div>
                <div class="f">
                    <div class="k">Pendidikan</div>
                    <div class="v">{{ $p['jenjang_pendidikan'] }}</div>
                    <div class="v" style="font-weight:500;color:#9ca3af;font-size:11.5px;">{{ $p['jurusan'] }}</div>
                </div>
                <div class="f">
                    <div class="k">Kalibrasi</div>
                    <div class="v {{ $p['kalibrasi'] ? '' : 'kosong' }}">
                        @forelse($p['kalibrasi'] as $x)
                            <span class="thn"><em>{{ $x['tahun'] }}</em> {{ $x['nilai'] }}</span>
                        @empty — @endforelse
                    </div>
                </div>
                <div class="f">
                    <div class="k">KPI</div>
                    <div class="v {{ $p['kpi'] ? '' : 'kosong' }}">
                        @forelse($p['kpi'] as $x)
                            <span class="thn"><em>{{ $x['tahun'] }}</em> {{ rtrim(rtrim(number_format($x['nilai'], 2, ',', ''), '0'), ',') }}</span>
                        @empty — @endforelse
                    </div>
                </div>
                <div class="f">
                    <div class="k">Talent Pool</div>
                    <div class="v">
                        @if($p['talent_pool'])
                            <span class="badge badge-{{ $p['talent_pool'] }}">{{ $p['talent_pool_label'] }}</span>
                        @else
                            <span style="color:#d1d5db;font-weight:500;">Non talent</span>
                        @endif
                    </div>
                </div>
                <div class="f">
                    <div class="k">Assessment</div>
                    <div class="v {{ $p['assessment'] ? '' : 'kosong' }}">{{ $p['assessment_label'] }}</div>
                    @if($p['assessment_tanggal'])
                        <div class="v" style="font-weight:500;color:#9ca3af;font-size:11.5px;">{{ $p['assessment_tanggal'] }}</div>
                    @endif
                </div>
            </div>

            @php
                // Hanya riwayat yang dipilih yang ditampilkan; kalau belum ada
                // yang dipilih, jatuh ke 3 terbaru. Lihat Suksesor::riwayatDitampilkan().
                $riwayatTampil = $s->riwayatDitampilkan($p['history_jabatan']);
            @endphp
            @if($riwayatTampil)
            <div class="riwayat">
                <div class="riwayat-judul">
                    Riwayat Jabatan
                    <span class="riwayat-ket">
                        {{ count($riwayatTampil) }} dari {{ count($p['history_jabatan']) }}
                        @if($s->riwayatDipilih->isEmpty()) · bawaan @endif
                    </span>
                </div>
                <div class="riwayat-kepala">
                    <span>Periode</span><span>Jabatan</span><span>Grade</span><span>Jenis</span>
                </div>
                <div class="riwayat-list">
                    @foreach($riwayatTampil as $h)
                    <div class="riwayat-item">
                        <span class="riwayat-thn">{{ $h['mulai'] ?? '—' }}<em>–</em>{{ $h['selesai'] ?? 'sekarang' }}</span>
                        <span class="riwayat-jab">
                            <span class="riwayat-nama">{{ $h['jabatan'] }}</span>
                            @if($h['unit'])<span class="riwayat-unit">{{ $h['unit'] }}</span>@endif
                            @if($h['gabungan'] ?? null)
                                {{-- Disebutkan terang-terangan: rentangnya hasil
                                     penggabungan beberapa periode, bukan satu baris asli. --}}
                                <span class="riwayat-gabung">{{ $h['gabungan'] }} periode digabung</span>
                            @endif
                        </span>
                        <span class="riwayat-grade">
                            @if($h['jg'])<span class="riwayat-jg">JG {{ $h['jg'] }}</span>@endif
                            @if($h['pg'])<span class="riwayat-jg pg">PG {{ $h['pg'] }}</span>@endif
                            @if(! $h['jg'] && ! $h['pg'])<span class="riwayat-kosong">—</span>@endif
                        </span>
                        @if($h['tipe'])
                            <span class="riwayat-tipe t-{{ $h['tipe'] }}">{{ ucfirst($h['tipe']) }}</span>
                        @else
                            <span></span>
                        @endif
                    </div>
                    @endforeach
                </div>
            </div>
            @endif
            @endif

            @if($s->catatan)
            <div class="suk-kaki"><div class="suk-catatan">{{ $s->catatan }}</div></div>
            @endif
        </div>
        @endforeach
    </div>
    @endif
</div>

{{-- ===== Modal tambah ===== --}}
<div class="modal-backdrop" id="mdTambah" onclick="if(event.target===this) tutup('mdTambah')">
    <div class="modal-box">
        <div class="modal-title">Tambah Suksesor</div>
        <div class="modal-sub">{{ $suksesiJabatan->nama_jabatan }} · Periode {{ $periode }}</div>

        <form method="POST" action="{{ route('suksesor.store', $suksesiJabatan->id) }}" id="formTambah">
            @csrf
            <input type="hidden" name="periode" value="{{ $periode }}">
            <input type="hidden" name="karyawan_id" id="karyawanId" required>

            <div class="form-group">
                <label class="form-label">Cari NIK / Nama Karyawan</label>
                {{-- Pola yang sama dengan "Assign Karyawan" di Struktur Organisasi:
                     kotak cari polos + dropdown mengambang. Karena dropdown-nya
                     melayang di atas isi modal, tinggi modal tidak berubah. --}}
                <div class="cari-wrap">
                    <div class="cari-kotak">
                        <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                        <input type="text" id="pickCari" autocomplete="off"
                               placeholder="Ketik atau paste NIK / nama..."
                               oninput="cariKaryawan(this.value)" onkeydown="cariKeydown(event)">
                        <span class="cari-hapus" id="pickHapus" onclick="hapusCari()">&times;</span>
                    </div>
                    <div class="cari-dropdown" id="pickDropdown"></div>
                </div>

                {{-- Data berikut tidak diketik: ditarik sendiri begitu nama dipilih. --}}
                <div class="profil" id="profil"></div>
            </div>

            <div class="form-group">
                <label class="form-label">Urutan Prioritas</label>
                <input type="number" name="urutan" class="form-input" min="1" max="20" placeholder="Kosongkan untuk ditaruh di urutan terakhir">
                <div class="form-hint">1 = calon utama. Dikosongkan berarti ditambahkan di belakang calon yang sudah ada.</div>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan <span style="color:#9ca3af;font-weight:500;text-transform:none;">(opsional)</span></label>
                <textarea name="catatan" class="form-input" maxlength="500" placeholder="Mis. perlu penguatan sisi komersial, rencana rotasi ke unit lain…"></textarea>
            </div>

            <div class="modal-actions">
                <button type="button" class="modal-btn cancel" onclick="tutup('mdTambah')">Batal</button>
                <button type="submit" class="modal-btn green">Simpan</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== Modal ubah ===== --}}
<div class="modal-backdrop" id="mdEdit" onclick="if(event.target===this) tutup('mdEdit')">
    <div class="modal-box sedang">
        <div class="modal-title">Ubah Suksesor</div>
        <div class="modal-sub" id="editNama"></div>

        <form method="POST" id="formEdit">
            @csrf
            @method('PUT')

            <div class="form-group">
                <label class="form-label">Riwayat Jabatan yang Ditampilkan</label>
                <div class="riwayat" style="margin:0;" id="editRiwayat"></div>
                <div class="form-hint">Tanpa satu pun dicentang, yang tampil {{ \App\Models\Suksesor::JUMLAH_RIWAYAT_BAWAAN }} riwayat terbaru.</div>
            </div>

            <div class="form-group">
                <label class="form-label">Urutan Prioritas</label>
                <input type="number" name="urutan" id="editUrutan" class="form-input" min="1" max="20" required>
            </div>

            <div class="form-group">
                <label class="form-label">Catatan <span style="color:#9ca3af;font-weight:500;text-transform:none;">(opsional)</span></label>
                <textarea name="catatan" id="editCatatan" class="form-input" maxlength="500"></textarea>
            </div>

            <div class="modal-actions">
                <button type="button" class="modal-btn cancel" onclick="tutup('mdEdit')">Batal</button>
                <button type="submit" class="modal-btn green">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

{{-- ===== Modal hapus ===== --}}
<div class="modal-backdrop" id="mdHapus" onclick="if(event.target===this) tutup('mdHapus')">
    <div class="modal-box kecil">
        <div class="modal-icon-wrap">
            <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6m5 0V4a2 2 0 0 1 2-2h0a2 2 0 0 1 2 2v2"/></svg>
        </div>
        <div class="modal-title">Hapus suksesor?</div>
        <div class="modal-desc"><strong id="hapusNama"></strong> akan dihapus dari daftar suksesor jabatan ini. Data karyawannya sendiri tidak terpengaruh.</div>
        <form method="POST" id="formHapus">
            @csrf
            @method('DELETE')
            <div class="modal-actions">
                <button type="button" class="modal-btn cancel" onclick="tutup('mdHapus')">Batal</button>
                <button type="submit" class="modal-btn danger">Hapus</button>
            </div>
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
    /* ===== Toast ===== */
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

    /* ===== Modal ===== */
    function tutup(id) { document.getElementById(id).classList.remove('show'); }
    function buka(id)  { document.getElementById(id).classList.add('show'); }
    document.addEventListener('keydown', e => {
        if (e.key === 'Escape') document.querySelectorAll('.modal-backdrop.show').forEach(m => m.classList.remove('show'));
    });

    /* ===== Pemilih karyawan + profil otomatis ===== */
    // Alamat profil memakai NIK, bukan id: Karyawan::getRouteKeyName() = 'nik',
    // jadi route binding mencarinya lewat NIK.
    const URL_PROFIL = @json(url('suksesor/kandidat')) + '/{nik}/profil';

    /**
     * Daftar riwayat sebagai centang. Dipakai modal tambah DAN modal ubah,
     * supaya keduanya tidak pernah tampil beda.
     *
     * dipilih = null → pakai bawaan (tiga terbaru tercentang).
     * dipilih = []   → tidak ada yang tercentang.
     */
    function htmlRiwayatPilih(daftar, dipilih, grup) {
        grup = grup || {};
        const baris = (daftar || []).map(h => {
            // Susunan kolomnya harus sama persis dengan versi Blade di kartu
            // suksesor, supaya isi modal dan hasil akhirnya tidak terlihat beda.
            const jg    = h.jg ? `<span class="riwayat-jg">JG ${h.jg}</span>` : '';
            const pg    = h.pg ? `<span class="riwayat-jg pg">PG ${h.pg}</span>` : '';
            const grade = (jg || pg) ? jg + pg : '<span class="riwayat-kosong">—</span>';
            const tipe  = h.tipe ? `<span class="riwayat-tipe t-${h.tipe}">${h.tipe}</span>` : '<span></span>';
            const unit  = h.unit ? `<span class="riwayat-unit">${h.unit}</span>` : '';

            // Tidak ada yang tercentang otomatis: pengisi memulai dari kosong
            // dan memilih sendiri. Kartu yang belum diatur tetap menampilkan
            // beberapa riwayat terbaru lewat Suksesor::riwayatDitampilkan().
            const aktif   = dipilih ? dipilih.includes(h.id) : false;
            const centang = aktif ? ' checked' : '';
            const g       = grup[h.id] ?? '';
            const tanda   = g ? `<span class="grup-tanda">Gabungan ${g}</span>` : '';
            const kelasG  = g ? ' grup ' + kelasWarnaGrup(g) : '';

            return `<label class="riwayat-pilih${aktif ? ' sel' : ''}${kelasG}" data-id="${h.id}">`
                 + `<input type="checkbox" name="riwayat[]" value="${h.id}"${centang} onchange="tandaiRiwayat(this)">`
                 + `<input type="hidden" name="grup[${h.id}]" value="${g}">`
                 + `<span class="riwayat-thn">${h.mulai || '—'}<em>–</em>${h.selesai || 'sekarang'}</span>`
                 + `<span class="riwayat-jab">${h.jabatan}${unit}${tanda}</span>`
                 + `<span class="riwayat-grade">${grade}</span>`
                 + tipe + `</label>`;
        }).join('');

        return baris;
    }

    /** Bilah tombol penggabungan — diletakkan DI LUAR .riwayat-list supaya
     *  tidak ikut tergulung bersama daftarnya. */
    function htmlAlatRiwayat() {
        return `<div class="riwayat-alat">
            <button type="button" class="btn-gabung" onclick="gabungkanRiwayat(this)" disabled>Gabungkan terpilih</button>
            <button type="button" class="btn-pisah" onclick="pisahkanRiwayat(this)" disabled>Pisahkan</button>
            <span class="alat-ket">Centang periodenya lalu tekan Gabungkan untuk menjadikannya satu baris.</span>
        </div>`;
    }

    /** Hidupkan/matikan tombol sesuai apa yang sedang tercentang. */
    /**
     * Baris yang akan ikut digabung: yang tercentang DAN belum punya grup.
     *
     * Centangnya berarti "tampilkan baris ini", bukan "ikutkan ke gabungan
     * berikutnya". Kalau baris yang sudah bergrup ikut tersapu, gabungan kedua
     * akan menelan gabungan pertama dan semuanya melebur jadi satu.
     */
    function calonGabung(wadah) {
        return [...wadah.querySelectorAll('.riwayat-pilih')].filter(b =>
            b.querySelector('input[type=checkbox]').checked && ! b.classList.contains('grup'));
    }

    function segarkanAlatRiwayat(wadah) {
        if (! wadah) return;
        const calon   = calonGabung(wadah);
        const bergrup = [...wadah.querySelectorAll('.riwayat-pilih.grup')]
            .filter(b => b.querySelector('input[type=checkbox]').checked);

        const bGabung = wadah.querySelector('.btn-gabung');
        const bPisah  = wadah.querySelector('.btn-pisah');

        // Jumlahnya disebut di tombol supaya terlihat SEBELUM diklik berapa
        // periode yang akan disatukan — tanpa itu, salah sasaran baru ketahuan
        // setelah tersimpan.
        if (bGabung) {
            // Satu periode pun boleh dijadikan satu baris tersendiri — tiap
            // klik membentuk satu entri Career History, bukan hanya untuk
            // penugasan yang terpecah.
            bGabung.disabled    = calon.length < 1;
            bGabung.textContent = calon.length
                ? `Gabungkan ${calon.length} periode`
                : 'Gabungkan terpilih';
        }
        if (bPisah) {
            bPisah.disabled    = bergrup.length === 0;
            bPisah.textContent = bergrup.length ? `Pisahkan ${bergrup.length}` : 'Pisahkan';
        }

        // Keterangannya ikut berubah supaya tombol yang mati menjelaskan
        // dirinya sendiri — tanpa ini orang menyangka fiturnya rusak padahal
        // yang kurang cuma jumlah centangnya.
        const ket = wadah.querySelector('.alat-ket');
        if (ket) {
            ket.textContent = calon.length
                ? `${calon.length} periode tercentang akan dijadikan satu baris.`
                : 'Centang periodenya lalu tekan Gabungkan untuk menjadikannya satu baris.';
        }
    }

    function tandaiRiwayat(cb) {
        const baris = cb.closest('.riwayat-pilih');
        baris.classList.toggle('sel', cb.checked);
        // Baris yang dilepas centangnya tidak lagi jadi anggota grup.
        if (! cb.checked) lepasDariGrup(baris);
        segarkanAlatRiwayat(cb.closest('.riwayat'));
    }

    /** Warna berdaur tiap 6 gabungan; nomor grup menentukan kelasnya. */
    function kelasWarnaGrup(nomor) {
        return 'g' + (((parseInt(nomor, 10) - 1) % 6) + 1);
    }

    function lepasDariGrup(baris) {
        baris.classList.remove('grup', 'g1', 'g2', 'g3', 'g4', 'g5', 'g6');
        baris.querySelector('input[type=hidden]').value = '';
        baris.querySelector('.grup-tanda')?.remove();
    }

    function gabungkanRiwayat(tombol) {
        const wadah = tombol.closest('.riwayat');
        const pilih = calonGabung(wadah);

        if (pilih.length < 1) return;

        // Nomor grup baru = satu lebih tinggi dari yang sudah terpakai.
        const terpakai = [...wadah.querySelectorAll('.riwayat-pilih input[type=hidden]')]
            .map(i => parseInt(i.value, 10)).filter(n => ! isNaN(n));
        const nomor = (terpakai.length ? Math.max(...terpakai) : 0) + 1;

        pilih.forEach(b => {
            b.classList.add('grup', kelasWarnaGrup(nomor));
            b.querySelector('input[type=hidden]').value = nomor;
            b.querySelector('.grup-tanda')?.remove();
            b.querySelector('.riwayat-jab')
             .insertAdjacentHTML('beforeend', `<span class="grup-tanda">Gabungan ${nomor}</span>`);
        });

        segarkanAlatRiwayat(wadah);
    }

    function pisahkanRiwayat(tombol) {
        const wadah = tombol.closest('.riwayat');
        [...wadah.querySelectorAll('.riwayat-pilih.grup')]
            .filter(b => b.querySelector('input[type=checkbox]').checked)
            .forEach(lepasDariGrup);
        segarkanAlatRiwayat(wadah);
    }

    let permintaanProfil = 0;

    // Seluruh kandidat dikirim sekali sebagai data, lalu hasilnya dirakit saat
    // diketik. Lebih ringan daripada menanam 657 baris HTML ke dalam modal.
    const KANDIDAT = @json($kandidat);

    const MAKS_HASIL = 20;
    let sorot = -1;

    // Disalin apa adanya dari Struktur Organisasi supaya warna & inisial
    // avatar seorang karyawan sama persis di kedua halaman.
    function avatarColor(str) {
        const colors = ['#15803d','#185fa5','#7c3aed','#d97706','#0891b2','#be185d','#dc2626','#374151'];
        let hash = 0;
        for (let i = 0; i < str.length; i++) hash = str.charCodeAt(i) + ((hash << 5) - hash);
        return colors[Math.abs(hash) % colors.length];
    }

    function initials(nama, max = 3) {
        nama = (nama || '').trim();
        if (nama === '') return '?';
        const kata = nama.split(/\s+/).filter(Boolean);
        if (kata.length === 1) return kata[0].substring(0, 2).toUpperCase();
        return kata.map(k => k.charAt(0)).join('').substring(0, max).toUpperCase();
    }

    function lolosHtml(t) {
        return String(t ?? '').replace(/[&<>"']/g, c =>
            ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' }[c]));
    }

    function tutupDropdown() {
        document.getElementById('pickDropdown').classList.remove('tampil');
        sorot = -1;
    }

    function cariKaryawan(nilai) {
        const kata = nilai.trim().toLowerCase();
        const dd   = document.getElementById('pickDropdown');
        document.getElementById('pickHapus').classList.toggle('tampil', nilai !== '');

        if (! kata) { tutupDropdown(); return; }

        // Hanya nama & NIK — sama seperti label kotaknya. Kalau jabatan ikut
        // dicari, baris hasilnya (yang cuma memuat nama + NIK) jadi tidak
        // menjelaskan kenapa orang itu muncul.
        const cocok = KANDIDAT.filter(k =>
            k.nama.toLowerCase().includes(kata) || k.nik.includes(kata));

        if (! cocok.length) {
            dd.innerHTML = '<div class="cari-nihil">Tidak ditemukan</div>';
        } else {
            dd.innerHTML = cocok.slice(0, MAKS_HASIL).map(k =>
                '<div class="cari-item" data-id="' + k.id + '" data-nik="' + lolosHtml(k.nik) + '"'
                + ' data-nama="' + lolosHtml(k.nama) + '" onclick="pilihKandidat(this)">'
                + '<div class="cari-ava" style="background:' + avatarColor(k.nama) + '">' + initials(k.nama) + '</div>'
                + '<div class="cari-isi"><div class="cari-nama">' + lolosHtml(k.nama) + '</div>'
                + '<div class="cari-nik">' + lolosHtml(k.nik) + '</div></div></div>'
            ).join('')
            + (cocok.length > MAKS_HASIL
                ? '<div class="cari-lagi">' + cocok.length + ' cocok — ketik lebih lengkap untuk mempersempit</div>'
                : '');
        }

        sorot = -1;
        dd.scrollTop = 0;
        dd.classList.add('tampil');
    }

    function pilihKandidat(el) {
        document.getElementById('karyawanId').value = el.dataset.id;
        document.getElementById('pickCari').value   = el.dataset.nama;
        document.getElementById('pickHapus').classList.add('tampil');
        tutupDropdown();
        muatProfil(el.dataset.nik);
    }

    function hapusCari() {
        const i = document.getElementById('pickCari');
        i.value = '';
        document.getElementById('karyawanId').value = '';
        document.getElementById('pickHapus').classList.remove('tampil');
        document.getElementById('profil').className = 'profil';
        document.getElementById('profil').innerHTML = '';
        permintaanProfil++;              // batalkan permintaan yang masih berjalan
        tutupDropdown();
        i.focus();
    }

    function cariKeydown(e) {
        const item = document.querySelectorAll('#pickDropdown .cari-item');
        if (! item.length) { if (e.key === 'Escape') tutupDropdown(); return; }

        if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
            sorot = e.key === 'ArrowDown'
                ? Math.min(sorot + 1, item.length - 1)
                : Math.max(sorot - 1, 0);
            item.forEach(x => x.classList.remove('sorot'));
            item[sorot].classList.add('sorot');
            item[sorot].scrollIntoView({ block: 'nearest' });
            e.preventDefault();
        } else if (e.key === 'Enter') {
            // Jangan biarkan Enter mengirim form saat dropdown terbuka.
            e.preventDefault();
            if (sorot >= 0) item[sorot].click();
        } else if (e.key === 'Escape') {
            tutupDropdown();
        }
    }

    // Klik di luar kotak cari menutup dropdown.
    document.addEventListener('click', e => {
        if (! e.target.closest('.cari-wrap')) tutupDropdown();
    });

    function petak(label, isi, kosong) {
        const kelas = kosong ? 'v kosong' : 'v';
        return `<div class="f"><div class="k">${label}</div><div class="${kelas}">${isi}</div></div>`;
    }

    function daftarTahun(baris, angka) {
        if (!baris || !baris.length) return { isi: '—', kosong: true };
        const isi = baris.map(x => {
            const n = angka ? String(x.nilai).replace('.', ',') : x.nilai;
            return `<span class="thn"><em>${x.tahun}</em> ${n}</span>`;
        }).join('');
        return { isi, kosong: false };
    }

    function muatProfil(nik) {
        const kotak = document.getElementById('profil');
        const seri  = ++permintaanProfil;

        kotak.className = 'profil tampil';
        kotak.innerHTML = '<div class="profil-memuat">Mengambil data karyawan…</div>';

        fetch(URL_PROFIL.replace('{nik}', encodeURIComponent(nik)), { headers: { 'Accept': 'application/json' } })
            .then(r => { if (!r.ok) throw new Error(r.status); return r.json(); })
            .then(p => {
                // Abaikan jawaban yang datang terlambat setelah nama lain dipilih.
                if (seri !== permintaanProfil) return;

                const kal = daftarTahun(p.kalibrasi, false);
                const kpi = daftarTahun(p.kpi, true);

                const talent = p.talent_pool
                    ? `<span class="badge badge-${p.talent_pool}">${p.talent_pool_label}</span>`
                    : '<span style="color:#d1d5db;font-weight:500;">Non talent</span>';

                // Riwayat tampil sebagai centang: tiga terbaru dipilih duluan,
                // sisanya terserah pengisi.
                // Kalau orang ini pernah diatur di jabatan lain, pilihannya dipakai
        // sebagai titik awal supaya tidak perlu dicentang ulang.
        const ingat   = p.riwayat_tersimpan || { dipilih: [], grup: {} };
        const diingat = (ingat.dipilih || []).length > 0;
        const riwayat = htmlRiwayatPilih(p.history_jabatan, diingat ? ingat.dipilih : null, ingat.grup);

                kotak.innerHTML = `
                    <div class="profil-head">
                        <div>
                            <div class="profil-nama">${p.nama}</div>
                            <div class="pick-meta">${p.jabatan_saat_ini} · NIK ${p.nik}</div>
                        </div>
                        <div class="suk-skor">
                            <div style="text-align:right;">
                                <div class="skor-angka">${String(p.skor).replace('.', ',')}</div>
                                <div class="skor-ket">Bobot</div>
                            </div>
                            <span class="badge" style="background:${p.readiness_warna.bg};color:${p.readiness_warna.text}">${p.readiness}</span>
                        </div>
                    </div>
                    <div class="profil-grid">
                        ${petak('Person Grade', p.person_grade, false)}
                        ${petak('Usia', p.usia, false)}
                        ${petak('MDG Band', p.mdg_band, p.mdg_band === '—')}
                        ${petak('Pendidikan', p.jenjang_pendidikan
                            + `<span class="petak-sub">${p.jurusan}</span>`, false)}
                        ${petak('Kalibrasi', kal.isi, kal.kosong)}
                        ${petak('KPI', kpi.isi, kpi.kosong)}
                        ${petak('Talent Pool', talent, false)}
                        ${petak('Assessment', p.assessment_label
                            + (p.assessment_tanggal ? `<span class="petak-sub">${p.assessment_tanggal}</span>` : ''), !p.assessment)}
                    </div>
                    ${riwayat ? `<div class="riwayat" style="margin:0 13px 13px;">
                        <div class="riwayat-judul">Riwayat Jabatan
                            <span class="riwayat-ket">${diingat
                                ? `pilihan dari jabatan lain ikut terbawa — ${p.history_jabatan.length} riwayat`
                                : `centang yang mau ditampilkan — ${p.history_jabatan.length} riwayat`}</span>
                        </div>
                        <div class="riwayat-list">${riwayat}</div>
                        ${htmlAlatRiwayat()}
                    </div>` : ''}
                `;
            })
            .then(() => {
                if (seri === permintaanProfil) {
                    segarkanAlatRiwayat(kotak.querySelector('.riwayat'));
                }
            })
            .catch(() => {
                if (seri !== permintaanProfil) return;
                kotak.innerHTML = '<div class="profil-galat">Gagal mengambil data karyawan. Coba pilih ulang namanya.</div>';
            });
    }

    function bukaTambah() {
        const f = document.getElementById('formTambah');
        f.reset();
        document.getElementById('karyawanId').value = '';
        document.getElementById('profil').className = 'profil';
        document.getElementById('profil').innerHTML = '';
        permintaanProfil++;              // batalkan permintaan yang masih berjalan
        document.getElementById('pickCari').value = '';
        document.getElementById('pickHapus').classList.remove('tampil');
        tutupDropdown();
        buka('mdTambah');
        // Daftarnya kosong sampai diketik, jadi kursor langsung ditaruh di
        // kotak cari — kalau tidak, modalnya terlihat seperti tidak berisi apa pun.
        setTimeout(() => document.getElementById('pickCari').focus(), 50);
    }

    // Jangan kirim form tanpa karyawan terpilih.
    document.getElementById('formTambah').addEventListener('submit', e => {
        if (!document.getElementById('karyawanId').value) {
            e.preventDefault();
            document.getElementById('pickCari').focus();
            const kotak = document.getElementById('profil');
            kotak.className = 'profil tampil';
            kotak.innerHTML = '<div class="profil-galat">Pilih dulu karyawannya.</div>';
        }
    });

    /* ===== Ubah ===== */
    // Riwayat tiap suksesor + mana yang sudah dipilih, dikirim sekali untuk
    // seluruh halaman. Jumlah suksesor per jabatan sedikit, jadi ini ringan —
    // dan modal ubah tidak perlu menembak server lagi saat dibuka.
    const RIWAYAT_SUKSESOR = @json($riwayatSuksesor);

    function bukaEdit(id, nama, urutan, catatan) {
        const form = document.getElementById('formEdit');
        form.action = @json(url('suksesor/kandidat')) + '/' + id;
        document.getElementById('editNama').textContent = nama;
        document.getElementById('editUrutan').value = urutan;
        document.getElementById('editCatatan').value = catatan || '';

        // Belum ada yang dipilih -> kirim null, bukan [], supaya tiga terbaru
        // ikut tercentang persis seperti yang sedang tampil di kartunya.
        const d = RIWAYAT_SUKSESOR[id] || { daftar: [], dipilih: [] };
        document.getElementById('editRiwayat').innerHTML = d.daftar.length
            ? `<div class="riwayat-judul">Riwayat Jabatan
                   <span class="riwayat-ket">centang yang mau ditampilkan — ${d.daftar.length} riwayat</span>
               </div>
               <div class="riwayat-list">${htmlRiwayatPilih(d.daftar, d.dipilih.length ? d.dipilih : null, d.grup)}</div>
               ${htmlAlatRiwayat()}`
            : '<div class="pick-kosong">Karyawan ini belum punya riwayat jabatan.</div>';

        segarkanAlatRiwayat(document.getElementById('editRiwayat'));

        buka('mdEdit');
    }

    /* ===== Hapus ===== */
    function bukaHapus(id, nama) {
        document.getElementById('formHapus').action = @json(url('suksesor/kandidat')) + '/' + id;
        document.getElementById('hapusNama').textContent = nama;
        buka('mdHapus');
    }
</script>
@endpush
