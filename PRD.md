# PRD — Dashboard Monitoring Kualitas Udara & Gas Berbasis IoT

**ESP32 (MQ-2, PM2.5, DHT22) → MQTT → Node-RED → Laravel (PHP) di VPS Azure**

| Item | Keterangan |
|---|---|
| Nama Produk | Dashboard Monitoring Kualitas Udara & Gas Luar Ruangan |
| Versi Dokumen | **1.4** (rincian fitur ekspor Excel: data sensor, perangkat, riwayat online/offline) |
| Tanggal | 5 Desember 2026 |
| Status | **Siap dikerjakan** (sisa pertanyaan non-kritis di Bagian 23 dapat menyusul) |
| Tujuan Proyek | Tugas UAS (prototipe) **dan** dipakai sehari-hari (produksi) |
| Tim Dashboard | 1 orang (dashboard web + penarikan data ESP32 → dashboard) |
| Tim Alat | Tim terpisah (perakitan sensor + firmware ESP32) |
| Target Demo UAS | **14 Desember 2026** (**12 hari** sejak 2 Desember 2026) |
| Server | VPS **Microsoft Azure** (langganan Azure for Students) + domain sendiri (akan dibeli) |

---

## Riwayat Perubahan

| Versi | Perubahan |
|---|---|
| 1.0 | Draft awal: 5 jenis sensor (asap, suhu, kelembapan, tegangan/arus, MQ-2), server belum ditentukan. |
| 1.1 | Sensor diganti menjadi **MQ-2, PM2.5, DHT22**. Sensor tegangan/arus & sensor asap **dihapus**. Lokasi **luar ruangan**, **5–10 ESP32** (bisa bertambah), server **VPS Azure for Students**, notifikasi **Telegram + dashboard + Web Push**, hanya **monitoring**, framework **Laravel**. Threshold PM2.5 memakai kategori **ISPU (KLHK)**. Ditambah Lampiran A (dokumen untuk tim alat) & Lampiran B (checklist Azure). |
| 1.2 | Tujuan MQ-2 dikonfirmasi: **asap pembakaran DAN kebocoran gas** (aturan dibedakan jelas di Bagian 15.3). Jadwal diubah dari 4 minggu menjadi **rencana kerja ketat 12 hari (2–14 Desember 2026)** dengan pemisahan tegas fitur wajib UAS (P1) dan fitur pasca-UAS (P2/P3). |
| 1.3 | Database direvisi: pengembangan & pengujian lokal menggunakan **XAMPP (PHP 8.2.12, MySQL/MariaDB port 3307)** di laptop Windows, sedangkan produksi di VPS Azure tetap instalasi native Ubuntu menggunakan **MySQL 8.0 (`mysql-server`)** dengan swap 2 GB dan tuning ringan `innodb_buffer_pool_size`. |
| 1.4 | Fitur **ekspor Excel (XLSX) & CSV** dirinci (FR-24a–FR-24f): 3 jenis data — **data sensor**, **daftar perangkat**, **riwayat online/offline**. Rentang ≤ 24 jam memakai data mentah, > 24 jam memakai rata-rata per jam (batas Excel 1.048.576 baris). Ekspor hanya untuk **Operator & Admin**, berjalan di latar belakang (queue) dengan tautan unduh di lonceng notifikasi. Pencatatan riwayat online/offline (`device_status_logs`) naik dari P2 menjadi **P1**. |

---

## Daftar Isi

1. Ringkasan Eksekutif
2. Tujuan & Indikator Keberhasilan
3. **Review Prompt: Kesalahan, Kekurangan & Rekomendasi** ⚠️
4. Ruang Lingkup & Prioritas MVP
5. Pengguna & Hak Akses
6. Arsitektur Sistem
7. Spesifikasi Sensor
8. Kontrak Data MQTT
9. Kebutuhan Node-RED
10. Kebutuhan Fungsional Dashboard
11. Kebutuhan Non-Fungsional
12. Tech Stack
13. Rancangan Database
14. Rancangan API
15. Ambang Batas (Threshold) & Logika Alarm
16. Rancangan Halaman (UI/UX)
17. Keamanan
18. Deployment di Azure
19. Rencana Kerja 12 Hari (2 – 14 Desember 2026)
20. Kriteria Penerimaan
21. Risiko & Mitigasi
22. Perkiraan Biaya
23. Pertanyaan Terbuka (Sisa)
24. Glosarium
- **Lampiran A** — Dokumen Kesepakatan untuk Tim Alat (ESP32)
- **Lampiran B** — Checklist Setup VPS Azure

---

## 1. Ringkasan Eksekutif

Sistem ini adalah dashboard web untuk memantau **kualitas udara dan gas mudah terbakar di luar ruangan** secara real-time dari **5–10 titik ESP32** (dan bisa bertambah). Setiap ESP32 membawa 3 sensor:

| Sensor | Yang Diukur |
|---|---|
| **MQ-2** | Gas mudah terbakar & asap (LPG, propana, metana, hidrogen, asap) — perkiraan ppm |
| **PM2.5** | Partikel debu halus/asap (µg/m³) — indikator utama polusi udara |
| **DHT22** | Suhu (°C) & kelembapan (%RH) |

ESP32 mengirim data lewat internet ke **MQTT Broker (Mosquitto)** di **VPS Azure**. **Node-RED** di server yang sama mengambil dan memvalidasi data, lalu meneruskannya ke **Laravel**. Laravel menyimpan data ke **MySQL**, menentukan status (Baik/Sedang/Tidak Sehat/Bahaya), dan mengirim peringatan lewat **Telegram**, **lonceng notifikasi di dashboard**, dan **notifikasi pop-up browser/HP (Web Push)**.

**Batasan utama proyek:** dikerjakan **1 orang** dalam **kurang dari 1 bulan**, di **VM Azure for Students yang sumber dayanya kecil**. Karena itu PRD ini memilih teknologi yang **paling cepat dibangun dan paling ringan dijalankan** (lihat Bagian 3.3 dan 12).

---

## 2. Tujuan & Indikator Keberhasilan

| No | Tujuan | Indikator (KPI) |
|---|---|---|
| G1 | Menampilkan data semua titik sensor secara real-time | Data baru tampil di dashboard ≤ 10 detik setelah dikirim ESP32 |
| G2 | Memberi peringatan dini kualitas udara buruk / gas berbahaya | Notifikasi Telegram & Web Push terkirim ≤ 15 detik setelah status Bahaya terdeteksi |
| G3 | Menyimpan riwayat untuk analisis & laporan | Data mentah tersimpan 30 hari, rata-rata per jam tersimpan ≥ 1 tahun |
| G4 | Mengetahui titik sensor yang mati/terputus | Status "Offline" tampil ≤ 60 detik setelah ESP32 terputus |
| G5 | Siap didemokan untuk UAS & stabil dipakai harian | Seluruh skenario P1 di Bagian 20 lulus; server berjalan 24 jam tanpa intervensi |

---

## 3. Review Prompt: Kesalahan, Kekurangan & Rekomendasi ⚠️

### 3.1 Status Temuan dari PRD v1.0

| No | Temuan v1.0 | Status di v1.1+ |
|---|---|---|
| K1 | PHP adalah bahasa, bukan framework | ✅ Selesai — memakai **Laravel** |
| K2 | PHP tidak bisa menjadi subscriber MQTT terus-menerus | ✅ Selesai — Node-RED sebagai jembatan MQTT → HTTP API Laravel |
| K3 | Sensor asap tumpang tindih dengan MQ-2 | ✅ Selesai — sensor asap dihapus; asap terdeteksi lewat **MQ-2 + PM2.5** |
| K4 | Modul suhu & kelembapan belum disebut | ✅ Selesai — **DHT22** |
| K5 | Tegangan/arus AC atau DC belum jelas | ✅ Selesai — sensor tegangan/arus **dihapus** |
| T1–T13 | Database, threshold, notifikasi, login, payload, dll. | ✅ Sudah dimasukkan ke PRD |

### 3.2 Temuan Baru dari Jawaban Terakhir

