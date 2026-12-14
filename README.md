# NexusWeb — Prototipe Cloud Monitoring Multi-Router MikroTik & Alert Telegram

> **Panduan Lengkap Fitur & Cara Presentasi ke Dosen dan Teman-Teman**  
> Startup: **NexusWeb (Semarang)** · Model Bisnis: **SaaS Subscriptions (IDR)**  
> Stack Arsitektur: **Laravel 11 · Blade · Tailwind CSS v4 · MySQL · MikroTik API · Telegram Bot API**

---

## 1. Apa itu NexusWeb? (Penjelasan 30 Detik untuk Pembukaan)

> *“NexusWeb adalah platform **monitoring multi-router MikroTik berbasis cloud** yang membantu admin jaringan UKM, kantor cabang, dan ISP lokal memantau banyak router sekaligus dalam satu dashboard web—dan langsung menerima **peringatan dini (early warning) otomatis ke Telegram** begitu ada gangguan, **sebelum** klien atau karyawan sempat komplain.”*

**Masalah nyata yang dipecahkan:**
- Selama ini admin jaringan masih memantau secara **reaktif**: login Winbox satu per satu, pakai script manual/The Dude yang susah di-scale, atau baru tahu internet mati setelah pelanggan komplain.
- Dengan NexusWeb, pemantauan berubah menjadi **proaktif**: 1 layar cloud + peta topologi visual + diagnosis akar masalah + notifikasi instan ke HP admin.

---

## 2. Cara Menjalankan Prototipe Sebelum Presentasi

Pastikan laptop terhubung ke internet (agar pengiriman notifikasi nyata ke Telegram berjalan lancar).

```powershell
git clone https://github.com/Rosemryy/NexusWeb.git
cd NexusWeb
npm install
npm run build
npm run demo
```

Buka di browser:
- **Landing Page (Halaman Depan SaaS):** `http://127.0.0.1:8000/`
- **Cloud NOC Dashboard (Aplikasi Utama):** `http://127.0.0.1:8000/dashboard`

*(Catatan: Jika suatu saat Anda mengedit tampilan CSS/JS, jalankan `npm run build` terlebih dahulu lalu `npm run demo`. Untuk menjalankan dengan stack Laravel penuh di Laragon/PHP 8.2+, lihat bagian 7 di bawah.)*

---

## 3. Penjelasan Lengkap Setiap Fitur (Untuk Dijelaskan ke Dosen & Teman)

### A. Halaman Landing Page (`/`)
| Bagian | Fungsinya untuk Apa? | Cara Menjelaskannya ke Dosen/Teman |
| :--- | :--- | :--- |
| **Hero + Live Mini NOC** | Menampilkan nilai utama produk + status **live** 4 router Semarang yang langsung menarik data dari `/api/telemetry` setiap 2 detik. | *“Di halaman depan pun data monitoring sudah live, bukan gambar statis—terlihat status 4 router cabang dan indikator Telegram Live.”* |
| **Diagram Arsitektur 4 Tahap** | Menjelaskan secara visual alur `Router MikroTik → Backend Cloud → Web Dashboard → Bot Telegram`. | *“Ini gambaran alur teknis sistem kami dari perangkat MikroTik di cabang hingga masuk notifikasi ke HP admin.”* |
| **Masalah vs Solusi & Tabel Pesaing** | Membandingkan NexusWeb dengan The Dude/CLI, Mikhmon/Monbil, dan Zabbix/Domotz. | *“Mikhmon fokus ke voucher, Zabbix terlalu kompleks & mahal dalam USD. NexusWeb mengisi celah untuk UKM Indonesia.”* |
| **Paket Langganan SaaS (IDR)** | Menunjukkan model monetisasi bulanan (`Starter Rp99rb`, `Business NOC Rp249rb`, `ISP Scale Rp599rb`). | *“Model bisnis kami SaaS berlangganan bulanan dalam Rupiah sesuai jumlah router.”* |

---

### B. Halaman Cloud NOC Dashboard (`/dashboard`)

Dashboard dibagi menjadi **4 menu utama** di sidebar kiri agar rapi seperti aplikasi NOC enterprise:

#### 1. Menu `Ringkasan & Topologi`
- **Panel Demo Presentasi (Bar Atas):**
  - **Untuk apa:** Tombol khusus saat demo untuk mensimulasikan gangguan jaringan nyata tanpa harus mencabut kabel router sungguhan.
  - **Isi tombol:** `Simulasi ISP Putus`, `Latency Spike`, `CPU Overload 96%`, dan `Pulihkan Semua`.
