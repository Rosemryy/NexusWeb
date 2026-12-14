import http from 'node:http';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const __dirname = path.dirname(fileURLToPath(import.meta.url));
const ROOT = path.resolve(__dirname, '..');
const PORT = Number(process.env.PORT || 8000);
const STORAGE_DIR = path.join(ROOT, 'storage');
const CONFIG_FILE = path.join(STORAGE_DIR, 'alert-config.json');

function loadEnvFile() {
  const envPath = path.join(ROOT, '.env');
  if (!fs.existsSync(envPath)) return {};
  const out = {};
  for (const line of fs.readFileSync(envPath, 'utf8').split(/\r?\n/)) {
    const trimmed = line.trim();
    if (!trimmed || trimmed.startsWith('#')) continue;
    const eq = trimmed.indexOf('=');
    if (eq === -1) continue;
    const key = trimmed.slice(0, eq).trim();
    const val = trimmed.slice(eq + 1).trim().replace(/^["']|["']$/g, '');
    out[key] = val;
  }
  return out;
}

const fileEnv = loadEnvFile();

function loadSavedConfig() {
  try {
    if (fs.existsSync(CONFIG_FILE)) {
      return JSON.parse(fs.readFileSync(CONFIG_FILE, 'utf8'));
    }
  } catch {
    // ignore corrupt config
  }
  return {};
}

function saveConfig(cfg) {
  try {
    fs.mkdirSync(STORAGE_DIR, { recursive: true });
    fs.writeFileSync(CONFIG_FILE, JSON.stringify(cfg, null, 2), 'utf8');
  } catch (err) {
    console.error('Gagal menyimpan konfigurasi alert:', err.message);
  }
}

function maskToken(token) {
  if (!token || token.length < 12) return token ? '••••••' : '';
  return `${token.slice(0, 8)}…${token.slice(-4)}`;
}

function escapeTgHtml(str) {
  return String(str ?? '')
    .replaceAll('&', '&amp;')
    .replaceAll('<', '&lt;')
    .replaceAll('>', '&gt;');
}

function renderBlade(viewName) {
  const layoutPath = path.join(ROOT, 'resources', 'views', 'layouts', 'app.blade.php');
  const viewPath = path.join(ROOT, 'resources', 'views', `${viewName}.blade.php`);
  let layout = fs.readFileSync(layoutPath, 'utf8');
  const view = fs.readFileSync(viewPath, 'utf8');

  const sections = {};
  for (const m of view.matchAll(/@section\('([^']+)',\s*'([^']*)'\)/g)) {
    sections[m[1]] = m[2];
  }
  for (const m of view.matchAll(/@section\('([^']+)'\)\s*([\s\S]*?)@endsection/g)) {
    sections[m[1]] = m[2].trim();
  }

  layout = layout.replace(/@yield\('([^']+)'(?:,\s*'([^']*)')?\)/g, (_, key, fallback = '') => {
    return sections[key] ?? fallback;
  });

  return layout;
}

let nextRouterId = 5;
let nextIncidentId = 1;
const savedCfg = loadSavedConfig();

const db = {
  routers: [
    {
      id: 1,
      name: 'RTR-Semarang-HQ',
      location: 'Semarang Tengah · Kantor Pusat',
      model: 'CCR2004-1G-12S+2XS',
      host: 'hq-smg.nexusweb.id',
      api_port: 8728,
      routeros_version: '7.16',
      status: 'online',
      cpu_load: 24,
      ram_usage: 38,
      temperature_c: 44,
      active_users: 86,
      latency_ms: 6,
      packet_loss: 0,
      rx_mbps: 118.4,
      tx_mbps: 44.8,
      uptime: '32d 14h 11m',
    },
    {
      id: 2,
      name: 'RTR-Cabang-Banyumanik',
      location: 'Banyumanik · Ruko Operasional',
      model: 'RB4011iGS+RM',
      host: 'bmn-smg.nexusweb.id',
      api_port: 8728,
      routeros_version: '7.15',
      status: 'online',
      cpu_load: 19,
      ram_usage: 41,
      temperature_c: 41,
      active_users: 42,
      latency_ms: 11,
      packet_loss: 0,
      rx_mbps: 64.2,
      tx_mbps: 21.5,
      uptime: '19d 08h 47m',
    },
    {
      id: 3,
      name: 'RTR-Gudang-Genuk',
      location: 'Kawasan Industri Genuk',
      model: 'RB750Gr3',
      host: 'gnk-smg.nexusweb.id',
      api_port: 8728,
      routeros_version: '6.49.15',
      status: 'online',
      cpu_load: 31,
      ram_usage: 52,
      temperature_c: 47,
      active_users: 28,
      latency_ms: 14,
      packet_loss: 0,
      rx_mbps: 38.6,
      tx_mbps: 12.9,
      uptime: '11d 03h 19m',
    },
    {
      id: 4,
      name: 'RTR-Kafe-Tembalang',
      location: 'Tembalang · Outlet Hotspot',
      model: 'hAP ax3',
      host: 'tmb-smg.nexusweb.id',
      api_port: 8728,
      routeros_version: '7.16',
      status: 'online',
      cpu_load: 16,
      ram_usage: 29,
      temperature_c: 39,
      active_users: 35,
      latency_ms: 9,
      packet_loss: 0,
      rx_mbps: 27.9,
      tx_mbps: 8.4,
      uptime: '08d 21h 05m',
    },
  ],
  incidents: [],
  settings: {
    telegram_enabled: savedCfg.telegram_enabled ?? true,
    telegram_bot_token: savedCfg.telegram_bot_token || process.env.TELEGRAM_BOT_TOKEN || fileEnv.TELEGRAM_BOT_TOKEN || '',
    telegram_chat_id: savedCfg.telegram_chat_id || process.env.TELEGRAM_DEFAULT_CHAT_ID || fileEnv.TELEGRAM_DEFAULT_CHAT_ID || '',
    whatsapp_enabled: savedCfg.whatsapp_enabled ?? true,
    whatsapp_number: savedCfg.whatsapp_number || '6281228904410',
    cpu_threshold_pct: savedCfg.cpu_threshold_pct ?? 85,
    latency_threshold_ms: savedCfg.latency_threshold_ms ?? 80,
    packet_loss_threshold_pct: savedCfg.packet_loss_threshold_pct ?? 5,
  },
};

function publicSettings() {
  const { telegram_bot_token, ...rest } = db.settings;
  return {
    ...rest,
    has_telegram_token: Boolean(telegram_bot_token),
    telegram_token_masked: maskToken(telegram_bot_token),
  };
}

async function sendTelegramMessage(htmlText, overrideToken, overrideChatId) {
  const token = (overrideToken || db.settings.telegram_bot_token || '').trim();
  const chatId = String(overrideChatId || db.settings.telegram_chat_id || '').trim();

  if (!db.settings.telegram_enabled && !overrideToken) {
    return { ok: false, skipped: true, reason: 'Notifikasi Telegram sedang dinonaktifkan.' };
  }
  if (!token) {
    return { ok: false, skipped: true, reason: 'Bot Token Telegram belum diisi.' };
  }
  if (!chatId) {
    return { ok: false, skipped: true, reason: 'Chat ID Telegram belum diisi.' };
  }
  if (!/^-?\d+$/.test(chatId) && !chatId.startsWith('@')) {
    return {
      ok: false,
      skipped: false,
      reason: `Chat ID "${chatId}" bukan angka. Klik tombol "Deteksi" setelah kirim /start ke bot Anda.`,
    };
  }

  try {
    const response = await fetch(`https://api.telegram.org/bot${encodeURIComponent(token)}/sendMessage`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        chat_id: chatId,
        text: htmlText,
        parse_mode: 'HTML',
        disable_web_page_preview: true,
      }),
      signal: AbortSignal.timeout(8000),
    });

    const data = await response.json();
    if (!response.ok || !data.ok) {
      return {
        ok: false,
        skipped: false,
        reason: data.description || `HTTP ${response.status} dari Telegram API`,
      };
    }

    return {
      ok: true,
      skipped: false,
      message_id: data.result?.message_id,
      chat_title: data.result?.chat?.title || data.result?.chat?.first_name || chatId,
    };
  } catch (err) {
    return {
      ok: false,
      skipped: false,
      reason: `Gagal menghubungi Telegram API: ${err.message}`,
    };
  }
}