| No | Poin | Masalah / Risiko | Rekomendasi (sudah dimasukkan ke PRD) |
|---|---|---|---|
| N1 | "jenis sensornya **PM 3.5**" | **Tidak ada standar PM3.5.** Standar yang umum: **PM1.0, PM2.5, PM10**. Kemungkinan salah ketik. | Dianggap **PM2.5**. Payload juga menyiapkan kolom PM1.0 & PM10 (boleh kosong), karena banyak modul (misal PMS5003/PMS7003) mengeluarkan ketiganya sekaligus. |
| N2 | Modul PM belum diketahui (dibuat tim alat) | Dashboard tidak bisa menunggu alat jadi, apalagi waktunya < 1 bulan. | (a) **Kontrak data dibuat duluan** dan diberikan ke tim alat (Lampiran A). (b) Dashboard dikembangkan memakai **simulator 10 ESP32 palsu** di Node-RED, sehingga tidak bergantung pada alat. |
| N3 | Dipasang di **luar ruangan** | • Kelembapan tinggi/hujan membuat **PM2.5 terbaca terlalu tinggi** (partikel menyerap air saat RH > ±85%). • DHT22 terkena matahari langsung → suhu terbaca terlalu tinggi. • Gas MQ-2 cepat tersebar angin, nilainya jarang tinggi. | • Dashboard memberi tanda **"Data PM kurang akurat (kelembapan tinggi)"** saat RH > 85%. • Rekomendasi ke tim alat: casing tahan air + **radiation shield** untuk DHT22, lubang udara terlindung untuk sensor PM. • Alarm MQ-2 memakai kenaikan terhadap **nilai dasar (baseline)**, bukan hanya angka mutlak (P2). |
| N4 | Fungsi MQ-2 di luar ruangan | MQ-2 dipakai untuk **keduanya**: deteksi **asap pembakaran** sekaligus **kebocoran gas**. Di luar ruangan gas cepat tersebar angin sehingga sensitivitas perlu diperhatikan. | Dibedakan dua alarm di Bagian 15.3: **(1) Indikasi Asap/Pembakaran** (PM2.5 tinggi + MQ-2 naik bersamaan) dan **(2) Indikasi Kebocoran Gas** (MQ-2 tinggi sementara PM2.5 normal). |
| N5 | **1 developer, 12 hari (2–14 Des)** | Waktu sangat singkat. Tidak mungkin membangun semua fitur P1 + P2 sekaligus tanpa mengorbankan kestabilan. | • **Fokus penuh pada P1** sampai selesai (target 10 Desember). Fitur P2 (Peta, Web Push, PDF, buffer Node-RED) hanya dikerjakan jika ada sisa waktu atau **setelah UAS**. • Memakai **Filament** agar CRUD, tabel, filter, ekspor, grafik, dan lonceng notifikasi langsung jadi. • Real-time memakai **polling Livewire tiap 5 detik**, bukan WebSocket. |
| N6 | **Azure for Students** | • VM gratis (seri B1s, **1 GB RAM**) **terlalu kecil** untuk MySQL + Laravel + Node-RED + Mosquitto sekaligus. • Kredit terbatas (±USD 100). • Sebagian **region dibatasi** untuk akun pelajar. | • Rekomendasi VM **minimal 2 GB RAM** (misal B1ms / B2s), ditambah **swap 2 GB** dan tuning `innodb_buffer_pool_size` (misal `256M`) pada **MySQL 8.0** agar hemat RAM. • Pasang **Budget Alert** di Azure. • Detail di Bagian 18 & Lampiran B. |
| N7 | **Fitur Auto-shutdown** VM Azure | Sering diaktifkan otomatis untuk menghemat kredit — padahal jika VM mati, **semua data sensor hilang selama VM mati**. | Auto-shutdown **harus dimatikan** karena dipakai sehari-hari. |
| N8 | ESP32 kirim langsung ke broker lewat internet | Data lewat internet publik → wajib dienkripsi & diberi password. ESP32 perlu sertifikat CA untuk TLS. | MQTT over **TLS port 8883** dengan sertifikat Let's Encrypt, akun MQTT per perangkat (Bagian 17 & Lampiran A). |
| N9 | Domain akan dibeli | Jika memakai Cloudflare sebagai DNS, **port MQTT 8883 tidak bisa lewat proxy Cloudflare (awan oranye)**. | Subdomain `mqtt.` di-set **DNS only (awan abu-abu)**. |
| N10 | Web Push di HP | Web Push **wajib HTTPS**. Di **iPhone** hanya berfungsi jika dashboard **ditambahkan ke Home Screen** (PWA, iOS 16.4+). Di Android/desktop berjalan normal. | Dashboard dibuat sebagai **PWA sederhana** (manifest + service worker). Telegram tetap menjadi kanal notifikasi utama. |
| N11 | Koneksi internet & daya ESP32 di luar ruangan | 5–10 titik luar ruangan butuh internet (WiFi/modem 4G) dan listrik stabil. **MQ-2 boros daya** (pemanas ±150 mA) sehingga tidak cocok pakai baterai saja. | Bukan tanggung jawab tim dashboard, tetapi dicatat sebagai **risiko** dan dimasukkan ke Lampiran A agar dibahas tim alat. |
| N12 | Data dari 10 perangkat cukup besar untuk VM kecil | Interval 5 detik × 10 perangkat = 172.800 baris/hari. | Interval default dinaikkan ke **10 detik** (cukup untuk pemantauan udara luar ruangan) + agregasi per jam + data mentah disimpan **30 hari**. |
| N13 | Pengembangan lokal dengan **XAMPP** | XAMPP tidak cocok & tidak aman untuk produksi VPS, tetapi praktis di laptop lokal. Port MySQL lokal menggunakan **3307** (bukan default 3306). | **Lokal (Windows):** pakai XAMPP (PHP 8.2.12, MySQL/MariaDB port `3307`, ekstensi `intl`, `zip`, `gd` aktif). **Produksi (Azure Ubuntu):** instalasi native **Nginx + PHP-FPM + MySQL 8.0** (`DB_PORT=3306`), bukan XAMPP. |

### 3.3 Keputusan Teknis Utama (Ringkas)

| Keputusan | Pilihan | Alasan |
|---|---|---|
| Framework | **Laravel** + **Filament** | Filament menyediakan panel admin, tabel, filter, ekspor, grafik, dan notifikasi siap pakai → hemat waktu ±50% |
| Real-time | **Polling 5 detik** (Livewire) | Paling mudah, tanpa server WebSocket tambahan, cukup untuk 5–10 perangkat. WebSocket (Laravel Reverb) jadi opsi upgrade |
| Database | **MySQL 8.0** (VPS Azure) / **XAMPP MySQL port 3307** (lokal) | Kompatibel 100% lewat Laravel Eloquent & Migration; cukup beda `.env` antara lokal dan produksi. Di VPS ditambah swap 2 GB + tuning memori |
| Instalasi server | **Instal langsung di Ubuntu (tanpa Docker & tanpa XAMPP)** | Paling ringan, aman, dan stabil untuk VM kecil; terintegrasi `systemd`, mudah di-debug untuk 1 orang |
| Akses editor Node-RED | **SSH tunnel** (tidak dibuka ke internet) | Paling aman dan paling sederhana |
| Threshold PM2.5 | **Kategori ISPU KLHK** | Standar resmi Indonesia → kuat untuk laporan UAS |

---

## 4. Ruang Lingkup & Prioritas MVP

### 4.1 Termasuk (In Scope)

- Setup lingkungan lokal (XAMPP) serta VPS Azure, domain, HTTPS.
- MQTT Broker Mosquitto dengan TLS, akun per perangkat, dan ACL.
- Flow Node-RED: terima, validasi, teruskan ke Laravel, buffer saat Laravel mati, **simulator perangkat**.
- Aplikasi Laravel + Filament: login & peran, dashboard real-time, peta titik sensor, riwayat & grafik, ekspor, threshold, alarm, notifikasi (Telegram, lonceng, Web Push), manajemen perangkat & pengguna.
- **Dokumen kontrak data untuk tim alat** (Lampiran A).

### 4.2 Tidak Termasuk (Out of Scope)

- Perakitan alat & firmware ESP32 (tanggung jawab tim alat).
- Kontrol perangkat dari dashboard (relay/kipas/buzzer) → Versi 2 (topic `cmd` sudah disiapkan).
- Aplikasi mobile native → cukup web responsive + PWA.
- Prediksi/machine learning.

### 4.3 Prioritas

| Prioritas | Arti | Target |
|---|---|---|
| **P1** | Wajib ada untuk demo UAS & pemakaian harian | Selesai 10 Desember 2026 |
| **P2** | Sangat disarankan, menambah nilai | Dikerjakan jika P1 selesai lebih cepat atau pasca-UAS |
| **P3** | Pengembangan berikutnya (setelah UAS) | Tidak dikerjakan sekarang |

---

## 5. Pengguna & Hak Akses

| Peran | Deskripsi | Hak Akses |
|---|---|---|
| **Admin** | Pengelola sistem (tim dashboard) | Semua fitur |
| **Operator** | Petugas pemantau | Lihat semua data, konfirmasi alarm, ekspor data |
| **Viewer** | Dosen/penguji/pihak terkait | Hanya melihat dashboard, peta, dan grafik |

---

## 6. Arsitektur Sistem

```mermaid
flowchart LR
    subgraph Lapangan["Lapangan - 5 sampai 10 titik"]
        E1["ESP32 Titik 1: MQ-2, PM2.5, DHT22"]
        E2["ESP32 Titik 2"]
        EN["ESP32 Titik N"]
    end

    subgraph Azure["VPS Azure - Ubuntu 24.04"]
        BRK["Mosquitto MQTT Broker port 8883 TLS"]
        NR["Node-RED localhost 1880"]
        API["Laravel + Filament via Nginx + PHP-FPM"]
        DB[("MySQL 8.0")]
        QW["Queue Worker"]
        SCH["Scheduler cron"]
    end

    E1 -- "MQTT TLS lewat internet" --> BRK
    E2 --> BRK
    EN --> BRK
    BRK -- "subscribe" --> NR
    NR -- "HTTP POST localhost + token" --> API
    API --> DB
    API --> QW
    SCH --> API
    QW --> TG["Telegram Bot"]
    QW --> WP["Web Push ke browser dan HP"]
    API -- "HTTPS, polling 5 detik" --> USR["Pengguna: browser atau HP"]
```

