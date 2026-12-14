@extends('layouts.app')

@section('title', 'Cloud NOC Dashboard — NexusWeb Multi-Router MikroTik')
@section('body_class', 'bg-noc-bg text-noc-ink')

@section('content')
<div class="min-h-dvh flex flex-col lg:flex-row">
  <!-- Left Sidebar (Desktop) -->
  <aside class="hidden lg:flex lg:w-64 lg:shrink-0 lg:flex-col border-r border-noc-rule bg-noc-sidebar">
    <div class="flex min-h-16 items-center justify-between border-b border-noc-rule px-5">
      <a href="/" class="inline-flex items-center gap-2.5 font-display text-base font-bold text-white whitespace-nowrap">
        <span class="inline-grid h-7 w-7 place-items-center rounded-md bg-nw-red font-mono text-xs font-semibold text-white">NW</span>
        <span>NexusWeb</span>
      </a>
      <span class="rounded border border-noc-rule bg-noc-panel px-1.5 py-0.5 font-mono text-[10px] text-noc-muted">NOC v2</span>
    </div>

    <nav class="flex-1 space-y-1 p-3" aria-label="Navigasi dashboard">
      <p class="px-3 pb-1 pt-2 font-mono text-[10px] uppercase tracking-wider text-noc-muted">Monitoring</p>
      <button type="button" data-view="overview" class="nav-view-btn flex w-full items-center justify-between rounded-md bg-noc-panel-2 px-3 py-2.5 text-left text-xs font-semibold text-white cursor-pointer">
        <span>Ringkasan &amp; Topologi</span>
        <span class="font-mono text-[10px] text-ok" id="side-online-pill">4/4</span>
      </button>
      <button type="button" data-view="inspector" class="nav-view-btn flex w-full items-center justify-between rounded-md px-3 py-2.5 text-left text-xs font-medium text-noc-muted hover:bg-noc-panel hover:text-white cursor-pointer">
        <span>Inspeksi Perangkat</span>
        <span class="font-mono text-[10px] text-noc-muted">ROS</span>
      </button>
      <button type="button" data-view="incidents" class="nav-view-btn flex w-full items-center justify-between rounded-md px-3 py-2.5 text-left text-xs font-medium text-noc-muted hover:bg-noc-panel hover:text-white cursor-pointer">
        <span>Log Insiden &amp; Alert</span>
        <span class="rounded bg-noc-panel px-1.5 py-0.5 font-mono text-[10px] text-noc-muted tnum" id="side-incident-pill">0</span>
      </button>

      <p class="px-3 pb-1 pt-4 font-mono text-[10px] uppercase tracking-wider text-noc-muted">Konektivitas</p>
      <button type="button" data-view="telegram" class="nav-view-btn flex w-full items-center justify-between rounded-md px-3 py-2.5 text-left text-xs font-medium text-noc-muted hover:bg-noc-panel hover:text-white cursor-pointer">
        <span>Integrasi Web → Telegram</span>
        <span class="h-2 w-2 rounded-full bg-warn" id="side-tg-dot"></span>
      </button>
    </nav>

    <div class="border-t border-noc-rule p-4 space-y-2.5 text-xs">
      <div class="rounded-md border border-noc-rule bg-noc-panel p-3 space-y-1">
        <p class="font-mono text-[10px] uppercase tracking-wider text-noc-muted">Operator Aktif</p>
        <p class="font-semibold text-white">Budi Santoso</p>
        <p class="font-mono text-[11px] text-noc-muted">Network Admin · Semarang</p>
      </div>
      <a href="/" class="flex min-h-9 w-full items-center justify-center rounded-md border border-noc-rule bg-noc-bg font-mono text-[11px] text-noc-muted hover:border-noc-muted hover:text-white">
        ← Kembali ke Landing Page
      </a>
    </div>
  </aside>

  <!-- Main Column -->
  <div class="flex min-w-0 flex-1 flex-col">
    <!-- Top Header -->
    <header class="sticky top-0 z-30 border-b border-noc-rule bg-noc-panel/95 backdrop-blur-md">
      <div class="flex min-h-16 flex-wrap items-center justify-between gap-3 px-4 py-2 sm:px-6">
        <div class="flex items-center gap-3">
          <a href="/" class="inline-flex items-center gap-2 font-display text-base font-bold text-white lg:hidden">
            <span class="inline-grid h-7 w-7 place-items-center rounded-md bg-nw-red font-mono text-xs font-semibold text-white">NW</span>
            <span>NexusWeb</span>
          </a>
          <div>
            <h1 id="page-heading" class="font-display text-base font-bold text-white leading-tight">Ringkasan &amp; Topologi Jaringan</h1>
            <p class="font-mono text-[11px] text-noc-muted flex items-center gap-2">
              <span class="inline-flex items-center gap-1 text-ok"><span class="h-1.5 w-1.5 rounded-full bg-ok"></span><span id="live-clock" class="tnum">LIVE</span></span>
              <span>·</span>
              <span id="header-tg-status" class="text-noc-muted">Mengecek Telegram…</span>
            </p>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <button type="button" id="btn-send-report-top" class="inline-flex min-h-10 items-center gap-1.5 rounded-md border border-tg/45 bg-tg/10 px-3 font-mono text-xs font-medium whitespace-nowrap text-tg transition-colors hover:bg-tg hover:text-noc-bg cursor-pointer">
            <span>Kirim Laporan ke Telegram</span>
          </button>
          <button type="button" id="btn-open-add-router" class="inline-flex min-h-10 items-center gap-1.5 rounded-md bg-nw-red px-3.5 text-xs font-semibold whitespace-nowrap text-white transition-colors hover:bg-nw-red-hover cursor-pointer">
            <span>+ Tambah Router</span>
          </button>
        </div>
      </div>

      <!-- Mobile Tab Switcher -->
      <div class="flex gap-1 overflow-x-auto border-t border-noc-rule px-4 py-2 lg:hidden">
        <button type="button" data-view="overview" class="nav-view-btn shrink-0 rounded-md bg-noc-panel-2 px-3 py-1.5 font-mono text-xs font-semibold text-white">Ringkasan</button>
        <button type="button" data-view="inspector" class="nav-view-btn shrink-0 rounded-md px-3 py-1.5 font-mono text-xs text-noc-muted">Inspeksi</button>
        <button type="button" data-view="incidents" class="nav-view-btn shrink-0 rounded-md px-3 py-1.5 font-mono text-xs text-noc-muted">Insiden</button>
        <button type="button" data-view="telegram" class="nav-view-btn shrink-0 rounded-md px-3 py-1.5 font-mono text-xs text-noc-muted">Web → Telegram</button>
      </div>
    </header>

    <!-- Main Workspace Body -->
    <main class="flex-1 space-y-5 p-4 sm:p-6">
      <!-- Global Status Toast Inline (only shown for async action results like Telegram report sent) -->
      <div id="global-banner" class="hidden rounded-lg border px-4 py-2.5 font-mono text-xs flex items-center justify-between gap-3" role="status" aria-live="polite">
        <span id="global-banner-text"></span>
        <button type="button" id="global-banner-close" class="text-noc-muted hover:text-white cursor-pointer" aria-label="Tutup pesan">✕</button>
      </div>

      <!-- Always-accessible Pitch Demo Simulator Ribbon -->
      <section aria-label="Kontrol simulasi demo presentasi" class="flex flex-col gap-3 rounded-lg border border-noc-rule bg-noc-panel px-4 py-3 xl:flex-row xl:items-center xl:justify-between">
        <div class="flex flex-wrap items-center gap-2">
          <span class="rounded bg-nw-red/20 px-2 py-0.5 font-mono text-[11px] font-semibold uppercase tracking-wider text-crit">Panel Demo Presentasi</span>
          <span class="text-xs text-noc-muted">Klik skenario gangguan untuk menguji deteksi dini, peta topologi, &amp; notifikasi Telegram nyata:</span>
        </div>
        <div class="flex flex-wrap items-center gap-2">
          <button type="button" data-sim="isp_down" class="inline-flex min-h-9 items-center rounded-md border border-crit/50 bg-crit/10 px-3 font-mono text-xs font-medium whitespace-nowrap text-crit transition-colors hover:bg-crit hover:text-white cursor-pointer">
            Simulasi ISP Putus
          </button>
          <button type="button" data-sim="latency_spike" class="inline-flex min-h-9 items-center rounded-md border border-warn/50 bg-warn/10 px-3 font-mono text-xs font-medium whitespace-nowrap text-warn transition-colors hover:bg-warn hover:text-noc-bg cursor-pointer">
            Latency Spike
          </button>
          <button type="button" data-sim="cpu_overload" class="inline-flex min-h-9 items-center rounded-md border border-warn/50 bg-warn/10 px-3 font-mono text-xs font-medium whitespace-nowrap text-warn transition-colors hover:bg-warn hover:text-noc-bg cursor-pointer">
            CPU Overload 96%
          </button>
          <button type="button" data-sim="recover_all" class="inline-flex min-h-9 items-center rounded-md border border-ok/50 bg-ok/10 px-3 font-mono text-xs font-medium whitespace-nowrap text-ok transition-colors hover:bg-ok hover:text-noc-bg cursor-pointer">
            Pulihkan Semua
          </button>
        </div>
      </section>

      <!-- Active Root-Cause Diagnosis Banner -->
      <section id="root-cause-banner" class="hidden rounded-lg border border-crit/70 bg-crit/10 p-4" role="alert" aria-live="assertive">
        <div class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between">
          <div class="space-y-1.5">
            <div class="flex flex-wrap items-center gap-2">
              <span class="rounded bg-crit px-2 py-0.5 font-mono text-[11px] font-bold uppercase text-white" id="rc-severity">CRITICAL</span>
              <h2 class="font-display text-base font-bold text-white" id="rc-title">—</h2>
              <span class="font-mono text-xs text-noc-muted" id="rc-router">—</span>
            </div>
            <p class="text-sm text-noc-ink"><strong class="text-white">Akar Masalah:</strong> <span id="rc-cause">—</span></p>
            <p class="text-sm text-noc-muted"><strong class="text-white">Rekomendasi Tindakan:</strong> <span id="rc-action">—</span></p>
          </div>
          <div class="flex shrink-0 items-center gap-2">
            <button type="button" id="btn-ack-incident" class="inline-flex min-h-10 items-center rounded-md border border-white/25 bg-noc-panel px-3.5 font-mono text-xs font-medium whitespace-nowrap text-white hover:bg-noc-panel-2 cursor-pointer">
              Tandai Ditangani
            </button>
            <button type="button" data-sim="recover_all" class="inline-flex min-h-10 items-center rounded-md bg-ok px-3.5 font-mono text-xs font-semibold whitespace-nowrap text-noc-bg hover:opacity-90 cursor-pointer">
              Selesaikan Insiden
            </button>
          </div>
        </div>
      </section>

      <!-- ==================== VIEW 1: OVERVIEW & TOPOLOGY ==================== -->
      <div id="view-overview" class="view-section space-y-5">
        <!-- 4 KPI Cards -->
        <section aria-label="Ringkasan metrik jaringan" class="grid grid-cols-2 gap-3 xl:grid-cols-4">
          <div class="rounded-lg border border-noc-rule bg-noc-panel p-4">
            <p class="font-mono text-[11px] uppercase tracking-wider text-noc-muted">Router Online</p>
            <p class="mt-2 font-display text-2xl font-bold text-white tnum" id="kpi-online">— / —</p>
            <p class="mt-1 font-mono text-xs text-ok" id="kpi-online-note">Memuat…</p>
          </div>
          <div class="rounded-lg border border-noc-rule bg-noc-panel p-4">
            <p class="font-mono text-[11px] uppercase tracking-wider text-noc-muted">Total Trafik Fleet</p>
            <p class="mt-2 font-display text-2xl font-bold text-white tnum" id="kpi-traffic">— Mbps</p>
            <p class="mt-1 font-mono text-xs text-noc-muted tnum" id="kpi-traffic-split">RX — · TX —</p>
          </div>
          <div class="rounded-lg border border-noc-rule bg-noc-panel p-4">
            <p class="font-mono text-[11px] uppercase tracking-wider text-noc-muted">Rata-Rata Ping &amp; Klien</p>
            <p class="mt-2 font-display text-2xl font-bold text-white tnum" id="kpi-latency">— ms</p>
            <p class="mt-1 font-mono text-xs text-noc-muted tnum" id="kpi-users-note">— klien aktif</p>
          </div>
          <div class="rounded-lg border border-noc-rule bg-noc-panel p-4">
            <p class="font-mono text-[11px] uppercase tracking-wider text-noc-muted">Insiden Aktif</p>
            <p class="mt-2 font-display text-2xl font-bold text-white tnum" id="kpi-alerts">0</p>
            <p class="mt-1 font-mono text-xs text-noc-muted" id="kpi-alerts-note">Siap kirim alert</p>
          </div>
        </section>

        <!-- Main Split: Left 8 cols (Topology + Fleet + Bandwidth) / Right 4 cols (Live Alert Feed) -->
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
          <div class="space-y-5 xl:col-span-8">
            <!-- Interactive Network Topology Map -->
            <section class="overflow-hidden rounded-lg border border-noc-rule bg-noc-panel">
              <div class="flex flex-wrap items-center justify-between gap-2 border-b border-noc-rule px-4 py-3">
                <div>
                  <h2 class="font-display text-sm font-bold text-white">Peta Topologi Koneksi Multi-Router (Semarang)</h2>
                  <p class="text-xs text-noc-muted">Klik node router pada peta untuk melihat grafik bandwidth &amp; detail interface.</p>
                </div>
                <div class="flex items-center gap-3 font-mono text-[11px]">
                  <span class="inline-flex items-center gap-1 text-ok"><span class="h-2 w-2 rounded-full bg-ok"></span>Online</span>
                  <span class="inline-flex items-center gap-1 text-warn"><span class="h-2 w-2 rounded-full bg-warn"></span>Degraded</span>
                  <span class="inline-flex items-center gap-1 text-crit"><span class="h-2 w-2 rounded-full bg-crit"></span>Down</span>
                </div>
              </div>
              <div class="p-3 bg-noc-bg">
                <svg id="topology-svg" viewBox="0 0 720 220" class="w-full h-52 sm:h-56" role="img" aria-label="Peta topologi koneksi Cloud NexusWeb ke router MikroTik"></svg>
              </div>
            </section>

            <!-- Multi-Router Table -->
            <section class="overflow-hidden rounded-lg border border-noc-rule bg-noc-panel">
              <div class="flex flex-wrap items-center justify-between gap-2 border-b border-noc-rule px-4 py-3">
                <div>
                  <h2 class="font-display text-sm font-bold text-white">Daftar Perangkat MikroTik Terkelola</h2>
                  <p class="text-xs text-noc-muted">Pemantauan CPU, RAM, trafik RX/TX, dan ping secara real-time.</p>
                </div>
                <span class="font-mono text-xs text-noc-muted tnum" id="fleet-count">4 perangkat</span>
              </div>
              <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] border-collapse text-left text-xs">
                  <thead>
                    <tr class="border-b border-noc-rule bg-noc-bg/60 font-mono text-[11px] uppercase tracking-wider text-noc-muted">
                      <th class="px-4 py-2.5">Router &amp; Lokasi</th>
                      <th class="px-3 py-2.5">Status</th>
                      <th class="px-3 py-2.5">CPU / RAM</th>
                      <th class="px-3 py-2.5">Trafik RX / TX</th>
                      <th class="px-3 py-2.5">Ping</th>
                      <th class="px-3 py-2.5 text-right">Aksi</th>
                    </tr>
                  </thead>
                  <tbody id="router-table-body" class="divide-y divide-noc-rule tnum"></tbody>
                </table>
              </div>
            </section>

            <!-- Live Bandwidth Chart -->
            <section class="overflow-hidden rounded-lg border border-noc-rule bg-noc-panel">
              <div class="flex flex-wrap items-center justify-between gap-3 border-b border-noc-rule px-4 py-3">
                <div>
                  <div class="flex flex-wrap items-center gap-2">
                    <h2 class="font-display text-sm font-bold text-white" id="chart-router-name">RTR-Semarang-HQ</h2>
                    <span class="rounded bg-noc-panel-2 px-2 py-0.5 font-mono text-[11px] text-noc-muted" id="chart-router-meta">—</span>
                  </div>
                  <p class="text-xs text-noc-muted">Grafik trafik Download (RX) &amp; Upload (TX) real-time setiap 1,5 detik.</p>
                </div>
                <div class="flex items-center gap-4 font-mono text-xs tnum">
                  <span class="inline-flex items-center gap-1.5 text-ok"><span class="h-2 w-2 rounded-full bg-ok"></span>RX: <strong id="chart-rx-now">—</strong> Mbps</span>
                  <span class="inline-flex items-center gap-1.5 text-warn"><span class="h-2 w-2 rounded-full bg-warn"></span>TX: <strong id="chart-tx-now">—</strong> Mbps</span>
                </div>
              </div>
              <div class="p-4">
                <div class="relative h-48 w-full rounded-md border border-noc-rule bg-noc-bg p-2">
                  <svg id="bandwidth-svg" viewBox="0 0 640 180" class="h-full w-full" preserveAspectRatio="none" role="img" aria-label="Grafik trafik bandwidth download dan upload">
                    <line x1="0" y1="36" x2="640" y2="36" stroke="currentColor" class="text-noc-rule" stroke-dasharray="3 4" />
                    <line x1="0" y1="90" x2="640" y2="90" stroke="currentColor" class="text-noc-rule" stroke-dasharray="3 4" />
                    <line x1="0" y1="144" x2="640" y2="144" stroke="currentColor" class="text-noc-rule" stroke-dasharray="3 4" />
                    <path id="svg-rx-area" d="" fill="oklch(71% 0.165 155 / 0.14)" />
                    <path id="svg-rx-line" d="" fill="none" stroke="oklch(71% 0.165 155)" stroke-width="2.2" stroke-linejoin="round" />
                    <path id="svg-tx-line" d="" fill="none" stroke="oklch(79% 0.155 75)" stroke-width="2" stroke-linejoin="round" stroke-dasharray="4 3" />
                  </svg>
                </div>
                <div class="mt-3 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-4 font-mono text-xs tnum" id="interface-grid"></div>
              </div>
            </section>
          </div>

          <!-- Right 4 Cols: Live Alert Feed -->
          <aside class="flex flex-col overflow-hidden rounded-lg border border-noc-rule bg-noc-panel xl:col-span-4">
            <div class="border-b border-noc-rule px-4 py-3">
              <div class="flex items-center justify-between gap-2">
                <h2 class="font-display text-sm font-bold text-white">Notifikasi Real-Time</h2>
                <button type="button" data-view="telegram" class="rounded border border-noc-rule bg-noc-panel-2 px-2.5 py-1 font-mono text-[11px] font-medium whitespace-nowrap text-tg hover:border-tg cursor-pointer">
                  Atur Bot →
                </button>
              </div>
              <p class="mt-0.5 text-xs text-noc-muted truncate" id="alert-destination-label">Memuat tujuan alert…</p>
              <div class="mt-3 grid grid-cols-2 gap-1.5 rounded-md bg-noc-bg p-1 font-mono text-xs" role="tablist">
                <button type="button" role="tab" aria-selected="true" data-channel="telegram" class="channel-tab rounded px-2 py-1.5 font-medium whitespace-nowrap bg-noc-panel-2 text-white cursor-pointer">Telegram Bot</button>
                <button type="button" role="tab" aria-selected="false" data-channel="whatsapp" class="channel-tab rounded px-2 py-1.5 font-medium whitespace-nowrap text-noc-muted hover:text-white cursor-pointer">WhatsApp NOC</button>
              </div>
            </div>
            <div class="flex-1 space-y-3 overflow-y-auto p-4 max-h-[38rem]" id="alert-feed" aria-live="polite"></div>
            <div class="border-t border-noc-rule bg-noc-bg/60 px-4 py-2.5 font-mono text-[11px] text-noc-muted flex items-center justify-between gap-2">
              <span id="alert-channel-footer" class="truncate">—</span>
              <span id="alert-live-pill" class="shrink-0 font-semibold text-ok">● LIVE</span>
            </div>
          </aside>
        </div>
      </div>

      <!-- ==================== VIEW 2: DEVICE INSPECTOR & ROUTEROS SCRIPT ==================== -->
      <div id="view-inspector" class="view-section hidden space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-noc-rule bg-noc-panel p-4">
          <div>
            <h2 class="font-display text-base font-bold text-white">Inspeksi Detail Router &amp; Skrip Koneksi MikroTik</h2>
            <p class="text-xs text-noc-muted">Pilih perangkat untuk melihat kondisi hardware, klien aktif, dan skrip integrasi RouterOS.</p>
          </div>
          <label class="flex items-center gap-2 text-xs">
            <span class="font-mono text-noc-muted">Router:</span>
            <select id="inspector-router-select" class="min-h-10 rounded-md border border-noc-rule bg-noc-bg px-3 font-mono text-xs text-white"></select>
          </label>
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
          <!-- Hardware & Gauges -->
          <div class="space-y-4 rounded-lg border border-noc-rule bg-noc-panel p-5 lg:col-span-5" id="inspector-hardware"></div>

          <!-- RouterOS Script Generator -->
          <div class="flex flex-col justify-between overflow-hidden rounded-lg border border-noc-rule bg-noc-panel lg:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-noc-rule px-4 py-3">
              <div>
                <h3 class="font-display text-sm font-bold text-white">Skrip Onboarding MikroTik (Tanpa IP Public)</h3>
                <p class="text-xs text-noc-muted">Tempel skrip ini ke New Terminal Winbox untuk menghubungkan router ke NexusWeb Cloud.</p>
              </div>
              <div class="flex items-center gap-1.5">
                <button type="button" data-ros-script="v7" class="ros-tab rounded bg-noc-panel-2 px-2.5 py-1 font-mono text-xs font-semibold text-white cursor-pointer">ROS v7</button>
                <button type="button" data-ros-script="v6" class="ros-tab rounded px-2.5 py-1 font-mono text-xs text-noc-muted hover:text-white cursor-pointer">ROS v6</button>
                <button type="button" id="btn-copy-ros-script" class="rounded border border-noc-rule bg-noc-bg px-2.5 py-1 font-mono text-xs text-noc-ink hover:border-ok hover:text-ok cursor-pointer">Salin</button>
              </div>
            </div>
            <div class="p-4 bg-noc-bg flex-1 overflow-x-auto">
              <pre id="inspector-ros-code" class="font-mono text-xs leading-relaxed text-noc-ink whitespace-pre"></pre>
            </div>
            <div class="border-t border-noc-rule bg-noc-panel-2/40 px-4 py-3 font-mono text-[11px] text-noc-muted">
              Tips presentasi: Jelaskan ke dosen bahwa port API 8728 hanya terbuka di dalam tunnel VPN privat, bukan ke internet publik.
            </div>
          </div>
        </div>
      </div>

      <!-- ==================== VIEW 3: INCIDENT LOGS ==================== -->
      <div id="view-incidents" class="view-section hidden space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-noc-rule bg-noc-panel p-4">
          <div>
            <h2 class="font-display text-base font-bold text-white">Riwayat Insiden &amp; Audit Pengiriman Telegram</h2>
            <p class="text-xs text-noc-muted">Semua gangguan yang terdeteksi otomatis tercatat lengkap beserta diagnosis akar masalah.</p>
          </div>
          <div class="flex items-center gap-1.5 font-mono text-xs">
            <button type="button" data-inc-filter="all" class="inc-filter-btn rounded bg-noc-panel-2 px-3 py-1.5 font-semibold text-white cursor-pointer">Semua</button>
            <button type="button" data-inc-filter="active" class="inc-filter-btn rounded px-3 py-1.5 text-noc-muted hover:text-white cursor-pointer">Aktif</button>
            <button type="button" data-inc-filter="resolved" class="inc-filter-btn rounded px-3 py-1.5 text-noc-muted hover:text-white cursor-pointer">Selesai</button>
          </div>
        </div>
        <div id="incident-log-list" class="space-y-3"></div>
      </div>

      <!-- ==================== VIEW 4: WEB -> TELEGRAM INTEGRATION HUB ==================== -->
      <div id="view-telegram" class="view-section hidden space-y-5">
        <!-- Visual Web -> Telegram Explanation for Lecturer Demo -->
        <section class="rounded-lg border border-tg/40 bg-noc-panel p-5">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-noc-rule pb-4">
            <div>
              <span class="rounded bg-tg/15 px-2 py-0.5 font-mono text-[11px] font-semibold uppercase tracking-wider text-tg">Live Telegram Bot API Bridge</span>
              <h2 class="mt-2 font-display text-lg font-bold text-white">Integrasi Notifikasi Web → Telegram</h2>
              <p class="text-xs text-noc-muted">Setiap insiden, laporan fleet, atau pesan kustom dari halaman web ini langsung dikirim melalui HTTPS POST ke server Telegram.</p>
            </div>
            <div class="flex flex-wrap gap-2">
              <button type="button" id="btn-tg-test-page" class="inline-flex min-h-10 items-center rounded-md border border-ok/50 bg-ok/10 px-3.5 font-mono text-xs font-semibold whitespace-nowrap text-ok hover:bg-ok hover:text-noc-bg cursor-pointer">
                Kirim Pesan Tes
              </button>
              <button type="button" id="btn-tg-report-page" class="inline-flex min-h-10 items-center rounded-md bg-tg px-3.5 font-mono text-xs font-semibold whitespace-nowrap text-noc-bg hover:opacity-90 cursor-pointer">
                Kirim Laporan Semua Router
              </button>
            </div>
          </div>

          <!-- 3-step visual flow -->
          <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-3 font-mono text-xs">
            <div class="rounded-md border border-noc-rule bg-noc-bg p-3.5">
              <p class="text-noc-muted">1. TRIGGER DI WEB / ROUTER</p>
              <p class="mt-1 font-semibold text-white">Event Gangguan / Tombol Demo</p>
              <p class="mt-1 text-[11px] text-noc-muted">CPU &gt; 85%, Ping &gt; 80ms, Link Down, atau admin klik Kirim Laporan.</p>
            </div>
            <div class="rounded-md border border-noc-rule bg-noc-bg p-3.5">
              <p class="text-noc-muted">2. BACKEND API DISPATCH</p>
              <p class="mt-1 font-semibold text-tg">POST api.telegram.org/sendMessage</p>
              <p class="mt-1 text-[11px] text-noc-muted">Server mengirim payload HTML terformat menggunakan Bot Token &amp; Chat ID.</p>
            </div>
            <div class="rounded-md border border-noc-rule bg-noc-bg p-3.5">
              <p class="text-noc-muted">3. DITERIMA ADMIN REAL-TIME</p>
              <p class="mt-1 font-semibold text-ok">Notifikasi Masuk di HP / Desktop</p>
              <p class="mt-1 text-[11px] text-noc-muted">Admin langsung tahu router mana bermasalah + rekomendasi perbaikan.</p>
            </div>
          </div>
        </section>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
          <!-- Custom Message Sender (super fun to demo live in front of dosen & teman!) -->
          <section class="rounded-lg border border-noc-rule bg-noc-panel p-5 space-y-4 lg:col-span-5">
            <div>
              <h3 class="font-display text-base font-bold text-white">Demo Kirim Pesan Kustom (Web → Telegram)</h3>
              <p class="text-xs text-noc-muted">Ketik pesan apa saja di sini untuk membuktikan koneksi langsung dari website ke Telegram saat presentasi.</p>
            </div>
            <form id="form-custom-tg" class="space-y-3">
              <div>
                <label for="custom-tg-msg" class="block text-xs font-medium text-noc-ink">Isi Pesan ke Telegram Admin</label>
                <textarea id="custom-tg-msg" rows="4" required placeholder="Halo Pak/Bu Dosen, ini demo pengiriman notifikasi real-time langsung dari prototipe web NexusWeb Semarang!" class="mt-1.5 w-full rounded-md border border-noc-rule bg-noc-bg p-3 text-xs text-white placeholder:text-noc-muted resize-y"></textarea>
              </div>
              <button type="submit" class="inline-flex min-h-10 w-full items-center justify-center rounded-md bg-nw-red px-4 font-mono text-xs font-semibold text-white hover:bg-nw-red-hover cursor-pointer">
                Kirim Sekarang ke Telegram →
              </button>
              <div id="custom-tg-feedback" class="hidden rounded-md border px-3 py-2 font-mono text-xs" role="status" aria-live="polite"></div>
            </form>
          </section>

          <!-- Bot Configuration & Thresholds -->
          <section class="rounded-lg border border-noc-rule bg-noc-panel p-5 lg:col-span-7">
            <form id="form-alert-settings" class="space-y-4">
              <div>
                <h3 class="font-display text-base font-bold text-white">Konfigurasi Bot Telegram &amp; Threshold Alert</h3>
                <p class="text-xs text-noc-muted">Konfigurasi disimpan lokal di <code class="text-noc-ink">storage/alert-config.json</code>.</p>
              </div>

              <div class="space-y-3">
                <div>
                  <label for="s-tg-token" class="block text-xs font-medium text-noc-ink">Telegram Bot Token (dari @BotFather)</label>
                  <input id="s-tg-token" name="telegram_bot_token" type="password" autocomplete="off" placeholder="Kosongkan jika sudah tersimpan" class="mt-1 min-h-10 w-full rounded-md border border-noc-rule bg-noc-bg px-3 font-mono text-xs text-white placeholder:text-noc-muted" />
                  <p id="s-tg-token-hint" class="mt-1 font-mono text-[11px] text-noc-muted">—</p>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                  <div>
                    <label for="s-tg" class="block text-xs font-medium text-noc-ink">Telegram Chat ID (angka)</label>
                    <div class="mt-1 flex gap-1.5">
                      <input id="s-tg" name="telegram_chat_id" placeholder="Contoh: 6614900323" class="min-h-10 min-w-0 flex-1 rounded-md border border-noc-rule bg-noc-bg px-3 font-mono text-xs text-white" />
                      <button type="button" id="btn-detect-chat-id" class="shrink-0 inline-flex min-h-10 items-center rounded-md border border-ok/50 bg-ok/10 px-3 font-mono text-xs font-semibold text-ok hover:bg-ok hover:text-noc-bg cursor-pointer">
                        Deteksi
                      </button>
                    </div>
                  </div>
                  <div>
                    <label for="s-wa" class="block text-xs font-medium text-noc-ink">Nomor WhatsApp Admin</label>
                    <input id="s-wa" name="whatsapp_number" required class="mt-1 min-h-10 w-full rounded-md border border-noc-rule bg-noc-bg px-3 font-mono text-xs text-white" />
                  </div>
                </div>

                <div class="grid grid-cols-3 gap-3">
                  <div>
                    <label for="s-cpu" class="block text-xs font-medium text-noc-ink">Batas CPU (%)</label>
                    <input id="s-cpu" name="cpu_threshold_pct" type="number" min="50" max="99" class="mt-1 min-h-10 w-full rounded-md border border-noc-rule bg-noc-bg px-3 font-mono text-xs text-white tnum" />
                  </div>
                  <div>
                    <label for="s-lat" class="block text-xs font-medium text-noc-ink">Batas Ping (ms)</label>
                    <input id="s-lat" name="latency_threshold_ms" type="number" min="20" max="500" class="mt-1 min-h-10 w-full rounded-md border border-noc-rule bg-noc-bg px-3 font-mono text-xs text-white tnum" />
                  </div>
                  <div>
                    <label for="s-loss" class="block text-xs font-medium text-noc-ink">Packet Loss (%)</label>
                    <input id="s-loss" name="packet_loss_threshold_pct" type="number" min="1" max="50" class="mt-1 min-h-10 w-full rounded-md border border-noc-rule bg-noc-bg px-3 font-mono text-xs text-white tnum" />
                  </div>
                </div>

                <div class="flex flex-wrap gap-5 pt-1 text-xs">
                  <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" id="s-tg-en" name="telegram_enabled" class="h-4 w-4 accent-nw-red" />
                    <span>Aktifkan Pengiriman Nyata ke Telegram</span>
                  </label>
                  <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" id="s-wa-en" name="whatsapp_enabled" class="h-4 w-4 accent-nw-red" />
                    <span>Tampilkan Preview WhatsApp</span>
                  </label>
                </div>

                <div id="tg-feedback" class="hidden rounded-md border px-3 py-2 font-mono text-xs" role="status" aria-live="polite"></div>
              </div>

              <div class="flex justify-end border-t border-noc-rule pt-4">
                <button type="submit" class="inline-flex min-h-10 items-center rounded-md bg-nw-red px-5 text-xs font-semibold text-white hover:bg-nw-red-hover cursor-pointer">
                  Simpan Pengaturan
                </button>
              </div>
            </form>
          </section>
        </div>
      </div>
    </main>
  </div>
