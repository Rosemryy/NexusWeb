// NexusWeb v2 Cloud NOC — Topology Map, Multi-View Workspace, Live SVG Bandwidth & Real Telegram Bot Bridge

const state = {
  routers: [],
  incidents: [],
  settings: null,
  selectedRouterId: null,
  activeView: 'overview',
  activeChannel: 'telegram',
  incidentFilter: 'all',
  rosScriptVersion: 'v7',
  settingsHydrated: false,
  history: new Map(),
};

const MAX_POINTS = 28;
const $ = (id) => document.getElementById(id);

const VIEW_TITLES = {
  overview: 'Ringkasan & Topologi Jaringan',
  inspector: 'Inspeksi Perangkat & Skrip RouterOS',
  incidents: 'Log Insiden & Audit Pengiriman Alert',
  telegram: 'Integrasi Web → Telegram Bot API',
};

function escapeHtml(str) {
  return String(str ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;')
    .replaceAll('"', '&quot;');
}

function showGlobalBanner(tone, message) {
  const box = $('global-banner');
  const txt = $('global-banner-text');
  if (!box || !txt) return;
  box.classList.remove('hidden');
  if (tone === 'ok') {
    box.className = 'rounded-lg border border-ok/50 bg-ok/10 px-4 py-2.5 font-mono text-xs text-ok flex items-center justify-between gap-3';
  } else if (tone === 'error') {
    box.className = 'rounded-lg border border-crit/50 bg-crit/10 px-4 py-2.5 font-mono text-xs text-crit flex items-center justify-between gap-3';
  } else {
    box.className = 'rounded-lg border border-tg/50 bg-tg/10 px-4 py-2.5 font-mono text-xs text-tg flex items-center justify-between gap-3';
  }
  txt.textContent = message;
}

function showInlineBox(id, tone, message) {
  const el = $(id);
  if (!el) return;
  el.classList.remove('hidden');
  if (tone === 'ok') {
    el.className = 'rounded-md border border-ok/50 bg-ok/10 px-3 py-2 font-mono text-xs text-ok';
  } else if (tone === 'error') {
    el.className = 'rounded-md border border-crit/50 bg-crit/10 px-3 py-2 font-mono text-xs text-crit';
  } else {
    el.className = 'rounded-md border border-noc-rule bg-noc-bg px-3 py-2 font-mono text-xs text-noc-muted';
  }
  el.textContent = message;
}

function statusBadge(status) {
  if (status === 'down') {
    return '<span class="inline-flex items-center gap-1 rounded bg-crit/20 px-2 py-0.5 font-mono text-[11px] font-semibold text-crit">● DOWN</span>';
  }
  if (status === 'degraded') {
    return '<span class="inline-flex items-center gap-1 rounded bg-warn/20 px-2 py-0.5 font-mono text-[11px] font-semibold text-warn">▲ DEGRADED</span>';
  }
  return '<span class="inline-flex items-center gap-1 rounded bg-ok/15 px-2 py-0.5 font-mono text-[11px] font-semibold text-ok">● ONLINE</span>';
}

function switchView(viewName) {
  state.activeView = viewName;
  document.querySelectorAll('.view-section').forEach((sec) => {
    sec.classList.toggle('hidden', sec.id !== `view-${viewName}`);
  });
  document.querySelectorAll('.nav-view-btn').forEach((btn) => {
    const active = btn.dataset.view === viewName;
    if (btn.closest('aside')) {
      btn.className = active
        ? 'nav-view-btn flex w-full items-center justify-between rounded-md bg-noc-panel-2 px-3 py-2.5 text-left text-xs font-semibold text-white cursor-pointer'
        : 'nav-view-btn flex w-full items-center justify-between rounded-md px-3 py-2.5 text-left text-xs font-medium text-noc-muted hover:bg-noc-panel hover:text-white cursor-pointer';
    } else {
      btn.className = active
        ? 'nav-view-btn shrink-0 rounded-md bg-noc-panel-2 px-3 py-1.5 font-mono text-xs font-semibold text-white'
        : 'nav-view-btn shrink-0 rounded-md px-3 py-1.5 font-mono text-xs text-noc-muted';
    }
  });
  const heading = $('page-heading');
  if (heading) heading.textContent = VIEW_TITLES[viewName] || 'NexusWeb NOC';
  if (viewName === 'inspector') renderInspector();
  if (viewName === 'incidents') renderIncidentLogView();
  if (viewName === 'telegram') hydrateSettingsForm(true);
}

function recordHistory(routers) {
  routers.forEach((r) => {
    if (!state.history.has(r.id)) {
      const seed = [];
      for (let i = 0; i < MAX_POINTS; i++) {
        const factor = 0.85 + Math.sin(i * 0.45) * 0.12 + Math.random() * 0.08;
        seed.push({
          rx: r.status === 'down' ? 0 : +(r.rx_mbps * factor).toFixed(1),
          tx: r.status === 'down' ? 0 : +(r.tx_mbps * factor).toFixed(1),
        });
      }
      state.history.set(r.id, seed);
    }
    const series = state.history.get(r.id);
    series.push({ rx: Number(r.rx_mbps), tx: Number(r.tx_mbps) });
    if (series.length > MAX_POINTS) series.shift();
  });
}

function renderTopology() {
  const svg = $('topology-svg');
  if (!svg) return;
  const routers = state.routers;
  const count = routers.length;
  if (!count) {
    svg.innerHTML = '<text x="360" y="110" text-anchor="middle" fill="#9ca3af" font-size="12">Belum ada router terhubung.</text>';
    return;
  }

  const hubX = 360;
  const hubY = 44;
  const spacing = count > 1 ? 580 / (count - 1) : 0;
  const startX = count > 1 ? 70 : 360;

  const lines = [];
  const nodes = [];

  routers.forEach((r, idx) => {
    const x = Math.round(startX + idx * spacing);
    const y = 166;
    const isDown = r.status === 'down';
    const isWarn = r.status === 'degraded';
    const isSelected = r.id === state.selectedRouterId;

    const strokeColor = isDown
      ? 'oklch(64% 0.22 25)'
      : isWarn
        ? 'oklch(79% 0.155 75)'
        : 'oklch(71% 0.165 155)';

    const midY = 104;
    const pathD = `M ${hubX} ${hubY + 22} C ${hubX} ${midY}, ${x} ${midY}, ${x} ${y - 26}`;
    lines.push(`
      <path d="${pathD}" fill="none" stroke="${strokeColor}" stroke-width="${isSelected ? 2.6 : 1.8}" opacity="${isDown ? 0.55 : 0.85}" class="${isDown ? '' : 'topo-link-flow'}" ${isDown ? 'stroke-dasharray="4 6"' : ''} />
    `);

    const shortName = r.name.replace(/^RTR-/, '');
    const metricTxt = isDown ? 'RTO 100%' : `${r.latency_ms}ms · ${Number(r.rx_mbps).toFixed(0)}M`;

    nodes.push(`
      <g data-router-row="${r.id}" style="cursor:pointer;">
        <rect x="${x - 62}" y="${y - 24}" width="124" height="50" rx="8"
          fill="oklch(17.5% 0.014 262)"
          stroke="${isSelected ? 'oklch(50% 0.205 25)' : strokeColor}"
          stroke-width="${isSelected ? 2.2 : 1.2}" />
        <circle cx="${x - 48}" cy="${y - 6}" r="4" fill="${strokeColor}" />
        <text x="${x - 38}" y="${y - 2}" fill="#ffffff" font-family="JetBrains Mono, monospace" font-size="10.5" font-weight="600">${escapeHtml(shortName.slice(0, 14))}</text>
        <text x="${x - 48}" y="${y + 15}" fill="${isDown ? 'oklch(64% 0.22 25)' : '#9aa3b2'}" font-family="JetBrains Mono, monospace" font-size="10">${escapeHtml(metricTxt)}</text>
      </g>
    `);
  });

  const tgLive = Boolean(state.settings?.telegram_enabled && state.settings?.has_telegram_token && state.settings?.telegram_chat_id);
  const tgNode = `
    <line x1="${hubX + 94}" y1="${hubY}" x2="604" y2="${hubY}" stroke="${tgLive ? 'oklch(68% 0.155 236)' : 'oklch(45% 0.02 260)'}" stroke-width="1.6" class="${tgLive ? 'topo-link-flow' : ''}" />
    <g data-view="telegram" style="cursor:pointer;">
      <rect x="604" y="${hubY - 20}" width="104" height="40" rx="8" fill="oklch(17.5% 0.014 262)" stroke="${tgLive ? 'oklch(68% 0.155 236)' : 'oklch(35% 0.015 262)'}" stroke-width="1.4" />
      <text x="656" y="${hubY - 2}" text-anchor="middle" fill="#ffffff" font-family="JetBrains Mono, monospace" font-size="10" font-weight="600">TELEGRAM</text>
      <text x="656" y="${hubY + 12}" text-anchor="middle" fill="${tgLive ? 'oklch(68% 0.155 236)' : '#9aa3b2'}" font-family="JetBrains Mono, monospace" font-size="9.5">${tgLive ? '● LIVE BOT' : 'SETUP BOT'}</text>
    </g>
  `;

  const hubNode = `
    <g>
      <rect x="${hubX - 94}" y="${hubY - 22}" width="188" height="44" rx="8" fill="oklch(21.5% 0.015 262)" stroke="oklch(50% 0.205 25)" stroke-width="1.8" />
      <text x="${hubX}" y="${hubY - 3}" text-anchor="middle" fill="#ffffff" font-family="Space Grotesk, sans-serif" font-size="12" font-weight="700">NEXUSWEB CLOUD NOC</text>
      <text x="${hubX}" y="${hubY + 12}" text-anchor="middle" fill="#9aa3b2" font-family="JetBrains Mono, monospace" font-size="9.5">Laravel API · Semarang Hub</text>
    </g>
  `;

  svg.innerHTML = `${lines.join('')}${tgNode}${hubNode}${nodes.join('')}`;
}

function renderKpis() {
  const total = state.routers.length;
  const online = state.routers.filter((r) => r.status === 'online').length;
  const down = state.routers.filter((r) => r.status === 'down').length;
  const degraded = state.routers.filter((r) => r.status === 'degraded').length;

  const totalRx = state.routers.reduce((a, r) => a + Number(r.rx_mbps || 0), 0);
  const totalTx = state.routers.reduce((a, r) => a + Number(r.tx_mbps || 0), 0);
  const totalUsers = state.routers.reduce((a, r) => a + Number(r.active_users || 0), 0);
  const activeLatencies = state.routers.filter((r) => r.status !== 'down').map((r) => Number(r.latency_ms || 0));
  const avgLatency = activeLatencies.length ? Math.round(activeLatencies.reduce((a, b) => a + b, 0) / activeLatencies.length) : 0;
  const activeIncidents = state.incidents.filter((i) => !i.resolved_at);

  const tgLive = Boolean(state.settings?.telegram_enabled && state.settings?.has_telegram_token && state.settings?.telegram_chat_id);

  $('kpi-online').textContent = `${online} / ${total}`;
  const onlineNote = $('kpi-online-note');
  if (down > 0) {
    onlineNote.textContent = `${down} router DOWN · Butuh tindakan`;
    onlineNote.className = 'mt-1 font-mono text-xs text-crit';
  } else if (degraded > 0) {
    onlineNote.textContent = `${degraded} router degraded · Early warning`;
    onlineNote.className = 'mt-1 font-mono text-xs text-warn';
  } else {
    onlineNote.textContent = 'Seluruh cabang stabil';
    onlineNote.className = 'mt-1 font-mono text-xs text-ok';
  }

  $('kpi-traffic').textContent = `${(totalRx + totalTx).toFixed(1)} Mbps`;
  $('kpi-traffic-split').textContent = `RX ${totalRx.toFixed(1)} · TX ${totalTx.toFixed(1)} Mbps`;
  $('kpi-latency').textContent = `${avgLatency} ms`;
  $('kpi-users-note').textContent = `${totalUsers} pengguna aktif di fleet`;
  $('kpi-alerts').textContent = String(activeIncidents.length);
  $('kpi-alerts-note').textContent = tgLive ? 'Telegram Bot Live aktif' : 'Mode preview lokal';

  $('fleet-count').textContent = `${total} perangkat`;
  const sideOnline = $('side-online-pill');
  if (sideOnline) {
    sideOnline.textContent = `${online}/${total}`;
    sideOnline.className = down > 0 ? 'font-mono text-[10px] text-crit' : 'font-mono text-[10px] text-ok';
  }
  const sideInc = $('side-incident-pill');
  if (sideInc) {
    sideInc.textContent = String(activeIncidents.length);
    sideInc.className = activeIncidents.length
      ? 'rounded bg-crit/20 px-1.5 py-0.5 font-mono text-[10px] text-crit tnum'
      : 'rounded bg-noc-panel px-1.5 py-0.5 font-mono text-[10px] text-noc-muted tnum';
  }
  const sideDot = $('side-tg-dot');
  if (sideDot) sideDot.className = tgLive ? 'h-2 w-2 rounded-full bg-tg' : 'h-2 w-2 rounded-full bg-warn';

  const headerTg = $('header-tg-status');
  if (headerTg) {
    headerTg.textContent = tgLive ? `Telegram Live (Chat ID ${state.settings.telegram_chat_id})` : 'Telegram belum terhubung';
    headerTg.className = tgLive ? 'text-tg' : 'text-warn';
  }
}

function renderRouterTable() {
  const tbody = $('router-table-body');
  if (!tbody) return;
  if (!state.routers.length) {
    tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-8 text-center font-mono text-noc-muted">Belum ada router terdaftar.</td></tr>';
    return;
  }

  tbody.innerHTML = state.routers
    .map((r) => {
      const selected = r.id === state.selectedRouterId;
      const cpuClass = r.cpu_load >= 85 ? 'text-crit font-semibold' : r.cpu_load >= 65 ? 'text-warn' : 'text-noc-ink';
      const latClass = r.status === 'down' ? 'text-crit' : r.latency_ms >= 80 ? 'text-warn font-semibold' : 'text-ok';
      return `
        <tr data-router-row="${r.id}" class="cursor-pointer transition-colors ${selected ? 'bg-noc-panel-2/90' : 'hover:bg-noc-panel-2/40'}">
          <td class="px-4 py-3">
            <div class="flex items-center gap-2">
              <span class="h-4 w-1 rounded-full ${selected ? 'bg-nw-red' : 'bg-transparent'}"></span>
              <div>
                <p class="font-semibold text-white">${escapeHtml(r.name)}</p>
                <p class="font-mono text-[11px] text-noc-muted">${escapeHtml(r.location)} · ROS ${escapeHtml(r.routeros_version)}</p>
              </div>
            </div>
          </td>
          <td class="px-3 py-3">${statusBadge(r.status)}</td>
          <td class="px-3 py-3 font-mono"><span class="${cpuClass}">${r.cpu_load}%</span> <span class="text-noc-muted">/ ${r.ram_usage}%</span></td>
          <td class="px-3 py-3 font-mono text-noc-ink">${Number(r.rx_mbps).toFixed(1)} <span class="text-noc-muted">/</span> ${Number(r.tx_mbps).toFixed(1)} Mbps</td>
          <td class="px-3 py-3 font-mono ${latClass}">${r.status === 'down' ? 'RTO' : `${r.latency_ms} ms`}</td>
          <td class="px-3 py-3 text-right whitespace-nowrap">
            <button type="button" data-inspect-router="${r.id}" class="rounded border border-noc-rule px-2 py-1 font-mono text-[11px] text-noc-ink hover:border-white cursor-pointer">Detail</button>
            <button type="button" data-delete-router="${r.id}" class="ml-1 rounded border border-noc-rule px-2 py-1 font-mono text-[11px] text-noc-muted hover:border-crit hover:text-crit cursor-pointer">Hapus</button>
          </td>
        </tr>
      `;
    })
    .join('');
}

function renderChartAndInterfaces() {
  const router = state.routers.find((r) => r.id === state.selectedRouterId) || state.routers[0];
  if (!router) return;

  state.selectedRouterId = router.id;
  $('chart-router-name').textContent = router.name;
  $('chart-router-meta').textContent = `${router.model} · ROS ${router.routeros_version} · ${router.host}`;
  $('chart-rx-now').textContent = Number(router.rx_mbps).toFixed(1);
  $('chart-tx-now').textContent = Number(router.tx_mbps).toFixed(1);

  const points = state.history.get(router.id) || [{ rx: 0, tx: 0 }];
  const maxVal = Math.max(20, ...points.map((p) => Math.max(p.rx, p.tx))) * 1.18;
  const W = 640;
  const H = 180;
  const stepX = points.length > 1 ? W / (points.length - 1) : W;

  const toPath = (key) =>
    points
      .map((p, idx) => {
        const x = (idx * stepX).toFixed(1);
        const y = (H - (p[key] / maxVal) * (H - 18) - 8).toFixed(1);
        return `${idx === 0 ? 'M' : 'L'}${x},${y}`;
      })
      .join(' ');

  const rxPath = toPath('rx');
  const txPath = toPath('tx');
  $('svg-rx-line').setAttribute('d', rxPath);
  $('svg-tx-line').setAttribute('d', txPath);
  $('svg-rx-area').setAttribute('d', `${rxPath} L${W},${H} L0,${H} Z`);

  const ispDown = router.status === 'down';
  const interfaces = [
    { name: 'ether1-ISP-Utama', state: ispDown ? 'NO-LINK' : 'RUNNING', rate: ispDown ? '0.0 / 0.0 Mbps' : `${Number(router.rx_mbps).toFixed(1)} / ${Number(router.tx_mbps).toFixed(1)} Mbps`, ok: !ispDown },
    { name: 'ether2-ISP-Backup', state: ispDown ? 'FAILOVER' : 'STANDBY', rate: ispDown ? 'Siap alihkan' : '0.4 / 0.2 Mbps', ok: true },
    { name: 'bridge-LAN', state: 'RUNNING', rate: ispDown ? 'Lokal aktif' : `${(router.rx_mbps * 0.72).toFixed(1)} Mbps`, ok: true },
    { name: 'wlan1-Hotspot', state: router.status === 'degraded' ? 'HIGH LOAD' : 'RUNNING', rate: ispDown ? '0 klien' : `${router.active_users || 12} klien aktif`, ok: router.status !== 'degraded' },
  ];

  $('interface-grid').innerHTML = interfaces
    .map(
      (iface) => `
      <div class="rounded-md border border-noc-rule bg-noc-bg px-3 py-2">
        <div class="flex items-center justify-between gap-2">
          <span class="font-semibold text-white truncate">${iface.name}</span>
          <span class="text-[10px] font-semibold ${iface.ok ? 'text-ok' : 'text-crit'}">${iface.state}</span>
        </div>
        <p class="mt-1 text-[11px] text-noc-muted">${iface.rate}</p>
      </div>`
    )
    .join('');
}

function renderInspector() {
  const select = $('inspector-router-select');
  if (select) {
    select.innerHTML = state.routers
      .map((r) => `<option value="${r.id}" ${r.id === state.selectedRouterId ? 'selected' : ''}>${escapeHtml(r.name)} (${escapeHtml(r.location)})</option>`)
      .join('');
  }

  const router = state.routers.find((r) => r.id === state.selectedRouterId) || state.routers[0];
  const hw = $('inspector-hardware');
  if (!router || !hw) return;

  const barColor = (pct) => (pct >= 85 ? 'bg-crit' : pct >= 65 ? 'bg-warn' : 'bg-ok');

  hw.innerHTML = `
    <div class="flex items-center justify-between border-b border-noc-rule pb-3">
      <div>
        <h3 class="font-display text-base font-bold text-white">${escapeHtml(router.name)}</h3>
        <p class="font-mono text-xs text-noc-muted">${escapeHtml(router.location)}</p>
      </div>
      ${statusBadge(router.status)}
    </div>

    <div class="grid grid-cols-2 gap-3 font-mono text-xs tnum">
      <div class="rounded-md border border-noc-rule bg-noc-bg p-3"><span class="text-noc-muted block">Model</span><strong class="text-white">${escapeHtml(router.model)}</strong></div>
      <div class="rounded-md border border-noc-rule bg-noc-bg p-3"><span class="text-noc-muted block">RouterOS</span><strong class="text-white">v${escapeHtml(router.routeros_version)}</strong></div>
      <div class="rounded-md border border-noc-rule bg-noc-bg p-3"><span class="text-noc-muted block">Suhu Board</span><strong class="text-white">${router.temperature_c || 42} °C</strong></div>
      <div class="rounded-md border border-noc-rule bg-noc-bg p-3"><span class="text-noc-muted block">Klien Aktif</span><strong class="text-white">${router.active_users || 0} user</strong></div>
      <div class="rounded-md border border-noc-rule bg-noc-bg p-3"><span class="text-noc-muted block">API Endpoint</span><strong class="text-tg">${escapeHtml(router.host)}:${router.api_port}</strong></div>
      <div class="rounded-md border border-noc-rule bg-noc-bg p-3"><span class="text-noc-muted block">Uptime</span><strong class="text-white">${escapeHtml(router.uptime)}</strong></div>
    </div>

    <div class="space-y-3 pt-1 font-mono text-xs tnum">
      <div>
        <div class="flex justify-between mb-1"><span class="text-noc-muted">CPU Load</span><span class="text-white font-semibold">${router.cpu_load}%</span></div>
        <div class="h-2 rounded-full bg-noc-bg overflow-hidden"><div class="h-full ${barColor(router.cpu_load)}" style="width:${router.cpu_load}%"></div></div>
      </div>
      <div>
        <div class="flex justify-between mb-1"><span class="text-noc-muted">RAM Usage</span><span class="text-white font-semibold">${router.ram_usage}%</span></div>
        <div class="h-2 rounded-full bg-noc-bg overflow-hidden"><div class="h-full ${barColor(router.ram_usage)}" style="width:${router.ram_usage}%"></div></div>
      </div>
      <div>
        <div class="flex justify-between mb-1"><span class="text-noc-muted">Packet Loss</span><span class="text-white font-semibold">${router.packet_loss || 0}%</span></div>
        <div class="h-2 rounded-full bg-noc-bg overflow-hidden"><div class="h-full ${router.packet_loss > 0 ? 'bg-crit' : 'bg-ok'}" style="width:${Math.min(100, (router.packet_loss || 0))}%"></div></div>
      </div>
    </div>
  `;

  const slug = router.name.toLowerCase().replace(/[^a-z0-9]+/g, '-');
  const scriptV7 = `# NexusWeb Onboarding — ${router.name} (RouterOS v7)
/interface/l2tp-client/add name="nexusweb-noc" \\
  connect-to="tunnel.nexusweb.id" \\
  user="${slug}" password="••••••••••••" disabled=no

/user/add name="nexusweb-ro" group=read password="••••••••••••"
/ip/service/set api disabled=no port=${router.api_port} address=10.88.0.0/24`;

  const scriptV6 = `# NexusWeb Onboarding — ${router.name} (RouterOS v6)
/interface l2tp-client add name="nexusweb-noc" \\
  connect-to="tunnel.nexusweb.id" \\
  user="${slug}" password="••••••••••••" disabled=no

/user add name="nexusweb-ro" group=read password="••••••••••••"
/ip service set api disabled=no port=${router.api_port} address=10.88.0.0/24`;

  $('inspector-ros-code').textContent = state.rosScriptVersion === 'v7' ? scriptV7 : scriptV6;
}

function renderRootCauseBanner() {
  const active = state.incidents.find((i) => !i.resolved_at);
  const banner = $('root-cause-banner');
  if (!active) {
    banner.classList.add('hidden');
    return;
  }
  banner.classList.remove('hidden');
  $('rc-severity').textContent = (active.severity || 'critical').toUpperCase();
  $('rc-title').textContent = active.title;
  $('rc-router').textContent = `${active.router_name || 'Router'} · ${active.created_at_human || 'Baru saja'}`;
  $('rc-cause').textContent = active.root_cause;
  $('rc-action').textContent = active.recommendation;
  const ackBtn = $('btn-ack-incident');
  ackBtn.dataset.incidentId = String(active.id);
  ackBtn.textContent = active.acknowledged_at ? '✓ Sudah Ditangani' : 'Tandai Ditangani';
  ackBtn.disabled = Boolean(active.acknowledged_at);
}

function renderIncidentCard(inc, isTg = true) {
  const statusTag = inc.resolved_at
    ? '<span class="rounded bg-ok/20 px-1.5 py-0.5 text-[10px] text-ok">PULIH</span>'
    : inc.acknowledged_at
      ? '<span class="rounded bg-warn/20 px-1.5 py-0.5 text-[10px] text-warn">DITANGANI</span>'
      : '<span class="rounded bg-crit/20 px-1.5 py-0.5 text-[10px] text-crit">BARU</span>';

  const deliv = inc.telegram_delivery;
  let deliveryNote = '';
  if (isTg && deliv) {
    if (deliv.ok) {
      deliveryNote = `<p class="pt-1.5 border-t border-noc-rule font-mono text-[10px] text-ok">✓ Terkirim nyata ke Telegram (msg #${escapeHtml(deliv.message_id)})</p>`;
    } else if (!deliv.skipped) {
      deliveryNote = `<p class="pt-1.5 border-t border-noc-rule font-mono text-[10px] text-crit">✕ Gagal kirim Telegram: ${escapeHtml(deliv.reason)}</p>`;
    } else {
      deliveryNote = `<p class="pt-1.5 border-t border-noc-rule font-mono text-[10px] text-noc-muted">Preview lokal · ${escapeHtml(deliv.reason || 'Token belum diisi')}</p>`;
    }
  }

  return `
    <article class="rounded-lg border ${isTg ? 'border-noc-rule bg-noc-bg' : 'border-ok/35 bg-ok/5'} p-3.5 text-xs space-y-2">
      <div class="flex items-center justify-between gap-2 font-mono text-[11px]">
        <span class="font-semibold text-white">${isTg ? 'Telegram Bot · NexusWeb' : 'WhatsApp NOC · NexusWeb'}</span>
        <div class="flex items-center gap-1.5">
          ${statusTag}
          <span class="text-noc-muted">${escapeHtml(inc.created_at_human || 'Baru saja')}</span>
        </div>
      </div>
      <p class="font-semibold text-white">[${escapeHtml((inc.severity || 'critical').toUpperCase())}] ${escapeHtml(inc.router_name || 'MikroTik')}</p>
      <p class="text-noc-ink">${escapeHtml(inc.title)}</p>
      <p class="text-[11px] leading-relaxed text-noc-muted"><strong class="text-noc-ink">Akar:</strong> ${escapeHtml(inc.root_cause)}</p>
      <p class="text-[11px] leading-relaxed text-noc-muted"><strong class="text-noc-ink">Aksi:</strong> ${escapeHtml(inc.recommendation)}</p>
      ${deliveryNote}
    </article>
  `;
}

function renderAlertFeed() {
  const feed = $('alert-feed');
  const isTg = state.activeChannel === 'telegram';
  const s = state.settings;
  const tgConnected = Boolean(s?.telegram_enabled && s?.has_telegram_token && s?.telegram_chat_id);

  if (s) {
    $('alert-destination-label').textContent = `Telegram: ${s.telegram_chat_id || 'belum diatur'} · WA: +${s.whatsapp_number}`;
    $('alert-channel-footer').textContent = isTg
      ? tgConnected ? `Telegram Live -> Chat ID ${s.telegram_chat_id}` : 'Telegram belum terhubung'
      : `WhatsApp Preview -> +${s.whatsapp_number}`;
    const pill = $('alert-live-pill');
    if (pill) {
      pill.textContent = tgConnected ? '● LIVE' : 'PREVIEW';
      pill.className = tgConnected ? 'shrink-0 font-semibold text-tg' : 'shrink-0 font-semibold text-warn';
    }
  }

  if (!state.incidents.length) {
    feed.innerHTML = `
      <div class="rounded-lg border border-noc-rule bg-noc-bg p-4 text-xs text-noc-muted space-y-2">
        <p class="font-mono font-semibold text-white">${isTg ? 'Telegram Bot · NexusWeb NOC' : 'WhatsApp NOC · NexusWeb'}</p>
        <p>Semua ${state.routers.length} router terpantau normal. ${
          tgConnected
            ? 'Bot Telegram <strong class="text-tg">sudah terhubung live</strong>—klik tombol simulasi di atas untuk melihat notifikasi langsung masuk ke HP Anda.'
            : 'Buka menu <strong class="text-white">Integrasi Web → Telegram</strong> untuk menghubungkan Bot Token.'
        }</p>
      </div>
    `;
    return;
  }

  feed.innerHTML = state.incidents.map((inc) => renderIncidentCard(inc, isTg)).join('');
}

function renderIncidentLogView() {
  const list = $('incident-log-list');
  if (!list) return;
  const filtered = state.incidents.filter((inc) => {
    if (state.incidentFilter === 'active') return !inc.resolved_at;
    if (state.incidentFilter === 'resolved') return Boolean(inc.resolved_at);
    return true;
  });

  if (!filtered.length) {
    list.innerHTML = '<div class="rounded-lg border border-noc-rule bg-noc-panel p-8 text-center font-mono text-xs text-noc-muted">Belum ada catatan insiden pada filter ini. Coba jalankan salah satu skenario di Panel Demo Presentasi.</div>';
    return;
  }

  list.innerHTML = filtered.map((inc) => renderIncidentCard(inc, true)).join('');
}

function hydrateSettingsForm(force = false) {
  const s = state.settings;
  if (!s || (state.settingsHydrated && !force)) return;
  state.settingsHydrated = true;
  if ($('s-tg-token')) {
    $('s-tg-token').value = '';
    $('s-tg-token').placeholder = s.has_telegram_token
      ? `Tersimpan (${s.telegram_token_masked}) — kosongkan jika tidak diubah`
      : '1234567890:AAHxxxxxxxxxxxxxxxxxxxxxxxx';
  }
  if ($('s-tg-token-hint')) {
    $('s-tg-token-hint').textContent = s.has_telegram_token
      ? `Status token: Tersimpan (${s.telegram_token_masked}).`
      : 'Belum ada token tersimpan. Buat bot di @BotFather lalu tempel di sini.';
  }
  if ($('s-tg')) $('s-tg').value = s.telegram_chat_id || '';
  if ($('s-wa')) $('s-wa').value = s.whatsapp_number || '';
  if ($('s-cpu')) $('s-cpu').value = s.cpu_threshold_pct;
  if ($('s-lat')) $('s-lat').value = s.latency_threshold_ms;
  if ($('s-loss')) $('s-loss').value = s.packet_loss_threshold_pct;
  if ($('s-tg-en')) $('s-tg-en').checked = Boolean(s.telegram_enabled);
  if ($('s-wa-en')) $('s-wa-en').checked = Boolean(s.whatsapp_enabled);
}

async function fetchTelemetry() {
  try {
    const res = await fetch('/api/telemetry');
    const data = await res.json();
    state.routers = data.routers || [];
    state.incidents = data.incidents || [];
    state.settings = data.settings || state.settings;

    if (!state.selectedRouterId && state.routers.length) {
      state.selectedRouterId = state.routers[0].id;
    }

    recordHistory(state.routers);
    renderKpis();
    renderTopology();
    renderRouterTable();
    renderChartAndInterfaces();
    renderRootCauseBanner();
    renderAlertFeed();
    hydrateSettingsForm(false);

    if (state.activeView === 'inspector') renderInspector();
    if (state.activeView === 'incidents') renderIncidentLogView();

    const now = new Date();
    $('live-clock').textContent = `LIVE ${now.toLocaleTimeString('id-ID', { hour12: false })}`;
  } catch (err) {
    console.error('Telemetry error:', err);
  }
}

async function triggerSimulation(scenario) {
  const res = await fetch('/api/simulate-incident', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ scenario }),
  });
  const data = await res.json();
  await fetchTelemetry();

  if (scenario === 'isp_down') {
    const r = state.routers.find((x) => x.name.includes('Banyumanik'));
    if (r) state.selectedRouterId = r.id;
  } else if (scenario === 'latency_spike') {
    const r = state.routers.find((x) => x.name.includes('Tembalang'));
    if (r) state.selectedRouterId = r.id;
  } else if (scenario === 'cpu_overload') {
    const r = state.routers.find((x) => x.name.includes('Genuk'));
    if (r) state.selectedRouterId = r.id;
  }

  renderTopology();
  renderRouterTable();
  renderChartAndInterfaces();

  if (data.telegram?.ok) {
    showGlobalBanner('ok', `✓ Notifikasi berhasil terkirim nyata ke Telegram (message_id #${data.telegram.message_id}). Cek HP/Telegram Anda!`);
  } else if (scenario === 'recover_all') {
    showGlobalBanner('ok', '✓ Semua router berhasil dipulihkan ke status ONLINE.');
  }
}

