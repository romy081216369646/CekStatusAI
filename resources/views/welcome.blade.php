<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'SIMKERMA') }}</title>
    <style>
        :root { color-scheme: light; --blue:#2563eb; --blue-dark:#1d4ed8; --ink:#172033; --muted:#64748b; --line:#e2e8f0; }
        * { box-sizing:border-box; }
        body { margin:0; font-family:Inter,Segoe UI,Arial,sans-serif; color:var(--ink); background:#f8fafc; }
        .shell { min-height:100vh; display:flex; flex-direction:column; }
        header { height:72px; display:flex; align-items:center; background:white; border-bottom:1px solid var(--line); }
        .nav { width:min(1120px,calc(100% - 40px)); margin:auto; display:flex; align-items:center; justify-content:space-between; }
        .brand { display:flex; align-items:center; gap:12px; font-weight:800; font-size:20px; }
        .brand-mark { width:38px; height:38px; display:grid; place-items:center; border-radius:10px; background:var(--blue); color:white; }
        nav { display:flex; gap:24px; }
        nav a { color:var(--muted); text-decoration:none; font-weight:650; }
        nav a.active, nav a:hover { color:var(--blue); }
        main { flex:1; display:grid; place-items:center; padding:64px 20px; }
        .hero { width:min(1120px,100%); display:grid; grid-template-columns:1.15fr .85fr; gap:64px; align-items:center; }
        .eyebrow { color:var(--blue); font-weight:800; letter-spacing:.08em; text-transform:uppercase; font-size:13px; }
        h1 { margin:12px 0 18px; font-size:clamp(40px,6vw,68px); line-height:1.02; letter-spacing:-.04em; }
        .lead { max-width:620px; color:var(--muted); font-size:18px; line-height:1.7; }
        .actions { display:flex; gap:12px; flex-wrap:wrap; margin-top:30px; }
        .button { display:inline-flex; align-items:center; justify-content:center; min-height:48px; padding:0 18px; border-radius:10px; text-decoration:none; font-weight:750; }
        .primary { color:white; background:var(--blue); box-shadow:0 10px 24px rgba(37,99,235,.22); }
        .primary:hover { background:var(--blue-dark); }
        .secondary { color:var(--ink); background:white; border:1px solid var(--line); }
        .panel { background:white; border:1px solid var(--line); border-radius:22px; padding:28px; box-shadow:0 24px 70px rgba(15,23,42,.10); }
        .panel-top { display:flex; justify-content:space-between; align-items:center; margin-bottom:22px; }
        .live { display:flex; align-items:center; gap:8px; color:#166534; font-weight:750; }
        .live-dot { width:9px; height:9px; border-radius:50%; background:#22c55e; box-shadow:0 0 0 5px #dcfce7; }
        .panel h2 { font-size:18px; margin:0; }
        .feature { display:flex; gap:14px; padding:14px 0; border-top:1px solid var(--line); }
        .feature:first-of-type { border-top:0; }
        .feature-icon { width:38px; height:38px; flex:none; display:grid; place-items:center; border-radius:9px; background:#eff6ff; color:var(--blue); font-weight:800; }
        .feature strong { display:block; margin-bottom:3px; }
        .feature span { color:var(--muted); font-size:14px; }
        footer { border-top:1px solid var(--line); background:white; color:var(--muted); text-align:center; padding:18px; font-size:13px; }
        @media(max-width:800px) {
            nav { display:none; }
            .hero { grid-template-columns:1fr; gap:36px; }
            main { padding-top:44px; }
        }
    </style>
</head>
<body>
<div class="shell">
    <header>
        <div class="nav">
            <div class="brand"><div class="brand-mark">S</div><span>{{ config('app.name', 'SIMKERMA') }}</span></div>
            <nav>
                <a class="active" href="{{ url('/') }}">Beranda</a>
                <a href="{{ route('status-ai') }}">Status AI</a>
            </nav>
        </div>
    </header>
    <main>
        <div class="hero">
            <section>
                <div class="eyebrow">Sistem Informasi Manajemen Kerja Sama</div>
                <h1>Pantau layanan AI dengan jelas.</h1>
                <p class="lead">SIMKERMA menyediakan pemantauan terpusat untuk memeriksa kesiapan layanan AI, performa, keandalan, penggunaan, dan riwayat gangguan.</p>
                <div class="actions">
                    <a class="button primary" href="{{ route('status-ai') }}">Buka Status AI</a>
                    <a class="button secondary" href="#tentang">Tentang layanan</a>
                </div>
            </section>
            <aside class="panel" id="tentang">
                <div class="panel-top">
                    <h2>Pemantauan layanan</h2>
                    <div class="live"><span class="live-dot"></span>Aktif</div>
                </div>
                <div class="feature"><div class="feature-icon">01</div><div><strong>Status utama</strong><span>Operasional, perlu perhatian, atau gangguan.</span></div></div>
                <div class="feature"><div class="feature-icon">02</div><div><strong>Performa</strong><span>Latensi dan respons provider AI.</span></div></div>
                <div class="feature"><div class="feature-icon">03</div><div><strong>Keandalan & insiden</strong><span>Riwayat pemeriksaan dan log gangguan.</span></div></div>
            </aside>
        </div>
    </main>
    <footer>&copy; {{ now()->year }} {{ config('app.name', 'SIMKERMA') }}. Sistem pemantauan layanan.</footer>
</div>
</body>
</html>