- **4 Kartu KPI:**
  - **Untuk apa:** Ringkasan cepat kesehatan seluruh jaringan (jumlah router online, total trafik RX/TX dalam Mbps, rata-rata ping & jumlah klien aktif, serta jumlah insiden aktif).
- **Peta Topologi Koneksi Multi-Router (SVG Interaktif):**
  - **Untuk apa:** Memvisualisasikan hubungan antara `NEXUSWEB CLOUD NOC` pusat ke seluruh router cabang (`Semarang-HQ`, `Banyumanik`, `Genuk`, `Tembalang`) sekaligus jalur ke `TELEGRAM`.
  - **Cara kerjanya saat gangguan:** Garis hijau mengalir otomatis berubah menjadi **merah putus-putus** jika router `DOWN` atau **kuning** jika `DEGRADED`. Setiap node bisa diklik untuk langsung mengganti grafik di bawahnya.
- **Banner Diagnosis Akar Masalah (Root-Cause):**
  - **Untuk apa:** Saat gangguan terjadi, sistem tidak cuma bilang *"router mati"*, tetapi menjelaskan **penyebabnya** (misal: `ether1-ISP-Utama no-link, gateway RTO 100%`) dan **rekomendasi tindakan** (misal: *failover ke ether2-Backup & cek lampu LOS ONT*).
- **Tabel Fleet Multi-Router + Grafik Bandwidth Live (RX/TX) + Status 4 Interface:**
  - **Untuk apa:** Melihat beban CPU, RAM, Download (RX), Upload (TX), dan ping setiap router secara real-time (polling 1,5 detik), lengkap dengan status 4 interface (`ether1-ISP-Utama`, `ether2-ISP-Backup`, `bridge-LAN`, `wlan1-Hotspot`).
- **Tombol `+ Tambah Router`:**
  - **Untuk apa:** Membuktikan sistem mendukung **multi-router dinamis**. Saat router baru ditambahkan (mis. `RTR-Cabang-Ungaran`), node langsung muncul di peta topologi, masuk tabel monitoring, dan mengirim pesan *"Router Baru Terhubung"* ke Telegram!

#### 2. Menu `Inspeksi Perangkat`
- **Untuk apa:** Melihat detail teknis 1 router secara mendalam: model hardware, versi RouterOS (v6/v7), suhu board (°C), jumlah klien aktif, progress bar CPU/RAM/Packet Loss.
- **Generator Skrip Onboarding RouterOS (v7 & v6):**
  - **Untuk apa:** Memudahkan teknisi menyambungkan MikroTik cabang ke NexusWeb **tanpa perlu IP Public**. Cukup salin skrip L2TP + user API read-only lalu tempel di *New Terminal* Winbox.

#### 3. Menu `Log Insiden & Alert`
- **Untuk apa:** Catatan riwayat audit semua insiden yang pernah terjadi (bisa difilter `Semua` / `Aktif` / `Selesai`), lengkap dengan status apakah sudah ditangani (*Acknowledge*) dan bukti ID pesan Telegram (`msg #...`).

#### 4. Menu `Integrasi Web → Telegram`
- **Untuk apa:** Pusat pengaturan koneksi ke Bot Telegram, pengaturan batas ambang (*threshold*) CPU/Ping/Packet Loss, tombol **Kirim Laporan Semua Router**, dan **Form Kirim Pesan Kustom dari Web ke Telegram** untuk pembuktian live saat presentasi!

---

## 4. Penjelasan Khusus: Bagaimana Fitur dari Web ke Telegram Bekerja?

Bagian ini hampir pasti akan ditanyakan dosen (*“Ini beneran terkirim dari web ke Telegram? Caranya gimana?”*). Berikut penjelasan yang mudah sekaligus akurat secara teknis:

### Diagram Alur Web → Telegram

```mermaid
flowchart LR
    A["Event di Web / Router\n(Gangguan / Tambah Router / Tombol Laporan)"] --> B["Backend Server NexusWeb\n(POST /api/simulate-incident atau /api/telegram/*)"]
    B --> C["Format Pesan HTML\n(Severity + Router + Akar Masalah + Rekomendasi)"]
    C --> D["HTTPS POST ke Telegram Bot API\napi.telegram.org/bot&lt;TOKEN&gt;/sendMessage"]
    D --> E["Bot Telegram (@tereshaaa_bot)\nlangsung meneruskan ke Chat ID Admin"]
    E --> F["HP / Telegram Desktop Admin\nberbunyi real-time (&lt; 2 detik)"]
```

