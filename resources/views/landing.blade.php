@extends('layouts.app')

@section('title', 'NexusWeb Semarang — Cloud Monitoring Multi-Router MikroTik & Alert Telegram')
@section('body_class', 'bg-nw-paper text-nw-ink-2')

@section('content')
<header class="sticky top-0 z-40 border-b border-nw-rule bg-nw-paper/92 backdrop-blur-md">
  <div class="mx-auto flex min-h-16 max-w-6xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
    <a href="/" class="inline-flex items-center gap-2.5 whitespace-nowrap font-display text-lg font-bold text-nw-ink">
      <span class="inline-grid h-7 w-7 place-items-center rounded-md bg-nw-red font-mono text-xs font-semibold text-white">NW</span>
      <span>NexusWeb</span>
      <span class="hidden rounded border border-nw-rule bg-nw-paper-2 px-1.5 py-0.5 font-mono text-[11px] font-medium text-nw-muted sm:inline">Semarang</span>
    </a>

    <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
      <a href="#arsitektur" class="rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap text-nw-ink-2 transition-colors hover:bg-nw-paper-2 hover:text-nw-ink">Cara Kerja</a>
      <a href="#masalah" class="rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap text-nw-ink-2 transition-colors hover:bg-nw-paper-2 hover:text-nw-ink">Masalah &amp; Solusi</a>
      <a href="#perbandingan" class="rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap text-nw-ink-2 transition-colors hover:bg-nw-paper-2 hover:text-nw-ink">Keunggulan</a>
      <a href="#harga" class="rounded-md px-3 py-2 text-sm font-medium whitespace-nowrap text-nw-ink-2 transition-colors hover:bg-nw-paper-2 hover:text-nw-ink">Paket SaaS</a>
    </nav>

    <div class="flex items-center gap-2">
      <a href="/dashboard" class="inline-flex min-h-11 items-center gap-2 rounded-md bg-nw-red px-4 text-sm font-semibold whitespace-nowrap text-white transition-colors hover:bg-nw-red-hover">
        <span>Buka NOC Dashboard</span>
        <span aria-hidden="true">→</span>
      </a>
    </div>
  </div>
</header>

