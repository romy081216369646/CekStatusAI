<?php

namespace App\Http\Controllers;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class StatusAiController extends Controller
{
    private const HISTORY_LIMIT     = 50;
    private const INCIDENT_RETENTION_DAYS = 30;
    private const SLOW_THRESHOLD_MS = 5000;  // di atas ini dianggap degraded
    private const VERY_SLOW_MS      = 10000; // di atas ini dianggap error

    public function index(): View
    {
        $provider = $this->checkProvider();
        $recorded = $this->recordState($provider);

        $history    = $recorded['history'];
        $incidents  = $recorded['incidents'];
        $stats      = $this->computeStats($history, $incidents);
        $logSummary = $this->summarizeAiLogs();
        $recentIssues = $this->collectRecentIssues();

        $activeIncident = collect($incidents)->first(
            fn (array $inc): bool => empty($inc['ended_at'])
        );

        return view('status-ai', [
            'provider'       => $provider,
            'history'        => $history,
            'incidents'      => $incidents,
            'activeIncident' => $activeIncident,
            'stats'          => $stats,
            'logSummary'     => $logSummary,
            'recentIssues'   => $recentIssues,
            'checkedAt'      => now()->format('d/m/Y H:i:s'),
            'checkedAtCarbon'=> now(),
        ]);
    }

    /**
     * Dipanggil dari scheduler/cron untuk tracking insiden akurat.
     */
    public function checkOnly(): array
    {
        $provider = $this->checkProvider();
        $this->recordState($provider);
        return $provider;
    }

    /**
     * Klasifikasi state:
     *  - error : tidak dapat dijangkau (timeout / HTTP non-2xx)
     *  - warn  : terjangkau tapi model tidak tersedia, atau terlalu lambat
     *  - ok    : sehat & responsif
     */
    private function classifyState(array $provider): string
    {
        $reachable = (bool) ($provider['reachable'] ?? false);
        $healthy   = (bool) ($provider['healthy']   ?? false);
        $latency   = $provider['latency_ms'] ?? null;

        if (! $reachable) return 'error';
        if (! $healthy)   return 'warn';

        if (is_numeric($latency)) {
            if ($latency >= self::VERY_SLOW_MS)  return 'error';
            if ($latency >= self::SLOW_THRESHOLD_MS) return 'warn';
        }

        return 'ok';
    }

    /**
     * Simpan riwayat pemeriksaan + kelola siklus hidup insiden.
     *
     * @return array{history: array, incidents: array}
     */
    private function recordState(array $provider): array
    {
        $disk          = Storage::disk('local');
        $historyPath   = 'status-ai/history.json';
        $incidentPath  = 'status-ai/incidents.json';

        // --- 1. History ---
        $history = $disk->exists($historyPath)
            ? json_decode((string) $disk->get($historyPath), true) : [];
        $history = is_array($history) ? $history : [];

        $state = $this->classifyState($provider);
        $now   = now();

        $history[] = [
            'healthy'    => (bool) ($provider['healthy'] ?? false),
            'state'      => $state,
            'latency_ms' => is_numeric($provider['latency_ms'] ?? null)
                ? (int) $provider['latency_ms'] : null,
            'status'     => (string) ($provider['status'] ?? ''),
            'checked_at' => $now->toIso8601String(),
        ];
        $history = array_slice($history, -self::HISTORY_LIMIT);
        $disk->put($historyPath, json_encode($history, JSON_UNESCAPED_UNICODE));

        // --- 2. Incidents ---
        $incidents = $disk->exists($incidentPath)
            ? json_decode((string) $disk->get($incidentPath), true) : [];
        $incidents = is_array($incidents) ? $incidents : [];

        $activeIndex = null;
        foreach ($incidents as $i => $inc) {
            if (empty($inc['ended_at'])) { $activeIndex = $i; break; }
        }

        $nowIso = $now->toIso8601String();

        if ($state === 'ok') {
            // Tutup insiden yang sedang berlangsung
            if ($activeIndex !== null) {
                $started = Carbon::parse($incidents[$activeIndex]['started_at']);
                $incidents[$activeIndex]['ended_at']         = $nowIso;
                $incidents[$activeIndex]['duration_seconds'] = max(0, $now->diffInSeconds($started, false));
            }
        } else {
            if ($activeIndex === null) {
                // Buka insiden baru
                $incidents[] = [
                    'id'                 => uniqid('inc_'),
                    'started_at'         => $nowIso,
                    'ended_at'           => null,
                    'duration_seconds'   => null,
                    'level'              => $state === 'error' ? 'error' : 'warning',
                    'title'              => $this->incidentTitle($state, $provider),
                    'messages'           => array_values(array_filter([$provider['status'] ?? ''])),
                    'last_checked_at'    => $nowIso,
                ];
            } else {
                // Perbarui insiden berjalan
                $inc = &$incidents[$activeIndex];
                $inc['last_checked_at'] = $nowIso;

                // Eskalasi warning -> error kalau kondisi makin buruk
                if ($state === 'error' && ($inc['level'] ?? 'warning') === 'warning') {
                    $inc['level'] = 'error';
                }

                $msg = trim((string) ($provider['status'] ?? ''));
                if ($msg !== '') {
                    $msgs = $inc['messages'] ?? [];
                    if (! in_array($msg, $msgs, true)) {
                        $msgs[] = $msg;
                        $inc['messages'] = array_slice($msgs, -5); // simpan 5 pesan terakhir
                    }
                }
                unset($inc);
            }
        }

        // Prune insiden lama
        $cutoff = $now->copy()->subDays(self::INCIDENT_RETENTION_DAYS);
        $incidents = array_values(array_filter($incidents, function (array $inc) use ($cutoff): bool {
            try { return Carbon::parse($inc['started_at'])->gte($cutoff); }
            catch (\Throwable $e) { return false; }
        }));

        $disk->put($incidentPath, json_encode($incidents, JSON_UNESCAPED_UNICODE));

        return ['history' => $history, 'incidents' => $incidents];
    }

