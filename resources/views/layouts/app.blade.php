<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="icon" type="image/png" sizes="512x512" href="{{ asset('images/favicon.png') }}?v={{ filemtime(public_path('images/favicon.png')) }}">
    <link rel="shortcut icon" type="image/png" href="{{ asset('images/favicon.png') }}?v={{ filemtime(public_path('images/favicon.png')) }}">
    <link rel="apple-touch-icon" href="{{ asset('images/favicon.png') }}?v={{ filemtime(public_path('images/favicon.png')) }}">
    <title>SiMental - @yield('title')</title>
    {{-- ===== Design tokens (sistem desain global) ===== --}}
    <style>
        :root {
            --radius: 14px;
            --radius-sm: 10px;
            --card-border: #e7eaee;
            --card-shadow: 0 1px 2px rgba(16,24,40,0.04), 0 1px 3px rgba(16,24,40,0.03);
            --card-shadow-hover: 0 8px 24px rgba(16,24,40,0.08);
            --divider: #eef1f4;
            --brand: #15803d;
            --brand-600: #16a34a;
            --text-strong: #101828;
            --text: #344054;
            --text-muted: #667085;
            --text-faint: #98a2b3;

            /* Skala tipografi */
            --fs-hero: 28px; --fs-h1: 20px; --fs-h2: 15px;
            --fs-title: 13px; --fs-body: 13px; --fs-sm: 12px; --fs-xs: 11px;

            /* Palet chart — disiplin (magnitude=1 hue hijau, status=tetap, kategorikal=urutan) */
            --chart-brand: #16a34a;                 /* bar magnitude (1 hue) */
            --chart-good: #0ca30c; --chart-warning: #f59e0b;
            --chart-serious: #ec835a; --chart-critical: #dc2626;
            --chart-cat-1: #2a78d6; --chart-cat-2: #e87ba4;   /* kategorikal (mis. gender) */
            --seq-1: #dcfce7; --seq-2: #86efac; --seq-3: #22c55e; --seq-4: #15803d; /* ramp hijau ordinal */
        }
        /* Tombol standar (opsional, untuk dipakai lintas halaman) */
        .btn { display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:10px 18px;border-radius:10px;font-size:var(--fs-body);font-weight:600;font-family:inherit;cursor:pointer;border:1px solid transparent;text-decoration:none;transition:all .15s;line-height:1; }
        .btn svg { width:15px;height:15px;fill:none;stroke-width:2; }
        .btn-primary { background:var(--brand);color:#fff; }
        .btn-primary:hover { background:#166534;box-shadow:0 4px 12px rgba(21,128,61,.25); }
        .btn-outline { background:#fff;color:var(--text);border-color:var(--card-border); }
        .btn-outline:hover { background:#f9fafb;border-color:#bbf7d0;color:var(--brand); }

        /* Tombol Import lintas modul */
        .btn-import { display:inline-flex;align-items:center;gap:6px;background:#fff;color:var(--text);border:1px solid var(--card-border);padding:8px 14px;border-radius:8px;font-size:12px;font-weight:600;font-family:inherit;cursor:pointer;white-space:nowrap;text-decoration:none;transition:all .15s; }
        .btn-import:hover { background:#f0fdf4;border-color:#bbf7d0;color:var(--brand); }
        .btn-import svg { width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2; }

        /* Tombol "Lihat" pada tabel */
        .btn-view { display:inline-flex;align-items:center;gap:6px;padding:6px 12px;border-radius:7px;border:1px solid #e5e7eb;background:white;color:#374151;font-size:12px;font-weight:600;text-decoration:none;transition:all 0.12s;white-space:nowrap; }
        .btn-view:hover { background:#f0fdf4;border-color:#bbf7d0;color:#15803d; }
        .btn-view svg { width:12px;height:12px;stroke:currentColor;fill:none;stroke-width:2; }
    </style>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    {{-- Baca cookie & pasang class collapsed SEBELUM halaman render (cegah kedip) --}}
    <script>
        if (document.cookie.split('; ').find(c => c.startsWith('sidebar_collapsed=1'))) {
            document.documentElement.classList.add('sidebar-collapsed');
        }
    </script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: #f9fafb; display: flex; height: 100vh; overflow: hidden; }

        .sidebar-overlay {
            display: none; position: fixed; inset: 0;
            background: rgba(0,0,0,0.4); z-index: 40; backdrop-filter: blur(2px);
        }
        .sidebar-overlay.show { display: block; }

        .sidebar {
            width: 248px; min-width: 248px; background: white;
            border-right: 1px solid #e5e7eb; display: flex; flex-direction: column;
            height: 100vh; overflow: visible;
            transition: all 0.25s cubic-bezier(0.4,0,0.2,1);
            position: relative; z-index: 50; flex-shrink: 0;
            box-shadow: 1px 0 0 rgba(15,23,42,.02), 2px 0 16px rgba(15,23,42,.03);
        }
        html.sidebar-collapsed .sidebar { width: 64px; min-width: 64px; }
        html.sidebar-collapsed .sidebar .brand-text,
        html.sidebar-collapsed .sidebar .nav-section-label, html.sidebar-collapsed .sidebar .nav-text,
        html.sidebar-collapsed .sidebar .user-info { display: none; }
        html.sidebar-collapsed .sidebar .nav-link { justify-content: center; padding: 10px; }
        html.sidebar-collapsed .sidebar .nav-link svg { margin: 0; }
        html.sidebar-collapsed .sidebar .toggle-chevron { display: none; }
        html.sidebar-collapsed .sidebar .master-sub { display: none; }
        html.sidebar-collapsed .sidebar .user-row { justify-content: center; padding: 8px; }
        html.sidebar-collapsed .sidebar .brand-row { justify-content: center; }
        html.sidebar-collapsed .sidebar .brand-icon { margin: 0; }
        /* Sidebar menciut hanya 64px — kecilkan padding agar kotak logo 44px tetap muat */
        html.sidebar-collapsed .sidebar .sidebar-brand { padding-left: 8px; padding-right: 8px; }
        html.sidebar-collapsed .sidebar .logout-btn { justify-content: center; padding: 10px; }
        html.sidebar-collapsed .sidebar .collapse-btn svg { transform: rotate(180deg); }
        html.sidebar-collapsed .sidebar .nav-sep { display: none; }

        @media (max-width: 768px) {
            .sidebar { position: fixed; left: -248px; height: 100vh; z-index: 50; box-shadow: 4px 0 24px rgba(0,0,0,0.1); }
            .sidebar.mobile-open { left: 0; }
            .collapse-btn { display: none !important; } /* di HP pakai hamburger — sembunyikan tombol collapse agar tak dobel */
            html.sidebar-collapsed .sidebar { width: 248px; min-width: 248px; left: -248px; }
            html.sidebar-collapsed .sidebar .brand-text,
            html.sidebar-collapsed .sidebar .nav-section-label, html.sidebar-collapsed .sidebar .nav-text,
            html.sidebar-collapsed .sidebar .user-info { display: block; }
            html.sidebar-collapsed .sidebar .sidebar-brand { padding-left: 16px; padding-right: 16px; }
            html.sidebar-collapsed .sidebar .toggle-chevron { display: block; }
            html.sidebar-collapsed .sidebar .master-sub.open { display: block; }
            html.sidebar-collapsed .sidebar .nav-link { justify-content: flex-start; padding: 8px 10px; }
            html.sidebar-collapsed .sidebar .master-sub .nav-link { padding-left: 32px; }
            html.sidebar-collapsed .sidebar .user-row { justify-content: flex-start; padding: 10px; }
            html.sidebar-collapsed .sidebar .brand-row { justify-content: flex-start; }
            html.sidebar-collapsed .sidebar .logout-btn { justify-content: flex-start; padding: 8px 10px; }
        }

        .sidebar-brand { padding: 18px 16px 14px; display: flex; align-items: center; border-bottom: 1px solid #f3f4f6; flex-shrink: 0; }
        .brand-row { display: flex; align-items: center; gap: 10px; overflow: hidden; }
        .brand-icon { width: 44px; height: 44px; flex-shrink: 0; background: #f0fdf4; border-radius: 11px; display: flex; align-items: center; justify-content: center; border: 1px solid #bbf7d0; }
        .brand-icon img { width: 36px; height: 36px; object-fit: contain; }
        .brand-name { font-size: 13px; font-weight: 800; color: #111827; letter-spacing: 1px; white-space: nowrap; }
        .brand-sub { font-size: 9.5px; color: #9ca3af; margin-top: 1px; font-weight: 500; line-height: 1.3; }

        /* Collapse handle: kapsul menempel di tepi border sidebar, ikon double-chevron khas app corporate */
        .collapse-btn {
            position: absolute; top: 24px; right: -14px;
            width: 28px; height: 28px; border-radius: 9px; flex-shrink: 0;
            border: 1px solid #e5e7eb; background: linear-gradient(180deg, #ffffff, #f9fafb);
            display: flex; align-items: center; justify-content: center;
            cursor: pointer; color: #6b7280; z-index: 55;
            box-shadow: 0 2px 6px rgba(15,23,42,.08), 0 0 0 3px white;
            transition: all 0.2s cubic-bezier(0.4,0,0.2,1);
        }
        .collapse-btn:hover { background: linear-gradient(135deg, #16a34a, #15803d); border-color: #15803d; color: white; box-shadow: 0 6px 16px rgba(21,128,61,.35), 0 0 0 3px white; transform: scale(1.08); }
        .collapse-btn:active { transform: scale(0.92); }
        .collapse-btn svg { width: 14px; height: 14px; transition: transform 0.3s cubic-bezier(0.4,0,0.2,1); }

        .sidebar-nav { flex: 1; padding: 12px 10px; overflow-y: auto; overflow-x: hidden; }
        .sidebar-nav::-webkit-scrollbar { width: 3px; }
        .sidebar-nav::-webkit-scrollbar-thumb { background: #e5e7eb; border-radius: 10px; }

        .nav-group { margin-bottom: 8px; }
        .nav-section-label { font-size: 10px; font-weight: 700; color: #9ca3af; text-transform: uppercase; letter-spacing: .6px; padding: 10px 10px 5px; white-space: nowrap; overflow: hidden; }
        .nav-sep { height: 1px; background: #f3f4f6; margin: 8px 4px; }

        .nav-link { display: flex; align-items: center; gap: 10px; padding: 8px 11px; border-radius: 9px; color: #374151; text-decoration: none; font-size: 13px; font-weight: 500; transition: all 0.12s; margin-bottom: 2px; white-space: nowrap; overflow: hidden; position: relative; }
        .nav-link:hover { background: #f3f4f6; color: #111827; }
        .nav-link.active { background: #d6f5e6; color: #0f9b6e; font-weight: 700; box-shadow: none; }
        .nav-link.active:hover { background: #c4f0db; color: #0f9b6e; }
        .nav-link svg { width: 15px; height: 15px; flex-shrink: 0; stroke: currentColor; }
        .nav-text { overflow: hidden; text-overflow: ellipsis; }

        html.sidebar-collapsed .sidebar .nav-link:hover::after { content: attr(data-tooltip); position: absolute; left: 56px; top: 50%; transform: translateY(-50%); background: #111827; color: white; font-size: 12px; font-weight: 500; padding: 5px 10px; border-radius: 6px; white-space: nowrap; z-index: 100; pointer-events: none; box-shadow: 0 4px 12px rgba(0,0,0,0.15); }

        .master-toggle { cursor: pointer; user-select: none; }
        .master-toggle .toggle-chevron { width: 12px; height: 12px; margin-left: auto; flex-shrink: 0; transition: transform 0.2s; stroke: currentColor; fill: none; }
        .master-toggle.open .toggle-chevron { transform: rotate(180deg); }
        .master-sub { overflow: hidden; max-height: 0; transition: max-height 0.3s ease; }
        .master-sub.open { max-height: 520px; }
        .master-sub .nav-link { padding-left: 32px; font-size: 12.5px; color: #6b7280; }

        .sidebar-bottom { padding: 10px; border-top: 1px solid #f3f4f6; flex-shrink: 0; }
        .user-row { display: flex; align-items: center; gap: 10px; padding: 10px; border-radius: 10px; background: #f9fafb; overflow: hidden; border: 1px solid #f3f4f6; }
        .user-avatar { width: 30px; height: 30px; border-radius: 50%; flex-shrink: 0; background: linear-gradient(135deg, #16a34a, #15803d); display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; color: white; }
        .user-info { overflow: hidden; flex: 1; }
        .user-name { font-size: 12px; font-weight: 600; color: #111827; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .user-role { font-size: 10px; color: #9ca3af; margin-top: 1px; }

        .main-wrap { flex: 1; display: flex; flex-direction: column; overflow: hidden; min-width: 0; }
        .topbar { background: white; border-bottom: 1px solid #e5e7eb; padding: 0 20px; height: 56px; display: flex; align-items: center; justify-content: space-between; flex-shrink: 0; gap: 12px; }
        .topbar-left { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .hamburger { display: none; width: 34px; height: 34px; border-radius: 8px; border: 1px solid #e5e7eb; background: white; align-items: center; justify-content: center; cursor: pointer; color: #6b7280; flex-shrink: 0; transition: all 0.12s; }
        .hamburger:hover { background: #f3f4f6; }
        .hamburger svg { width: 18px; height: 18px; }
        @media (max-width: 768px) { .hamburger { display: flex; } }

        .breadcrumb { display: flex; align-items: center; gap: 6px; font-size: 13px; min-width: 0; }
        .breadcrumb-item { color: #9ca3af; white-space: nowrap; }
        .breadcrumb-item.active { color: #1a1a1a; font-weight: 600; overflow: hidden; text-overflow: ellipsis; }
        .breadcrumb-sep { color: #d1d5db; flex-shrink: 0; }

        .topbar-right { display: flex; align-items: center; gap: 10px; flex-shrink: 0; }
        .topbar-icon-btn { width: 34px; height: 34px; border-radius: 50%; border: 1px solid #e5e7eb; background: white; display: flex; align-items: center; justify-content: center; cursor: pointer; position: relative; color: #6b7280; transition: all 0.12s; flex-shrink: 0; }
        .topbar-icon-btn:hover { background: #f5f5f0; }
        .topbar-icon-btn svg { width: 16px; height: 16px; }
        .notif-badge { position: absolute; top: -5px; right: -5px; background: #ef4444; color: white; font-size: 10px; font-weight: 700; line-height: 1; min-width: 18px; height: 18px; padding: 0 5px; border-radius: 9px; box-sizing: border-box; display: flex; align-items: center; justify-content: center; border: 2px solid white; box-shadow: 0 1px 3px rgba(239,68,68,0.4); }

        /* Dropdown notifikasi */
        .notif-dropdown { position: absolute; right: 0; top: 44px; width: 360px; background: white; border-radius: 14px; border: 1px solid #e5e7eb; box-shadow: 0 12px 40px rgba(0,0,0,0.12); z-index: 1200; overflow: hidden; }
        .notif-dropdown #notifList { max-height: 380px; overflow-y: auto; }
        @media (max-width: 640px) {
            /* Di HP: dropdown compact menempel kanan bawah topbar; min() jaga agar tetap muat di layar sempit */
            .notif-dropdown { position: fixed; top: 62px; right: 10px; left: auto; width: min(300px, calc(100vw - 20px)); border-radius: 14px; }
            .notif-dropdown #notifList { max-height: 60vh; }
        }

        .user-dropdown-wrap { position: relative; }
        .user-trigger { display: flex; align-items: center; gap: 8px; padding: 4px 10px 4px 4px; border-radius: 40px; border: 1px solid #e5e7eb; background: white; cursor: pointer; transition: all 0.15s; }
        .user-trigger:hover { background: #f9fafb; border-color: #d1d5db; box-shadow: 0 2px 8px rgba(0,0,0,0.07); }
        .user-trigger-avatar { width: 30px; height: 30px; border-radius: 50%; background: linear-gradient(135deg, #16a34a 0%, #15803d 100%); display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; color: white; flex-shrink: 0; }
        .user-trigger-info { line-height: 1.25; }
        .user-trigger-name { font-size: 12px; font-weight: 600; color: #111827; white-space: nowrap; }
        .user-trigger-role { font-size: 10px; color: #9ca3af; }
        .user-trigger-chevron { width: 14px; height: 14px; stroke: #9ca3af; fill: none; stroke-width: 2.5; transition: transform 0.2s; flex-shrink: 0; }
        .user-dropdown-wrap.open .user-trigger-chevron { transform: rotate(180deg); }
        .user-dropdown-wrap.open .user-trigger { border-color: #bbf7d0; background: #f0fdf4; }
        @media (max-width: 480px) { .user-trigger-info { display: none; } .user-trigger { padding: 4px; border-radius: 50%; } .user-trigger-chevron { display: none; } }

        .user-dropdown-menu { display: none; position: absolute; right: 0; top: calc(100% + 8px); width: 240px; background: white; border: 1px solid #e5e7eb; border-radius: 14px; box-shadow: 0 16px 48px rgba(0,0,0,0.12); overflow: hidden; z-index: 1000; animation: dropIn 0.18s cubic-bezier(0.4,0,0.2,1); }
        .user-dropdown-wrap.open .user-dropdown-menu { display: block; }
        @keyframes dropIn { from { opacity: 0; transform: translateY(-8px) scale(0.96); } to { opacity: 1; transform: translateY(0) scale(1); } }

        .dropdown-header { padding: 16px; position: relative; overflow: hidden; background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%); border-bottom: 1px solid #bbf7d0; }
        .dropdown-header::before { content: ''; position: absolute; top: -20px; right: -20px; width: 80px; height: 80px; border-radius: 50%; background: rgba(22,163,74,0.08); }
        .dropdown-avatar-lg { width: 42px; height: 42px; border-radius: 50%; background: linear-gradient(135deg, #16a34a, #15803d); display: flex; align-items: center; justify-content: center; font-size: 16px; font-weight: 700; color: white; margin-bottom: 10px; box-shadow: 0 3px 10px rgba(21,128,61,0.3); }
        .dropdown-header-name { font-size: 13px; font-weight: 700; color: #15803d; margin-bottom: 2px; }
        .dropdown-header-email { font-size: 11px; color: #6b7280; margin-bottom: 8px; }
        .dropdown-header-badge { display: inline-flex; align-items: center; gap: 4px; padding: 3px 10px; border-radius: 20px; font-size: 10px; font-weight: 700; background: white; color: #15803d; border: 1px solid #bbf7d0; }
        .dropdown-header-badge svg { width: 11px; height: 11px; stroke: #15803d; fill: none; stroke-width: 2.2; flex-shrink: 0; }

        .dropdown-body { padding: 6px 0; }
        .dropdown-divider { height: 1px; background: #f3f4f6; margin: 4px 8px; }
        .dropdown-item { display: flex; align-items: center; gap: 10px; padding: 9px 16px; font-size: 13px; color: #374151; font-weight: 500; cursor: pointer; transition: all 0.12s; text-decoration: none; border: none; background: transparent; width: 100%; font-family: inherit; text-align: left; }
        .dropdown-item:hover { background: #f9fafb; color: #111827; }
        .dropdown-item .di-icon { width: 28px; height: 28px; border-radius: 7px; background: #f3f4f6; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
        .dropdown-item:hover .di-icon { background: #e5e7eb; }
        .dropdown-item .di-icon svg { width: 13px; height: 13px; stroke: #6b7280; fill: none; stroke-width: 2; }
        .dropdown-item.danger { color: #ef4444; }
        .dropdown-item.danger:hover { background: #fef2f2; color: #dc2626; }
        .dropdown-item.danger .di-icon { background: #fee2e2; }
        .dropdown-item.danger .di-icon svg { stroke: #ef4444; }

        /* ── "Masuk sebagai": tombol topbar tersendiri + dropdown daftar akun ── */
        .samar-wrap { position: relative; }
        .samar-wrap.open .topbar-icon-btn { background: #f0fdf4; border-color: #bbf7d0; color: #15803d; }
        .dd-panel { display: none; position: absolute; right: 0; top: calc(100% + 8px); width: 268px; background: white; border: 1px solid #e5e7eb; border-radius: 14px; box-shadow: 0 16px 48px rgba(0,0,0,0.12); overflow: hidden; z-index: 1200; animation: dropIn 0.18s cubic-bezier(0.4,0,0.2,1); }
        .samar-wrap.open .dd-panel { display: block; }
        @media (max-width: 640px) {
            .dd-panel { position: fixed; top: 62px; right: 10px; left: auto; width: min(268px, calc(100vw - 20px)); }
        }
        .dd-head { display: flex; align-items: center; gap: 9px; padding: 13px 16px; border-bottom: 1px solid #f3f4f6; }
        .dd-head svg { width: 15px; height: 15px; stroke: #15803d; fill: none; stroke-width: 2; flex-shrink: 0; }
        .dd-head-title { font-size: 13.5px; font-weight: 700; color: #111827; }
        .dd-note { padding: 9px 16px; font-size: 10.5px; color: #9ca3af; line-height: 1.55; background: #fbfcfd; border-bottom: 1px solid #f3f4f6; }
        .dd-search { padding: 9px 12px; border-bottom: 1px solid #f3f4f6; }
        .dd-search input { width: 100%; padding: 7px 10px; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 12px; font-family: inherit; color: #111827; outline: none; }
        .dd-search input:focus { border-color: #15803d; box-shadow: 0 0 0 3px rgba(21,128,61,0.07); }
        .dd-list { max-height: 264px; overflow-y: auto; padding: 5px 0; }
        .dd-user { display: flex; align-items: center; gap: 10px; padding: 8px 16px; width: 100%; border: none; background: transparent; cursor: pointer; font-family: inherit; text-align: left; transition: background 0.12s; }
        .dd-user:hover { background: #f0fdf4; }
        .dd-ava { width: 30px; height: 30px; border-radius: 9px; display: flex; align-items: center; justify-content: center; font-size: 11px; font-weight: 700; flex-shrink: 0; }
        .dd-ava.adm { background: #dbeafe; color: #1d4ed8; }
        .dd-ava.usr { background: #eef0f3; color: #5b6472; }
        .dd-user-text { min-width: 0; }
        .dd-user-name { font-size: 12.5px; font-weight: 600; color: #111827; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .dd-user-role { font-size: 10px; color: #9ca3af; }
        .dd-empty { padding: 18px 16px; font-size: 12px; color: #9ca3af; text-align: center; }

        .content-area { flex: 1; overflow-y: auto; padding: 24px; }
        @media (max-width: 480px) { .content-area { padding: 16px; } }


        #pageLoader { display:none;position:fixed;inset:0;background:rgba(255,255,255,0.78);z-index:99999;align-items:center;justify-content:center;backdrop-filter:blur(2px); }
        /* Loader layar penuh — logo SiMental berputar dengan halo yang berdenyut. */
        .loader-box { position:relative; width:74px; height:74px; display:flex; align-items:center; justify-content:center; }
        .loader-halo {
            position:absolute; inset:0; border-radius:50%;
            background:radial-gradient(circle, rgba(21,128,61,0.16) 0%, rgba(21,128,61,0) 68%);
            animation:loader-halo 1.6s ease-in-out infinite;
        }
        .loader-ring {
            position:absolute; inset:4px; border-radius:50%;
            border:2px solid rgba(21,128,61,0.14);
            border-top-color:#15803d;
            animation:loader-ring 0.85s linear infinite;
        }
        /* Logo berputar sedikit lebih lambat dari cincin */
        .loader-logo {
            width:40px; height:40px; object-fit:contain; position:relative;
            animation:loader-spin 1.4s linear infinite;
        }
        @keyframes loader-ring  { to { transform:rotate(360deg); } }
        @keyframes loader-spin  { to { transform:rotate(360deg); } }
        @keyframes loader-halo  { 0%,100%{ transform:scale(.86); opacity:.55 } 50%{ transform:scale(1); opacity:1 } }
        @media (prefers-reduced-motion: reduce) {
            .loader-halo, .loader-ring, .loader-logo { animation:none; }
        }
    </style>
    {{-- Date picker: paksa tampilan dd/mm/yyyy (submit tetap Y-m-d) --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <style>
        /* ===== Theme date-picker (flatpickr) — soft corporate ===== */
        .flatpickr-calendar {
            border-radius:16px; border:1px solid #eef0f2;
            box-shadow:0 16px 44px rgba(16,24,40,0.16); padding:10px 12px 12px;
            font-family:'Plus Jakarta Sans',sans-serif; width:328px;
        }
        .flatpickr-calendar.arrowTop:after { border-bottom-color:#fff; }
        .flatpickr-calendar.arrowBottom:before,.flatpickr-calendar.arrowBottom:after { border-top-color:#fff; }
        .flatpickr-months { padding:4px 2px 10px; }
        .flatpickr-months .flatpickr-month { color:#111827; }
        .flatpickr-current-month { font-size:15px; font-weight:700; }
        .flatpickr-current-month .flatpickr-monthDropdown-months { font-weight:700; color:#15803d; }
        .flatpickr-current-month .flatpickr-monthDropdown-months:hover { background:#f0fdf4; }
        .flatpickr-current-month input.cur-year { font-weight:700; color:#111827; }
        .flatpickr-months .flatpickr-prev-month,.flatpickr-months .flatpickr-next-month {
            width:32px; height:32px; border-radius:9px; padding:7px; top:4px;
            display:flex; align-items:center; justify-content:center; transition:background .12s;
        }
        .flatpickr-months .flatpickr-prev-month:hover,.flatpickr-months .flatpickr-next-month:hover { background:#f0fdf4; }
        .flatpickr-months .flatpickr-prev-month svg,.flatpickr-months .flatpickr-next-month svg { width:13px; height:13px; fill:#15803d; }
        .flatpickr-months .flatpickr-prev-month:hover svg,.flatpickr-months .flatpickr-next-month:hover svg { fill:#166534; }
        span.flatpickr-weekday { color:#98a2b3; font-weight:700; font-size:11px; text-transform:uppercase; letter-spacing:.3px; }
        .dayContainer { padding:2px 0; }
        .flatpickr-day {
            border-radius:10px; max-width:40px; height:38px; line-height:38px; margin-top:2px;
            color:#374151; font-weight:500; border:none;
        }
        .flatpickr-day:hover,.flatpickr-day:focus { background:#f0fdf4; color:#15803d; }
        .flatpickr-day.today { border:1.5px solid #86efac; color:#15803d; font-weight:700; }
        .flatpickr-day.today:hover { background:#f0fdf4; }
        .flatpickr-day.selected,.flatpickr-day.selected:hover,
        .flatpickr-day.startRange,.flatpickr-day.endRange {
            background:#15803d; border-color:#15803d; color:#fff; font-weight:700;
            box-shadow:0 4px 10px rgba(21,128,61,0.30);
        }
        .flatpickr-day.prevMonthDay,.flatpickr-day.nextMonthDay { color:#d1d5db; }
        .flatpickr-day.flatpickr-disabled,.flatpickr-day.flatpickr-disabled:hover { color:#e5e7eb; background:transparent; }
        .numInputWrapper:hover { background:#f0fdf4; border-radius:6px; }
        .flatpickr-current-month .numInputWrapper span.arrowUp:after { border-bottom-color:#15803d; }
        .flatpickr-current-month .numInputWrapper span.arrowDown:after { border-top-color:#15803d; }
    </style>
    @stack('styles')

    {{-- ===================================================================
         Perapian tampilan HP untuk baris alat (pencarian + filter + tombol).
         Sengaja diletakkan SETELAH @stack('styles') karena CSS tiap halaman
         dimuat di situ — kalau ditaruh sebelumnya, aturan ini kalah.
         Menyasar pola yang dipakai berulang di seluruh halaman sidebar:
         .page-header (61 halaman), .filter-row (9), .toolbar (4).
    =================================================================== --}}
    <style>
        @media (max-width: 640px) {
            /* Kotak pencarian dipatok 220px tetap — di HP jadi meluber. */
            .page-header .search-mini, .page-header .search-box, .page-header .search-wrap,
            .filter-row .search-mini,  .filter-row .search-box,  .filter-row .search-wrap,
            .toolbar .search-mini,     .toolbar .search-box,     .toolbar .search-wrap {
                width: 100%; flex: 1 1 100%; min-width: 0;
            }

            /* Dropdown filter: dua per baris, lebarnya sama rata. */
            .filter-row .filter-select, .toolbar .filter-select {
                flex: 1 1 calc(50% - 4px); min-width: 0;
            }
            .filter-row .btn-reset, .toolbar .btn-reset {
                flex: 1 1 100%; justify-content: center;
            }

            /* Judul halaman & kelompok tombolnya menumpuk, tidak berdesakan. */
            .page-header { flex-direction: column; align-items: stretch; }
            .page-header > div { min-width: 0; }

            /* Kelompok tombol yang didorong ke kanan: turunkan jadi satu baris */
            .filter-row > [style*="margin-left:auto"],
            .toolbar    > [style*="margin-left:auto"],
            .page-header > [style*="margin-left:auto"] {
                margin-left: 0 !important; flex: 1 1 100%; width: 100%;
            }

            /* Tombol aksi: dua per baris */
            .filter-row > [style*="margin-left:auto"] > a,
            .filter-row > [style*="margin-left:auto"] > button,
            .filter-row > [style*="margin-left:auto"] > div,
            .toolbar > [style*="margin-left:auto"] > a,
            .toolbar > [style*="margin-left:auto"] > button,
            .page-header > div:not(:first-child) > a,
            .page-header > div:not(:first-child) > button {
                flex: 1 1 calc(50% - 4px); min-width: 0; justify-content: center;
            }

            /* Tombol yang jadi anak langsung .page-header */
            .page-header > a, .page-header > button { justify-content: center; }
        }
    </style>
</head>
<body>

<div id="pageLoader">
  <div class="loader-box">
    <div class="loader-halo"></div>
    <div class="loader-ring"></div>
    <img class="loader-logo" src="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}" alt="Memuat">
  </div>
</div>

<div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

<div class="sidebar" id="sidebar">
    <div class="sidebar-brand">
        <div class="brand-row">
            <div class="brand-icon"><img src="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}" alt="Logo"></div>
            <div class="brand-text">
                <div class="brand-name">SiMental</div>
                <div class="brand-sub">Sistem Manajemen Talenta</div>
            </div>
        </div>
        <button class="collapse-btn" id="collapseBtn" onclick="toggleSidebar()" title="Perkecil/perbesar sidebar">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="11 17 6 12 11 7"/><polyline points="17 17 12 12 17 7"/></svg>
        </button>
    </div>

    <div class="sidebar-nav">

        {{-- Semua halaman di bawah karyawan/{karyawan}/... masih bagian dari profil
             SATU karyawan (riwayat, assessment, penilaian, TOEFL), bukan laporan
             lintas karyawan. Penandanya tetap di "Profil Karyawan" supaya sidebar
             tidak melompat ke grup lain padahal kita belum keluar dari orang itu. --}}
        @php
            $dalamProfil = request()->routeIs(
                'karyawan.*', 'history_jabatan.*', 'riwayat_pendidikan.*', 'history_assessment.*',
                'assessment_kompetensi.*', 'penilaian_karyawan.*', 'kalibrasi_karyawan.*', 'toefl.*'
            );
        @endphp

        @if(auth()->user()->role === 'user')
        {{-- ===== SIDEBAR USER ===== --}}
        <div class="nav-group">
            <div class="nav-section-label">Akses Saya</div>
            <a href="{{ route('struktur-organisasi.index') }}" data-tooltip="Struktur Organisasi" class="nav-link {{ request()->routeIs('struktur-organisasi.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="8" y="2" width="8" height="4" rx="1"/><rect x="1" y="14" width="6" height="4" rx="1"/><rect x="9" y="14" width="6" height="4" rx="1"/><rect x="17" y="14" width="6" height="4" rx="1"/><path d="M4 14v-3h16v3"/><path d="M12 6v5"/></svg>
                <span class="nav-text">Struktur Organisasi</span>
            </a>
            <a href="{{ route('karyawan.index') }}" data-tooltip="Profil Karyawan" class="nav-link {{ $dalamProfil ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span class="nav-text">Profil Karyawan</span>
            </a>
        </div>
        @else
        {{-- ===== SIDEBAR ADMIN / SUPER ADMIN ===== --}}
        @php $u = auth()->user(); @endphp

        @if($u->canAccessMenu('dashboard'))
        <div class="nav-group">
            <div class="nav-section-label">Beranda</div>
            <a href="{{ route('dashboard') }}" data-tooltip="Dashboard" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                <span class="nav-text">Home</span>
            </a>
        </div>

        <div class="nav-sep"></div>
        @endif

        @if($u->canAccessMenu('karyawan') || $u->canAccessMenu('history_jabatan') || $u->canAccessMenu('history_pendidikan') || $u->canAccessMenu('struktur') || $u->canAccessMenu('talent_pool') || $u->canAccessMenu('usulan_promosi') || $u->canAccessMenu('reminder_promosi') || $u->canAccessMenu('usulan_mutasi') || $u->canAccessMenu('struktur_versi') || $u->canAccessMenu('job_profile') || $u->canAccessMenu('kompetensi_teknis') || $u->canAccessMenu('job_family') || $u->canAccessMenu('history_pejabat') || $u->canAccessMenu('pgs_pjs') || $u->canAccessMenu('assessment') || $u->canAccessMenu('kalibrasi') || $u->canAccessMenu('toefl'))
        <div class="nav-group">
            <div class="nav-section-label">Menu Utama</div>

            {{-- Data Karyawan (accordion) --}}
            @if($u->canAccessMenu('karyawan') || $u->canAccessMenu('history_jabatan') || $u->canAccessMenu('history_pendidikan') || $u->canAccessMenu('struktur'))
            <div class="nav-link master-toggle {{ $dalamProfil || request()->routeIs('history_karyawan.*','struktur-organisasi.*','riwayat_pendidikan_all.*') ? 'active open' : '' }}" data-tooltip="Data Karyawan" onclick="toggleMaster(this)">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span class="nav-text">Data Karyawan</span>
                <svg class="toggle-chevron" viewBox="0 0 24 24" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
            </div>
            <div class="master-sub {{ $dalamProfil || request()->routeIs('history_karyawan.*','struktur-organisasi.*','riwayat_pendidikan_all.*') ? 'open' : '' }}">
                @if($u->canAccessMenu('karyawan'))
                <a href="{{ route('karyawan.index') }}" data-tooltip="Profil Karyawan" class="nav-link {{ $dalamProfil ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                    <span class="nav-text">Profil Karyawan</span>
                </a>
                @endif
                @if($u->canAccessMenu('history_jabatan'))
                <a href="{{ route('history_karyawan.index') }}" data-tooltip="History Jabatan" class="nav-link {{ request()->routeIs('history_karyawan.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                    <span class="nav-text">History Jabatan</span>
                </a>
                @endif
                @if($u->canAccessMenu('history_pendidikan'))
                <a href="{{ route('riwayat_pendidikan_all.index') }}" data-tooltip="History Pendidikan" class="nav-link {{ request()->routeIs('riwayat_pendidikan_all.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
                    <span class="nav-text">History Pendidikan</span>
                </a>
                @endif
                @if($u->canAccessMenu('struktur'))
                <a href="{{ route('struktur-organisasi.index') }}" data-tooltip="Struktur Organisasi" class="nav-link {{ request()->routeIs('struktur-organisasi.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="8" y="2" width="8" height="4" rx="1"/><rect x="1" y="14" width="6" height="4" rx="1"/><rect x="9" y="14" width="6" height="4" rx="1"/><rect x="17" y="14" width="6" height="4" rx="1"/><path d="M4 14v-3h16v3"/><path d="M12 6v5"/></svg>
                    <span class="nav-text">Struktur Organisasi</span>
                </a>
                @endif
            </div>
            @endif

            {{-- Manajemen Talenta (accordion) --}}
            @if($u->canAccessMenu('talent_pool') || $u->canAccessMenu('suksesor') || $u->canAccessMenu('usulan_promosi') || $u->canAccessMenu('reminder_promosi') || $u->canAccessMenu('usulan_mutasi') || $u->canAccessMenu('pgs_pjs'))
            <div class="nav-link master-toggle {{ request()->routeIs('talent_pool.*','suksesor.*','usulan_promosi.*','usulan_mutasi.*','reminder_promosi.*','reminder_pjs.*') ? 'active open' : '' }}" data-tooltip="Manajemen Talenta" onclick="toggleMaster(this)">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><circle cx="12" cy="8" r="6"/><path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/></svg>
                <span class="nav-text">Manajemen Talenta</span>
                <svg class="toggle-chevron" viewBox="0 0 24 24" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
            </div>
            <div class="master-sub {{ request()->routeIs('talent_pool.*','suksesor.*','usulan_promosi.*','usulan_mutasi.*','reminder_promosi.*','reminder_pjs.*') ? 'open' : '' }}">
                @if($u->canAccessMenu('talent_pool'))
                <a href="{{ route('talent_pool.index') }}" data-tooltip="Data Talent" class="nav-link {{ request()->routeIs('talent_pool.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>
                    <span class="nav-text">Data Talent</span>
                </a>
                @endif
                @if($u->canAccessMenu('suksesor'))
                <a href="{{ route('suksesor.index') }}" data-tooltip="Rencana Suksesi" class="nav-link {{ request()->routeIs('suksesor.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M19 8v6"/><path d="M22 11h-6"/></svg>
                    <span class="nav-text">Rencana Suksesi</span>
                </a>
                @endif
                @if($u->canAccessMenu('usulan_promosi'))
                <a href="{{ route('usulan_promosi.index') }}" data-tooltip="Usulan Promosi" class="nav-link {{ request()->routeIs('usulan_promosi.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><polyline points="18 15 12 9 6 15"/><path d="M12 9v12"/><path d="M4 6h16"/></svg>
                    <span class="nav-text">Usulan Promosi</span>
                </a>
                @endif
                @if($u->canAccessMenu('reminder_promosi'))
                <a href="{{ route('reminder_promosi.index') }}" data-tooltip="Reminder Promosi" class="nav-link {{ request()->routeIs('reminder_promosi.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <span class="nav-text">Reminder Promosi</span>
                </a>
                @endif
                @if($u->canAccessMenu('pgs_pjs'))
                <a href="{{ route('reminder_pjs.index') }}" data-tooltip="Reminder PJS" class="nav-link {{ request()->routeIs('reminder_pjs.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                    <span class="nav-text">Reminder PJS</span>
                </a>
                @endif
                @if($u->canAccessMenu('usulan_mutasi'))
                <a href="{{ route('usulan_mutasi.index') }}" data-tooltip="Rotasi & Mutasi" class="nav-link {{ request()->routeIs('usulan_mutasi.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M16 3h5v5"/><path d="M21 3l-7 7"/><path d="M8 21H3v-5"/><path d="M3 21l7-7"/></svg>
                    <span class="nav-text">Rotasi &amp; Mutasi</span>
                </a>
                @endif
            </div>
            @endif

            {{-- Organisasi (accordion) --}}
            @if($u->canAccessMenu('struktur_versi') || $u->canAccessMenu('job_profile') || $u->canAccessMenu('kompetensi_teknis') || $u->canAccessMenu('job_family'))
            <div class="nav-link master-toggle {{ request()->routeIs('organisasi.*') ? 'active open' : '' }}" data-tooltip="Organisasi" onclick="toggleMaster(this)">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="9" y="2" width="6" height="6" rx="1"/><rect x="2" y="16" width="6" height="6" rx="1"/><rect x="16" y="16" width="6" height="6" rx="1"/><path d="M12 8v4M12 12H5v4M12 12h7v4"/></svg>
                <span class="nav-text">Organisasi</span>
                <svg class="toggle-chevron" viewBox="0 0 24 24" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
            </div>
            <div class="master-sub {{ request()->routeIs('organisasi.*') ? 'open' : '' }}">
                @if($u->canAccessMenu('struktur_versi'))
                <a href="{{ route('organisasi.struktur.index') }}" data-tooltip="Riwayat Struktur Organisasi" class="nav-link {{ request()->routeIs('organisasi.struktur.*') && !request()->routeIs('organisasi.struktur.search') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="8" y="2" width="8" height="4" rx="1"/><rect x="1" y="14" width="6" height="4" rx="1"/><rect x="9" y="14" width="6" height="4" rx="1"/><rect x="17" y="14" width="6" height="4" rx="1"/><path d="M4 14v-3h16v3"/><path d="M12 6v5"/></svg>
                    <span class="nav-text">Riwayat Struktur Organisasi</span>
                </a>
                @endif
                @if($u->canAccessMenu('job_profile'))
                <a href="{{ route('organisasi.job-profile.index') }}" data-tooltip="Job Profile" class="nav-link {{ request()->routeIs('organisasi.job-profile.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                    <span class="nav-text">Job Profile</span>
                </a>
                @endif
                @if($u->canAccessMenu('kompetensi_teknis'))
                <a href="{{ route('organisasi.kompetensi-teknis.index') }}" data-tooltip="Kompetensi Teknis" class="nav-link {{ request()->routeIs('organisasi.kompetensi-teknis.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/></svg>
                    <span class="nav-text">Kompetensi Teknis</span>
                </a>
                @endif
                @if($u->canAccessMenu('job_family'))
                <a href="{{ route('organisasi.job-family.index') }}" data-tooltip="Job Family" class="nav-link {{ request()->routeIs('organisasi.job-family.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.5"/></svg>
                    <span class="nav-text">Job Family</span>
                </a>
                @endif
            </div>
            @endif

            {{-- Kepejabatan (accordion) --}}
            @if($u->canAccessMenu('history_pejabat') || $u->canAccessMenu('pgs_pjs'))
            <div class="nav-link master-toggle {{ request()->routeIs('history_pejabat.*','pgs_pjs.*') ? 'active open' : '' }}" data-tooltip="Kepejabatan" onclick="toggleMaster(this)">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                <span class="nav-text">Pejabat</span>
                <svg class="toggle-chevron" viewBox="0 0 24 24" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
            </div>
            <div class="master-sub {{ request()->routeIs('history_pejabat.*','pgs_pjs.*') ? 'open' : '' }}">
                @if($u->canAccessMenu('history_pejabat'))
                <a href="{{ route('history_pejabat.index') }}" data-tooltip="Pejabat Definitif" class="nav-link {{ request()->routeIs('history_pejabat.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg>
                    <span class="nav-text">Pejabat Definitif</span>
                </a>
                @endif
                @if($u->canAccessMenu('pgs_pjs'))
                <a href="{{ route('pgs_pjs.index', ['tipe' => 'pjs']) }}" data-tooltip="PJS" class="nav-link {{ request()->routeIs('pgs_pjs.*') && request('tipe') === 'pjs' ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span class="nav-text">PJS</span>
                </a>
                <a href="{{ route('pgs_pjs.index', ['tipe' => 'pgs']) }}" data-tooltip="PGS" class="nav-link {{ request()->routeIs('pgs_pjs.*') && request('tipe') === 'pgs' ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                    <span class="nav-text">PGS</span>
                </a>
                @endif
            </div>
            @endif

            {{-- Assessment & Penilaian (accordion) --}}
            @if($u->canAccessMenu('assessment') || $u->canAccessMenu('kalibrasi') || $u->canAccessMenu('toefl'))
            <div class="nav-link master-toggle {{ request()->routeIs('history_assessment_all.*','history_penilaian_kalibrasi.*','toefl_all.*') ? 'active open' : '' }}" data-tooltip="Assessment & Penilaian" onclick="toggleMaster(this)">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                <span class="nav-text">Assessment & Penilaian</span>
                <svg class="toggle-chevron" viewBox="0 0 24 24" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
            </div>
            <div class="master-sub {{ request()->routeIs('history_assessment_all.*','history_penilaian_kalibrasi.*','toefl_all.*') ? 'open' : '' }}">
                @if($u->canAccessMenu('assessment'))
                <a href="{{ route('history_assessment_all.index') }}" data-tooltip="History Assessment" class="nav-link {{ request()->routeIs('history_assessment_all.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                    <span class="nav-text">History Assessment</span>
                </a>
                @endif
                @if($u->canAccessMenu('kalibrasi'))
                <a href="{{ route('history_penilaian_kalibrasi.index') }}" data-tooltip="Penilaian & Kalibrasi" class="nav-link {{ request()->routeIs('history_penilaian_kalibrasi.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 3v18h18"/><rect x="7" y="10" width="3" height="8"/><rect x="12" y="6" width="3" height="12"/><rect x="17" y="13" width="3" height="5"/></svg>
                    <span class="nav-text">Penilaian &amp; Kalibrasi</span>
                </a>
                @endif
                @if($u->canAccessMenu('toefl'))
                <a href="{{ route('toefl_all.index') }}" data-tooltip="Nilai TOEFL" class="nav-link {{ request()->routeIs('toefl_all.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/></svg>
                    <span class="nav-text">Nilai TOEFL</span>
                </a>
                @endif
            </div>
            @endif
        </div>
        @endif

        @if($u->canAccessMenu('surat_penting') || $u->canAccessMenu('faq') || $u->canAccessMenu('laporan') || $u->canAccessMenu('export_builder'))
        <div class="nav-sep"></div>

        <div class="nav-group">
            <div class="nav-section-label">Layanan & Laporan</div>

            {{-- Layanan (accordion) --}}
            @if($u->canAccessMenu('surat_penting') || $u->canAccessMenu('faq'))
            <div class="nav-link master-toggle {{ request()->routeIs('surat_penting.*','faq') ? 'active open' : '' }}" data-tooltip="Layanan" onclick="toggleMaster(this)">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="m12 3-1.9 5.8a2 2 0 0 1-1.3 1.3L3 12l5.8 1.9a2 2 0 0 1 1.3 1.3L12 21l1.9-5.8a2 2 0 0 1 1.3-1.3L21 12l-5.8-1.9a2 2 0 0 1-1.3-1.3Z"/></svg>
                <span class="nav-text">Layanan</span>
                <svg class="toggle-chevron" viewBox="0 0 24 24" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
            </div>
            <div class="master-sub {{ request()->routeIs('surat_penting.*','faq') ? 'open' : '' }}">
                @if($u->canAccessMenu('surat_penting'))
                <a href="{{ route('surat_penting.index') }}" data-tooltip="Surat Penting" class="nav-link {{ request()->routeIs('surat_penting.*') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span class="nav-text">Surat Penting</span>
                </a>
                @endif
                <a href="https://luthvyilhamdi.github.io/idp-dashboard/" target="_blank" rel="noopener noreferrer" data-tooltip="Progress IDP" class="nav-link">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                    <span class="nav-text">Progress IDP</span>
                </a>
                @if($u->canAccessMenu('faq'))
                <a href="{{ route('faq') }}" data-tooltip="FAQ" class="nav-link {{ request()->routeIs('faq') ? 'active' : '' }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                    <span class="nav-text">FAQ & Panduan</span>
                </a>
                @endif
            </div>
            @endif

            {{-- Laporan (link langsung) --}}
            @if($u->canAccessMenu('laporan'))
            <a href="{{ route('laporan.bulanan') }}" data-tooltip="Laporan Bulanan" class="nav-link {{ request()->routeIs('laporan.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                <span class="nav-text">Laporan Bulanan</span>
            </a>
            @endif

            {{-- Export Builder (export custom Excel/PDF) --}}
            @if($u->canAccessMenu('export_builder'))
            <a href="{{ route('export_builder.index') }}" data-tooltip="Export Builder" class="nav-link {{ request()->routeIs('export_builder.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                <span class="nav-text">Export Builder</span>
            </a>
            @endif
        </div>
        @endif

        @if(auth()->user()->isSuperAdmin())
        <div class="nav-sep"></div>

        <div class="nav-group">
            <div class="nav-section-label">Administrasi</div>
            <a href="{{ route('activity_log.index') }}" data-tooltip="Log Aktivitas" class="nav-link {{ request()->routeIs('activity_log.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 013 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                <span class="nav-text">Log Aktivitas</span>
            </a>
            <a href="{{ route('akun.index') }}" data-tooltip="Manajemen Akun" class="nav-link {{ request()->routeIs('akun.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                <span class="nav-text">Manajemen Akun</span>
            </a>
            <a href="{{ route('backup.index') }}" data-tooltip="Backup Database" class="nav-link {{ request()->routeIs('backup.*') ? 'active' : '' }}">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/></svg>
                <span class="nav-text">Backup Database</span>
            </a>

            <div class="nav-link master-toggle {{ request()->routeIs('master.*') ? 'active open' : '' }}" data-tooltip="Master Data" onclick="toggleMaster(this)">
                <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><circle cx="12" cy="12" r="3"/><path d="M19.07 4.93a10 10 0 0 1 0 14.14M4.93 4.93a10 10 0 0 0 0 14.14"/></svg>
                <span class="nav-text">Master Data</span>
                <svg class="toggle-chevron" viewBox="0 0 24 24" stroke-width="2.5"><polyline points="6 9 12 15 18 9"/></svg>
            </div>
            <div class="master-sub {{ request()->routeIs('master.*') ? 'open' : '' }}">
                <a href="{{ route('master.jabatan.index') }}"       data-tooltip="Jabatan"       class="nav-link {{ request()->routeIs('master.jabatan.*') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="2" y="7" width="20" height="14" rx="2"/><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"/></svg><span class="nav-text">Jabatan</span></a>
                <a href="{{ route('master.direktorat.index') }}"    data-tooltip="Direktorat"    class="nav-link {{ request()->routeIs('master.direktorat.*') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/></svg><span class="nav-text">Direktorat</span></a>
                <a href="{{ route('master.kompartemen.index') }}"   data-tooltip="Kompartemen"   class="nav-link {{ request()->routeIs('master.kompartemen.*') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M9 21V9"/></svg><span class="nav-text">Kompartemen</span></a>
                <a href="{{ route('master.departemen.index') }}"    data-tooltip="Departemen"    class="nav-link {{ request()->routeIs('master.departemen.*') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg><span class="nav-text">Departemen</span></a>
                <a href="{{ route('master.job-grade.index') }}"     data-tooltip="Job Grade"     class="nav-link {{ request()->routeIs('master.job-grade.*') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg><span class="nav-text">Job Grade</span></a>
                <a href="{{ route('master.person-grade.index') }}"  data-tooltip="Person Grade"  class="nav-link {{ request()->routeIs('master.person-grade.*') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><circle cx="12" cy="8" r="4"/><path d="M20 21a8 8 0 1 0-16 0"/></svg><span class="nav-text">Person Grade</span></a>
                <a href="{{ route('master.kode-struktur.index') }}" data-tooltip="Kode Struktur" class="nav-link {{ request()->routeIs('master.kode-struktur.*') ? 'active' : '' }}"><svg viewBox="0 0 24 24" fill="none" stroke-width="1.8"><polyline points="16 18 22 12 16 6"/><polyline points="8 6 2 12 8 18"/></svg><span class="nav-text">Kode Struktur</span></a>
            </div>
        </div>
        @endif

        @endif

    </div>
</div>

<div class="main-wrap">
    <div class="topbar">
        <div class="topbar-left">
            <button class="hamburger" onclick="openSidebar()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
            </button>
            <div class="breadcrumb">
                <span class="breadcrumb-item">@yield('breadcrumb-parent', 'SiMental')</span>
                <span class="breadcrumb-sep">/</span>
                <span class="breadcrumb-item active">@yield('breadcrumb', 'Dashboard')</span>
            </div>
        </div>

        <div class="topbar-right">
            <div style="position:relative;">
                <button class="topbar-icon-btn" id="notifBtn" onclick="toggleNotif()" title="Notifikasi">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                    <div class="notif-badge" id="notifBadge" style="display:none;">0</div>
                </button>
                <div id="notifDropdown" class="notif-dropdown" style="display:none;">
                    <div style="display:flex;align-items:center;justify-content:space-between;padding:14px 18px;border-bottom:1px solid #f3f4f6;gap:10px;">
                        <span style="font-size:14px;font-weight:700;color:#111827;">🔔 Notifikasi</span>
                        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                            <button onclick="readAllNotif()" style="font-size:12px;color:#16a34a;font-weight:600;border:none;background:transparent;cursor:pointer;white-space:nowrap;">Tandai semua dibaca</button>
                            <a href="{{ route('notifikasi.index') }}" style="font-size:12px;color:#6b7280;text-decoration:none;white-space:nowrap;">Lihat semua</a>
                        </div>
                    </div>
                    <div id="notifList">
                        <div style="text-align:center;padding:40px 20px;color:#9ca3af;font-size:13px;">Memuat notifikasi...</div>
                    </div>
                </div>
            </div>

            {{-- "Masuk sebagai" — hanya untuk super admin yang belum menyamar.
                 Daftar akunnya disiapkan View composer di AppServiceProvider. --}}
            @if($akunSamaran->isNotEmpty())
            <div class="samar-wrap" id="samarWrap">
                <button class="topbar-icon-btn" onclick="toggleSamaran()" title="Masuk sebagai akun lain">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                </button>
                <div class="dd-panel">
                    <div class="dd-head">
                        <svg viewBox="0 0 24 24"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                        <span class="dd-head-title">Masuk sebagai</span>
                    </div>
                    <div class="dd-note">Melihat aplikasi sesuai akses akun tersebut. Semua tindakan tercatat atas namanya.</div>
                    @if($akunSamaran->count() > 6)
                    <div class="dd-search">
                        <input type="text" id="ddCari" placeholder="Cari nama atau email…" autocomplete="off" oninput="saringSamaran(this.value)">
                    </div>
                    @endif
                    <div class="dd-list" id="ddList">
                        @foreach($akunSamaran as $kandidat)
                        <button type="button" class="dd-user"
                            data-cari="{{ Str::lower($kandidat->name . ' ' . $kandidat->email) }}"
                            onclick="masukSebagai('{{ route('akun.impersonate', $kandidat) }}', this)">
                            <div class="dd-ava {{ $kandidat->role === 'admin' ? 'adm' : 'usr' }}">{{ initials($kandidat->name) }}</div>
                            <div class="dd-user-text">
                                <div class="dd-user-name">{{ $kandidat->name }}</div>
                                <div class="dd-user-role">{{ $kandidat->role === 'admin' ? 'Admin' : 'User' }}</div>
                            </div>
                        </button>
                        @endforeach
                        <div class="dd-empty" id="ddKosong" style="display:none;">Tidak ada akun yang cocok</div>
                    </div>
                </div>
            </div>
            @endif
            <div class="user-dropdown-wrap" id="userDropdownWrap">
                <button class="user-trigger" onclick="toggleUserDropdown()">
                    <div class="user-trigger-avatar">{{ initials(auth()->user()->name) }}</div>
                    <div class="user-trigger-info">
                        <div class="user-trigger-name">{{ auth()->user()->name }}</div>
                        <div class="user-trigger-role">{{ auth()->user()->isSuperAdmin() ? 'Super Admin' : (auth()->user()->isAdmin() ? 'Administrator' : 'User') }}</div>
                    </div>
                    <svg class="user-trigger-chevron" viewBox="0 0 24 24"><polyline points="6 9 12 15 18 9"/></svg>
                </button>

                <div class="user-dropdown-menu" id="userDropdownMenu">
                    <div class="dropdown-header">
                        <div class="dropdown-avatar-lg">{{ initials(auth()->user()->name) }}</div>
                        <div class="dropdown-header-name">{{ auth()->user()->name }}</div>
                        <div class="dropdown-header-email">{{ auth()->user()->email }}</div>
                        <div class="dropdown-header-badge">
                            @if(auth()->user()->isSuperAdmin())
                                <svg viewBox="0 0 24 24"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg> Super Admin
                            @elseif(auth()->user()->isAdmin())
                                <svg viewBox="0 0 24 24"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg> Administrator
                            @else
                                <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> User
                            @endif
                        </div>
                    </div>
                    <div class="dropdown-body">
                        <a href="{{ route('profile.edit') }}" class="dropdown-item">
                            <div class="di-icon"><svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg></div>
                            Edit Profil
                        </a>
                        @if(auth()->user()->isSuperAdmin())
                        <a href="{{ route('akun.index') }}" class="dropdown-item">
                            <div class="di-icon"><svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg></div>
                            Manajemen Akun
                        </a>
                        @endif
                        <div class="dropdown-divider"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item danger">
                                <div class="di-icon"><svg viewBox="0 0 24 24"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg></div>
                                Keluar dari SiMental
                            </button>
                        </form>
                    </div>

                </div>
            </div>
            @if($akunSamaran->isNotEmpty())
            <form method="POST" id="formSamaran" style="display:none">@csrf</form>
            @endif
        </div>
    </div>

    <div class="content-area">
        @if(session('impersonator_id'))
        <div style="background:#fffbeb;border:1px solid #fde68a;border-radius:12px;padding:11px 16px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;">
            <div style="font-size:13px;color:#92400e;display:flex;align-items:center;gap:9px;min-width:0;">
                <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:#b45309;fill:none;stroke-width:2;flex-shrink:0;"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><polyline points="17 11 19 13 23 9"/></svg>
                <span style="min-width:0;">Anda sedang masuk sebagai <strong>{{ auth()->user()->name }}</strong> — semua tindakan atas nama akun ini.</span>
            </div>
            <form method="POST" action="{{ route('impersonate.leave') }}" style="margin:0;flex-shrink:0;">
                @csrf
                <button type="submit" style="background:#15803d;color:#fff;border:none;border-radius:8px;padding:8px 16px;font-size:12.5px;font-weight:600;cursor:pointer;font-family:inherit;white-space:nowrap;">← Kembali ke akun Anda</button>
            </form>
        </div>
        @endif
        @yield('content')
    </div>
</div>

<script>
    const sidebar  = document.getElementById('sidebar');
    const overlay  = document.getElementById('sidebarOverlay');
    const isMobile = () => window.innerWidth <= 768;

    // Desktop collapse (perkecil/perbesar) + simpan ke cookie (cegah kedip)
    function toggleSidebar() {
        if (isMobile()) { closeSidebar(); }
        else {
            document.documentElement.classList.toggle('sidebar-collapsed');
            const isCollapsed = document.documentElement.classList.contains('sidebar-collapsed');
            document.cookie = 'sidebar_collapsed=' + (isCollapsed ? '1' : '0') + ';path=/;max-age=31536000';
        }
    }
    function openSidebar()  { sidebar.classList.add('mobile-open'); overlay.classList.add('show'); document.body.style.overflow = 'hidden'; }
    function closeSidebar() { sidebar.classList.remove('mobile-open'); overlay.classList.remove('show'); document.body.style.overflow = ''; }
    window.addEventListener('resize', () => {
        if (!isMobile()) { sidebar.classList.remove('mobile-open'); overlay.classList.remove('show'); document.body.style.overflow = ''; }
    });

    // Accordion eksklusif: buka satu grup -> grup lain otomatis tertutup
    function toggleMaster(el) {
        const willOpen = !el.classList.contains('open');
        document.querySelectorAll('.sidebar-nav .master-toggle.open').forEach(t => {
            t.classList.remove('open');
            if (t.nextElementSibling) t.nextElementSibling.classList.remove('open');
        });
        if (willOpen) {
            el.classList.add('open');
            if (el.nextElementSibling) el.nextElementSibling.classList.add('open');
        }
    }

    function toggleUserDropdown() {
        const wrap = document.getElementById('userDropdownWrap');
        wrap.classList.toggle('open');
    }
    document.addEventListener('click', function(e) {
        const wrap = document.getElementById('userDropdownWrap');
        if (wrap && !wrap.contains(e.target)) wrap.classList.remove('open');
    });

    /* ── "Masuk sebagai" (tombol topbar) ── */
    function toggleSamaran() {
        const wrap = document.getElementById('samarWrap');
        wrap.classList.toggle('open');
        if (wrap.classList.contains('open')) {
            const cari = document.getElementById('ddCari');
            if (cari) setTimeout(() => cari.focus(), 30);
        }
    }
    document.addEventListener('click', function (e) {
        const wrap = document.getElementById('samarWrap');
        if (wrap && !wrap.contains(e.target)) wrap.classList.remove('open');
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') document.getElementById('samarWrap')?.classList.remove('open');
    });
    function saringSamaran(kata) {
        kata = kata.trim().toLowerCase();
        let tampil = 0;
        document.querySelectorAll('#ddList .dd-user').forEach(el => {
            const cocok = el.dataset.cari.includes(kata);
            el.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });
        document.getElementById('ddKosong').style.display = tampil ? 'none' : '';
    }
    function masukSebagai(url, btn) {
        if (btn) btn.style.opacity = '.5';
        const f = document.getElementById('formSamaran');
        f.action = url;
        f.submit();
    }

    let notifOpen = false;
    function toggleNotif() {
        notifOpen = !notifOpen;
        const dropdown = document.getElementById('notifDropdown');
        dropdown.style.display = notifOpen ? 'block' : 'none';
        if (notifOpen) fetchNotif();
    }
    async function fetchNotif() {
        try {
            const res  = await fetch('{{ route("notifikasi.fetch") }}');
            const data = await res.json();
            const badge = document.getElementById('notifBadge');
            if (data.unread > 0) { badge.style.display = 'flex'; badge.textContent = data.unread > 99 ? '99+' : data.unread; }
            else { badge.style.display = 'none'; }
            const list = document.getElementById('notifList');
            if (data.notifikasis.length === 0) { list.innerHTML = `<div style="text-align:center;padding:40px 20px;color:#9ca3af;font-size:13px;">🔔 Tidak ada notifikasi</div>`; return; }
            list.innerHTML = data.notifikasis.map(n => `
                <div style="display:flex;align-items:flex-start;gap:12px;padding:12px 16px;border-bottom:1px solid #f3f4f6;background:${n.is_read ? 'white' : n.warna.bg};cursor:pointer;" onclick="markRead(${n.id}, this)">
                    <div style="width:36px;height:36px;border-radius:9px;background:${n.warna.bg};border:1px solid ${n.warna.border};display:flex;align-items:center;justify-content:center;font-size:16px;flex-shrink:0;">${n.icon}</div>
                    <div style="flex:1;min-width:0;">
                        <div style="font-size:13px;font-weight:${n.is_read ? '500' : '700'};color:${n.is_read ? '#374151' : n.warna.text};margin-bottom:2px;">${n.judul}</div>
                        <div style="font-size:12px;color:#6b7280;line-height:1.4;">${n.pesan}</div>
                        <div style="font-size:11px;color:#9ca3af;margin-top:4px;">${n.waktu}</div>
                    </div>
                    ${!n.is_read ? `<div style="width:8px;height:8px;border-radius:50%;background:${n.warna.text};flex-shrink:0;margin-top:4px;"></div>` : ''}
                </div>
            `).join('');
            list.innerHTML += `<div style="padding:12px;text-align:center;border-top:1px solid #f3f4f6;"><a href="{{ route('notifikasi.index') }}" style="font-size:12px;color:#16a34a;font-weight:600;text-decoration:none;">Lihat Semua Notifikasi →</a></div>`;
        } catch(e) { console.error(e); }
    }
    async function markRead(id, el) {
        await fetch(`/notifikasi/${id}/read`, { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}', 'Content-Type': 'application/json' } });
        el.style.background = 'white'; fetchNotif();
    }
    async function readAllNotif() {
        await fetch('{{ route("notifikasi.readAll") }}', { method: 'POST', headers: { 'X-CSRF-TOKEN': '{{ csrf_token() }}' } });
        fetchNotif();
    }
    document.addEventListener('click', function(e) {
        const btn = document.getElementById('notifBtn');
        const dropdown = document.getElementById('notifDropdown');
        if (btn && dropdown && !btn.contains(e.target) && !dropdown.contains(e.target)) { dropdown.style.display = 'none'; notifOpen = false; }
    });
    fetchNotif();
    setInterval(fetchNotif, 5 * 60 * 1000);

    const loader = document.getElementById('pageLoader');
    document.addEventListener('click', function(e) {
        const a = e.target.closest('a[href]');
        if (!a) return;
        const href = a.getAttribute('href');
        if (!href || href.startsWith('#') || href.startsWith('javascript') || a.target === '_blank') return;
        // Protokol yang tidak memuat ulang halaman (buka app eksternal) — jangan tampilkan loader.
        if (/^(tel:|mailto:|sms:|whatsapp:|https?:\/\/wa\.me\/|https?:\/\/(api|web)\.whatsapp\.com)/i.test(href)) return;
        if (href.includes('/export') || href.includes('/download') || href.includes('template') || a.getAttribute('download') !== null) return;
        loader.style.display = 'flex';
    });
    document.addEventListener('submit', function(e) {
        // Submit yang dibatalkan: jangan tampilkan loader.
        if (e.defaultPrevented) return;
        // Form unduhan (data-download): jangan tampilkan loader.
        if (e.target.matches('[data-download]')) return;
        loader.style.display = 'flex';
    });
    window.addEventListener('pageshow', function(e) { loader.style.display = 'none'; });
</script>

{{-- Date picker global: semua input tanggal tampil dd/mm/yyyy, nilai dikirim tetap Y-m-d --}}
<script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
<script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/id.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        if (!window.flatpickr) return;
        try { flatpickr.localize(flatpickr.l10ns.id); } catch (e) {}
        document.querySelectorAll('input[type="date"]').forEach(function (el) {
            var fp = flatpickr(el, {
                altInput: true,        // input tampil (dd/mm/yyyy)
                altFormat: 'd/m/Y',
                dateFormat: 'Y-m-d',   // nilai asli yang dikirim ke server
                allowInput: true,
                locale: 'id',
            });
            if (fp && fp.altInput) fp.altInput.setAttribute('placeholder', 'dd/mm/yyyy');
        });
    });
</script>

{{-- Select dengan pencarian: aktif untuk <select class="select-search"> --}}
@include('partials.select-search')

{{-- Pengingat PJS: muncul sekali tiap login, datanya dari middleware PengingatPjs --}}
@include('partials.pengingat-pjs')

@stack('scripts')
</body>
</html>