async function detectTelegramChatId(inputToken) {
  const token = (inputToken || db.settings.telegram_bot_token || '').trim();
  if (!token) {
    return { ok: false, reason: 'Masukkan Bot Token dari @BotFather terlebih dahulu.' };
  }
  try {
    const response = await fetch(`https://api.telegram.org/bot${encodeURIComponent(token)}/getUpdates?limit=15`, {
      signal: AbortSignal.timeout(8000),
    });
    const data = await response.json();
    if (!response.ok || !data.ok) {
      return { ok: false, reason: data.description || 'Token Bot tidak valid.' };
    }
    const updates = Array.isArray(data.result) ? data.result : [];
    for (let i = updates.length - 1; i >= 0; i--) {
      const u = updates[i];
      const chat = u.message?.chat || u.channel_post?.chat || u.my_chat_member?.chat;
      if (chat?.id) {
        const label = chat.title || [chat.first_name, chat.last_name].filter(Boolean).join(' ') || chat.username || String(chat.id);
        return {
          ok: true,
          chat_id: String(chat.id),
          label: chat.username ? `${label} (@${chat.username})` : label,
          type: chat.type,
        };
      }
    }
    return {
      ok: false,
      reason: 'Belum ada chat terdeteksi. Buka bot Anda di Telegram, klik START (kirim /start), lalu klik Deteksi Chat ID lagi.',
    };
  } catch (err) {
    return { ok: false, reason: `Gagal menghubungi Telegram API: ${err.message}` };
  }
}