</div>

<!-- Modal: Tambah Router MikroTik -->
<dialog id="modal-add-router" class="m-auto w-[min(32rem,calc(100%-2rem))] rounded-xl border border-noc-rule bg-noc-panel p-0 text-noc-ink shadow-2xl">
  <form id="form-add-router" class="p-6 space-y-4">
    <div class="flex items-center justify-between border-b border-noc-rule pb-3">
      <div>
        <h2 class="font-display text-lg font-bold text-white">Tambah Router MikroTik</h2>
        <p class="text-xs text-noc-muted">Router baru otomatis masuk ke peta topologi &amp; mengirim notifikasi ke Telegram.</p>
      </div>
      <button type="button" data-close-modal="modal-add-router" class="inline-flex h-9 w-9 items-center justify-center rounded-md border border-noc-rule text-noc-muted hover:text-white cursor-pointer" aria-label="Tutup modal">✕</button>
    </div>

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
      <div>
        <label for="r-name" class="block text-xs font-medium text-noc-ink">Nama Router</label>
        <input id="r-name" name="name" required placeholder="RTR-Cabang-Ungaran" class="mt-1 min-h-10 w-full rounded-md border border-noc-rule bg-noc-bg px-3 text-sm text-white placeholder:text-noc-muted" />
      </div>
      <div>
        <label for="r-location" class="block text-xs font-medium text-noc-ink">Lokasi Cabang</label>
        <input id="r-location" name="location" required placeholder="Ungaran · Kantor Cabang" class="mt-1 min-h-10 w-full rounded-md border border-noc-rule bg-noc-bg px-3 text-sm text-white placeholder:text-noc-muted" />
      </div>
      <div>
        <label for="r-model" class="block text-xs font-medium text-noc-ink">Model Perangkat</label>
        <select id="r-model" name="model" class="mt-1 min-h-10 w-full rounded-md border border-noc-rule bg-noc-bg px-3 text-sm text-white">
          <option value="RB750Gr3">MikroTik RB750Gr3</option>
          <option value="RB4011iGS+RM">MikroTik RB4011iGS+RM</option>
          <option value="CCR2004-1G-12S+2XS">MikroTik CCR2004</option>
          <option value="hAP ax3">MikroTik hAP ax3</option>
        </select>
      </div>
      <div>
        <label for="r-ros" class="block text-xs font-medium text-noc-ink">Versi RouterOS</label>
        <select id="r-ros" name="routeros_version" class="mt-1 min-h-10 w-full rounded-md border border-noc-rule bg-noc-bg px-3 text-sm text-white">
          <option value="7.16">RouterOS 7.16</option>
          <option value="7.15">RouterOS 7.15</option>
          <option value="6.49.15">RouterOS 6.49.15</option>
        </select>
      </div>
      <div>
        <label for="r-host" class="block text-xs font-medium text-noc-ink">IP / Host VPN API</label>
        <input id="r-host" name="host" required placeholder="ungaran.nexusweb.id" class="mt-1 min-h-10 w-full rounded-md border border-noc-rule bg-noc-bg px-3 font-mono text-xs text-white placeholder:text-noc-muted" />
      </div>
      <div>
        <label for="r-port" class="block text-xs font-medium text-noc-ink">Port MikroTik API</label>
        <input id="r-port" name="api_port" type="number" value="8728" required class="mt-1 min-h-10 w-full rounded-md border border-noc-rule bg-noc-bg px-3 font-mono text-xs text-white" />
      </div>
    </div>

    <div class="flex items-center justify-end gap-2 border-t border-noc-rule pt-4">
      <button type="button" data-close-modal="modal-add-router" class="inline-flex min-h-10 items-center rounded-md border border-noc-rule px-4 text-xs font-medium text-noc-muted hover:text-white cursor-pointer">Batal</button>
      <button type="submit" class="inline-flex min-h-10 items-center rounded-md bg-nw-red px-4 text-xs font-semibold text-white hover:bg-nw-red-hover cursor-pointer">Simpan &amp; Mulai Pantau</button>
    </div>
  </form>
</dialog>
@endsection

@section('scripts')
<script type="module" src="/build/assets/dashboard.js?v=3"></script>
@endsection
