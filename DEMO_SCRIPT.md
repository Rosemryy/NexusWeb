# Panduan Demo Presentasi 5 Menit — NexusWeb (Wadhwani Foundation)

Panduan ini disusun agar demo prototipe **NexusWeb Semarang** berjalan mulus, langsung menjawab *Problem Statement* (Slide 4–6), *Persona Budi Santoso* (Slide 8–10), *Solusi & Teknologi* (Slide 13), dan *Model Bisnis Subscriptions* (Slide 17).

---

## Persiapan 2 Menit Sebelum Naik Panggung

1. Jalankan server demo lokal (tanpa perlu install PHP/MySQL):
   ```bash
   cd nexusweb-prototype
   npm run demo
   ```
2. Buka dua tab browser sebelum presentasi dimulai:
   - Tab 1: `http://127.0.0.1:8000/` *(Landing Page SaaS NexusWeb)*
   - Tab 2: `http://127.0.0.1:8000/dashboard` *(Live NOC Multi-Router Dashboard)*
3. Pastikan sebelum mulai, semua 4 router dalam status **ONLINE** (klik **Pulihkan Semua** jika sebelumnya sempat dites).

---

## Alur Demo 5 Menit (Sinkron dengan Tombol UI)

### 0:00 – 0:45 · Konteks & Masalah (Tab 1: Landing Page `/`)
- **Tunjukkan bagian Hero & Perbandingan Masalah:**
  > “Selamat pagi/siang Bapak/Ibu Juri. Seperti yang kami temukan dari wawancara lapangan dengan admin jaringan seperti Budi Santoso di Semarang, masalah terbesar saat ini bukan tidak ada alat—tapi sifatnya masih **reaktif**. Admin baru tahu internet cabang mati setelah karyawan atau pelanggan komplain.”
- **Scroll singkat ke Tabel Pesaing:**
  > “Tool lokal seperti Mikhmon fokus ke voucher, sedangkan The Dude butuh pengecekan manual. Di sisi lain, Zabbix/Domotz terlalu rumit dan mahal dalam USD untuk UKM. **NexusWeb mengisi celah tersebut**: dashboard cloud multi-router MikroTik dengan alert otomatis Telegram & WhatsApp.”
- Klik tombol merah **“Jalankan Prototipe Live →”**.

### 0:45 – 1:45 · Multi-Router Cloud & Live Bandwidth (Tab 2: `/dashboard`)
- **Tunjukkan 4 KPI atas & Tabel 4 Router Semarang (`RTR-Semarang-HQ`, `RTR-Cabang-Banyumanik`, `RTR-Gudang-Genuk`, `RTR-Kafe-Tembalang`):**
  > “Inilah tampilan harian admin jaringan di NexusWeb. Dalam satu layar, Budi bisa memantau 4 router MikroTik lintas cabang—bahkan yang masih memakai RouterOS 6 seperti di Gudang Genuk maupun RouterOS 7 di kantor pusat—tanpa membuka banyak jendela Winbox.”
- **Klik baris `RTR-Semarang-HQ`, tunjukkan Grafik Bandwidth RX/TX & 4 Interface di bawahnya:**
  > “Trafik upload dan download terpantau real-time per interface (`ether1-ISP-Utama`, `bridge-LAN`, `wlan1-Hotspot`).”

### 1:45 – 3:15 · “Aha Moment” — Simulasi Gangguan & Alert Dini Otomatis
- **Klik tombol merah `Simulasi ISP Putus` di bar atas:**
  > “Sekarang bayangkan pukul 21.00 malam, Budi sedang di luar kantor, lalu fiber ISP cabang Banyumanik tiba-tiba putus.”
- **Tunjukkan 3 perubahan seketika di layar:**
  1. Status `RTR-Cabang-Banyumanik` berubah merah **DOWN** dan KPI *Router Online* turun jadi `3 / 4`.
  2. **Banner Root-Cause Diagnosis** muncul otomatis menjelaskan *akar masalah* (`ether1-ISP-Utama no-link, gateway RTO 100%`) plus *rekomendasi tindakan* (`failover ke ether2-Backup & cek lampu LOS ONT`).
  3. Di panel kanan (**Notifikasi Otomatis**), pesan alert langsung masuk ke **Telegram Bot** (`@NexusWebAlertBot`). Klik tab **WhatsApp NOC** untuk menunjukkan alert paralel ke WhatsApp admin!