async function sendFleetReport() {
  showGlobalBanner('info', 'Mengirim ringkasan status seluruh router ke Telegram…');
  const res = await fetch('/api/telegram/send-report', { method: 'POST' });
  const data = await res.json();
  if (data.ok) {
    showGlobalBanner('ok', `✓ Laporan status ${state.routers.length} router terkirim ke Telegram (message_id #${data.message_id})!`);
  } else {
    showGlobalBanner('error', `✕ Gagal mengirim laporan: ${data.reason}`);
  }
}

// Event delegation
document.addEventListener('click', async (e) => {
  const viewBtn = e.target.closest('[data-view]');
  if (viewBtn) {
    switchView(viewBtn.dataset.view);
    return;
  }

  const simBtn = e.target.closest('[data-sim]');
  if (simBtn) {
    await triggerSimulation(simBtn.dataset.sim);
    return;
  }

  const inspectBtn = e.target.closest('[data-inspect-router]');
  if (inspectBtn) {
    e.stopPropagation();
    state.selectedRouterId = Number(inspectBtn.dataset.inspectRouter);
    switchView('inspector');
    return;
  }

  const delBtn = e.target.closest('[data-delete-router]');
  if (delBtn) {
    e.stopPropagation();
    const id = Number(delBtn.dataset.deleteRouter);
    await fetch(`/api/routers/${id}`, { method: 'DELETE' });
    state.history.delete(id);
    if (state.selectedRouterId === id) state.selectedRouterId = null;
    await fetchTelemetry();
    return;
  }

  const row = e.target.closest('[data-router-row]');
  if (row) {
    state.selectedRouterId = Number(row.dataset.routerRow);
    renderTopology();
    renderRouterTable();
    renderChartAndInterfaces();
    return;
  }

  const chTab = e.target.closest('.channel-tab');
  if (chTab) {
    state.activeChannel = chTab.dataset.channel;
    document.querySelectorAll('.channel-tab').forEach((btn) => {
      const active = btn.dataset.channel === state.activeChannel;
      btn.setAttribute('aria-selected', String(active));
      btn.className = active
        ? 'channel-tab rounded px-2 py-1.5 font-medium whitespace-nowrap bg-noc-panel-2 text-white cursor-pointer'
        : 'channel-tab rounded px-2 py-1.5 font-medium whitespace-nowrap text-noc-muted hover:text-white cursor-pointer';
    });
    renderAlertFeed();
    return;
  }

  const rosTab = e.target.closest('[data-ros-script]');
  if (rosTab) {
    state.rosScriptVersion = rosTab.dataset.rosScript;
    document.querySelectorAll('.ros-tab').forEach((btn) => {
      const active = btn.dataset.rosScript === state.rosScriptVersion;
      btn.className = active
        ? 'ros-tab rounded bg-noc-panel-2 px-2.5 py-1 font-mono text-xs font-semibold text-white cursor-pointer'
        : 'ros-tab rounded px-2.5 py-1 font-mono text-xs text-noc-muted hover:text-white cursor-pointer';
    });
    renderInspector();
    return;
  }

  const incFilter = e.target.closest('[data-inc-filter]');
  if (incFilter) {
    state.incidentFilter = incFilter.dataset.incFilter;
    document.querySelectorAll('.inc-filter-btn').forEach((btn) => {
      const active = btn.dataset.incFilter === state.incidentFilter;
      btn.className = active
        ? 'inc-filter-btn rounded bg-noc-panel-2 px-3 py-1.5 font-semibold text-white cursor-pointer'
        : 'inc-filter-btn rounded px-3 py-1.5 text-noc-muted hover:text-white cursor-pointer';
    });
    renderIncidentLogView();
    return;
  }

  const closeModal = e.target.closest('[data-close-modal]');
  if (closeModal) {
    $(closeModal.dataset.closeModal)?.close();
  }
});