function formatIncidentTelegramHtml(incident, router) {
  const icon = incident.severity === 'critical' ? '🚨' : '⚠️';
  return [
    `${icon} <b>NEXUSWEB ALERT · ${escapeTgHtml((incident.severity || 'critical').toUpperCase())}</b>`,
    ``,
    `<b>Router:</b> ${escapeTgHtml(router.name)}`,
    `<b>Lokasi:</b> ${escapeTgHtml(router.location)}`,
    `<b>Model:</b> ${escapeTgHtml(router.model)} (ROS ${escapeTgHtml(router.routeros_version)})`,
    `<b>Waktu:</b> ${escapeTgHtml(incident.created_at_human)}`,
    ``,
    `<b>Masalah:</b> ${escapeTgHtml(incident.title)}`,
    `<b>Akar Masalah:</b> ${escapeTgHtml(incident.root_cause)}`,
    `<b>Rekomendasi:</b> ${escapeTgHtml(incident.recommendation)}`,
    ``,
    `<i>Dikirim otomatis oleh NexusWeb Cloud NOC Semarang</i>`,
  ].join('\n');
}

function formatFleetReportHtml() {
  const timeStr = new Date().toLocaleTimeString('id-ID', { hour12: false });
  const total = db.routers.length;
  const online = db.routers.filter((r) => r.status === 'online').length;
  const totalRx = db.routers.reduce((s, r) => s + (r.status === 'down' ? 0 : r.rx_mbps), 0);
  const totalTx = db.routers.reduce((s, r) => s + (r.status === 'down' ? 0 : r.tx_mbps), 0);
  const activeInc = db.incidents.filter((i) => !i.resolved_at).length;

  const lines = [
    `📊 <b>NEXUSWEB · LAPORAN STATUS JARINGAN</b>`,
    `<b>Waktu:</b> ${timeStr} WIB`,
    `<b>Ringkasan:</b> ${online}/${total} Router Online · Trafik ${(totalRx + totalTx).toFixed(1)} Mbps · ${activeInc} Insiden Aktif`,
    ``,
    ...db.routers.map((r) => {
      const icon = r.status === 'down' ? '🔴' : r.status === 'degraded' ? '🟡' : '🟢';
      const detail = r.status === 'down' ? 'DOWN (RTO 100%)' : `CPU ${r.cpu_load}% · Ping ${r.latency_ms}ms · ${r.rx_mbps}/${r.tx_mbps} Mbps`;
      return `${icon} <b>${escapeTgHtml(r.name)}</b> — ${detail}`;
    }),
    ``,
    `<i>Dikirim langsung dari Dashboard Web NexusWeb Semarang</i>`,
  ];

  return lines.join('\n');
}

function pollTelemetry(router) {
  if (router.status === 'down') {
    return {
      ...router,
      cpu_load: 0,
      ram_usage: 0,
      latency_ms: 0,
      packet_loss: 100,
      active_users: 0,
      rx_mbps: 0,
      tx_mbps: 0,
    };
  }
  const jitter = (n) => Math.round((Math.random() - 0.48) * n);
  return {
    ...router,
    cpu_load: Math.max(5, Math.min(99, router.cpu_load + jitter(5))),
    ram_usage: Math.max(15, Math.min(95, router.ram_usage + jitter(2))),
    temperature_c: Math.max(35, Math.min(72, (router.temperature_c || 42) + jitter(2))),
    active_users: Math.max(2, (router.active_users || 20) + jitter(3)),
    latency_ms: Math.max(3, router.latency_ms + jitter(4)),
    packet_loss: router.status === 'degraded' ? Math.max(5, Math.min(22, (router.packet_loss || 8) + jitter(4))) : 0,
    rx_mbps: Math.max(1.5, +(router.rx_mbps + (Math.random() - 0.48) * 9.5).toFixed(1)),
    tx_mbps: Math.max(0.6, +(router.tx_mbps + (Math.random() - 0.48) * 4.2).toFixed(1)),
  };
}