### 6.1 Alur Data

1. ESP32 membaca sensor setiap **10 detik** (bisa diatur).
2. ESP32 publish JSON ke `iot/{device_id}/telemetry` melalui TLS ke `mqtt.domainanda.com:8883`.
3. Node-RED (di VM yang sama) menerima, memvalidasi, menambah waktu server, lalu POST ke `http://127.0.0.1/api/v1/ingest/telemetry`.
4. Laravel menyimpan data, memperbarui status perangkat, mengecek threshold, dan membuat/menutup alarm.
5. Jika ada alarm, job antrian mengirim Telegram + Web Push dan membuat notifikasi lonceng di dashboard.
6. Halaman dashboard memperbarui data setiap 5 detik (polling).

### 6.2 Kenapa Topic Tidak Memakai Nama Lokasi?

Topic dibuat `iot/{device_id}/...` (tanpa nama lokasi). Lokasi, nama titik, dan koordinat peta **diatur dari dashboard**. Jadi jika alat dipindah, tim alat **tidak perlu mengubah firmware**.

---

## 7. Spesifikasi Sensor

| No | Parameter | Sensor | Satuan | Rentang Valid | Tipe | Wajib? | Catatan |
|---|---|---|---|---|---|---|---|
| 1 | Suhu | DHT22 | °C | -40 s/d 80 | Desimal (1 angka) | Ya | Akurasi ±0,5 °C; dibaca minimal tiap 2 detik |
| 2 | Kelembapan | DHT22 | %RH | 0 – 100 | Desimal (1 angka) | Ya | Akurasi ±2–5 %RH |
| 3 | PM2.5 | Modul PM (belum ditentukan) | µg/m³ | 0 – 1000 | Bilangan bulat/desimal | Ya | Parameter utama kualitas udara |
| 4 | PM1.0 | Modul PM | µg/m³ | 0 – 1000 | Bilangan | Opsional (`null` jika tidak ada) | Tersedia di PMS5003/PMS7003 |
| 5 | PM10 | Modul PM | µg/m³ | 0 – 1000 | Bilangan | Opsional (`null` jika tidak ada) | Tersedia di PMS5003/PMS7003/SDS011 |
| 6 | Gas (perkiraan) | MQ-2 | ppm | 0 – 10.000 | Bilangan bulat | Ya | Perkiraan, perlu kalibrasi |
| 7 | Gas (mentah) | MQ-2 | ADC 0–4095 | 0 – 4095 | Bilangan bulat | Ya | Untuk kalibrasi ulang di server |
| 8 | Status pemanasan MQ-2 | Firmware | true/false | — | Boolean | Ya | Alarm gas diabaikan selama pemanasan |
| 9 | Sinyal WiFi | ESP32 | dBm | -100 s/d 0 | Bilangan bulat | Ya | Diagnostik koneksi |
| 10 | Uptime | ESP32 | detik | ≥ 0 | Bilangan bulat | Ya | Mendeteksi ESP32 restart |

**Nilai turunan yang dihitung server (bukan dari sensor):**

| Nilai | Cara Hitung | Prioritas |
|---|---|---|
| Kategori ISPU PM2.5 | Rata-rata PM2.5 dibandingkan tabel ISPU (Bagian 15.1) | P1 |
| Rata-rata PM2.5 24 jam | Rata-rata bergerak 24 jam | P2 |
| Nilai indeks ISPU (0–500) | Interpolasi linear sesuai rumus ISPU | P2 |
| Heat Index ("terasa seperti") | Dari suhu & kelembapan (rumus NOAA) | P2 |
| Tanda "PM kurang akurat" | Kelembapan > 85% | P1 |

---

## 8. Kontrak Data MQTT

> Bagian ini adalah **"kesepakatan"** antara tim dashboard dan tim alat. Versi siap kirim ada di **Lampiran A**.

### 8.1 Topic

| Topic | Arah | QoS | Retain | Fungsi |
|---|---|---|---|---|
| `iot/{device_id}/telemetry` | ESP32 → Broker | 1 | Tidak | Data sensor tiap 10 detik |
| `iot/{device_id}/status` | ESP32 → Broker | 1 | **Ya** | `online` saat tersambung; `offline` dikirim otomatis oleh broker (LWT) |
| `iot/{device_id}/cmd` | Server → ESP32 | 1 | Tidak | **Disiapkan untuk v2**, belum dipakai |

`device_id` = huruf kecil, angka, dan tanda `-`, contoh: `node-01`, `node-02`, … `node-10`.

### 8.2 Payload Telemetry

```json
{
  "device_id": "node-01",
  "fw": "1.0.0",
  "ts": 1796198400,
  "seq": 1024,
  "temperature": 31.2,
  "humidity": 72.5,
  "pm1_0": 12,
  "pm2_5": 24,
  "pm10": 31,
  "gas_ppm": 150,
  "gas_raw": 880,
  "gas_warming_up": false,
  "rssi": -67,
  "uptime": 3600
}
```

**Aturan:**

1. Format **datar (tidak bertingkat)** agar mudah dibuat di ESP32 dan diproses Node-RED.
2. `ts` = Unix timestamp (detik, UTC) dari NTP. Jika NTP gagal, kirim `0` → server memakai waktu terima.
3. `seq` = nomor urut yang bertambah setiap kirim (kembali ke 0 saat restart) untuk mendeteksi data hilang/duplikat.
4. Sensor yang gagal dibaca dikirim **`null`**, **bukan `0`**.
5. Field yang tidak dimiliki modul (misal `pm1_0`) dikirim `null`.

### 8.3 Payload Status (LWT)

```json
// Dikirim ESP32 setelah tersambung (retain = true)
{ "state": "online", "fw": "1.0.0", "ip": "10.0.0.15" }

// Didaftarkan sebagai Last Will saat connect (retain = true)
{ "state": "offline" }
```

---

## 9. Kebutuhan Node-RED

| ID | Kebutuhan | Prioritas |
|---|---|---|
| NR-01 | Subscribe `iot/+/telemetry` dan `iot/+/status` ke broker lokal (`127.0.0.1:1883`) dengan akun khusus Node-RED. | P1 |
| NR-02 | Validasi: JSON valid, field wajib ada, nilai dalam rentang valid (Bagian 7). Data salah dicatat ke log & tidak diteruskan. | P1 |
| NR-03 | Mengambil `device_id` dari topic (bukan hanya dari isi payload) untuk mencegah pemalsuan. | P1 |
| NR-04 | Menambah `received_at` (waktu server) lalu POST ke Laravel dengan header `Authorization: Bearer {INGEST_TOKEN}`. | P1 |
| NR-05 | **Simulator**: flow yang mengirim data palsu untuk 10 perangkat (`sim-01` … `sim-10`), lengkap dengan skenario normal, polusi tinggi, gas tinggi, dan perangkat mati. Bisa dinyalakan/dimatikan. | P1 |
| NR-06 | Buffer & retry: jika Laravel gagal merespons, data disimpan sementara dan dikirim ulang (maks. 3x, jeda bertahap; kapasitas ± 10.000 pesan). | P2 |
| NR-07 | Flow diekspor ke `node-red/flows.json` di repositori Git. | P1 |
| NR-08 | Editor Node-RED hanya mendengarkan `127.0.0.1` + `adminAuth` aktif; diakses lewat **SSH tunnel**. | P1 |

---

## 10. Kebutuhan Fungsional Dashboard

### 10.1 Autentikasi & Pengguna

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-01 | Login email & password, logout (bawaan Filament). | P1 |
| FR-02 | Admin mengelola pengguna & peran (Admin/Operator/Viewer). | P1 |
| FR-03 | Batas percobaan login (5x gagal/menit). | P1 |
| FR-04 | Pengguna mengisi **Telegram Chat ID** dan mengaktifkan **Web Push** di halaman profil. | P1 / P2 |

### 10.2 Dashboard Utama (Real-Time)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-10 | Ringkasan atas: jumlah perangkat online/offline, jumlah alarm aktif, kualitas udara terburuk saat ini. | P1 |
| FR-11 | **Kartu per titik sensor**: nama/lokasi, PM2.5 + kategori ISPU, suhu, kelembapan, gas, status online, waktu data terakhir. | P1 |
| FR-12 | Warna kartu mengikuti status (ISPU untuk PM2.5; Normal/Waspada/Bahaya untuk parameter lain); selalu disertai **teks label**, tidak hanya warna. | P1 |
| FR-13 | Data diperbarui otomatis tiap **5 detik** tanpa refresh halaman. | P1 |
| FR-14 | Kartu perangkat offline berwarna abu-abu + keterangan "Terakhir online: … lalu". | P1 |
| FR-15 | Label "Pemanasan sensor" untuk MQ-2 dan "PM kurang akurat (kelembapan tinggi)" saat kondisi terpenuhi. | P1 |
| FR-16 | **Peta lokasi** (Leaflet + OpenStreetMap) dengan penanda berwarna sesuai kategori ISPU; klik penanda → ringkasan & tautan detail. | P2 |
| FR-17 | Halaman detail per titik: semua parameter, grafik 1 jam terakhir, info perangkat (firmware, sinyal, uptime). | P1 |