$('global-banner-close')?.addEventListener('click', () => $('global-banner')?.classList.add('hidden'));
$('btn-send-report-top')?.addEventListener('click', sendFleetReport);
$('btn-tg-report-page')?.addEventListener('click', sendFleetReport);

$('btn-tg-test-page')?.addEventListener('click', async () => {
  showGlobalBanner('info', 'Mengirim pesan tes ke Telegram…');
  const res = await fetch('/api/telegram/test', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({}),
  });
  const data = await res.json();
  if (data.ok) showGlobalBanner('ok', `✓ Pesan tes berhasil masuk ke Telegram! (message_id #${data.message_id})`);
  else showGlobalBanner('error', `✕ Gagal kirim tes: ${data.reason}`);
});

$('inspector-router-select')?.addEventListener('change', (e) => {
  state.selectedRouterId = Number(e.target.value);
  renderInspector();
});

$('btn-copy-ros-script')?.addEventListener('click', async (e) => {
  const btn = e.currentTarget;
  const text = $('inspector-ros-code')?.textContent || '';
  try {
    await navigator.clipboard.writeText(text);
    btn.textContent = '✓ Tersalin';
    setTimeout(() => (btn.textContent = 'Salin'), 2000);
  } catch {
    btn.textContent = 'Gagal';
  }
});

