<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Status AI — {{ config('app.name') }}</title>
    <style>
        :root {
            color-scheme: light;
            --green:#16a34a; --green-bg:#dcfce7;
            --yellow:#d97706; --yellow-bg:#fef3c7;
            --red:#dc2626;   --red-bg:#fee2e2;
            --blue:#2563eb;  --blue-bg:#dbeafe;
            --ink:#0f172a; --muted:#64748b;
            --line:#e2e8f0; --bg:#f5f7fb; --card:#ffffff;
        }
        * { box-sizing:border-box; }
        svg { stroke-linecap:round; stroke-linejoin:round; }
        body { margin:0; background:var(--bg); color:var(--ink);
            font-family:Inter,Segoe UI,Arial,sans-serif; font-size:14px; line-height:1.5; }
        .wrap { max-width:1200px; margin:auto; padding:28px 20px 56px; }

        /* Header */
        .top { display:flex; align-items:flex-start; justify-content:space-between; gap:16px;
            margin-bottom:20px; flex-wrap:wrap; }
        .top h1 { margin:0; font-size:26px; letter-spacing:-.02em; }
        .top .sub { color:var(--muted); margin:4px 0 0; }
        .top-right { display:flex; align-items:center; gap:10px; flex-wrap:wrap; }
        .pill { display:inline-flex; align-items:center; gap:6px; font-size:12px;
            color:var(--muted); background:#fff; border:1px solid var(--line);
            border-radius:999px; padding:6px 12px; }
        .pill.auto-refresh { color:var(--blue); }
        .pill.auto-refresh.attention { color:var(--yellow); border-color:#fde68a; background:#fffbeb; }
        .pill.auto-refresh.error { color:var(--red); border-color:#fecaca; background:#fef2f2; }
        .pill svg { width:13px; height:13px; }
        .refresh-toggle { display:inline-flex; align-items:center; gap:8px; cursor:pointer; user-select:none; }
        .refresh-toggle input { position:absolute; opacity:0; pointer-events:none; }
        .toggle-track { width:34px; height:20px; border-radius:999px; background:#cbd5e1; padding:3px; transition:.2s; }
        .toggle-thumb { width:14px; height:14px; border-radius:50%; background:#fff; box-shadow:0 1px 3px rgba(15,23,42,.25); transition:.2s; }
        .refresh-toggle input:checked + .toggle-track { background:var(--blue); }
        .refresh-toggle input:checked + .toggle-track .toggle-thumb { transform:translateX(14px); }
        .refresh-toggle input:focus-visible + .toggle-track { outline:2px solid var(--blue); outline-offset:2px; }
        .btn { display:inline-flex; align-items:center; gap:8px; border:0; border-radius:10px;
            background:var(--blue); color:#fff; padding:10px 16px; font-weight:600;
            font-size:14px; cursor:pointer; text-decoration:none; transition:background .15s; }
        .btn:hover { background:#1d4ed8; }
        .btn svg { width:16px; height:16px; }

        /* Banner insiden aktif */
        .banner { display:flex; align-items:center; gap:16px; border-radius:14px;
            padding:16px 20px; margin-bottom:20px; border:1px solid; }
        .banner.error { background:var(--red-bg); border-color:#fca5a5; }
        .banner.warning { background:var(--yellow-bg); border-color:#fcd34d; }
        .banner-icon { width:44px; height:44px; border-radius:12px; display:flex;
            align-items:center; justify-content:center; flex:none; background:#fff; }
        .banner.error .banner-icon { color:var(--red); }
        .banner.warning .banner-icon { color:var(--yellow); }
        .banner-icon svg { width:22px; height:22px; }
        .banner-body { flex:1; min-width:0; }
        .banner-title { font-size:15px; font-weight:700; margin:0 0 2px; }
        .banner.error .banner-title { color:#991b1b; }
        .banner.warning .banner-title { color:#92400e; }
        .banner-desc { font-size:13px; color:var(--ink); }
        .banner-meta { font-size:12px; color:var(--muted); margin-top:6px; }
        .pulse { width:10px; height:10px; border-radius:50%; background:currentColor;
            animation:pulse 1.5s ease-in-out infinite; flex:none; }
        .banner.error .pulse { color:var(--red); }
        .banner.warning .pulse { color:var(--yellow); }
        @keyframes pulse { 0%,100% { opacity:1; } 50% { opacity:.3; } }

        /* Grid */
        .grid { display:grid; gap:16px; }
        .grid.main { grid-template-columns:repeat(12,1fr); }
        .grid-2 { display:grid; grid-template-columns:repeat(2,1fr); gap:0 24px; }
        .card { background:var(--card); border:1px solid var(--line); border-radius:16px;
            padding:20px; box-shadow:0 4px 16px rgba(15,23,42,.04); }
        .span-12 { grid-column:span 12; }
        .span-8  { grid-column:span 8; }
        .span-4  { grid-column:span 4; }
        .muted { color:var(--muted); font-size:13px; }

        /* Hero */
        .hero { display:flex; align-items:center; gap:20px; padding:24px; }
        .hero-icon { width:56px; height:56px; border-radius:16px; display:flex;
            align-items:center; justify-content:center; flex:none; }
        .hero-icon svg { width:30px; height:30px; }
        .hero-icon.ok   { background:var(--green-bg);  color:var(--green);  }
        .hero-icon.warn { background:var(--yellow-bg); color:var(--yellow); }
        .hero-icon.bad  { background:var(--red-bg);    color:var(--red);    }
        .hero-title { font-size:20px; font-weight:700; margin:0 0 2px; letter-spacing:-.01em; }
        .hero-desc  { color:var(--muted); font-size:13px; margin:0; }
        .hero-meta  { color:var(--muted); font-size:12px; margin-top:8px; display:flex;
            align-items:center; gap:6px; }
        .hero-meta svg { width:12px; height:12px; }

        /* Metric grid */
        .metrics { display:grid; grid-template-columns:repeat(4,1fr); gap:12px; }
        .metric { background:var(--card); border:1px solid var(--line); border-radius:14px;
            padding:16px; }
        .metric-head { display:flex; align-items:center; justify-content:space-between;
            margin-bottom:8px; }
        .metric-label { font-size:11px; color:var(--muted); font-weight:700;
            text-transform:uppercase; letter-spacing:.06em; }
        .metric-icon { width:28px; height:28px; border-radius:8px; display:flex;
            align-items:center; justify-content:center; background:var(--bg); color:var(--muted); }
        .metric-icon svg { width:15px; height:15px; }
        .metric-value { font-size:22px; font-weight:700; letter-spacing:-.02em; line-height:1.2; }
        .metric-sub   { font-size:12px; color:var(--muted); margin-top:4px; }

        /* Badge */
        .badge { display:inline-flex; align-items:center; gap:4px; border-radius:999px;
            padding:3px 9px; font-size:11px; font-weight:700; }
        .badge.ok   { background:var(--green-bg);  color:#166534; }
        .badge.warn { background:var(--yellow-bg); color:#92400e; }
        .badge.bad  { background:var(--red-bg);    color:#991b1b; }

        /* Section title */
        .section-title { font-size:14px; font-weight:700; margin:0 0 14px;
            display:flex; align-items:center; gap:8px; }
        .section-title svg { width:16px; height:16px; color:var(--muted); }

        [data-help] { cursor:help; }
        [data-help]:focus-visible { outline:2px solid var(--blue); outline-offset:3px; border-radius:4px; }
        .feature-tooltip {
            position:fixed; z-index:9999; max-width:min(340px,calc(100vw - 24px));
            background:#172033; color:#fff; border-radius:10px; padding:10px 12px;
            font-size:12px; line-height:1.55; box-shadow:0 12px 32px rgba(15,23,42,.28);
            pointer-events:none; opacity:0; transform:translateY(4px);
            transition:opacity .12s ease, transform .12s ease;
        }
        .feature-tooltip.visible { opacity:1; transform:translateY(0); }
        .feature-tooltip.pinned { pointer-events:auto; }
        .feature-tooltip.pinned::after {
            content:"Klik di luar untuk menutup"; display:block; margin-top:7px;
            color:#bfdbfe; font-size:10px;
        }

        /* Line chart */
        .chart-wrap { width:100%; }
        .line-chart { width:100%; height:auto; display:block; min-height:200px; }
        .line-chart circle { transition:stroke .15s, stroke-width .15s; }
        .line-chart circle:hover { stroke:#0f172a; stroke-width:2; }
        .chart-legend { display:flex; align-items:center; gap:14px; margin-top:12px;
            font-size:12px; color:var(--muted); flex-wrap:wrap; }
        .legend-item { display:inline-flex; align-items:center; gap:6px; }
        .legend-dot { width:8px; height:8px; border-radius:2px; }

        /* Quota */
        .quota-row { display:flex; justify-content:space-between; font-size:12px; color:var(--muted); }
        .quota-bar { height:8px; border-radius:999px; background:var(--line);
            overflow:hidden; margin:8px 0; }
        .quota-fill { height:100%; border-radius:999px; background:var(--green); transition:width .3s; }
        .quota-fill.warn { background:var(--yellow); }
        .quota-fill.bad  { background:var(--red); }

        /* Info list */
        .info-list { display:flex; flex-direction:column; }
        .info-row { display:flex; justify-content:space-between; align-items:flex-start;
            gap:12px; padding:10px 0; border-bottom:1px solid var(--line); font-size:13px; }
        .info-row:last-child { border-bottom:0; }
        .info-row .k { color:var(--muted); flex:none; }
        .info-row .v { font-weight:600; text-align:right; overflow-wrap:anywhere; }

        .copy-btn { border:1px solid var(--line); background:#fff; color:var(--muted);
            border-radius:6px; padding:3px 8px; font-size:11px; cursor:pointer;
            font-weight:600; transition:all .15s; }
        .copy-btn:hover { border-color:var(--blue); color:var(--blue); }

        /* Incident cards */
        .incident { display:flex; gap:12px; padding:14px; border-radius:12px;
            background:#fff; border:1px solid var(--line); margin-bottom:10px; }
        .incident.ongoing { border-color:#fca5a5; background:#fffafa; }
        .incident.warning { border-left:3px solid var(--yellow); }
        .incident.error   { border-left:3px solid var(--red); }
        .incident-icon { width:32px; height:32px; border-radius:8px; display:flex;
            align-items:center; justify-content:center; flex:none; }
        .incident.error .incident-icon   { background:var(--red-bg);    color:var(--red); }
        .incident.warning .incident-icon { background:var(--yellow-bg); color:var(--yellow); }
        .incident-icon svg { width:18px; height:18px; }
        .incident-body { flex:1; min-width:0; }
        .incident-head { display:flex; align-items:center; gap:8px; flex-wrap:wrap;
            margin-bottom:6px; }
        .incident-level { font-size:11px; font-weight:700; text-transform:uppercase;
            letter-spacing:.06em; }
        .incident.error .incident-level   { color:var(--red); }
        .incident.warning .incident-level { color:var(--yellow); }
        .incident-title { font-weight:600; font-size:14px; }
        .incident-time  { font-size:12px; color:var(--muted); margin-left:auto; }
        .incident-stats { display:flex; align-items:center; gap:14px; font-size:12px;
            color:var(--muted); flex-wrap:wrap; margin-bottom:8px; }
        .incident-msgs { background:var(--bg); border-radius:8px; padding:10px 12px;
            font-size:12px; color:var(--ink); }
        .incident-msgs div { padding:2px 0; }
        .incident-msgs div::before { content:"• "; color:var(--muted); }
        .ongoing-tag { display:inline-flex; align-items:center; gap:5px; font-size:11px;
            font-weight:700; color:var(--red); text-transform:uppercase; letter-spacing:.06em; }
        .ongoing-tag .pulse { width:6px; height:6px; background:var(--red); }

        /* Raw issues */
        .issue { display:flex; gap:12px; padding:12px; border-radius:10px;
            background:#fff; border:1px solid var(--line); margin-bottom:8px; }
        .issue.error   { border-left:3px solid var(--red);    background:#fffafa; }
        .issue.warning { border-left:3px solid var(--yellow); background:#fffdf5; }
        .issue-icon { width:28px; height:28px; border-radius:8px; display:flex;
            align-items:center; justify-content:center; flex:none; }
        .issue.error .issue-icon   { background:var(--red-bg);    color:var(--red); }
        .issue.warning .issue-icon { background:var(--yellow-bg); color:var(--yellow); }
        .issue-icon svg { width:16px; height:16px; }
        .issue-body { flex:1; min-width:0; }
        .issue-meta { display:flex; align-items:center; gap:8px; font-size:11px;
            color:var(--muted); margin-bottom:2px; }
        .issue-meta .level { font-weight:700; text-transform:uppercase; }
        .issue.error .issue-meta .level   { color:var(--red); }
        .issue.warning .issue-meta .level { color:var(--yellow); }
        .issue-msg { font-size:13px; overflow-wrap:anywhere; }

        .empty { color:var(--muted); font-size:13px; padding:24px 0; text-align:center; }
        .empty svg { width:32px; height:32px; display:block; margin:0 auto 8px; }

        /* Responsive */
        @media(max-width:900px) {
            .span-8, .span-4 { grid-column:span 12; }
            .metrics { grid-template-columns:repeat(2,1fr); }
        }
        @media(max-width:700px) {
            .grid-2 { grid-template-columns:1fr; }
            .incident-time { margin-left:0; width:100%; }
        }
        @media(max-width:560px) {
            .metrics { grid-template-columns:1fr; }
            .hero { flex-direction:column; align-items:flex-start; }
            .wrap { padding:20px 14px 40px; }
            .top h1 { font-size:22px; }
        }
    </style>
</head>
<body>
@php
    use Illuminate\Support\Carbon;

    $healthy        = (bool) ($provider['healthy'] ?? false);
    $reachable      = (bool) ($provider['reachable'] ?? false);
    $modelAvailable = (bool) ($provider['model_available'] ?? false);
    $latency        = $provider['latency_ms'] ?? null;
    $overall        = $healthy ? 'ok' : ($reachable ? 'warn' : 'bad');

    $fmtDuration = function (?int $s): string {
        if ($s === null) return '—';
        if ($s < 60)    return $s.'d';
        if ($s < 3600)  return floor($s / 60).'m '.($s % 60).'d';
        if ($s < 86400) return floor($s / 3600).'j '.floor(($s % 3600) / 60).'m';
        return floor($s / 86400).'h '.floor(($s % 86400) / 3600).'j';
    };

    $fmtDateTime = function (string $iso): string {
        try {
            return Carbon::parse($iso)->locale('id')->translatedFormat('d M Y, H:i');
        } catch (\Throwable $e) { return $iso; }
    };

    $uptimeClass = $stats['uptime_pct'] === null ? 'bad'
        : ($stats['uptime_pct'] >= 95 ? 'ok' : ($stats['uptime_pct'] >= 80 ? 'warn' : 'bad'));
    $uptimeLabel = $stats['uptime_pct'] === null ? '—'
        : ($stats['uptime_pct'] >= 95 ? 'Baik' : ($stats['uptime_pct'] >= 80 ? 'Cukup' : 'Rendah'));

    $errorRateClass = $stats['error_rate_pct'] === null ? 'ok'
        : ($stats['error_rate_pct'] <= 1 ? 'ok' : ($stats['error_rate_pct'] <= 5 ? 'warn' : 'bad'));

    $latencyClass = !is_numeric($latency) ? 'bad'
        : ($latency < 500 ? 'ok' : ($latency < 2000 ? 'warn' : 'bad'));
    $latencyLabel = !is_numeric($latency) ? 'Tidak tersedia'
        : ($latency < 500 ? 'Cepat' : ($latency < 2000 ? 'Normal' : 'Lambat'));

    $checkedDiff = $checkedAtCarbon ? $checkedAtCarbon->locale('id')->diffForHumans() : '—';
@endphp

<main class="wrap">

    {{-- Header --}}
    <div class="top">
        <div>
            <h1>Status AI</h1>
            <p class="sub">Pemantauan kesehatan, performa, keandalan, dan insiden</p>
        </div>
        <div class="top-right">
            <span class="pill">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
                </svg>
                Diperiksa {{ $checkedDiff }}
            </span>
            <span class="pill auto-refresh {{ $overall === 'bad' ? 'error' : ($overall === 'warn' ? 'attention' : '') }}"
                  id="auto-refresh-pill">
                <label class="refresh-toggle" title="Aktifkan atau nonaktifkan refresh otomatis">
                    <span>Refresh otomatis</span>
                    <input type="checkbox" id="refresh-toggle" aria-label="Refresh otomatis">
                    <span class="toggle-track" aria-hidden="true"><span class="toggle-thumb" style="display:block"></span></span>
                </label>
                <strong id="refresh-countdown">—</strong>
            </span>
            <a class="btn" href="{{ route('status-ai') }}">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 12a9 9 0 1 1-2.64-6.36"/><path d="M21 3v6h-6"/>
                </svg>
                Periksa ulang
            </a>
        </div>
    </div>

    {{-- Banner insiden aktif --}}
    @if($activeIncident)
        @php
            $startedAt = Carbon::parse($activeIncident['started_at']);
            $duration  = max(0, now()->diffInSeconds($startedAt, false));
        @endphp
        <div class="banner {{ $activeIncident['level'] === 'error' ? 'error' : 'warning' }}">
            <div class="banner-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                    <path d="M12 9v4"/><path d="M12 17h.01"/>
                </svg>
            </div>
            <div class="banner-body">
                <p class="banner-title">Insiden sedang berlangsung</p>
                <div class="banner-desc">{{ $activeIncident['title'] }}</div>
                <div class="banner-meta">
                    Mulai {{ $fmtDateTime($activeIncident['started_at']) }}
                    · sudah {{ $fmtDuration($duration) }}
                </div>
            </div>
            <div class="pulse"></div>
        </div>
    @endif

    <div class="grid main">

        {{-- HERO STATUS --}}
        <section class="card span-12 hero">
            <div class="hero-icon {{ $overall }}">
                @if($overall === 'ok')
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                @elseif($overall === 'warn')
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                        <path d="M12 9v4"/><path d="M12 17h.01"/>
                    </svg>
                @else
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <circle cx="12" cy="12" r="10"/><path d="M15 9l-6 6"/><path d="M9 9l6 6"/>
                    </svg>
                @endif
            </div>
            <div class="hero-body">
                <p class="hero-title">
                    {{ $healthy ? 'Semua sistem berjalan normal' : ($reachable ? 'Ada yang perlu diperhatikan' : 'Terjadi gangguan') }}
                </p>
                <p class="hero-desc">{{ $provider['status'] }}</p>
                <div class="hero-meta">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
                    </svg>
                    {{ $checkedAt }}
                </div>
            </div>
        </section>

        {{-- METRICS UTAMA --}}
        <section class="card span-12">
            <div class="metrics">

                <div class="metric">
                    <div class="metric-head">
                        <span class="metric-label" data-help="Uptime adalah persentase pemeriksaan yang menunjukkan layanan AI dalam keadaan sehat. Semakin tinggi nilainya, semakin jarang gangguan terdeteksi pada sampel pemeriksaan yang tersimpan." tabindex="0" role="button">Uptime</span>
                        <span class="metric-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M22 12h-4l-3 9L9 3l-3 9H2"/>
                            </svg>
                        </span>
                    </div>
                    <div class="metric-value">{{ $stats['uptime_pct'] === null ? '—' : $stats['uptime_pct'].'%' }}</div>
                    <div class="metric-sub">
                        <span class="badge {{ $uptimeClass }}">{{ $uptimeLabel }}</span>
                        <span style="margin-left:6px">dari {{ $stats['total_checks'] }} pemeriksaan</span>
                    </div>
                </div>

                <div class="metric">
                    <div class="metric-head">
                        <span class="metric-label" data-help="Latensi adalah waktu respons provider saat diperiksa. Nilai kecil berarti respons cepat; umumnya di bawah 500 ms cepat, 500–2000 ms normal, dan di atas 2000 ms lambat." tabindex="0" role="button">Latensi terakhir</span>
                        <span class="metric-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M13 2 3 14h9l-1 8 10-12h-9l1-8Z"/>
                            </svg>
                        </span>
                    </div>
                    <div class="metric-value">{{ is_numeric($latency) ? $latency.' ms' : '—' }}</div>
                    <div class="metric-sub">
                        <span class="badge {{ $latencyClass }}">{{ $latencyLabel }}</span>
                        <span style="margin-left:6px">
                            rata-rata {{ $stats['avg_latency_ms'] !== null ? $stats['avg_latency_ms'].' ms' : '—' }}
                        </span>
                    </div>
                </div>

                <div class="metric">
                    <div class="metric-head">
                        <span class="metric-label" data-help="Error rate adalah persentuan pemeriksaan yang gagal dari seluruh sampel pemeriksaan. Angka ini membantu melihat seberapa sering AI gagal atau tidak dapat digunakan." tabindex="0" role="button">Error rate</span>
                        <span class="metric-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/><path d="M12 8v4"/><path d="M12 16h.01"/>
                            </svg>
                        </span>
                    </div>
                    <div class="metric-value">{{ $stats['error_rate_pct'] === null ? '—' : $stats['error_rate_pct'].'%' }}</div>
                    <div class="metric-sub">
                        <span class="badge {{ $errorRateClass }}">{{ $stats['error_count'] }} error</span>
                        <span style="margin-left:6px">+ {{ $stats['warn_count'] }} warning</span>
                    </div>
                </div>

                <div class="metric">
                    <div class="metric-head">
                        <span class="metric-label" data-help="Jumlah insiden AI yang terdeteksi dalam 24 jam terakhir. Satu insiden dimulai saat pemeriksaan gagal dan berakhir saat layanan kembali sehat." tabindex="0" role="button">Insiden 24 jam</span>
                        <span class="metric-icon">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                            </svg>
                        </span>
                    </div>
                    <div class="metric-value">{{ $stats['incidents_24h'] }}</div>
                    <div class="metric-sub">
                        @if($stats['mttr_seconds'] !== null)
                            MTTR {{ $fmtDuration($stats['mttr_seconds']) }}
                        @else
                            tidak ada insiden selesai
                        @endif
                    </div>
                </div>

            </div>
        </section>

        {{-- CHART RIWAYAT (LINE CHART) --}}
        <section class="card span-8">
            <h2 class="section-title" data-help="Menampilkan riwayat hasil pemeriksaan AI terakhir, termasuk latensi dan kondisi sehat/gagal pada setiap titik pemeriksaan." tabindex="0" role="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 3v18h18"/><path d="m19 9-5 5-4-4-3 3"/>
                </svg>
                Riwayat pemeriksaan ({{ count($history) }} terakhir)
            </h2>

            @if(count($history))
                @php
                    // ==== Dimensi chart ====
                    $chartW = 800;
                    $chartH = 220;
                    $padL   = 64;   $padR = 16;
                    $padT   = 16;   $padB = 28;
                    $plotW  = $chartW - $padL - $padR;
                    $plotH  = $chartH - $padT - $padB;

                    // ==== Skala Y ====
                    $validLatencies = collect($history)->pluck('latency_ms')
                        ->filter(fn ($v) => is_numeric($v))
                        ->map(fn ($v) => (int) $v);
                    $maxLat = $validLatencies->max() ?? 0;
                    $yMax   = max(500, (int) (ceil($maxLat * 1.15 / 100) * 100));

                    // ==== Koordinat titik ====
                    $count  = count($history);
                    $points = [];
                    foreach ($history as $i => $item) {
                        $x = $count > 1
                            ? $padL + ($i / ($count - 1)) * $plotW
                            : $padL + $plotW / 2;

                        $lat   = is_numeric($item['latency_ms'] ?? null)
                            ? (int) $item['latency_ms'] : null;
                        $state = $item['state']
                            ?? (($item['healthy'] ?? false) ? 'ok' : 'error');

                        $y = $lat === null
                            ? $padT + $plotH
                            : $padT + $plotH * (1 - min(1, $lat / $yMax));

                        $time = '-';
                        if (! empty($item['checked_at'])) {
                            try {
                                $time = \Illuminate\Support\Carbon::parse($item['checked_at'])->format('H:i');
                            } catch (\Throwable $e) {}
                        }

                        $points[] = [
                            'x'      => $x,
                            'y'      => $y,
                            'lat'    => $lat,
                            'state'  => $state,
                            'time'   => $time,
                            'status' => $item['status'] ?? '',
                        ];
                    }

                    // ==== Segmen (putus kalau ada titik null) ====
                    $segments = [];
                    $current  = [];
                    foreach ($points as $p) {
                        if ($p['lat'] === null) {
                            if (! empty($current)) { $segments[] = $current; $current = []; }
                        } else {
                            $current[] = $p;
                        }
                    }
                    if (! empty($current)) $segments[] = $current;

                    $stateColors = ['ok' => '#2563eb', 'warn' => '#d97706', 'error' => '#dc2626'];
                    $gridLevels  = [0, 0.25, 0.5, 0.75, 1];
                    $firstPoint  = $points[0] ?? null;
                    $lastPoint   = $points[$count - 1] ?? null;
                @endphp

                <div class="chart-wrap">
                    <svg viewBox="0 0 {{ $chartW }} {{ $chartH }}"
                         class="line-chart" preserveAspectRatio="xMidYMid meet"
                         role="img" aria-label="Grafik latensi pemeriksaan AI">

                        {{-- Grid + label Y --}}
                        @foreach($gridLevels as $level)
                            @php
                                $gy     = $padT + $plotH * (1 - $level);
                                $gLabel = (int) round($yMax * $level);
                                $dash   = $level > 0 ? 'stroke-dasharray="3,3"' : '';
                            @endphp
                            <line x1="{{ $padL }}" y1="{{ $gy }}"
                                  x2="{{ $padL + $plotW }}" y2="{{ $gy }}"
                                  stroke="#e2e8f0" stroke-width="1" {!! $dash !!}/>
                            <text x="{{ $padL - 8 }}" y="{{ $gy + 4 }}"
                                  text-anchor="end" font-size="10" fill="#64748b">
                                {{ $gLabel }} ms
                            </text>
                        @endforeach

                        {{-- Area fill --}}
                        @foreach($segments as $seg)
                            @if(count($seg) > 1)
                                @php
                                    $area = 'M' . round($seg[0]['x'], 1) . ',' . ($padT + $plotH);
                                    foreach ($seg as $p) {
                                        $area .= ' L' . round($p['x'], 1) . ',' . round($p['y'], 1);
                                    }
                                    $lastSeg = $seg[count($seg) - 1];
                                    $area .= ' L' . round($lastSeg['x'], 1) . ',' . ($padT + $plotH) . ' Z';
                                @endphp
                                <path d="{{ $area }}" fill="rgba(37,99,235,.08)"/>
                            @endif
                        @endforeach

                        {{-- Garis utama --}}
                        @foreach($segments as $seg)
                            @php
                                $path = '';
                                foreach ($seg as $i => $p) {
                                    $path .= ($i === 0 ? 'M' : ' L')
                                        . round($p['x'], 1) . ',' . round($p['y'], 1);
                                }
                            @endphp
                            <path d="{{ $path }}" fill="none" stroke="#2563eb"
                                  stroke-width="2" stroke-linejoin="round" stroke-linecap="round"/>
                        @endforeach

                        {{-- Titik berwarna --}}
                        @foreach($points as $p)
                            @php
                                $color   = $stateColors[$p['state']] ?? '#2563eb';
                                $r       = $p['state'] === 'ok' ? 3 : 4.5;
                                $tooltip = $p['time'] . ' · '
                                    . ($p['lat'] !== null ? $p['lat'].' ms' : 'tidak ada data')
                                    . ' · ' . $p['status'];
                            @endphp
                            <circle cx="{{ round($p['x'], 1) }}" cy="{{ round($p['y'], 1) }}"
                                    r="{{ $r }}" fill="{{ $color }}"
                                    stroke="#fff" stroke-width="1.5" style="cursor:help">
                                <title>{{ $tooltip }}</title>
                            </circle>
                        @endforeach

                        {{-- Label X --}}
                        @if($firstPoint)
                            <text x="{{ $padL }}" y="{{ $chartH - 8 }}"
                                  text-anchor="start" font-size="10" fill="#64748b">
                                {{ $firstPoint['time'] }}
                            </text>
                        @endif
                        @if($lastPoint)
                            <text x="{{ $padL + $plotW }}" y="{{ $chartH - 8 }}"
                                  text-anchor="end" font-size="10" fill="#64748b">
                                {{ $lastPoint['time'] }}
                            </text>
                        @endif
                    </svg>

                    <div class="chart-legend">
                        <span class="legend-item">
                            <span class="legend-dot" style="background:var(--blue)"></span> Sehat
                        </span>
                        <span class="legend-item">
                            <span class="legend-dot" style="background:var(--yellow)"></span> Melambat
                        </span>
                        <span class="legend-item">
                            <span class="legend-dot" style="background:var(--red)"></span> Error
                        </span>
                        <span class="legend-item" style="margin-left:auto">
                            Y = latensi (ms) · hover titik untuk detail
                        </span>
                    </div>
                </div>
            @else
                <div class="empty">Belum ada riwayat pemeriksaan.</div>
            @endif
        </section>

        {{-- KUOTA --}}
        <section class="card span-4">
            <h2 class="section-title" data-help="Menunjukkan kuota atau batas penggunaan yang dilaporkan provider melalui header API. Jika provider tidak mengirim informasi tersebut, nilai kuota tidak tersedia." tabindex="0" role="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 2v20M2 12h20"/>
                </svg>
                Kuota &amp; penggunaan
            </h2>

            @if($provider['quota'])
                @php
                    $q = $provider['quota'];
                    $remaining = $q['remaining'] ?? null;
                    $limit     = $q['limit'] ?? null;
                    $pct = null;
                    if (is_numeric($remaining) && is_numeric($limit) && (int) $limit > 0) {
                        $pct = max(0, min(100, (int) round(((int) $remaining / (int) $limit) * 100)));
                    }
                    $qClass = $pct === null ? '' : ($pct > 50 ? '' : ($pct > 20 ? 'warn' : 'bad'));
                @endphp

                @if($pct !== null)
                    <div class="quota-row">
                        <span>Sisa kuota</span>
                        <span>{{ $remaining }} / {{ $limit }}</span>
                    </div>
                    <div class="quota-bar">
                        <div class="quota-fill {{ $qClass }}" style="width:{{ $pct }}%"></div>
                    </div>
                    <div class="quota-row">
                        <span>{{ $pct }}% tersisa</span>
                        <span>Reset: {{ $q['reset'] ?? '-' }}</span>
                    </div>
                @else
                    <div class="info-list">
                        <div class="info-row"><span class="k">Sisa</span><span class="v">{{ $remaining ?? '-' }}</span></div>
                        <div class="info-row"><span class="k">Batas</span><span class="v">{{ $limit ?? '-' }}</span></div>
                        <div class="info-row"><span class="k">Reset</span><span class="v">{{ $q['reset'] ?? '-' }}</span></div>
                    </div>
                @endif
            @else
                <div class="muted">Informasi kuota tidak diberikan oleh provider pada endpoint ini.</div>
            @endif
        </section>

        {{-- RELIABILITY STATS --}}
        <section class="card span-12">
            <h2 class="section-title" data-help="Ringkasan keandalan AI: total waktu tidak tersedia, rata-rata waktu pemulihan (MTTR), insiden terlama, dan pemeriksaan yang sangat lambat." tabindex="0" role="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>
                </svg>
                Keandalan &amp; ketersediaan
            </h2>
            <div class="metrics">
                <div class="metric">
                    <div class="metric-label" data-help="Akumulasi durasi layanan AI dalam keadaan tidak tersedia selama 24 jam terakhir berdasarkan insiden yang tercatat." tabindex="0" role="button">Total downtime 24j</div>
                    <div class="metric-value">{{ $fmtDuration($stats['downtime_24h_seconds']) }}</div>
                    <div class="metric-sub">akumulasi insiden selesai</div>
                </div>
                <div class="metric">
                    <div class="metric-label" data-help="MTTR (Mean Time To Recover) adalah rata-rata waktu yang dibutuhkan layanan untuk pulih dari insiden." tabindex="0" role="button">MTTR (rata-rata pulih)</div>
                    <div class="metric-value">{{ $fmtDuration($stats['mttr_seconds']) }}</div>
                    <div class="metric-sub">mean time to recover</div>
                </div>
                <div class="metric">
                    <div class="metric-label" data-help="Durasi terlama dari satu insiden AI yang terjadi dalam 24 jam terakhir." tabindex="0" role="button">Insiden terpanjang 24j</div>
                    <div class="metric-value">{{ $fmtDuration($stats['longest_incident_seconds']) }}</div>
                    <div class="metric-sub">durasi maksimum</div>
                </div>
                <div class="metric">
                    <div class="metric-label" data-help="Jumlah pemeriksaan dengan latensi 5 detik atau lebih. Nilai ini menandai kondisi lambat meskipun provider belum sepenuhnya gagal." tabindex="0" role="button">Slow checks</div>
                    <div class="metric-value">{{ $stats['slow_checks'] }}</div>
                    <div class="metric-sub">latensi ≥ 5 detik</div>
                </div>
            </div>
        </section>

        {{-- CONFIG --}}
        <section class="card span-12">
            <h2 class="section-title" data-help="Menampilkan pengaturan provider yang digunakan untuk pemeriksaan: endpoint, model, ketersediaan model, serta ringkasan log AI 24 jam." tabindex="0" role="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="3"/>
                    <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33h.08a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82v.08a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/>
                </svg>
                Konfigurasi &amp; keandalan
            </h2>

            <div class="grid-2">
                <div class="info-list">
                    <div class="info-row">
                        <span class="k">Endpoint</span>
                        <span class="v" style="display:flex; align-items:center; justify-content:flex-end; gap:8px;">
                            <span style="overflow-wrap:anywhere">{{ $provider['endpoint'] }}</span>
                            <button class="copy-btn" data-copy="{{ $provider['endpoint'] }}"
                                    onclick="copyText(this)">Copy</button>
                        </span>
                    </div>
                    <div class="info-row"><span class="k">Model</span><span class="v">{{ $provider['model'] }}</span></div>
                    <div class="info-row">
                        <span class="k">Model tersedia</span>
                        <span class="v">
                            <span class="badge {{ $modelAvailable ? 'ok' : 'bad' }}">
                                {{ $modelAvailable ? 'Ya' : 'Tidak' }}
                            </span>
                        </span>
                    </div>
                </div>
                <div class="info-list">
                    <div class="info-row">
                        <span class="k">Log AI 24 jam</span>
                        <span class="v">{{ $logSummary['entries'] }} entri</span>
                    </div>
                    <div class="info-row">
                        <span class="k">Error</span>
                        <span class="v">
                            <span class="badge {{ $logSummary['errors'] > 0 ? 'bad' : 'ok' }}">
                                {{ $logSummary['errors'] }}
                            </span>
                        </span>
                    </div>
                    <div class="info-row">
                        <span class="k">Warning</span>
                        <span class="v">
                            <span class="badge {{ $logSummary['warnings'] > 0 ? 'warn' : 'ok' }}">
                                {{ $logSummary['warnings'] }}
                            </span>
                        </span>
                    </div>
                </div>
            </div>
        </section>

        {{-- RIWAYAT INSIDEN --}}
        <section class="card span-12">
            <h2 class="section-title" data-help="Daftar insiden AI yang tercatat selama 30 hari terakhir beserta waktu mulai, durasi, status, dan pesan penyebab." tabindex="0" role="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M3 3v18h18"/><circle cx="8" cy="8" r="1"/>
                    <circle cx="8" cy="14" r="1"/><circle cx="8" cy="20" r="1"/>
                </svg>
                Riwayat insiden ({{ count($incidents) }} dalam 30 hari terakhir)
            </h2>

            @php
                $sortedIncidents = collect($incidents)->sortByDesc('started_at')->values();
            @endphp

            @forelse($sortedIncidents as $incident)
                @php
                    $isOngoing = empty($incident['ended_at']);
                    $startedAt = Carbon::parse($incident['started_at']);
                    $duration = $isOngoing
                        ? max(0, now()->diffInSeconds($startedAt, false))
                        : (int) ($incident['duration_seconds'] ?? 0);
                    $levelClass = ($incident['level'] ?? 'warning') === 'error' ? 'error' : 'warning';
                @endphp

                <div class="incident {{ $levelClass }} {{ $isOngoing ? 'ongoing' : '' }}">
                    <div class="incident-icon">
                        @if($levelClass === 'error')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <path d="M12 8v4"/><path d="M12 16h.01"/>
                            </svg>
                        @else
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                                <path d="M12 9v4"/><path d="M12 17h.01"/>
                            </svg>
                        @endif
                    </div>
                    <div class="incident-body">
                        <div class="incident-head">
                            <span class="incident-level">{{ $levelClass === 'error' ? 'Error' : 'Warning' }}</span>
                            <span class="incident-title">{{ $incident['title'] ?? 'Gangguan' }}</span>
                            <span class="incident-time">
                                {{ $fmtDateTime($incident['started_at']) }}
                            </span>
                        </div>
                        <div class="incident-stats">
                            @if($isOngoing)
                                <span class="ongoing-tag"><span class="pulse"></span> Berlangsung</span>
                            @else
                                <span>✓ Selesai</span>
                            @endif
                            <span>Durasi: <strong>{{ $fmtDuration($duration) }}</strong></span>
                            @if(!empty($incident['messages']))
                                <span>{{ count($incident['messages']) }} pesan</span>
                            @endif
                        </div>
                        @if(!empty($incident['messages']))
                            <div class="incident-msgs">
                                @foreach($incident['messages'] as $msg)
                                    <div>{{ $msg }}</div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--green)">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                    Tidak ada insiden dalam 30 hari terakhir.
                </div>
            @endforelse
        </section>

        {{-- LOG ERROR MENTAH --}}
        <section class="card span-12">
            <h2 class="section-title" data-help="Menampilkan catatan error dan warning AI terbaru dari laravel.log beserta waktu kejadian dan pesan ringkas." tabindex="0" role="button">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                    <path d="M14 2v6h6"/>
                </svg>
                Log error AI terbaru (dari laravel.log)
            </h2>

            @forelse($recentIssues as $issue)
                <div class="issue {{ $issue['level'] === 'warning' ? 'warning' : 'error' }}">
                    <div class="issue-icon">
                        @if($issue['level'] === 'warning')
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
                                <path d="M12 9v4"/><path d="M12 17h.01"/>
                            </svg>
                        @else
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <circle cx="12" cy="12" r="10"/>
                                <path d="M12 8v4"/><path d="M12 16h.01"/>
                            </svg>
                        @endif
                    </div>
                    <div class="issue-body">
                        <div class="issue-meta">
                            <span class="level">{{ $issue['level'] === 'warning' ? 'Warning' : 'Error' }}</span>
                            <span>·</span>
                            <span>{{ $issue['timestamp'] }}</span>
                        </div>
                        <div class="issue-msg">{{ $issue['message'] }}</div>
                    </div>
                </div>
            @empty
                <div class="empty">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="color:var(--green)">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                    Tidak ada error AI pada log 24 jam terakhir.
                </div>
            @endforelse
        </section>

    </div>
</main>

<script>
function copyText(btn) {
    const text = btn.dataset.copy || '';
    if (!navigator.clipboard) return;
    navigator.clipboard.writeText(text).then(() => {
        const orig = btn.textContent;
        btn.textContent = '✓ Tersalin';
        setTimeout(() => btn.textContent = orig, 1500);
    });
}

const featureTooltip = document.createElement('div');
featureTooltip.className = 'feature-tooltip';
document.body.appendChild(featureTooltip);
let pinnedTarget = null;

function positionTooltip(target) {
    const rect = target.getBoundingClientRect();
    const tooltipRect = featureTooltip.getBoundingClientRect();
    const left = Math.max(12, Math.min(window.innerWidth - tooltipRect.width - 12, rect.left));
    const preferredTop = rect.bottom + 8;
    const top = preferredTop + tooltipRect.height <= window.innerHeight - 12
        ? preferredTop
        : Math.max(12, rect.top - tooltipRect.height - 8);
    featureTooltip.style.left = left + 'px';
    featureTooltip.style.top = top + 'px';
}

function showTooltip(target) {
    featureTooltip.textContent = target.dataset.help;
    featureTooltip.classList.add('visible');
    positionTooltip(target);
}

function hideTooltip() {
    if (pinnedTarget) return;
    featureTooltip.classList.remove('visible');
}

document.querySelectorAll('[data-help]').forEach((target) => {
    target.addEventListener('mouseenter', () => {
        if (!pinnedTarget) showTooltip(target);
    });
    target.addEventListener('mouseleave', hideTooltip);
    target.addEventListener('focus', () => {
        if (!pinnedTarget) showTooltip(target);
    });
    target.addEventListener('blur', hideTooltip);
    target.addEventListener('click', (event) => {
        event.stopPropagation();
        if (pinnedTarget === target) {
            pinnedTarget = null;
            featureTooltip.classList.remove('pinned');
            hideTooltip();
            return;
        }
        pinnedTarget = target;
        featureTooltip.classList.add('pinned');
        showTooltip(target);
    });
    target.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            target.click();
        }
    });
});

document.addEventListener('click', () => {
    if (!pinnedTarget) return;
    pinnedTarget = null;
    featureTooltip.classList.remove('pinned');
    featureTooltip.classList.remove('visible');
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || !pinnedTarget) return;
    pinnedTarget = null;
    featureTooltip.classList.remove('pinned');
    featureTooltip.classList.remove('visible');
});

const currentOverallState = @json($overall);
const refreshIntervalSeconds = currentOverallState === 'ok' ? 60 : 10;
const countdownElement = document.getElementById('refresh-countdown');
const refreshToggle = document.getElementById('refresh-toggle');
const refreshPreferenceKey = 'status-ai-auto-refresh';
let refreshTimer = null;
let remainingSeconds = refreshIntervalSeconds;

const savedPreference = localStorage.getItem(refreshPreferenceKey);
refreshToggle.checked = savedPreference === null ? true : savedPreference === 'true';

function updateRefreshCountdown() {
    if (!countdownElement) return;
    countdownElement.textContent = refreshToggle.checked ? remainingSeconds + ' dtk' : 'mati';
}

function stopRefreshTimer() {
    if (refreshTimer !== null) {
        window.clearInterval(refreshTimer);
        refreshTimer = null;
    }
}

function startRefreshTimer() {
    stopRefreshTimer();
    remainingSeconds = refreshIntervalSeconds;
    updateRefreshCountdown();
    refreshTimer = window.setInterval(() => {
        if (document.hidden || !refreshToggle.checked) return;

        remainingSeconds--;
        if (remainingSeconds <= 0) {
            window.location.reload();
            return;
        }
        updateRefreshCountdown();
    }, 1000);
}

refreshToggle.addEventListener('change', () => {
    localStorage.setItem(refreshPreferenceKey, refreshToggle.checked ? 'true' : 'false');
    if (refreshToggle.checked) {
        startRefreshTimer();
    } else {
        stopRefreshTimer();
        updateRefreshCountdown();
    }
});

if (refreshToggle.checked) {
    startRefreshTimer();
} else {
    updateRefreshCountdown();
}
</script>
</body>
</html>