### 10.3 Riwayat, Grafik & Ekspor

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-20 | Grafik garis per parameter dengan filter perangkat & rentang waktu (1 jam, 24 jam, 7 hari, 30 hari, kustom). | P1 |
| FR-21 | Rentang > 24 jam memakai data rata-rata/min/maks per jam. | P1 |
| FR-22 | Grafik perbandingan PM2.5 antar titik dalam satu grafik. | P2 |
| FR-23 | Tabel data dengan filter & paginasi. | P1 |
| FR-24 | Ekspor **Excel (XLSX) & CSV** sesuai filter (fitur Export bawaan Filament), dirinci pada FR-24a–FR-24f di bawah. | P1 |
| FR-25 | Laporan ringkas **PDF** per periode (rata-rata, maks, jumlah jam per kategori ISPU, jumlah alarm). | P2 |

#### 10.3.1 Rincian Ekspor Excel (FR-24)

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-24a | **Ekspor data sensor** dari halaman Riwayat, dengan filter perangkat (satu/beberapa/semua) dan rentang waktu. | P1 |
| FR-24b | **Aturan rentang**: rentang **≤ 24 jam** → data mentah (`sensor_readings`); rentang **> 24 jam** → rata-rata/min/maks **per jam** (`readings_hourly`). Alasannya, batas Excel adalah **1.048.576 baris per sheet** (10 perangkat × 30 hari data mentah ≈ 2,6 juta baris). Rentang maksimal 30 hari (data mentah) / 1 tahun (per jam). | P1 |
| FR-24c | **Ekspor daftar perangkat** dari halaman Perangkat: ID perangkat, nama titik, keterangan lokasi, latitude, longitude, status, terakhir online, versi firmware, aktif/tidak. | P1 |
| FR-24d | **Ekspor riwayat online/offline** dari halaman Riwayat Status Perangkat: perangkat, nama titik, status, waktu perubahan, dan **durasi** status tersebut, dengan filter perangkat & rentang waktu. | P1 |
| FR-24e | **Format file**: XLSX (utama) dan CSV. Judul kolom berbahasa Indonesia **beserta satuan** (misal "PM2.5 (µg/m³)", "Suhu (°C)"). Waktu dikonversi dari UTC ke zona waktu tampilan (default WIB) dan judul kolom mencantumkan zonanya. Nama file memuat jenis data & tanggal, misal `data-sensor_2026-12-01_2026-12-07.xlsx`. | P1 |
| FR-24f | **Hak akses & cara kerja**: tombol ekspor hanya tampil untuk **Operator & Admin** (Viewer tidak bisa ekspor). Ekspor diproses di latar belakang (**queue**); setelah selesai muncul **notifikasi lonceng dengan tombol Unduh**. File ekspor dihapus otomatis setelah 7 hari. | P1 |

**Catatan teknis ekspor:**
- Memakai Export Action bawaan Filament (tanpa paket tambahan) → butuh tabel `exports` & `job_batches` dan **queue worker aktif** (lokal: `php artisan queue:work`; produksi: Supervisor).
- Karena FR-24d membutuhkan data riwayat status, **pencatatan `device_status_logs` (FR-43) menjadi P1** (dicatat otomatis setiap status berubah). Halaman tampilannya cukup tabel sederhana dengan filter.

### 10.4 Alarm & Notifikasi

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-30 | Alarm otomatis saat nilai melewati threshold, dan tertutup otomatis saat normal (histeresis). | P1 |
| FR-31 | Halaman alarm: tab **Aktif** & **Riwayat** (perangkat, parameter, level, nilai, mulai, selesai, durasi). | P1 |
| FR-32 | Operator/Admin bisa **konfirmasi (acknowledge)** alarm + catatan. | P1 |
| FR-33 | **Telegram**: pesan ke grup/chat yang didaftarkan, berisi lokasi, parameter, nilai, level, waktu, dan tautan ke dashboard. | P1 |
| FR-34 | **Lonceng notifikasi** di dashboard (database notifications Filament) + **bunyi alarm** saat ada alarm Bahaya baru. | P1 |
| FR-35 | **Web Push**: pop-up notifikasi di browser/HP walau dashboard tidak dibuka. | P2 |
| FR-36 | Notifikasi perangkat **offline** (> 60 detik) dan saat **kembali online**. | P1 |
| FR-37 | Anti-spam: notifikasi sama tidak diulang dalam 10 menit, kecuali level naik. | P1 |
| FR-38 | Ringkasan harian kualitas udara via Telegram (misal jam 07.00). | P3 |

### 10.5 Manajemen Perangkat

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-40 | CRUD perangkat: `device_id`, nama titik, alamat/keterangan lokasi, **latitude & longitude**, status aktif. | P1 |
| FR-41 | Saat perangkat ditambahkan, sistem **membuat akun MQTT** (username = `device_id`, password acak) dan menampilkannya **sekali** untuk diberikan ke tim alat. | P2 (P1: dibuat manual lewat perintah `mosquitto_passwd`) |
| FR-42 | Daftar "perangkat tidak dikenal" (mengirim data tapi belum terdaftar). | P2 |
| FR-43 | Riwayat online/offline per perangkat (tabel + filter + ekspor, lihat FR-24d). | **P1** (naik dari P2 di v1.4) |

### 10.6 Pengaturan

| ID | Kebutuhan | Prioritas |
|---|---|---|
| FR-50 | Admin mengubah threshold (global, bisa ditimpa per perangkat). | P1 |
| FR-51 | Pengaturan Telegram (token bot, chat ID grup) + tombol **"Kirim pesan tes"**. | P1 |
| FR-52 | Masa simpan data mentah (default 30 hari). | P2 |
| FR-53 | Zona waktu tampilan (default sesuai lokasi: WIB/WITA/WIT). | P1 |
| FR-54 | Log aktivitas admin (ubah threshold, perangkat, pengguna, konfirmasi alarm). | P2 |
| FR-55 | Halaman publik tanpa login yang menampilkan kualitas udara (hanya baca). | P3 |

---

## 11. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
|---|---|---|
| NFR-01 | Performa | Data tampil ≤ 10 detik sejak dikirim; dashboard termuat ≤ 3 detik; grafik 30 hari ≤ 3 detik. |
| NFR-02 | Kapasitas | Menangani **minimal 20 perangkat** pada interval 10 detik (2 pesan/detik) di VM 2 GB RAM. |
| NFR-03 | Skalabilitas | Menambah perangkat cukup dari dashboard + akun MQTT, **tanpa mengubah kode**. |
| NFR-04 | Ketersediaan | Semua layanan berjalan otomatis setelah VM restart (systemd/Supervisor). |
| NFR-05 | Keandalan | Laravel restart singkat tidak menyebabkan data hilang (buffer Node-RED — P2). |
| NFR-06 | Kompatibilitas | Chrome, Edge, Firefox, Safari terbaru; tampilan rapi mulai lebar 360px (HP). |
| NFR-07 | Bahasa | Antarmuka Bahasa Indonesia. |
| NFR-08 | Pemeliharaan | Kode di Git, ada README instalasi (termasuk setup lokal XAMPP & produksi Azure), `.env.example`, migration & seeder. |
| NFR-09 | Backup | Dump database otomatis harian (simpan 7 hari) + diunduh berkala ke laptop/Google Drive. |
| NFR-10 | Sumber daya | Total pemakaian RAM normal ≤ 1,5 GB (agar aman di VM 2 GB). |

---

## 12. Tech Stack

| Lapisan | Teknologi | Keterangan |
|---|---|---|
| Lingkungan Lokal (Dev) | **XAMPP (Windows)** — PHP **8.2.12**, MySQL/MariaDB port **`3307`** | Hanya untuk pengembangan & pengujian di laptop; ekstensi `intl`, `zip`, `gd` aktif |
| Server Produksi | **Azure VM, Ubuntu Server 24.04 LTS** | Min. 2 GB RAM + swap 2 GB (lihat Bagian 18) |
| Web server (Produksi) | **Nginx** + **PHP-FPM 8.2+/8.3+** | |
| Framework | **Laravel** (versi stabil terbaru) | |
| Panel & UI | **Filament** (versi stabil terbaru) + Livewire + Tailwind | Tabel, form, filter, ekspor, widget grafik, lonceng notifikasi |
| Grafik | Chart.js (bawaan widget Filament) | ApexCharts opsional |
| Peta | **Leaflet** + OpenStreetMap | Gratis, tanpa API key |
| Database (Produksi) | **MySQL 8.0 (`mysql-server`)** | Port `3306` (`127.0.0.1`), collation `utf8mb4_unicode_ci`, tuning `innodb_buffer_pool_size` agar hemat RAM |
| Queue | Driver `database` | Tanpa Redis agar hemat RAM |
| MQTT Broker | **Eclipse Mosquitto 2.x** | TLS 8883 (publik), 1883 hanya `127.0.0.1` |
| Integrasi | **Node-RED 4.x** | Node.js LTS |
| Notifikasi | Telegram Bot API; `laravel-notification-channels/webpush` (Web Push/VAPID) | |
| Ekspor | Export Action Filament (CSV/XLSX); `barryvdh/laravel-dompdf` (PDF, P2) | |
| SSL | **Let's Encrypt (Certbot)** | Untuk web **dan** Mosquitto |
| Process manager | systemd + **Supervisor** (queue worker) + cron (scheduler) | |
| Version control | Git (GitHub) | |