    private function incidentTitle(string $state, array $provider): string
    {
        if ($state === 'error') {
            return 'Provider AI tidak dapat dijangkau';
        }
        if (! ($provider['model_available'] ?? false)) {
            return 'Model tidak tersedia di provider';
        }
        if (is_numeric($provider['latency_ms'] ?? null)) {
            return 'Respons AI sangat lambat';
        }
        return 'Layanan AI terganggu';
    }

    /**
     * @return array<string, int|float|null>
     */
    private function computeStats(array $history, array $incidents): array
    {
        $total   = count($history);
        $okCount = collect($history)->where('state', 'ok')->count();
        $warnCount = collect($history)->where('state', 'warn')->count();
        $errorCount = collect($history)->where('state', 'error')->count();

        $uptimePct   = $total > 0 ? round(($okCount / $total) * 100, 1) : null;
        $errorRatePct = $total > 0 ? round(($errorCount / $total) * 100, 1) : null;

        $latencies = collect($history)
            ->pluck('latency_ms')
            ->filter(fn ($v) => is_numeric($v))
            ->map(fn ($v) => (int) $v)
            ->values();

        $avgLatency  = $latencies->count() > 0 ? (int) round($latencies->avg()) : null;
        $maxLatency  = $latencies->count() > 0 ? (int) $latencies->max() : null;
        $slowChecks  = $latencies->filter(fn (int $v) => $v >= self::SLOW_THRESHOLD_MS)->count();

        // Insiden 24 jam terakhir
        $since = now()->subDay();
        $recent = collect($incidents)->filter(function (array $inc) use ($since): bool {
            try { return Carbon::parse($inc['started_at'])->gte($since); }
            catch (\Throwable $e) { return false; }
        });

        $completed = $recent->filter(fn (array $inc) => ! empty($inc['ended_at']));
        $totalDowntime = (int) $completed->sum('duration_seconds');
        $mttr = $completed->count() > 0
            ? (int) round($completed->avg('duration_seconds'))
            : null;
        $longest = $completed->count() > 0
            ? (int) $completed->max('duration_seconds')
            : null;

        return [
            'total_checks'           => $total,
            'uptime_pct'             => $uptimePct,
            'error_rate_pct'         => $errorRatePct,
            'warn_count'             => $warnCount,
            'error_count'            => $errorCount,
            'avg_latency_ms'         => $avgLatency,
            'max_latency_ms'         => $maxLatency,
            'slow_checks'            => $slowChecks,
            'incidents_24h'          => $recent->count(),
            'downtime_24h_seconds'   => $totalDowntime,
            'mttr_seconds'           => $mttr,
            'longest_incident_seconds' => $longest,
        ];
    }

    // ====== Di bawah ini tetap seperti kode lama ======