- *(Opsional jika waktu cukup)* Klik `Simulasi CPU 96%` untuk menunjukkan deteksi dini overload firewall sebelum router hang, lalu klik **Tandai Ditangani** → **Pulihkan Semua**.

### 3:15 – 4:15 · Skalabilitas: Tambah Router & Kustomisasi Threshold
- **Klik `+ Tambah Router`:**
  > “Saat UKM membuka cabang baru—misalnya di Ungaran—admin tidak perlu konfigurasi server Zabbix berhari-hari. Cukup masukkan nama, host MikroTik API, dan port `8728`.”
  - Isi cepat: `RTR-Cabang-Ungaran`, lokasi `Ungaran`, klik **Simpan & Mulai Pantau** → router langsung masuk ke daftar dan grafik live!
- **Klik `Alert Telegram & WA`:**
  > “Admin juga bisa mengatur sendiri batas toleransi CPU (85%), ping (80 ms), dan nomor WhatsApp / Chat ID Telegram tim IT.”

### 4:15 – 5:00 · Model Bisnis SaaS & Penutup
- Kembali sebentar ke bagian **Paket SaaS** di Landing Page (atau langsung tutup di dashboard):
  > “Dengan model langganan IDR mulai Rp99.000 hingga Rp249.000/bulan untuk Business NOC, satu UKM bisa menghemat jam downtime yang jauh lebih mahal daripada biaya langganannya. Prototipe ini sudah kami rancang dengan arsitektur **Laravel, Tailwind CSS, MySQL, dan MikroTik API** yang siap masuk tahap uji coba pilot bersama 5 responden awal kami di Semarang. Terima kasih.”

---

## Persiapan Q&A Juri Wadhwani (Pertanyaan yang Paling Sering Muncul)

1. **“Bagaimana cara terhubung ke MikroTik jika cabang tidak punya IP Public?”**
   - Jawab: Router cabang dihubungkan melalui tunnel aman (VPN L2TP/WireGuard/SSTP) menuju server cloud NexusWeb sehingga port API `8728` hanya terbuka di jaringan privat tunnel, bukan ke internet publik (lebih aman dan tidak butuh IP Public statis).
2. **“Apa bedanya dengan Mikhmon atau Zabbix?”**
   - Jawab: Mikhmon dibuat untuk cetak voucher hotspot, bukan early-warning multi-router. Zabbix sangat kuat tapi butuh server khusus dan engineer berpengalaman. NexusWeb fokus pada *zero-setup cloud monitoring* + diagnosis Bahasa Indonesia + notifikasi WhatsApp/Telegram yang dipakai teknisi Indonesia sehari-hari.
3. **“Angka proyeksi Tahun Ke-3 di Slide 17 (Pendapatan 450jt - Pengeluaran 180jt = 216jt) bagaimana hitungannya?”**
   - Jawab: Laba operasional sebelum pajak adalah Rp270.000.000; angka Rp216.000.000 merupakan estimasi laba bersih setelah memperhitungkan cadangan pajak & kontingensi 20% *(catatan: perbaiki keterangan di slide sebelum presentasi agar transparan).*
4. **“Apakah backend Laravel-nya sudah ada?”**
   - Jawab: Ya—struktur penuh Laravel 11 (`app/Models`, `app/Services/MikrotikApiService.php`, `app/Http/Controllers`, `database/migrations`, `resources/views/*.blade.php`) sudah siap di repositori ini; untuk demo presentasi hari ini dijalankan melalui server ringan agar bebas ketergantungan instalasi lokal.

---

## Menjalankan dengan Laravel Penuh (Jika PHP 8.2+ & Composer Sudah Terpasang)

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install && npm run build
php artisan serve
```