> **Catatan versi:** Selalu cek dokumentasi resmi Laravel & Filament untuk versi terbaru saat mulai coding, karena cara instalasi bisa berubah antar versi.

---

## 13. Rancangan Database

### 13.1 Diagram Relasi

```mermaid
erDiagram
    USERS ||--o{ ALARMS : "acknowledges"
    USERS ||--o{ PUSH_SUBSCRIPTIONS : "has"
    DEVICES ||--o{ SENSOR_READINGS : "sends"
    DEVICES ||--o{ READINGS_HOURLY : "aggregated into"
    DEVICES ||--o{ ALARMS : "triggers"
    DEVICES ||--o{ DEVICE_STATUS_LOGS : "logs"
    DEVICES ||--o{ THRESHOLDS : "overrides"
```

### 13.2 Tabel

**`users`** — `id`, `name`, `email`, `password`, `role` (`admin`/`operator`/`viewer`), `telegram_chat_id` (null), `is_active`, `timestamps`

**`devices`**

| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | BIGINT PK | |
| `device_id` | VARCHAR(50) unik | Sama dengan di MQTT, misal `node-01` |
| `name` | VARCHAR | Nama titik, misal "Gerbang Utara" |
| `location_note` | VARCHAR, null | Alamat/keterangan |
| `latitude`, `longitude` | DECIMAL(10,7), null | Untuk peta |
| `fw_version`, `ip_address` | VARCHAR, null | Diisi otomatis dari payload status |
| `status` | ENUM `online`/`offline`/`unknown` | |
| `last_seen_at` | DATETIME, null | |
| `last_reading_id` | BIGINT, null | Mempercepat dashboard (tidak perlu cari data terakhir) |
| `is_active` | BOOLEAN | |

**`sensor_readings`** (tabel terbesar)

| Kolom | Tipe |
|---|---|
| `id` | BIGINT PK |
| `device_id` | FK → devices.id |
| `temperature` | DECIMAL(5,2) null |
| `humidity` | DECIMAL(5,2) null |
| `pm1_0` | DECIMAL(6,1) null |
| `pm2_5` | DECIMAL(6,1) null |
| `pm10` | DECIMAL(6,1) null |
| `gas_ppm` | INT null |
| `gas_raw` | SMALLINT null |
| `gas_warming_up` | BOOLEAN |
| `rssi` | SMALLINT null |
| `uptime` | INT null |
| `seq` | INT null |
| `recorded_at` | DATETIME (waktu perangkat/UTC) |
| `received_at` | DATETIME (waktu server/UTC) |

Index: `(device_id, recorded_at)`.

**`readings_hourly`** — `device_id`, `hour_start`, `avg/min/max` untuk temperature, humidity, pm2_5, pm10, gas_ppm, `samples_count`. Unik `(device_id, hour_start)`.

**`thresholds`** — `id`, `device_id` (null = global), `parameter`, `warn_min`, `warn_max`, `crit_min`, `crit_max`, `hysteresis`, `min_duration_sec`, `is_enabled`

**`alarms`** — `id`, `device_id`, `parameter` (`pm2_5`/`gas`/`temperature`/`humidity`/`smoke_indication`/`offline`), `level` (`warning`/`critical`), `trigger_value`, `peak_value`, `message`, `started_at`, `ended_at` (null = aktif), `acknowledged_by`, `acknowledged_at`, `ack_note`, `last_notified_at`

**`device_status_logs`** — `id`, `device_id`, `status`, `changed_at`

**`notifications`** — tabel bawaan Laravel (untuk lonceng Filament)

**`push_subscriptions`** — tabel dari paket Web Push

**`notification_logs`** — `id`, `alarm_id`, `channel`, `recipient`, `status`, `error`, `sent_at`

**`settings`** — `key`, `value`

**`activity_logs`** (P2) — `id`, `user_id`, `action`, `subject_type`, `subject_id`, `old_values`, `new_values`, `created_at`

### 13.3 Volume & Retensi Data

| Skenario | Baris per hari | Baris per 30 hari | Perkiraan ukuran |
|---|---|---|---|
| 10 perangkat, interval 10 detik | 86.400 | ± 2,6 juta | ± 300–500 MB |
| 20 perangkat, interval 10 detik | 172.800 | ± 5,2 juta | ± 0,6–1 GB |

| Data | Masa Simpan | Mekanisme |
|---|---|---|
| `sensor_readings` | **30 hari** (bisa diatur) | Scheduler harian hapus bertahap (per 10.000 baris) |
| `readings_hourly` | ≥ 1 tahun | Scheduler setiap jam (menit ke-5) |
| `alarms`, log | Permanen | — |

---

## 14. Rancangan API

### 14.1 API Ingest (dipanggil Node-RED, hanya dari `127.0.0.1`)

| Method | Endpoint | Fungsi |
|---|---|---|
| POST | `/api/v1/ingest/telemetry` | Simpan data sensor (satu objek atau array) |
| POST | `/api/v1/ingest/status` | Update online/offline |

- Autentikasi: `Authorization: Bearer {INGEST_TOKEN}` (Laravel Sanctum).
- Respons: `201` berhasil; `401` token salah; `404` device belum terdaftar; `422` validasi gagal.
- Nginx membatasi endpoint `/api/v1/ingest/*` hanya untuk `127.0.0.1`.

### 14.2 Data untuk Dashboard

Karena memakai Filament + Livewire, halaman dashboard **mengambil data langsung dari server lewat komponen Livewire** (tidak perlu API terpisah). API JSON publik tambahan (misal untuk aplikasi lain) masuk P3.

---

## 15. Ambang Batas (Threshold) & Logika Alarm

### 15.1 PM2.5 — Kategori ISPU (KLHK, Permen LHK No. P.14/2020)

| Kategori | Nilai ISPU | PM2.5 (µg/m³) | Warna | Level Alarm |
|---|---|---|---|---|
| **Baik** | 0 – 50 | 0 – 15,5 | 🟢 Hijau | — |
| **Sedang** | 51 – 100 | 15,6 – 55,4 | 🔵 Biru | — |
| **Tidak Sehat** | 101 – 200 | 55,5 – 150,4 | 🟡 Kuning | **Waspada** |
| **Sangat Tidak Sehat** | 201 – 300 | 150,5 – 250,4 | 🔴 Merah | **Bahaya** |
| **Berbahaya** | > 300 | > 250,4 | ⚫ Hitam | **Bahaya** |

> Secara resmi ISPU PM2.5 dihitung dari **rata-rata 24 jam**. Dashboard menampilkan:
> - **Nilai real-time** = indikasi (diberi label "indikatif"),
> - **Alarm** dihitung dari **rata-rata bergerak 15 menit** agar tidak terpicu lonjakan sesaat (misal asap kendaraan lewat),
> - **Rata-rata 24 jam** sebagai nilai ISPU yang mendekati standar (P2).
>
> Mohon **cek ulang tabel di atas dengan dokumen resmi** sebelum dipakai di laporan UAS.

### 15.2 Parameter Lain (Default, Bisa Diubah)

| Parameter | Normal | Waspada | Bahaya | Catatan |
|---|---|---|---|---|
| Gas MQ-2 | < 300 ppm | 300 – 1.000 ppm | > 1.000 ppm | Perkiraan; diabaikan saat `gas_warming_up = true`. P2: alarm jika naik > 3× baseline |
| Suhu (luar ruangan) | ≤ 35 °C | > 35 °C | > 40 °C | Sesuaikan iklim lokasi |
| Kelembapan | Ditampilkan saja | — | — | **Alarm nonaktif** default (luar ruangan wajar 60–95%). RH > 85% → tanda "PM kurang akurat" |
| Perangkat | Online | — | Offline > 60 detik | Dari LWT broker + cek `last_seen_at` tiap menit |
| Sensor tidak terbaca | — | Nilai `null` > 2 menit | — | Pesan "Sensor X tidak terbaca" |

### 15.3 Aturan Deteksi Gabungan: Kebocoran Gas vs Asap/Pembakaran (P1)