$('btn-ack-incident')?.addEventListener('click', async (e) => {
  const id = e.currentTarget.dataset.incidentId;
  if (!id) return;
  await fetch(`/api/incidents/${id}/acknowledge`, { method: 'POST' });
  await fetchTelemetry();
});

// Add Router Modal
const modalAdd = $('modal-add-router');
$('btn-open-add-router')?.addEventListener('click', () => modalAdd?.showModal());
modalAdd?.addEventListener('click', (e) => {
  if (e.target === modalAdd) modalAdd.close();
});

$('form-add-router')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.currentTarget);
  const payload = {
    name: fd.get('name'),
    location: fd.get('location'),
    model: fd.get('model'),
    routeros_version: fd.get('routeros_version'),
    host: fd.get('host'),
    api_port: Number(fd.get('api_port') || 8728),
  };
  const res = await fetch('/api/routers', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  if (res.ok) {
    const data = await res.json();
    state.selectedRouterId = data.router.id;
    e.currentTarget.reset();
    modalAdd.close();
    showGlobalBanner('ok', `✓ Router ${data.router.name} berhasil ditambahkan ke peta topologi & notifikasi dikirim ke Telegram.`);
    await fetchTelemetry();
  }
});

// Custom Web -> Telegram message form
$('form-custom-tg')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const msg = $('custom-tg-msg').value.trim();
  if (!msg) return;
  showInlineBox('custom-tg-feedback', 'info', 'Mengirim pesan ke Telegram…');
  const res = await fetch('/api/telegram/send-custom', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ message: msg }),
  });
  const data = await res.json();
  if (data.ok) {
    $('custom-tg-msg').value = '';
    showInlineBox('custom-tg-feedback', 'ok', `✓ Pesan berhasil diterima Telegram! (message_id #${data.message_id})`);
  } else {
    showInlineBox('custom-tg-feedback', 'error', `✕ ${data.reason}`);
  }
});