function readJson(req) {
  return new Promise((resolve) => {
    let body = '';
    req.on('data', (chunk) => (body += chunk));
    req.on('end', () => {
      try {
        resolve(body ? JSON.parse(body) : {});
      } catch {
        resolve({});
      }
    });
  });
}

function sendJson(res, data, status = 200) {
  res.writeHead(status, {
    'Content-Type': 'application/json; charset=utf-8',
    'Cache-Control': 'no-store',
  });
  res.end(JSON.stringify(data));
}

const MIME = {
  '.css': 'text/css; charset=utf-8',
  '.js': 'application/javascript; charset=utf-8',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.json': 'application/json',
};

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url || '/', `http://127.0.0.1:${PORT}`);
  const pathname = url.pathname;

  if (pathname.startsWith('/build/')) {
    const filePath = path.join(ROOT, 'public', pathname);
    if (fs.existsSync(filePath) && fs.statSync(filePath).isFile()) {
      const ext = path.extname(filePath);
      res.writeHead(200, {
        'Content-Type': MIME[ext] || 'application/octet-stream',
        'Cache-Control': 'no-store, no-cache, must-revalidate',
      });
      fs.createReadStream(filePath).pipe(res);
      return;
    }
    res.writeHead(404);
    res.end('Asset not found');
    return;
  }

  if (req.method === 'GET' && pathname === '/') {
    res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' });
    res.end(renderBlade('landing'));
    return;
  }

  if (req.method === 'GET' && pathname === '/dashboard') {
    res.writeHead(200, { 'Content-Type': 'text/html; charset=utf-8', 'Cache-Control': 'no-store' });
    res.end(renderBlade('dashboard'));
    return;
  }

  if (req.method === 'GET' && pathname === '/api/telemetry') {
    return sendJson(res, {
      timestamp: new Date().toISOString(),
      routers: db.routers.map(pollTelemetry),
      incidents: db.incidents.slice(0, 25),
      settings: publicSettings(),
    });
  }

  if (req.method === 'POST' && pathname === '/api/routers') {
    const body = await readJson(req);
    const router = {
      id: nextRouterId++,
      name: String(body.name || 'RTR-Baru').trim(),
      location: String(body.location || 'Semarang').trim(),
      model: String(body.model || 'RB750Gr3'),
      host: String(body.host || 'node.nexusweb.id').trim(),
      api_port: Number(body.api_port || 8728),
      routeros_version: String(body.routeros_version || '7.16'),
      status: 'online',
      cpu_load: 15,
      ram_usage: 28,
      temperature_c: 40,
      active_users: 14,
      latency_ms: 9,
      packet_loss: 0,
      rx_mbps: 26.4,
      tx_mbps: 9.2,
      uptime: '0d 00h 01m',
    };
    db.routers.push(router);

    if (db.settings.telegram_enabled && db.settings.telegram_bot_token && db.settings.telegram_chat_id) {
      await sendTelegramMessage(
        `🆕 <b>ROUTER BARU TERHUBUNG · NEXUSWEB</b>\n\n<b>Router:</b> ${escapeTgHtml(router.name)}\n<b>Lokasi:</b> ${escapeTgHtml(router.location)}\n<b>Model:</b> ${escapeTgHtml(router.model)} (ROS ${escapeTgHtml(router.routeros_version)})\n<b>API Host:</b> <code>${escapeTgHtml(router.host)}:${router.api_port}</code>\n\n<i>Monitoring real-time &amp; early warning aktif otomatis.</i>`
      );
    }

    return sendJson(res, { router }, 201);
  }

  const delMatch = pathname.match(/^\/api\/routers\/(\d+)$/);
  if (req.method === 'DELETE' && delMatch) {
    const id = Number(delMatch[1]);
    db.routers = db.routers.filter((r) => r.id !== id);
    return sendJson(res, { deleted: true });
  }

  if (req.method === 'POST' && pathname === '/api/simulate-incident') {
    const { scenario = 'isp_down' } = await readJson(req);

    if (scenario === 'recover_all') {
      const hadActive = db.incidents.some((inc) => !inc.resolved_at);
      db.routers = db.routers.map((r) => ({
        ...r,
        status: 'online',
        cpu_load: r.cpu_load > 80 || r.cpu_load === 0 ? 22 : r.cpu_load,
        latency_ms: r.latency_ms > 70 || r.latency_ms === 0 ? 10 : r.latency_ms,
        packet_loss: 0,
      }));
      const now = new Date().toISOString();
      db.incidents = db.incidents.map((inc) => (inc.resolved_at ? inc : { ...inc, resolved_at: now }));

      let telegram = { ok: false, skipped: true };
      if (hadActive && db.settings.telegram_enabled && db.settings.telegram_bot_token && db.settings.telegram_chat_id) {
        const timeStr = new Date().toLocaleTimeString('id-ID', { hour12: false });
        telegram = await sendTelegramMessage(
          `✅ <b>NEXUSWEB RESOLVED · SEMUA ROUTER PULIH</b>\n\nSeluruh perangkat MikroTik di fleet Semarang kembali <b>ONLINE</b> dan stabil.\n<b>Waktu:</b> ${timeStr} WIB`
        );
      }
      return sendJson(res, { status: 'recovered', telegram });
    }

    const scenarios = {
      isp_down: {
        match: 'Banyumanik',
        status: 'down',
        severity: 'critical',
        cpu_load: 0,
        latency_ms: 0,
        packet_loss: 100,
        title: 'Link ISP Utama Putus (100% Packet Loss)',
        root_cause: 'Interface ether1-ISP-Utama tidak menerima sinyal carrier (no-link). Ping gateway 103.145.22.1 RTO berturut-turut.',
        recommendation: 'Aktifkan failover ke ether2-ISP-Backup dan periksa lampu LOS merah pada ONT fiber cabang Banyumanik.',
      },
      latency_spike: {
        match: 'Tembalang',
        status: 'degraded',
        severity: 'warning',
        cpu_load: 48,
        latency_ms: 194,
        packet_loss: 11,
        title: 'Lonjakan Latency > 180 ms pada Hotspot',
        root_cause: 'Trafik upload pada bridge-Hotspot mencapai 96% kapasitas ISP sehingga antrean queue melonjak.',
        recommendation: 'Terapkan limitasi Simple Queue / PCQ pada subnet tamu dan cek pengunggah besar di Torch.',
      },
      cpu_overload: {
        match: 'Genuk',
        status: 'degraded',
        severity: 'critical',
        cpu_load: 96,
        latency_ms: 88,
        packet_loss: 8,
        title: 'CPU MikroTik RB750Gr3 Overload (96%)',
        root_cause: 'Lonjakan rule firewall filter & DNS flood dari port WAN (UDP 53) membebani prosesor router.',
        recommendation: 'Blokir akses DNS remote dari interface WAN di /ip firewall filter dan aktifkan FastTrack.',
      },
    };

    const cfg = scenarios[scenario] || scenarios.isp_down;
    const target = db.routers.find((r) => r.name.includes(cfg.match)) || db.routers[0];
    if (target) {
      target.status = cfg.status;
      target.cpu_load = cfg.cpu_load;
      target.latency_ms = cfg.latency_ms;
      target.packet_loss = cfg.packet_loss;

      const timeStr = new Date().toLocaleTimeString('id-ID', { hour12: false });
      const incident = {
        id: nextIncidentId++,
        router_id: target.id,
        router_name: target.name,
        type: scenario,
        severity: cfg.severity,
        title: cfg.title,
        root_cause: cfg.root_cause,
        recommendation: cfg.recommendation,
        notified_telegram: db.settings.telegram_enabled,
        notified_whatsapp: db.settings.whatsapp_enabled,
        telegram_delivery: { ok: false, skipped: true, reason: 'Simulasi lokal' },
        acknowledged_at: null,
        resolved_at: null,
        created_at_human: `${timeStr} WIB`,
      };

      const tgHtml = formatIncidentTelegramHtml(incident, target);
      incident.telegram_delivery = await sendTelegramMessage(tgHtml);
      db.incidents.unshift(incident);
      return sendJson(res, { incident, telegram: incident.telegram_delivery }, 201);
    }
    return sendJson(res, { error: 'No routers available' }, 400);
  }

  const ackMatch = pathname.match(/^\/api\/incidents\/(\d+)\/acknowledge$/);
  if (req.method === 'POST' && ackMatch) {
    const id = Number(ackMatch[1]);
    const inc = db.incidents.find((i) => i.id === id);
    if (inc) inc.acknowledged_at = new Date().toISOString();
    return sendJson(res, { incident: inc });
  }

  if (req.method === 'POST' && pathname === '/api/alerts/settings') {
    const body = await readJson(req);
    const nextToken = typeof body.telegram_bot_token === 'string' && body.telegram_bot_token.trim()
      ? body.telegram_bot_token.trim()
      : db.settings.telegram_bot_token;

    db.settings = {
      ...db.settings,
      telegram_enabled: Boolean(body.telegram_enabled),
      telegram_bot_token: nextToken,
      telegram_chat_id: String(body.telegram_chat_id ?? db.settings.telegram_chat_id).trim(),
      whatsapp_enabled: Boolean(body.whatsapp_enabled),
      whatsapp_number: String(body.whatsapp_number ?? db.settings.whatsapp_number).trim(),
      cpu_threshold_pct: Number(body.cpu_threshold_pct || 85),
      latency_threshold_ms: Number(body.latency_threshold_ms || 80),
      packet_loss_threshold_pct: Number(body.packet_loss_threshold_pct || 5),
    };
    saveConfig(db.settings);
    return sendJson(res, { settings: publicSettings() });
  }

  if (req.method === 'POST' && pathname === '/api/telegram/detect-chat-id') {
    const body = await readJson(req);
    const result = await detectTelegramChatId(body.telegram_bot_token);
    if (result.ok) {
      if (body.telegram_bot_token && body.telegram_bot_token.trim()) {
        db.settings.telegram_bot_token = body.telegram_bot_token.trim();
      }
      db.settings.telegram_chat_id = result.chat_id;
      saveConfig(db.settings);
    }
    return sendJson(res, result, result.ok ? 200 : 400);
  }

  if (req.method === 'POST' && pathname === '/api/telegram/test') {
    const body = await readJson(req);
    const timeStr = new Date().toLocaleTimeString('id-ID', { hour12: false });
    const html = [
      `✅ <b>NEXUSWEB · TES KONEKSI TELEGRAM BERHASIL</b>`,
      ``,
      `Bot notifikasi otomatis untuk <b>NexusWeb Cloud NOC Semarang</b> sudah terhubung.`,
      `<b>Router terpantau:</b> ${db.routers.length} perangkat MikroTik`,
      `<b>Waktu tes:</b> ${timeStr} WIB`,
      ``,
      `<i>Siap digunakan untuk presentasi prototipe!</i>`,
    ].join('\n');

    const result = await sendTelegramMessage(html, body.telegram_bot_token, body.telegram_chat_id);
    return sendJson(res, result, result.ok ? 200 : 400);
  }

  if (req.method === 'POST' && pathname === '/api/telegram/send-report') {
    const html = formatFleetReportHtml();
    const result = await sendTelegramMessage(html);
    return sendJson(res, result, result.ok ? 200 : 400);
  }

  if (req.method === 'POST' && pathname === '/api/telegram/send-custom') {
    const body = await readJson(req);
    const msg = String(body.message || '').trim();
    if (!msg) {
      return sendJson(res, { ok: false, reason: 'Isi pesan kustom tidak boleh kosong.' }, 400);
    }
    const timeStr = new Date().toLocaleTimeString('id-ID', { hour12: false });
    const html = `📢 <b>NEXUSWEB · PESAN ADMIN NOC</b>\n\n${escapeTgHtml(msg)}\n\n<i>Dikirim dari Dashboard Web · ${timeStr} WIB</i>`;
    const result = await sendTelegramMessage(html);
    return sendJson(res, result, result.ok ? 200 : 400);
  }

  res.writeHead(404);
  res.end('Not Found');
});

server.listen(PORT, '127.0.0.1', () => {
  console.log(`\n  NexusWeb v2 Prototype Server running:`);
  console.log(`  Landing Page  -> http://127.0.0.1:${PORT}/`);
  console.log(`  NOC Dashboard -> http://127.0.0.1:${PORT}/dashboard`);
  console.log(`  Telegram Live -> ${db.settings.telegram_bot_token && db.settings.telegram_chat_id ? `TERHUBUNG (Chat ID ${db.settings.telegram_chat_id})` : 'Belum dikonfigurasi'}\n`);
});