Karena MQ-2 digunakan untuk mendeteksi **keduanya** (asap pembakaran dan kebocoran gas), sistem menggabungkan pembacaan **MQ-2** dan **PM2.5** agar jenis peringatan di dashboard dan Telegram lebih informatif:

| Kondisi | Jenis Alarm | Level | Penjelasan |
|---|---|---|---|
| **MQ-2 tinggi** (≥ 300 ppm Waspada / ≥ 1.000 ppm Bahaya) **DAN PM2.5 normal** (< 55,5 µg/m³) | **Indikasi Kebocoran Gas** | Waspada / Bahaya | Gas mudah terbakar terdeteksi tanpa peningkatan partikel asap yang berarti |
| **MQ-2 naik** (≥ 300 ppm atau ≥ 2× baseline) **DAN PM2.5 tinggi** (≥ 150,5 µg/m³) | **Indikasi Asap / Pembakaran** | **Bahaya** | Kombinasi partikel asap halus dan gas hasil pembakaran |
| **PM2.5 tinggi saja** (MQ-2 normal) | **Polusi Udara / Debu Halus** | Sesuai kategori ISPU | Kemungkinan debu, kabut asap jarak jauh, atau polusi kendaraan |

> **Catatan:** Untuk indikasi kebocoran gas level **Bahaya** (> 1.000 ppm), alarm dibuat **tanpa jeda 60 detik** agar peringatan cepat sampai (tetap diabaikan jika `gas_warming_up = true`).

### 15.4 Aturan Logika Alarm

1. **Durasi minimum** (default 60 detik untuk Waspada) sebelum alarm dibuat.
2. **Histeresis**: alarm selesai jika nilai turun di bawah batas dikurangi histeresis (misal PM2.5: 5 µg/m³; suhu: 1 °C).
3. **Satu alarm aktif** per parameter per perangkat; jika level naik → alarm diperbarui & notifikasi dikirim lagi.
4. **Anti-spam** 10 menit untuk notifikasi yang sama.

---

## 16. Rancangan Halaman (UI/UX)

| Halaman | Isi | Peran |
|---|---|---|
| Login | Email & password | Semua |
| **Dashboard** | Ringkasan, kartu per titik (polling 5 detik), alarm aktif, peta mini (P2) | Semua |
| **Peta** (P2) | Peta penuh, penanda berwarna ISPU | Semua |
| **Detail Titik** | Semua parameter, grafik 1 jam, info perangkat | Semua |
| **Riwayat** | Filter, grafik, tabel, ekspor Excel/CSV data sensor | Semua (ekspor: Operator/Admin) |
| **Riwayat Status Perangkat** | Tabel online/offline + durasi, filter, ekspor Excel/CSV | Semua (ekspor: Operator/Admin) |
| **Alarm** | Aktif & riwayat, tombol konfirmasi | Semua (konfirmasi: Operator/Admin) |
| **Perangkat** | CRUD + koordinat, ekspor Excel/CSV daftar perangkat | Admin (ekspor: Operator/Admin) |
| **Threshold** | Global & per perangkat | Admin |
| **Pengaturan Notifikasi** | Telegram + kirim tes | Admin |
| **Pengguna** | CRUD + peran | Admin |
| **Profil** | Password, Telegram Chat ID, aktifkan Web Push | Semua |

**Pedoman:**
- Mobile-first; layout Filament sudah responsif.
- Warna ISPU konsisten di kartu, grafik, dan peta + label teks.
- Indikator "Diperbarui X detik lalu" di setiap kartu.
- PWA: ikon aplikasi + bisa "Tambahkan ke Layar Utama" (dibutuhkan Web Push di iPhone).

---

## 17. Keamanan

| No | Area | Kebutuhan |
|---|---|---|
| S1 | Azure NSG (firewall) | Inbound hanya: **22** (SSH, **dibatasi IP Anda** bila memungkinkan), **80**, **443**, **8883**. Port 1883, 1880, 3306 **tidak dibuka**. |
| S2 | SSH | Login dengan **SSH key**, password login dimatikan; aktifkan `ufw` + `fail2ban`. |
| S3 | MQTT | `allow_anonymous false`; akun per perangkat (username = `device_id`); akun terpisah untuk Node-RED. |
| S4 | MQTT ACL | `pattern write iot/%u/#` dan `pattern read iot/%u/cmd` → perangkat hanya bisa menulis ke topiknya sendiri. Node-RED boleh `read iot/#`. |
| S5 | MQTT TLS | Listener 8883 memakai sertifikat Let's Encrypt `mqtt.domain`; listener 1883 hanya `127.0.0.1`. Certbot **deploy hook** me-reload Mosquitto setiap sertifikat diperpanjang. |
| S6 | Web | HTTPS wajib, CSRF, password hash (bcrypt), rate limit login, `APP_DEBUG=false` di produksi. |
| S7 | Otorisasi | Policy Laravel/Filament per peran. |
| S8 | Ingest API | Token Bearer + hanya dari `127.0.0.1`. |
| S9 | Node-RED | Bind `127.0.0.1`, `adminAuth` aktif, akses via SSH tunnel: `ssh -L 1880:127.0.0.1:1880 user@ip-vps`. |
| S10 | Rahasia | Semua password/token di `.env` & credential Node-RED; **tidak di-commit** ke Git. |

---

## 18. Deployment di Azure

### 18.1 Rekomendasi Ukuran VM

| Pilihan | Spesifikasi | Cocok untuk | Catatan |
|---|---|---|---|
| B1s (biasanya gratis untuk pelajar) | 1 vCPU, **1 GB RAM** | Hanya uji coba | **Tidak disarankan** — wajib swap 2 GB, MySQL 8.0 & Node-RED sangat berisiko kehabisan memori |
| **B1ms** ✅ | 1 vCPU, **2 GB RAM** | **Rekomendasi** (UAS + harian 5–10 perangkat) | Wajib tambah **swap 2 GB** + tuning `innodb_buffer_pool_size=256M` untuk MySQL 8.0; biaya dipotong dari kredit |
| B2s | 2 vCPU, 4 GB RAM | Jika perangkat > 20 atau terasa lambat | Kredit lebih cepat habis |

> Ukuran VM bisa dinaikkan/diturunkan nanti (Resize) tanpa instal ulang.

### 18.2 Pengaturan Azure Penting

- **Region**: pilih yang dekat (misal Southeast Asia/Indonesia Central) **dan diizinkan** untuk akun pelajar (jika muncul error kebijakan region, coba region lain).
- **IP Publik: Static**, agar DNS domain tidak rusak saat VM restart.
- **Auto-shutdown: MATI** (lihat N7).
- **Budget alert** di Cost Management (misal peringatan saat pemakaian 50% & 80% kredit).
- **Disk**: Standard SSD 30–64 GB.

### 18.3 Domain & DNS

| Subdomain | Arah ke | Fungsi |
|---|---|---|
| `dashboard.domainanda.com` (atau domain utama) | IP publik VM | Dashboard (HTTPS) |
| `mqtt.domainanda.com` | IP publik VM | Broker MQTT TLS (jika pakai Cloudflare: **DNS only**) |

Domain murah untuk proyek pelajar: misal `.my.id` / `.web.id` (puluhan ribu rupiah/tahun) atau `.com`.

### 18.4 Layanan yang Selalu Berjalan

| Layanan | Dijalankan oleh |
|---|---|
| Nginx, PHP-FPM, MySQL 8.0, Mosquitto | systemd |
| Node-RED | systemd (script instal resmi Node-RED) |
| `php artisan queue:work` | Supervisor |
| `php artisan schedule:run` | cron tiap menit |
| Perpanjangan SSL | Certbot timer (otomatis) |

Langkah detail ada di **Lampiran B**.

---

## 19. Rencana Kerja 12 Hari (2 – 14 Desember 2026)

Karena waktu sampai demo UAS hanya **12 hari** dan dikerjakan **1 orang**, jadwal ini difokuskan ketat pada **fitur P1 (wajib UAS)**. Fitur **P2** (Peta Leaflet, Web Push + PWA, ekspor PDF, buffer Node-RED) hanya dikerjakan jika P1 selesai sebelum 11 Desember, atau dilanjutkan **setelah UAS** untuk fase pemakaian harian.

```mermaid
flowchart LR
    H1["2-4 Des: Server Azure, Mosquitto TLS, Node-RED, Laravel, Ingest, Simulator"] --> H2["5-6 Des: Dashboard Real-Time, Perangkat, Status Online/Offline"]
    H2 --> H3["7-8 Des: Riwayat, Grafik, Ekspor CSV + Uji 1 ESP32 Asli"]
    H3 --> H4["9-10 Des: Threshold, Alarm Gas & Asap, Telegram, Lonceng"]
    H4 --> H5["11-13 Des: Integrasi Semua ESP32, Pengujian, Freeze Kode, Materi Demo"]
    H5 --> H6["14 Des: Demo UAS"]
```