    private function checkProvider(): array
    {
        $protocol  = strtolower((string) config('services.qwen.protocol', 'ollama'));
        $baseUrl   = rtrim((string) config('services.qwen.base_url', 'http://127.0.0.1:11434'), '/');
        $model     = (string) config('services.qwen.model', 'qwen3.5:9b');
        $apiKey    = (string) (config('services.qwen.api_key') ?? '');
        $timeout   = max(1, (int) config('services.qwen.timeout', 30));
        $endpoint  = $protocol === 'openai' ? $baseUrl.'/models' : $baseUrl.'/api/tags';

        $base = [
            'healthy'         => false,
            'reachable'       => false,
            'model_available' => false,
            'status'          => 'Tidak dapat dijangkau',
            'endpoint'        => $endpoint,
            'latency_ms'      => null,
            'http_status'     => null,
            'model'           => $model,
            'available_models'=> [],
            'quota'           => null,
        ];

        if ($baseUrl === '' || ! preg_match('#^https?://#i', $baseUrl)) {
            $base['status'] = 'Konfigurasi base URL tidak valid';
            return $base;
        }

        $started = hrtime(true);

        try {
            $request = Http::timeout($timeout);
            if ($apiKey !== '') {
                $request = $request->withToken($apiKey);
            }

            $response = $request->acceptJson()->get($endpoint);
            $latency = (int) round((hrtime(true) - $started) / 1_000_000);
            $base['latency_ms']  = $latency;
            $base['http_status'] = $response->status();

            if (! $response->successful()) {
                $base['status'] = 'HTTP '.$response->status().' dari provider';
                return $base;
            }

            $base['reachable'] = true;
            $available = [];
            $json = $response->json();

            if (is_array($json)) {
                if ($protocol === 'openai') {
                    foreach (($json['data'] ?? []) as $item) {
                        if (is_array($item) && isset($item['id'])) {
                            $available[] = (string) $item['id'];
                        }
                    }
                } else {
                    foreach (($json['models'] ?? []) as $item) {
                        if (! is_array($item)) continue;
                        $available[] = (string) ($item['name'] ?? $item['model'] ?? '');
                    }
                }
            }

            $available = array_values(array_filter($available));
            $modelAvailable = $model !== '' && collect($available)->contains(
                fn (string $m): bool => $m === $model
                    || str_starts_with($m, $model.':')
                    || str_starts_with($model, $m.':')
            );

            $base['available_models'] = array_slice($available, 0, 8);
            $base['model_available']  = $modelAvailable;
            $base['healthy']          = $modelAvailable;
            $base['status']           = $modelAvailable
                ? 'Aktif & siap pakai'
                : 'Provider aktif, model tidak ditemukan';

            $remaining = $response->header('x-ratelimit-remaining');
            $limit     = $response->header('x-ratelimit-limit');
            $reset     = $response->header('x-ratelimit-reset');
            if ($remaining !== null || $limit !== null) {
                $base['quota'] = [
                    'remaining' => $remaining,
                    'limit'     => $limit,
                    'reset'     => $reset,
                ];
            }

            return $base;
        } catch (\Throwable $exception) {
            $base['latency_ms'] = (int) round((hrtime(true) - $started) / 1_000_000);
            $base['status']     = 'Tidak dapat dijangkau';
            return $base;
        }
    }

    private function summarizeAiLogs(): array
    {
        $path = storage_path('logs/laravel.log');
        if (! is_file($path)) {
            return ['available' => false, 'entries' => 0, 'errors' => 0, 'warnings' => 0];
        }

        $lines = $this->tailRelevantLines($path);
        $errors = $warnings = $entries = 0;
        $since = now()->subDay();

        foreach ($lines as $line) {
            if (! $this->isAiRelevantLine($line) || ! $this->lineIsRecent($line, $since)) continue;
            $entries++;
            $errors   += (int) preg_match('/\.ERROR:/i', $line);
            $warnings += (int) preg_match('/\.WARNING:/i', $line);
        }

        return ['available' => true, 'entries' => $entries, 'errors' => $errors, 'warnings' => $warnings];
    }

    private function collectRecentIssues(): array
    {
        $path = storage_path('logs/laravel.log');
        if (! is_file($path)) return [];

        $issues = [];
        $since = now()->subDay();
        foreach (array_reverse($this->tailRelevantLines($path)) as $line) {
            if (! $this->isAiRelevantLine($line) || ! $this->lineIsRecent($line, $since)) continue;
            $isError   = (bool) preg_match('/\.ERROR:/i', $line);
            $isWarning = (bool) preg_match('/\.WARNING:/i', $line);
            if (! $isError && ! $isWarning) continue;

            preg_match('/^\[(?<timestamp>[^\]]+)\]/', $line, $timestamp);
            $issues[] = [
                'level'     => $isError ? 'error' : 'warning',
                'timestamp' => $timestamp['timestamp'] ?? '-',
                'message'   => mb_strimwidth($line, 0, 180, '…'),
            ];
            if (count($issues) >= 8) break;
        }

        return $issues;
    }

    private function tailRelevantLines(string $path): array
    {
        $handle = fopen($path, 'rb');
        if ($handle === false) return [];
        $size = filesize($path);
        $size = $size === false ? 0 : $size;
        fseek($handle, max(0, $size - 2_000_000));
        $contents = stream_get_contents($handle);
        fclose($handle);
        return preg_split('/\r\n|\r|\n/', $contents ?: '') ?: [];
    }

    private function isAiRelevantLine(string $line): bool
    {
        return (bool) preg_match('/qwen|gemini|ollama|ocr|\bai\b/i', $line);
    }

    private function lineIsRecent(string $line, Carbon $since): bool
    {
        if (! preg_match('/^\[(?<timestamp>\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $line, $m)) {
            return false;
        }
        try {
            return Carbon::createFromFormat('Y-m-d H:i:s', $m['timestamp'])->gte($since);
        } catch (\Throwable $e) {
            return false;
        }
    }
}