<main>
  <!-- Hero Split with LIVE Polling Mini NOC -->
  <section class="border-b border-nw-rule py-12 sm:py-16 lg:py-20">
    <div class="mx-auto grid max-w-6xl grid-cols-1 items-center gap-10 px-4 sm:px-6 lg:grid-cols-12 lg:gap-12 lg:px-8">
      <div class="flex flex-col items-start gap-6 lg:col-span-6">
        <div class="inline-flex items-center gap-2 rounded-md border border-nw-red-border bg-nw-red-soft px-3 py-1 font-mono text-xs font-medium text-nw-red">
          <span class="h-1.5 w-1.5 rounded-full bg-nw-red"></span>
          <span>Cloud Multi-Router Monitoring · RouterOS 6 &amp; 7</span>
        </div>

        <h1 class="text-4xl leading-[1.07] font-bold text-nw-ink sm:text-5xl">
          Pantau semua MikroTik, terima alert Telegram sebelum klien komplain.
        </h1>

        <p class="max-w-[54ch] text-base leading-relaxed text-nw-ink-2 sm:text-lg">
          NexusWeb menyatukan pemantauan multi-router MikroTik berbasis cloud, peta topologi
          jaringan, grafik bandwidth real-time, dan notifikasi dini otomatis langsung ke
          <strong class="font-semibold text-nw-ink">Telegram &amp; WhatsApp</strong>.
        </p>

        <div class="flex flex-wrap items-center gap-3">
          <a href="/dashboard" class="inline-flex min-h-11 items-center gap-2 rounded-md bg-nw-red px-5 text-sm font-semibold whitespace-nowrap text-white transition-colors hover:bg-nw-red-hover">
            <span>Jalankan Demo Interaktif</span>
            <span aria-hidden="true">→</span>
          </a>
          <a href="#arsitektur" class="inline-flex min-h-11 items-center rounded-md border border-nw-rule bg-white px-5 text-sm font-medium whitespace-nowrap text-nw-ink transition-colors hover:bg-nw-paper-2">
            Lihat Alur Web → Telegram
          </a>
        </div>

        <div class="flex flex-wrap gap-x-6 gap-y-2 border-t border-nw-rule pt-4 font-mono text-xs text-nw-muted">
          <span>Target: <strong class="text-nw-ink">UKM, Kantor Cabang &amp; ISP Lokal</strong></span>
          <span>Stack: <strong class="text-nw-ink">Laravel · Tailwind · MySQL · MikroTik API</strong></span>
        </div>
      </div>

      <!-- LIVE Polling NOC Snapshot Card -->
      <div class="overflow-hidden rounded-xl border border-noc-rule bg-noc-bg text-noc-ink shadow-xl lg:col-span-6">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-noc-rule bg-noc-panel px-4 py-3">
          <div class="flex items-center gap-2 font-mono text-xs text-noc-muted">
            <span class="h-2 w-2 rounded-full bg-ok"></span>
            <span>cloud.nexusweb.id / fleet-semarang</span>
          </div>
          <span id="landing-tg-badge" class="rounded bg-noc-panel-2 px-2 py-0.5 font-mono text-[11px] font-medium text-ok">LIVE TELEMETRY</span>
        </div>

        <div class="divide-y divide-noc-rule p-4 font-mono text-xs" id="landing-fleet-list">
          <div class="grid grid-cols-12 items-center gap-2 pb-2 text-[11px] uppercase tracking-wider text-noc-muted">
            <span class="col-span-5">Perangkat</span>
            <span class="col-span-3">Trafik RX/TX</span>
            <span class="col-span-2 text-right">Ping</span>
            <span class="col-span-2 text-right">Status</span>
          </div>
          <div class="py-6 text-center text-noc-muted">Menghubungkan telemetri live…</div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-noc-rule bg-noc-panel px-4 py-3 font-mono text-[11px] text-noc-muted">
          <span id="landing-fleet-summary">Polling otomatis setiap 2 detik</span>
          <a href="/dashboard" class="font-semibold text-white underline decoration-nw-red underline-offset-4 hover:text-nw-red-border">
            Buka Panel Lengkap →
          </a>
        </div>
      </div>
    </div>
  </section>

  <!-- Visual Architecture Flow: MikroTik -> Cloud Web -> Telegram (sangat membantu saat presentasi ke dosen!) -->
  <section id="arsitektur" class="border-b border-nw-rule bg-noc-bg py-16 text-noc-ink">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
      <div class="max-w-2xl">
        <p class="font-mono text-xs font-semibold uppercase tracking-wider text-crit">Arsitektur Sistem</p>
        <h2 class="mt-2 text-3xl font-bold text-white">Bagaimana data mengalir dari MikroTik ke Web hingga masuk ke Telegram?</h2>
        <p class="mt-3 text-base text-noc-muted">
          Alur kerja empat tahap yang dirancang agar ringan untuk router cabang, aman di balik NAT, dan cepat mengirim peringatan dini.
        </p>
      </div>

      <div class="mt-10 grid grid-cols-1 gap-4 md:grid-cols-4">
        <article class="rounded-lg border border-noc-rule bg-noc-panel p-5 flex flex-col justify-between gap-4">
          <div>
            <span class="inline-flex rounded bg-noc-panel-2 px-2 py-0.5 font-mono text-xs font-semibold text-white">01 · PERANGKAT</span>
            <h3 class="mt-3 text-lg font-bold text-white">Router MikroTik Cabang</h3>
            <p class="mt-2 text-xs leading-relaxed text-noc-muted">
              RouterOS v6/v7 di kantor pusat, cabang, gudang, atau hotspot mengaktifkan API port <code class="text-noc-ink">8728</code> lewat tunnel aman tanpa butuh IP Public.
            </p>
          </div>
          <p class="border-t border-noc-rule pt-3 font-mono text-[11px] text-ok">CPU · RAM · Ping · TX/RX</p>
        </article>

        <article class="rounded-lg border border-noc-rule bg-noc-panel p-5 flex flex-col justify-between gap-4">
          <div>
            <span class="inline-flex rounded bg-noc-panel-2 px-2 py-0.5 font-mono text-xs font-semibold text-white">02 · BACKEND</span>
            <h3 class="mt-3 text-lg font-bold text-white">NexusWeb Cloud Engine</h3>
            <p class="mt-2 text-xs leading-relaxed text-noc-muted">
              Server Laravel menarik telemetri berkala, menyimpan log ke MySQL, dan membandingkan metrik terhadap threshold (CPU, Latency, Packet Loss).
            </p>
          </div>
          <p class="border-t border-noc-rule pt-3 font-mono text-[11px] text-warn">Deteksi &amp; Root-Cause Engine</p>
        </article>

        <article class="rounded-lg border border-noc-rule bg-noc-panel p-5 flex flex-col justify-between gap-4">
          <div>
            <span class="inline-flex rounded bg-noc-panel-2 px-2 py-0.5 font-mono text-xs font-semibold text-white">03 · WEB DASHBOARD</span>
            <h3 class="mt-3 text-lg font-bold text-white">NOC Visual &amp; Topologi</h3>
            <p class="mt-2 text-xs leading-relaxed text-noc-muted">
              Admin memantau peta topologi interaktif, grafik bandwidth live, status interface, dan riwayat insiden dari satu browser.
            </p>
          </div>
          <p class="border-t border-noc-rule pt-3 font-mono text-[11px] text-white">Multi-Router Real-Time UI</p>
        </article>

        <article class="rounded-lg border border-tg/45 bg-tg/10 p-5 flex flex-col justify-between gap-4">
          <div>
            <span class="inline-flex rounded bg-tg/20 px-2 py-0.5 font-mono text-xs font-semibold text-tg">04 · NOTIFIKASI</span>
            <h3 class="mt-3 text-lg font-bold text-white">Bot Telegram &amp; WhatsApp</h3>
            <p class="mt-2 text-xs leading-relaxed text-noc-ink">
              Begitu gangguan terdeteksi, backend menembak <code class="text-white">POST /sendMessage</code> ke Telegram Bot API—pesan langsung masuk ke HP admin &lt; 3 detik.
            </p>
          </div>
          <p class="border-t border-tg/30 pt-3 font-mono text-[11px] text-tg">Early Warning + Rekomendasi</p>
        </article>
      </div>
    </div>
  </section>

  <!-- Masalah vs Solusi (Slide 4, 6, 10, 11) -->
  <section id="masalah" class="border-b border-nw-rule py-16">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
      <div class="max-w-2xl">
        <h2 class="text-3xl font-bold text-nw-ink">Mengubah cara kerja admin jaringan dari reaktif menjadi proaktif.</h2>
        <p class="mt-3 text-base text-nw-ink-2">
          Berangkat dari validasi lapangan bersama teknisi IT &amp; network administrator di Semarang (persona Budi Santoso).
        </p>
      </div>

      <div class="mt-10 grid grid-cols-1 gap-6 md:grid-cols-12">
        <div class="rounded-lg border border-nw-rule bg-nw-paper-2 p-6 md:col-span-5">
          <p class="font-mono text-xs font-semibold uppercase tracking-wider text-nw-red">Cara Lama (Reaktif)</p>
          <h3 class="mt-2 text-xl font-bold text-nw-ink">Baru tahu gangguan setelah klien komplain</h3>
          <ul class="mt-4 space-y-2.5 text-sm text-nw-ink-2">
            <li>— Harus login Winbox satu per satu tiap cabang.</li>
            <li>— The Dude &amp; script manual sulit dipelihara saat cabang berkembang.</li>
            <li>— Tidak ada alert otomatis saat malam hari atau di luar jam kantor.</li>
            <li>— Waktu perbaikan lama karena akar masalah dicari manual.</li>
          </ul>
        </div>

        <div class="rounded-lg border border-nw-red-border bg-white p-6 md:col-span-7">
          <p class="font-mono text-xs font-semibold uppercase tracking-wider text-nw-ink">Dengan NexusWeb (Proaktif)</p>
          <h3 class="mt-2 text-xl font-bold text-nw-ink">Satu layar cloud + peringatan dini instan</h3>
          <ul class="mt-4 grid grid-cols-1 gap-3 text-sm text-nw-ink sm:grid-cols-2">
            <li class="rounded-md border border-nw-rule bg-nw-paper p-3.5">
              <strong class="block font-semibold">Peta Topologi Interaktif</strong>
              <span class="text-nw-ink-2">Langsung melihat cabang mana yang sehat, lambat, atau terputus secara visual.</span>
            </li>
            <li class="rounded-md border border-nw-rule bg-nw-paper p-3.5">
              <strong class="block font-semibold">Notifikasi Telegram Nyata</strong>
              <span class="text-nw-ink-2">Alert gangguan, laporan status fleet, dan pesan pulih terkirim langsung ke HP admin.</span>
            </li>
            <li class="rounded-md border border-nw-rule bg-nw-paper p-3.5">
              <strong class="block font-semibold">Diagnosis Root-Cause</strong>
              <span class="text-nw-ink-2">Menjelaskan sumber masalah (ISP no-link, overload CPU, atau trafik jenuh) beserta langkah perbaikan.</span>
            </li>
            <li class="rounded-md border border-nw-rule bg-nw-paper p-3.5">
              <strong class="block font-semibold">Onboarding 1 Menit</strong>
              <span class="text-nw-ink-2">Tersedia generator skrip RouterOS v6 &amp; v7 siap tempel di New Terminal Winbox.</span>
            </li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <!-- Perbandingan Pesaing (Slide 15) -->
  <section id="perbandingan" class="border-b border-nw-rule py-16">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
      <div class="max-w-2xl">
        <h2 class="text-3xl font-bold text-nw-ink">Mengapa NexusWeb dibanding alternatif yang sudah ada?</h2>
      </div>

      <div class="mt-8 overflow-x-auto rounded-lg border border-nw-rule bg-white">
        <table class="w-full min-w-[600px] border-collapse text-left text-sm">
          <thead>
            <tr class="border-b border-nw-rule bg-nw-paper-2 font-mono text-xs uppercase tracking-wider text-nw-muted">
              <th class="px-4 py-3">Kapabilitas</th>
              <th class="px-4 py-3 text-nw-red">NexusWeb</th>
              <th class="px-4 py-3">The Dude / CLI</th>
              <th class="px-4 py-3">Mikhmon / Monbil</th>
              <th class="px-4 py-3">Zabbix / Domotz</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-nw-rule">
            <tr>
              <th class="px-4 py-3 font-medium text-nw-ink">Dashboard Cloud Multi-Router</th>
              <td class="px-4 py-3 font-semibold text-nw-ink">Ya, terpusat + Topologi</td>
              <td class="px-4 py-3 text-nw-muted">Lokal / manual</td>
              <td class="px-4 py-3 text-nw-muted">Fokus billing voucher</td>
              <td class="px-4 py-3 text-nw-ink-2">Ya</td>
            </tr>
            <tr>
              <th class="px-4 py-3 font-medium text-nw-ink">Alert Telegram &amp; WhatsApp</th>
              <td class="px-4 py-3 font-semibold text-nw-ink">Terintegrasi siap pakai</td>
              <td class="px-4 py-3 text-nw-muted">Script kustom manual</td>
              <td class="px-4 py-3 text-nw-muted">Terbatas</td>
              <td class="px-4 py-3 text-nw-ink-2">Setup rumit</td>
            </tr>
            <tr>
              <th class="px-4 py-3 font-medium text-nw-ink">Diagnosis Root-Cause Bahasa Indonesia</th>
              <td class="px-4 py-3 font-semibold text-nw-ink">Otomatis + rekomendasi</td>
              <td class="px-4 py-3 text-nw-muted">Analisis manual</td>
              <td class="px-4 py-3 text-nw-muted">Tidak tersedia</td>
              <td class="px-4 py-3 text-nw-ink-2">Umum (non-MikroTik)</td>
            </tr>
            <tr>
              <th class="px-4 py-3 font-medium text-nw-ink">Skema Harga UKM</th>
              <td class="px-4 py-3 font-semibold text-nw-ink">Subscription IDR</td>
              <td class="px-4 py-3 text-nw-muted">Gratis, boros waktu</td>
              <td class="px-4 py-3 text-nw-ink-2">Terjangkau</td>
              <td class="px-4 py-3 text-nw-muted">Mahal (USD / site)</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </section>

  <!-- Paket Langganan SaaS (Slide 17) -->
  <section id="harga" class="py-16">
    <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
      <div class="max-w-2xl">
        <h2 class="text-3xl font-bold text-nw-ink">Model Bisnis Subscriptions (IDR).</h2>
        <p class="mt-3 text-base text-nw-ink-2">
          Dirancang agar terjangkau bagi usaha kecil, kantor cabang UKM, hingga operator ISP lokal.
        </p>
      </div>

      <div class="mt-10 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <article class="flex flex-col justify-between rounded-lg border border-nw-rule bg-white p-6">
          <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-nw-muted">Usaha Kecil</p>
            <h3 class="mt-1 text-xl font-bold text-nw-ink">Starter</h3>
            <p class="mt-3 font-display text-3xl font-bold text-nw-ink tnum">Rp99.000 <span class="font-mono text-xs font-normal text-nw-muted">/ bulan</span></p>
            <ul class="mt-5 space-y-2 border-t border-nw-rule pt-4 text-sm text-nw-ink-2">
              <li>✓ Hingga 3 router MikroTik</li>
              <li>✓ Grafik bandwidth TX/RX real-time</li>
              <li>✓ Notifikasi otomatis Telegram</li>
            </ul>
          </div>
          <a href="/dashboard" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-md border border-nw-rule bg-nw-paper px-4 text-sm font-semibold whitespace-nowrap text-nw-ink hover:bg-nw-paper-2">
            Coba di Dashboard
          </a>
        </article>

        <article class="flex flex-col justify-between rounded-lg border-2 border-nw-red bg-nw-paper-2 p-6">
          <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-nw-red">Rekomendasi UKM &amp; Multi-Cabang</p>
            <h3 class="mt-1 text-xl font-bold text-nw-ink">Business NOC</h3>
            <p class="mt-3 font-display text-3xl font-bold text-nw-ink tnum">Rp249.000 <span class="font-mono text-xs font-normal text-nw-muted">/ bulan</span></p>
            <ul class="mt-5 space-y-2 border-t border-nw-rule pt-4 text-sm text-nw-ink">
              <li>✓ Hingga 15 router MikroTik + Peta Topologi</li>
              <li>✓ Alert otomatis Telegram &amp; WhatsApp</li>
              <li>✓ Diagnosis root-cause &amp; laporan fleet ke Telegram</li>
              <li>✓ Threshold CPU, latency &amp; packet loss kustom</li>
            </ul>
          </div>
          <a href="/dashboard" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-md bg-nw-red px-4 text-sm font-semibold whitespace-nowrap text-white hover:bg-nw-red-hover">
            Buka Demo Business NOC →
          </a>
        </article>

        <article class="flex flex-col justify-between rounded-lg border border-nw-rule bg-white p-6">
          <div>
            <p class="font-mono text-xs font-semibold uppercase tracking-wider text-nw-muted">ISP Lokal &amp; Enterprise</p>
            <h3 class="mt-1 text-xl font-bold text-nw-ink">ISP Scale</h3>
            <p class="mt-3 font-display text-3xl font-bold text-nw-ink tnum">Rp599.000 <span class="font-mono text-xs font-normal text-nw-muted">/ bulan</span></p>
            <ul class="mt-5 space-y-2 border-t border-nw-rule pt-4 text-sm text-nw-ink-2">
              <li>✓ Hingga 50+ router &amp; multi-teknisi</li>
              <li>✓ Laporan SLA &amp; riwayat insiden lengkap</li>
              <li>✓ Dukungan teknis prioritas Semarang</li>
            </ul>
          </div>
          <a href="/dashboard" class="mt-6 inline-flex min-h-11 items-center justify-center rounded-md border border-nw-rule bg-nw-paper px-4 text-sm font-semibold whitespace-nowrap text-nw-ink hover:bg-nw-paper-2">
            Lihat Simulasi Fleet
          </a>
        </article>
      </div>
    </div>
  </section>
