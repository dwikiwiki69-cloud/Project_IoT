# Aturan Layered Architecture

| Lapisan | Boleh | Tidak Boleh |
|---|---|---|
| **1. Routing / Controller / Filament** | Menerima input, memanggil Service, mengembalikan respons/tampilan | Menulis logika bisnis (hitung ISPU, cek threshold, kirim Telegram) |
| **2. Service** | Logika bisnis, memanggil Model, memanggil Service lain | Menyentuh `Request`, `session`, atau mengembalikan respons HTTP |
| **3. Model / Migration** | Relasi, `casts`, scope query sederhana | Logika bisnis yang rumit |
| **Enums** | Dipakai oleh semua lapisan | — |