| Tanggal | Hari ke- | Pekerjaan Utama | Target Selesai (Milestone) |
|---|---|---|---|
| **2 Des** | 1 | **Kirim Lampiran A ke tim alat** hari ini juga. Beli domain. Buat VM Azure (B1ms, IP statis, auto-shutdown mati). Instal Nginx, PHP, MySQL 8.0, Mosquitto (TLS + akun + ACL), Node-RED. | Broker `mqtts://mqtt.domain:8883` aktif & bisa dites |
| **3–4 Des** | 2–3 | Setup proyek Laravel + Filament di lokal (XAMPP port 3307), migration & seeder, login & 3 peran, API ingest (`/api/v1/ingest/*`), flow Node-RED + **simulator 10 perangkat**. | ✅ **Data simulator masuk & tersimpan di database** |
| **5–6 Des** | 4–5 | Dashboard utama (ringkasan, kartu 10 titik, warna ISPU, tanda kelembapan tinggi, polling 5 detik), CRUD perangkat, deteksi online/offline (LWT + scheduler), halaman detail titik. | ✅ **Dashboard real-time bisa didemokan** |
| **7–8 Des** | 6–7 | Halaman Riwayat: grafik garis, agregasi per jam (scheduler), tabel data, ekspor CSV/Excel. **Uji coba dengan 1 ESP32 asli dari tim alat.** | ✅ **Alat asli pertama berhasil kirim data ke dashboard** |
| **9–10 Des** | 8–9 | Halaman Threshold, mesin alarm (ISPU, **Kebocoran Gas**, **Asap/Pembakaran**, Offline), halaman Alarm + konfirmasi, notifikasi **Telegram** + **lonceng & bunyi** di dashboard. | ✅ **Semua fitur P1 selesai** |
| **11 Des** | 10 | Integrasi seluruh ESP32 asli yang sudah siap, perbaikan bug, retensi data & backup harian, keamanan dasar (firewall, ACL). *(Jika sempat: tambah Peta Leaflet atau Web Push).* | Sistem stabil dengan alat asli |
| **12 Des** | 11 | Pengujian menyeluruh semua skenario P1 (Bagian 20), uji restart VM (AC-13), biarkan berjalan 24 jam nonstop untuk cek kestabilan RAM/disk. | Semua tes P1 lulus |
| **13 Des** | 12 | **Freeze kode** (tidak boleh tambah fitur baru!). Rapikan README, dokumentasi arsitektur, slide presentasi, dan siapkan skenario demo (termasuk cadangan simulator jika WiFi kampus bermasalah). | ✅ **Siap demo UAS** |
| **14 Des** | **Hari H** | **Demo UAS** 🎉 | — |

**Aturan ketat 12 hari:**
1. **Hari 1 wajib kirim Lampiran A** ke tim alat agar format data tidak meleset di hari terakhir.
2. **Jangan tunda uji ESP32 asli** lewat tanggal 8 Desember — masalah koneksi TLS/sertifikat paling sering makan waktu di sini.
3. **Tanggal 13 Desember adalah freeze kode** — jangan mengubah fitur besar sehari sebelum demo agar tidak muncul bug mendadak.
4. **Siapkan simulator sebagai cadangan saat demo** jika internet/alat di ruang ujian tiba-tiba bermasalah.
5. **Pasca-UAS (setelah 14 Desember):** lanjutkan P2 (Peta Leaflet, Web Push + PWA, ekspor PDF, buffer Node-RED, audit log) untuk pemakaian harian jangka panjang.

---

## 20. Kriteria Penerimaan

| No | Skenario | Hasil yang Diharapkan | Prioritas |
|---|---|---|---|
| AC-01 | Simulator mengirim data 10 perangkat | Semua kartu terisi & berubah tiap ≤ 10 detik tanpa refresh | P1 |
| AC-02 | ESP32 asli kirim via TLS 8883 dengan akun yang benar | Data masuk ke dashboard | P1 |
| AC-03 | Client MQTT tanpa password / akun salah / port 1883 dari internet | Ditolak / tidak bisa tersambung | P1 |
| AC-04 | Perangkat `node-01` mencoba publish ke `iot/node-02/telemetry` | Ditolak ACL | P1 |
| AC-05 | PM2.5 rata-rata 15 menit naik ke 60 µg/m³ | Kartu kuning "Tidak Sehat", alarm Waspada, Telegram + lonceng | P1 |
| AC-06 | PM2.5 naik ke 160 µg/m³ | Alarm naik ke Bahaya, notifikasi terkirim ulang, bunyi alarm di dashboard | P1 |
| AC-07 | Gas tinggi saat `gas_warming_up = true` | Tidak ada alarm | P1 |
| AC-08 | ESP32 dicabut listriknya | Status Offline ≤ 60 detik + notifikasi offline; saat dinyalakan → notifikasi online | P1 |
| AC-09 | Kelembapan 90% | Tanda "PM kurang akurat" tampil | P1 |
| AC-10 | Payload rusak / nilai di luar rentang | Ditolak Node-RED/Laravel, tercatat di log | P1 |
| AC-11 | Viewer membuka halaman Threshold/Pengguna | Ditolak (403) / menu tidak tampil | P1 |
| AC-12 | Operator mengekspor data sensor 7 hari ke Excel (XLSX) | File berisi data rata-rata per jam, kolom berbahasa Indonesia + satuan benar, waktu dalam WIB; unduhan muncul di lonceng notifikasi | P1 |
| AC-12b | Operator mengekspor data sensor 24 jam, daftar perangkat, dan riwayat online/offline ke Excel | Ketiga file berisi data mentah/daftar/riwayat yang sesuai filter | P1 |
| AC-12c | Viewer membuka halaman Riwayat/Perangkat | Tombol ekspor tidak tampil | P1 |
| AC-13 | VM di-restart | Semua layanan hidup kembali otomatis, data kembali mengalir | P1 |
| AC-14 | Web Push aktif, browser ditutup, terjadi alarm Bahaya | Pop-up notifikasi muncul | P2 |
| AC-15 | Dashboard dibuka di HP 360px | Tampilan rapi | P1 |

---

## 21. Risiko & Mitigasi

| Risiko | Dampak | Mitigasi |
|---|---|---|
| Alat dari tim lain terlambat | Dashboard tidak bisa diuji | **Simulator Node-RED**; kontrak data disepakati hari pertama |
| Tim alat tidak mengikuti format data | Data ditolak | Lampiran A + contoh payload + uji bersama di minggu 2 |
| ESP32 gagal TLS (sertifikat, jam belum sinkron) | Tidak bisa tersambung | Sediakan root CA ISRG Root X1; ESP32 sinkron NTP sebelum connect; panduan di Lampiran A |
| Waktu < 1 bulan, 1 orang | Fitur tidak selesai | Prioritas P1/P2, Filament, polling (bukan WebSocket) |
| VM kehabisan RAM | Layanan crash | VM 2 GB, tuning `innodb_buffer_pool_size` MySQL 8.0, queue driver database, swap 2 GB, Supervisor auto-restart |
| Kredit Azure habis | Server mati | Budget alert, pilih VM sesuai kebutuhan, pantau biaya mingguan |
| Data PM tidak akurat di luar ruangan | Alarm palsu | Rata-rata 15 menit, tanda kelembapan tinggi, threshold bisa diatur |
| MQ-2 drift (berubah karena suhu/umur) | Nilai ppm tidak akurat | Simpan `gas_raw`, baseline per perangkat, kalibrasi ulang |
| Internet titik sensor putus | Data bolong, offline palsu | Toleransi 60 detik; status "terakhir online" jelas; (v2) ESP32 menyimpan data sementara |
| Sertifikat SSL kedaluwarsa | ESP32 & web gagal tersambung | Certbot otomatis + deploy hook reload Mosquitto |

---

## 22. Perkiraan Biaya

| Item | Perkiraan | Catatan |
|---|---|---|
| VM Azure B1ms + disk + IP statis | Dipotong dari kredit Azure for Students | Cek di Azure Pricing Calculator untuk region yang dipilih |
| Domain | ± Rp 15.000 – Rp 200.000/tahun | `.my.id` paling murah; `.com` lebih mahal |
| SSL Let's Encrypt | Gratis | |
| Telegram Bot | Gratis | |
| Web Push | Gratis | |
| Peta OpenStreetMap | Gratis | Patuhi kebijakan pemakaian tile OSM |

---

## 23. Pertanyaan Terbuka (Sisa — Tidak Menghambat Mulai Kerja)

| No | Pertanyaan | Untuk Siapa | Dampak |
|---|---|---|---|
| Q1 | Modul PM yang dipakai apa (PMS5003/PMS7003/SDS011/lainnya)? Apakah mengeluarkan PM1.0 & PM10? | Tim alat | Kolom yang ditampilkan |
| Q3 | ESP32 di lapangan memakai internet apa (WiFi/modem 4G) dan daya apa (listrik PLN/solar panel)? | Tim alat | Risiko offline |
| Q5 | Koordinat/lokasi titik sensor sudah ditentukan? | Anda / tim | Peta (P2) |
| Q6 | Notifikasi Telegram dikirim ke **grup** (semua anggota) atau ke **masing-masing orang**? | Anda | Pengaturan notifikasi (default: grup) |
| Q7 | Perlu halaman publik tanpa login (misal untuk warga/kampus)? | Anda | Fitur P3 (pasca-UAS) |
| Q8 | Siapa saja pengguna dashboard nanti (dosen, petugas, warga)? | Anda | Peran & hak akses |