### 5 Skenario Nyata yang Terkirim dari Web ke Telegram:
1. **Alert Gangguan Otomatis (`POST /api/simulate-incident`):** Saat klik `Simulasi ISP Putus`, `Latency Spike`, atau `CPU Overload 96%`, server menyusun pesan HTML berisi nama router, lokasi, penyebab, dan saran perbaikan lalu menembakkannya ke Telegram.
2. **Notifikasi Pemulihan (`Pulihkan Semua`):** Saat insiden selesai, Telegram menerima pesan `✅ NEXUSWEB RESOLVED · SEMUA ROUTER PULIH`.
3. **Notifikasi Router Baru (`POST /api/routers`):** Saat menambah cabang baru lewat `+ Tambah Router`, Telegram langsung mendapat notif `🆕 ROUTER BARU TERHUBUNG`.
4. **Laporan Status Seluruh Fleet (`POST /api/telegram/send-report`):** Klik tombol **Kirim Laporan ke Telegram** di pojok kanan atas → Telegram menerima ringkasan seluruh router (jumlah online, total bandwidth, ping & CPU tiap cabang).
5. **Pesan Kustom Live (`POST /api/telegram/send-custom`):** Di menu `Integrasi Web → Telegram`, ketik pesan bebas (misal menyapa dosen di kelas) lalu klik **Kirim Sekarang ke Telegram** → langsung masuk ke HP dalam 1–2 detik!

### Penjelasan Teknis Singkat (Jika Dosen Tanya Detail API):
- **Bot Token** diperoleh dari `@BotFather` dan disimpan di sisi **server** (`storage/alert-config.json` & `.env`, tidak diekspos ke browser client agar aman).
- **Deteksi Chat ID Otomatis (`POST /api/telegram/detect-chat-id`):** Backend memanggil endpoint `getUpdates` milik Telegram untuk mengambil `chat.id` numerik dari pengguna yang sudah menekan `/start` di bot.
- **Pengiriman Pesan:** Backend melakukan request `HTTPS POST` ke `https://api.telegram.org/bot<TOKEN>/sendMessage` dengan payload JSON (`chat_id`, `text`, `parse_mode: "HTML"`). Jika berhasil, Telegram membalas `ok: true` beserta `message_id` yang langsung kami tampilkan di UI sebagai bukti pengiriman (`✓ Terkirim nyata ke Telegram msg #...`).

---

## 5. Urutan Presentasi ke Dosen & Teman-Teman (5–7 Menit)

> **Tips panggung:** Buka Telegram Desktop di samping layar (atau pegang HP dengan suara notifikasi menyala) supaya dosen dan teman-teman langsung melihat/mendengar pesan masuk secara real-time!

### Menit 0:00 – 1:00 · Pembukaan di Landing Page (`/`)
1. Jelaskan masalah di lapangan: admin jaringan di UKM sering terlambat tahu internet cabang mati karena masih cek manual.
2. Tunjukkan **Live Mini NOC** di kanan atas dan scroll ke **Arsitektur 4 Tahap** untuk menjelaskan alur dari MikroTik → Web → Telegram.
3. Klik **“Jalankan Demo Interaktif →”**.

### Menit 1:00 – 2:15 · Tunjukkan Monitoring Multi-Router & Peta Topologi (`/dashboard`)
1. Arahkan kursor ke **Peta Topologi Semarang**: tunjukkan 4 cabang yang semuanya hijau (`ONLINE`) dan terhubung ke `NEXUSWEB CLOUD NOC` serta `TELEGRAM`.
2. Klik salah satu node (mis. `Semarang-HQ`) untuk menunjukkan **Grafik Bandwidth RX/TX** yang bergerak live setiap 1,5 detik dan status 4 interface di bawahnya.

### Menit 2:15 – 4:00 · Momen Utama: Simulasi Gangguan & Alert Nyata ke Telegram!
1. Katakan: *“Sekarang bayangkan malam hari admin sedang tidak di depan laptop, lalu internet cabang Banyumanik tiba-tiba putus.”*
2. Klik **`Simulasi ISP Putus`** di bar atas.
3. Tunjukkan 3 hal yang terjadi bersamaan:
   - Garis `Cabang-Banyumanik` di **Peta Topologi** berubah merah putus-putus (`DOWN`).
   - **Banner Root-Cause Diagnosis** muncul menjelaskan penyebab & langkah perbaikan.
   - **Tunjukkan Telegram Anda!** Pesan `🚨 NEXUSWEB ALERT · CRITICAL` sudah masuk lengkap dengan lokasi, akar masalah, dan rekomendasi tindakan!