// Telegram Detect Chat ID & Save Settings
$('btn-detect-chat-id')?.addEventListener('click', async () => {
  showInlineBox('tg-feedback', 'info', 'Mengecek chat terbaru dari Telegram Bot API…');
  const res = await fetch('/api/telegram/detect-chat-id', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ telegram_bot_token: $('s-tg-token').value.trim() }),
  });
  const data = await res.json();
  if (data.ok) {
    $('s-tg').value = data.chat_id;
    showInlineBox('tg-feedback', 'ok', `✓ Chat ID ditemukan: ${data.chat_id} (${data.label}).`);
    await fetchTelemetry();
  } else {
    showInlineBox('tg-feedback', 'error', `✕ ${data.reason}`);
  }
});

$('form-alert-settings')?.addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = {
    telegram_bot_token: $('s-tg-token').value.trim(),
    telegram_chat_id: $('s-tg').value.trim(),
    whatsapp_number: $('s-wa').value.trim(),
    cpu_threshold_pct: Number($('s-cpu').value),
    latency_threshold_ms: Number($('s-lat').value),
    packet_loss_threshold_pct: Number($('s-loss').value),
    telegram_enabled: $('s-tg-en').checked,
    whatsapp_enabled: $('s-wa-en').checked,
  };
  const res = await fetch('/api/alerts/settings', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(payload),
  });
  if (res.ok) {
    showInlineBox('tg-feedback', 'ok', '✓ Pengaturan Telegram & threshold berhasil disimpan.');
    await fetchTelemetry();
    hydrateSettingsForm(true);
  }
});

fetchTelemetry();
window.setInterval(fetchTelemetry, 1500);
