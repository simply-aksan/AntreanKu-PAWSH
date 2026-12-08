# AntreanKu &bull; PAWSH! Pet Grooming & Studio

> **Sistem Manajemen Reservasi & Tiket Antrean Layanan Cerdas Berbasis Waktu**  
> Didesain dengan estetika **Soft Neo-Brutalism (Botanical Matcha & Honey Palette)**, terproteksi sistem penguncian jadwal anti bentrok (*anti double-booking*) multi-slot, serta dilengkapi model 3D interaktif.

---

## 1. Ikhtisar Proyek

**AntreanKu** adalah platform otomasi operasional dan reservasi antrean digital untuk bisnis berbasis jasa. Pada edisi *Official Business Template* ini, AntreanKu diimplementasikan secara penuh untuk **PAWSH! Pet Care & Grooming Studio**, mencakup alur pelanggan dari reservasi daring hingga pencatatan kasir, konsultan AI anabul, dan pembukuan kuitansi pemilik usaha.

---

## 2. Fitur Utama

- **Pemesanan Jadwal Cerdas 3 Tahap**: Alur wizard interaktif (Layanan & Staf &rarr; Tanggal & Slot Jam &rarr; Data Anabul) dengan rekap estimasi biaya transparan dan snapshot harga/nama layanan.
- **Proteksi Anti Double-Booking & Multi-Slot (`AppointmentSlotService`)**: Slot jam resmi (`09:00`–`20:30 WIB`) terkunci otomatis dengan `lockForUpdate()`, memblokir slot yang telah lewat di hari ini serta menghitung durasi layanan `> 30` menit secara presisi.
- **Workstation Meja Kasir Terpadu**: Sinkronisasi hemat daya (`wire:poll.visible.10s`) untuk memanggil antrean (*layani*), input pelanggan *walk-in* terproteksi anti-bentrok, menandai ketidakhadiran (*lewati*), serta pelunasan transaksi (`Tunai` / `QRIS` / `Transfer`).
- **Portal Manajemen Pemilik Usaha (Owner)**: Dashboard analitik omzet lunas, buku kuitansi berpaginasi, serta CRUD layanan & staf dengan perlindungan `SoftDeletes` agar riwayat transaksi tidak pernah terhapus.
- **E-Tiket Digital & Perlindungan Anti-IDOR (`AppointmentPolicy`)**: Kode pelacakan unik (`TRK-...`), penyamaran nomor HP untuk tamu publik, estimasi sisa antrean per groomer, dan pembatalan tiket terotorisasi.
- **Konsultan AI Anabul (Google Gemini + Heuristic Fallback)**: Analisis keluhan bulu/kulit anabul dengan proteksi prompt injection dan tombol 1-klik booking yang langsung mengisi layanan & groomer rekomendasi.
- **Kustomisasi Profil & Cropper Avatar**: Manajemen identitas, normalisasi nomor HP (`+62`/`62` &rarr; `08...`), keamanan sandi, dan editor foto profil terintegrasi yang langsung menyinkronkan navbar.
- **Keamanan & Aksesibilitas Produksi**: Security headers (CSP ketat tanpa CDN script eksternal, HSTS, COOP, `X-Frame-Options`), enkripsi sesi cookie, rate limiter berbasis cache persisten, serta standar kontras & landmark WCAG 2.1 AA.
- **Kebijakan Nol Emotikon**: 100% ikon vektor SVG (Lucide) yang bersih dan profesional.

---

## 3. Tumpukan Teknologi (Tech Stack)

| Komponen | Teknologi |
| :--- | :--- |
| **Backend Framework** | Laravel 13 (PHP 8.5) |
| **AI Integration** | Google Gemini API + Smart Heuristic Engine |
| **Reaktivitas UI** | Livewire 4 + Alpine.js |
| **CSS & Styling** | Tailwind CSS v4 &bull; Soft Neo-Brutalism Theme |
| **Ikonografi** | Lucide Icons (Blade Components) |
| **3D Rendering** | Three.js Procedural 3D Orange Tabby Mascot (OrbitControls + Animasi) |
| **Basis Data** | SQLite (Lokal) & PostgreSQL / Supabase (Produksi) |
| **Deployment** | Vercel Serverless (`vercel-php@0.9.0`) + Supabase Pooler |
| **Pengujian** | PHPUnit 12 (Modular Feature & Unit Test Suites) |

---

## 4. Panduan Instalasi & Menjalankan Aplikasi

Jalankan langkah-langkah berikut di terminal:

### Langkah 1: Kloning Repositori & Instal Dependensi
```bash
composer install
npm install
```

### Langkah 2: Konfigurasi Berkas Lingkungan (.env)
```bash
cp .env.example .env
php artisan key:generate
```

### Langkah 3: Migrasi Basis Data & Data Awal (Seeder)
```bash
php artisan migrate:fresh --seed
```

### Langkah 4: Kompilasi Aset Frontend
```bash
npm run build
```

### Langkah 5: Jalankan Server Lokal
```bash
php artisan serve
```
Buka browser pada alamat: **`http://localhost:8000`**

---

## 5. Kredensial Akun Demo Lokal

Aplikasi dilengkapi seeder akun pengujian untuk seluruh peran. Tombol **Autofill 1-Klik** di halaman `/login` hanya aktif saat `APP_ENV=local` dan otomatis disembunyikan di lingkungan produksi (`production`):

| Peran | Login (Email / No. HP) | Kata Sandi | Akses Utama |
| :--- | :--- | :--- | :--- |
| **Owner (Pemilik Usaha)** | `owner.pawsh@gmail.com` atau `081100000001` | `123aja` | `/app/owner` (Panel Owner) & `/app/workstation` |
| **Staf Groomer & Kasir** | `sari.pawsh@gmail.com` atau `081100000002` | `123aja` | `/app/workstation` (Meja Kasir & Pelayanan) |
| **Pelanggan Terdaftar** | `budi.pawsh@gmail.com` atau `081234567890` | `123aja` | `/customer/dashboard` & `/booking` |

---

## 6. Pengujian Otomatis & Audit Kualitas

Menjalankan seluruh suite pengujian fitur dan unit:
```bash
vendor/bin/phpunit
```

Memformat kode PHP sesuai standar Laravel Pint:
```bash
vendor/bin/pint --dirty --format agent
```

Memeriksa kerentanan dependensi Composer:
```bash
composer audit
```

---

## 7. Lisensi & Hak Cipta

Dikembangkan sebagai implementasi arsitektur **AntreanKu Platform**.  
Hak Cipta &copy; 2026 AntreanKu Platform &bull; PAWSH! Pet Care & Grooming Studio.