4. Klik **`Pulihkan Semua`** → tunjukkan pesan `✅ SEMUA ROUTER PULIH` juga masuk ke Telegram.

### Menit 4:00 – 5:15 · Demo Interaktif Tambahan (Skalabilitas + Pesan Kustom)
1. Klik **`+ Tambah Router`** → masukkan contoh `RTR-Cabang-Tembalang2` → simpan → tunjukkan node langsung muncul di peta topologi dan notifikasi *Router Baru Terhubung* masuk ke Telegram.
2. Buka menu **`Inspeksi Perangkat`** → tunjukkan metrik hardware + **Skrip Onboarding RouterOS v7/v6** yang membuat router cabang bisa terhubung tanpa IP Public.
3. Buka menu **`Integrasi Web → Telegram`**:
   - Klik **`Kirim Laporan Semua Router`** → tunjukkan rekap status seluruh jaringan masuk ke Telegram.
   - *(Momen favorit teman sekelas!)* Ketik di kotak pesan kustom: *"Halo Pak/Bu Dosen & teman-teman, ini bukti live notifikasi dari Web NexusWeb!"* lalu klik **Kirim Sekarang ke Telegram**.

### Menit 5:15 – 6:00 · Penutup
- Tutup dengan menegaskan bahwa prototipe ini menggabungkan **monitoring visual multi-router**, **diagnosis otomatis**, dan **integrasi Telegram real-time** dengan model langganan SaaS terjangkau untuk UKM dan ISP lokal.

---

## 6. Bank Pertanyaan Dosen & Teman + Jawaban Siap Pakai

| Pertanyaan | Jawaban Singkat & Tajam |
| :--- | :--- |
| **“Kenapa pakai Telegram, bukan email saja?”** | Email sering tidak langsung dibuka saat di luar jam kerja. Teknisi IT & admin jaringan di Indonesia paling cepat merespons notifikasi instan di Telegram/WhatsApp, dan Telegram Bot API gratis, cepat (< 2 detik), serta mendukung format pesan terstruktur. |
| **“Kalau cabang tidak punya IP Public statis bagaimana?”** | Router MikroTik cabang menghubungkan diri ke server cloud NexusWeb melalui tunnel VPN privat (L2TP/SSTP/WireGuard) menggunakan skrip yang sudah kami sediakan di tab *Inspeksi Perangkat*, sehingga tidak butuh IP Public dan port API `8728` tetap aman. |
| **“Data yang tampil sekarang asli dari router atau simulasi?”** | Jujur dan percaya diri: *“Untuk demo di kelas hari ini, telemetri MikroTik menggunakan simulator di backend agar stabil saat presentasi tanpa membawa 4 router fisik, namun **integrasi pengiriman notifikasi Web → Telegram 100% asli (live)** via Telegram Bot API. Di sisi Laravel juga sudah tersedia adapter `MikrotikApiService.php` untuk koneksi RouterOS API asli.”* |
| **“Apa bedanya dengan Mikhmon atau Zabbix?”** | Mikhmon fokus ke cetak voucher hotspot, sedangkan Zabbix terlalu berat & butuh engineer khusus. NexusWeb khusus untuk pemantauan multi-router MikroTik yang simpel, berbahasa Indonesia, dengan alert Telegram siap pakai. |
| **“Kenapa di folder ada file Laravel tapi dijalankan dengan Node?”** | Struktur penuh Laravel 11 + Blade + Migration MySQL + Controller sudah kami siapkan sesuai rancangan arsitektur; server demo Node.js disertakan agar prototipe bisa dijalankan instan di laptop mana saja tanpa perlu setup server MySQL saat presentasi. |

---

## 7. Menjalankan dengan Stack Laravel Penuh (Opsional via Laragon / PHP 8.2+)

Jika ingin menjalankan versi Laravel + MySQL secara langsung:

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve
```

Pastikan variabel `TELEGRAM_BOT_TOKEN` dan `TELEGRAM_DEFAULT_CHAT_ID` terisi di file `.env`.