</main>

<footer class="border-t border-nw-rule bg-nw-paper py-8 text-sm text-nw-muted">
  <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-4 px-4 sm:px-6 md:flex-row md:items-center lg:px-8">
    <div class="flex flex-wrap items-center gap-2">
      <strong class="font-display text-nw-ink">NexusWeb</strong>
      <span>·</span>
      <span>Semarang, Jawa Tengah</span>
      <span>·</span>
      <span>Prototipe Cloud NOC MikroTik</span>
    </div>
    <a href="/dashboard" class="font-mono text-xs font-semibold whitespace-nowrap text-nw-red hover:underline">
      Masuk ke Live NOC Dashboard →
    </a>
  </div>
</footer>
@endsection

@section('scripts')
<script>
  (function () {
    const listEl = document.getElementById('landing-fleet-list');
    const summaryEl = document.getElementById('landing-fleet-summary');
    const tgBadge = document.getElementById('landing-tg-badge');

    async function refreshLanding() {
      try {
        const res = await fetch('/api/telemetry');
        const data = await res.json();
        const routers = data.routers || [];
        const online = routers.filter((r) => r.status === 'online').length;
        const tgLive = Boolean(data.settings?.telegram_enabled && data.settings?.has_telegram_token && data.settings?.telegram_chat_id);

        if (tgBadge) {
          tgBadge.textContent = tgLive ? '● TELEGRAM LIVE' : `${online}/${routers.length} ONLINE`;
          tgBadge.className = tgLive
            ? 'rounded bg-tg/20 px-2 py-0.5 font-mono text-[11px] font-semibold text-tg'
            : 'rounded bg-noc-panel-2 px-2 py-0.5 font-mono text-[11px] font-medium text-ok';
        }

        if (summaryEl) {
          summaryEl.textContent = `${online}/${routers.length} router online · ${tgLive ? 'Notifikasi Telegram aktif' : 'Mode simulasi lokal'}`;
        }

        if (listEl) {
          const head = `
            <div class="grid grid-cols-12 items-center gap-2 pb-2 text-[11px] uppercase tracking-wider text-noc-muted">
              <span class="col-span-5">Perangkat</span>
              <span class="col-span-3">Trafik RX/TX</span>
              <span class="col-span-2 text-right">Ping</span>
              <span class="col-span-2 text-right">Status</span>
            </div>`;
          const rows = routers.slice(0, 5).map((r) => {
            const stColor = r.status === 'down' ? 'text-crit' : r.status === 'degraded' ? 'text-warn' : 'text-ok';
            const stLabel = r.status === 'down' ? 'DOWN' : r.status === 'degraded' ? 'WARN' : 'ONLINE';
            return `
              <div class="grid grid-cols-12 items-center gap-2 py-2.5 tnum">
                <div class="col-span-5 min-w-0">
                  <p class="truncate font-semibold text-noc-ink">${r.name}</p>
                  <p class="truncate text-[11px] text-noc-muted">${r.model} · ROS ${r.routeros_version}</p>
                </div>
                <span class="col-span-3 text-noc-ink">${Number(r.rx_mbps).toFixed(0)} / ${Number(r.tx_mbps).toFixed(0)} Mbps</span>
                <span class="col-span-2 text-right ${stColor}">${r.status === 'down' ? 'RTO' : r.latency_ms + ' ms'}</span>
                <span class="col-span-2 text-right font-semibold ${stColor}">${stLabel}</span>
              </div>`;
          }).join('');
          listEl.innerHTML = head + rows;
        }
      } catch {
        // silent fallback
      }
    }

    refreshLanding();
    setInterval(refreshLanding, 2000);
  })();
</script>
@endsection