---

## 24. Glosarium

| Istilah | Arti |
|---|---|
| **ESP32** | Mikrokontroler WiFi untuk membaca sensor dan mengirim data |
| **MQTT** | Protokol pesan ringan untuk IoT (publish/subscribe) |
| **Broker** | Server MQTT (Mosquitto) yang menerima & meneruskan pesan |
| **Topic** | Alamat pesan MQTT, misal `iot/node-01/telemetry` |
| **QoS** | Tingkat jaminan pengiriman MQTT (0, 1, 2) |
| **LWT** | Last Will & Testament — pesan otomatis dari broker saat perangkat terputus |
| **TLS** | Enkripsi koneksi (seperti HTTPS) |
| **Node-RED** | Tool visual untuk menghubungkan perangkat & layanan |
| **Laravel / Filament** | Framework PHP / paket panel admin untuk Laravel |
| **Polling** | Browser meminta data baru ke server secara berkala (misal tiap 5 detik) |
| **PM2.5** | Partikel udara berdiameter ≤ 2,5 mikrometer |
| **ISPU** | Indeks Standar Pencemar Udara (standar KLHK Indonesia) |
| **ppm** | Parts per million — satuan konsentrasi gas |
| **Histeresis** | Selisih batas nyala & mati alarm agar alarm tidak berkedip |
| **PWA** | Progressive Web App — web yang bisa dipasang seperti aplikasi di HP |
| **NSG** | Network Security Group — firewall di Azure |
| **VAPID** | Kunci yang dipakai untuk mengirim Web Push |

---

# Lampiran A — Dokumen Kesepakatan untuk Tim Alat (ESP32)

> Bagian ini bisa disalin dan dikirim ke tim alat.

### A.1 Koneksi

| Item | Nilai |
|---|---|
| Host broker | `mqtt.domainanda.com` (diberikan setelah domain dibeli) |
| Port | **8883 (TLS)** |
| Sertifikat CA | **ISRG Root X1** (Let's Encrypt) — dimasukkan ke firmware (`WiFiClientSecure.setCACert()`) |
| Username | = `device_id` (misal `node-01`) — diberikan tim dashboard |
| Password | Diberikan tim dashboard per perangkat (**jangan dibagikan/di-commit ke Git publik**) |
| Client ID | = `device_id` |
| Keep Alive | 30 detik |
| Clean Session | true |

### A.2 Urutan Kerja Firmware

1. Sambung WiFi → **sinkron waktu NTP** (wajib sebelum TLS, karena sertifikat dicek berdasarkan waktu).
2. Connect MQTT dengan **Last Will**: topic `iot/{device_id}/status`, payload `{"state":"offline"}`, QoS 1, retain true.
3. Setelah tersambung, publish `{"state":"online","fw":"1.0.0","ip":"..."}` ke `iot/{device_id}/status` (QoS 1, retain true).
4. Setiap **10 detik** baca sensor dan publish ke `iot/{device_id}/telemetry` (format di Bagian 8.2).
5. Jika WiFi/MQTT putus → **sambung ulang otomatis** (jeda bertahap 1, 2, 5, 10 detik… maks. 60 detik).
6. Sensor gagal dibaca → kirim `null`, **jangan `0`**.
7. Selama MQ-2 pemanasan (± 3 menit setelah menyala) → `gas_warming_up: true`.

### A.3 Contoh Payload Wajib

```json
{
  "device_id": "node-01",
  "fw": "1.0.0",
  "ts": 1796198400,
  "seq": 1024,
  "temperature": 31.2,
  "humidity": 72.5,
  "pm1_0": null,
  "pm2_5": 24,
  "pm10": null,
  "gas_ppm": 150,
  "gas_raw": 880,
  "gas_warming_up": false,
  "rssi": -67,
  "uptime": 3600
}
```

### A.4 Catatan Perangkat Keras (Rekomendasi)

1. **MQ-2 bekerja di 5V, ADC ESP32 maksimal 3,3V** → keluaran analog MQ-2 **wajib lewat pembagi tegangan** (misal 10 kΩ + 20 kΩ).
2. Sensor analog pakai pin **ADC1 (GPIO 32–39)**; **ADC2 tidak bisa dipakai saat WiFi aktif**.
3. Sensor PM tipe Plantower/SDS011 umumnya butuh **5V** untuk kipasnya, tetapi jalur data UART-nya 3,3V — cek datasheet modul.
4. **Luar ruangan:** casing tahan air (min. IP54), DHT22 di dalam **radiation shield** (tidak terkena matahari langsung), lubang udara sensor PM menghadap ke bawah agar tidak kemasukan air hujan.
5. MQ-2 butuh **burn-in 24–48 jam** saat pertama kali dipakai dan kalibrasi R0 di udara bersih.
6. Daya: MQ-2 + kipas sensor PM cukup boros → disarankan adaptor listrik / solar panel dengan baterai yang ukurannya cukup.
7. Gunakan `ArduinoJson` untuk membuat payload dan `PubSubClient` (atur buffer ≥ 512 byte) atau `AsyncMqttClient`.

### A.5 Uji Bersama

Tim dashboard menyediakan akun uji `test-01`. Tim alat cukup memastikan data muncul di halaman dashboard / dicek dengan `mosquitto_sub` oleh tim dashboard.

---

# Lampiran B — Checklist Setup VPS Azure

**Persiapan Lokal (Laptop Windows — XAMPP)**
- [ ] XAMPP terinstal (PHP 8.2.12), `C:\xampp\php` masuk ke PATH Windows, Composer & Node.js LTS terinstal.
- [ ] Ekstensi `intl`, `zip`, `gd` aktif di `C:\xampp\php\php.ini`.
- [ ] MySQL XAMPP berjalan di port `3307`; buat database `iot_air_quality` (`utf8mb4_unicode_ci`).
- [ ] `.env` lokal menggunakan `DB_CONNECTION=mysql`, `DB_HOST=127.0.0.1`, `DB_PORT=3307`.

**Persiapan Azure**
- [ ] Aktivasi Azure for Students, cek sisa kredit.
- [ ] Buat **Budget alert** di Cost Management.
- [ ] Buat VM: Ubuntu Server 24.04 LTS, ukuran **B1ms** (2 GB), region yang diizinkan, autentikasi **SSH key**.
- [ ] IP publik diubah ke **Static**.
- [ ] **Auto-shutdown dimatikan**.
- [ ] NSG inbound: 22 (IP Anda), 80, 443, 8883.

**Domain**
- [ ] Beli domain, buat A record `dashboard` dan `mqtt` → IP publik VM.

**Server**
- [ ] `apt update && apt upgrade`, buat **swap 2 GB**, set timezone.
- [ ] `ufw` (22, 80, 443, 8883) + `fail2ban`; matikan login SSH dengan password.
- [ ] Instal Nginx, PHP 8.2+/8.3+ (fpm, mysql, mbstring, xml, curl, zip, intl, gd, bcmath), Composer, Node.js LTS.
- [ ] Instal **MySQL 8.0 (`mysql-server`)** → `mysql_secure_installation` → atur `innodb_buffer_pool_size = 256M` di `/etc/mysql/mysql.conf.d/mysqld.cnf` → buat database (`utf8mb4_unicode_ci`) & user khusus.
- [ ] Instal Mosquitto → `allow_anonymous false`, `password_file`, `acl_file`, listener `1883` di `127.0.0.1`, listener `8883` dengan sertifikat.
- [ ] Certbot: sertifikat untuk `dashboard.` dan `mqtt.`; deploy hook salin sertifikat + `systemctl reload mosquitto`.
- [ ] Instal Node-RED (script resmi) → bind `127.0.0.1`, aktifkan `adminAuth`, jalankan sebagai service.
- [ ] Deploy Laravel (git clone, `composer install --no-dev`, `.env` dengan `DB_PORT=3306`, `php artisan key:generate`, `migrate --seed`, `storage:link`, cache config/route/view).
- [ ] Konfigurasi Nginx + HTTPS untuk Laravel; batasi `/api/v1/ingest/*` hanya `127.0.0.1`.
- [ ] Supervisor untuk `queue:work`; cron untuk `schedule:run`.
- [ ] Import `flows.json` Node-RED, isi credential MQTT & INGEST_TOKEN.
- [ ] Buat bot Telegram (BotFather), simpan token & chat ID.
- [ ] Buat kunci VAPID untuk Web Push (P2).
- [ ] Backup harian `mysqldump` via cron + uji restore.
- [ ] Reboot VM → pastikan semua layanan hidup otomatis (AC-13).

---

*Dokumen versi 1.4 — siap dijadikan acuan pengerjaan menuju demo UAS 14 Desember 2026.*
