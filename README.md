# GrosirMainan — Platform E-Commerce & Grosir Mainan B2B

Platform e-commerce grosir mainan full-stack berbasis monorepo yang menggabungkan REST API Laravel 13, panel administrasi terpadu Filament 5 (`/admin`), storefront React 19 + Vite 8 + Tailwind CSS 4, caching/session/queue Valkey 8, serta container Docker yang terisolasi dan kompatibel dengan arsitektur ARM64.

- **Production Storefront:** https://grosir.radiantcode.web.id
- **Panel Admin Terpadu:** https://grosir.radiantcode.web.id/admin
- **Health Check:** https://grosir.radiantcode.web.id/up

---

## Daftar Isi

- [Arsitektur](#arsitektur)
- [Struktur Direktori](#struktur-direktori)
- [Stack Teknologi](#stack-teknologi)
- [Fitur Utama](#fitur-utama)
- [Referensi API](#referensi-api)
- [Menjalankan di Lokal (Development)](#menjalankan-di-lokal-development)
- [Deploy Produksi (Docker Terisolasi)](#deploy-produksi-docker-terisolasi)
- [Konfigurasi Environment](#konfigurasi-environment)
- [Integrasi Midtrans & Ongkir](#integrasi-midtrans--ongkir)
- [Pengujian & Validasi](#pengujian--validasi)
- [Catatan Penting & Lisensi](#catatan-penting--lisensi)

---

## Arsitektur

Monorepo ini terbagi menjadi 4 lapisan utama:

1. **Backend (`/backend`)**: REST API headless Laravel 13 + panel tunggal Filament 5 (`/admin`) yang mengelola operasional toko, harga grosir bertingkat, konfirmasi ongkir kargo, invoice PDF, export katalog, dan konten CMS esensial.
2. **Frontend (`/frontend`)**: SPA storefront B2B berbasis React 19, Vite 8, dan Tailwind CSS 4 dengan tampilan Grid dan Mode Order Cepat (tabel grosir).
3. **Shared Layer (`/shared`)**: Klien API Axios, Context API (`AuthContext`, `CartContext`, `CmsContext`, `WishlistContext`, `LanguageContext`), loader Midtrans Snap berbasis env, dan helper perhitungan harga grosir.
4. **Docker (`/docker` & `docker-compose.yml`)**: Stack terisolasi penuh bernama `grosir-mainan` yang berjalan di belakang reverse proxy host (`proxy-net` / loopback `127.0.0.1:8085:80`).

```text
Internet (HTTPS 443)
        |
   [reverse-proxy] (host Nginx + Let's Encrypt)
        |
   [grosir-web] (nginx:alpine, proxy-net + grosir-net)
     ├── /               -> SPA static build (/var/www/frontend/dist)
     ├── /storage/*      -> Media publik backend (WebP)
     └── /api, /admin, /livewire, /sanctum, /up, /auth
                |
           [grosir-app] (PHP-FPM 8.3 ARM64 + OPcache + phpredis + GD WebP)
           [grosir-worker] (php artisan queue:work)
                |
     ├── [grosir-db]     (mariadb:11, volume grosir_db_data)
     └── [grosir-valkey] (valkey/valkey:8-alpine, cache/session/queue)
```

---

## Struktur Direktori

```text
.
├── backend/                    # Laravel 13 REST API & Filament 5 Admin Panel
│   ├── app/
│   │   ├── Filament/           # Panel tunggal /admin (Resource Produk, Order, CMS, WholesaleSettings)
│   │   ├── Http/Controllers/   # API controllers (Product, Cart, Order, Shipping, CatalogExport, CMS)
│   │   ├── Mail/               # Transactional mail termasuk ShippingQuoteReadyMail
│   │   ├── Models/             # Eloquent models termasuk ProductPriceTier
│   │   └── Services/           # PricingService, ShippingRateService, InvoicePdfService, MediaUrlService
│   ├── config/                 # Konfigurasi app, cache/session/queue (redis), shipping
│   ├── database/               # Migrations & seeders (WholesaleSettingsSeeder, CmsSeeder)
│   ├── resources/views/        # Blade views untuk PDF Invoice, PDF Katalog, Email, dan Filament
│   ├── routes/                 # api.php & web.php (/cms redirect ke /admin)
│   └── tests/                  # PHPUnit tests (WholesalePricingTest, ShippingAndInvoiceTest)
├── frontend/                   # React 19 + Vite 8 + Tailwind CSS 4 SPA
│   ├── src/
│   │   ├── components/         # Navbar, Footer, ProductCard, CartDrawer, CatalogDownloadButton
│   │   ├── pages/              # HomePage, ProductsPage, ProductDetailPage, CheckoutPage, DashboardPage
│   │   ├── App.jsx
│   │   └── index.css           # Design tokens @theme Tailwind CSS 4
│   └── package.json
├── shared/                     # Modul bersama untuk storefront
│   ├── api/                    # Axios client + wrapper produk, order (PDF blob), shipping, catalog, CMS
│   ├── context/                # Auth, Cart, Cms, Wishlist, Language contexts
│   └── utils/                  # midtransSnap.js (env-driven), wholesalePrice.js, formatters
├── docker/
│   ├── nginx/default.conf      # Routing SPA + FastCGI grosir-app:9000 + proxy headers
│   └── php/                    # Dockerfile PHP 8.3 ARM64 + custom.ini (OPcache produksi)
├── docs/                       # Dokumentasi desain
├── docker-compose.yml          # Orkestrasi terisolasi grosir-mainan
└── README.md
```

---

## Stack Teknologi

### Backend & Infrastruktur
- **Runtime & Framework**: PHP `^8.3` (image `php:8.3.36-fpm`), Laravel `^13.17`
- **Admin Panel**: Filament `^5.7` (Livewire `^4.4`), satu panel terpadu di `/admin`
- **Auth**: Laravel Sanctum `^4.3` & Laravel Socialite `^5.31` (Google OAuth)
- **Database**: MariaDB 11 (`grosir-db`), mendukung SQLite `:memory:` untuk test tertentu
- **Cache, Session & Queue**: Valkey 8 (`valkey/valkey:8-alpine`) via ekstensi `phpredis`
- **PDF & Media**: `barryvdh/laravel-dompdf` `^3.1`, ekstensi GD (`--with-webp`) untuk konversi gambar produk otomatis ke WebP
- **Payment Gateway**: `midtrans/midtrans-php` `^2.6` (Snap + Webhook)
- **Testing**: PHPUnit `^12.5`

### Frontend
- **Library & Build**: React `^19.2`, Vite `^8.2`, React Router `^7.18`
- **Styling**: Tailwind CSS `^4.3` (`@tailwindcss/vite`, font `Plus Jakarta Sans`, `tabular-nums`)
- **HTTP, Icons & Lint**: Axios `^1.20`, Lucide React `^1.38`, `oxlint` `^1.79`

---

## Fitur Utama

### 1. Domain Grosir Mainan & Pengaturan Mandiri Admin
- Atribut grosir pada produk: `sku` (unik), `is_sni`, `sni_number`, `age_range`, `moq`, `qty_step`, `pcs_per_carton`, `weight_gram`, dan dimensi (`length_cm`, `width_cm`, `height_cm`).
- **Harga grosir bertingkat (`product_price_tiers`)**: `PricingService` otomatis memilih tier `min_qty <= qty` tertinggi di keranjang dan checkout.
- **Konversi gambar WebP otomatis**: Upload gambar produk di admin dikompresi otomatis ke WebP lewat GD PHP.
- **Pengaturan toggle mandiri** di Filament `/admin` (`WholesaleSettings`):
  - `wholesale_price_visibility`: `public` atau `auth_only` (sembunyikan tier harga untuk tamu).
  - `enforce_moq`: aktif/nonaktifkan kewajiban pembelian sesuai MOQ.
  - `enable_cargo_quote` & `cargo_quote_threshold_kg`: saran otomatis konfirmasi ongkir kargo (default `30` kg).
  - `store_origin_postal_code` & `store_origin_area_id`: lokasi gudang asal.
  - `whatsapp_admin_number` & `enable_whatsapp_checkout`.
  - `enable_catalog_download`: tampil/sembunyikan tombol download katalog PDF/Excel.

### 2. Pengiriman Volumetrik, Kargo Manual & Invoice PDF
- **`ShippingRateService` (Driver Pattern)**: menghitung berat tagih (`chargeable_weight_gram`) dari nilai terbesar antara berat aktual dan berat volumetrik `(P × L × T / 6000) × 1000` gram. Mendukung driver `mock`, `biteship`, dan `rajaongkir`.
- **Alur Konfirmasi Ongkir Kargo (`awaiting_shipping_quote`)**: pembeli dapat memilih mode `manual_cargo_quote` sehingga order tersimpan dengan ongkir `0` tanpa membuka Snap terlebih dulu. Admin kemudian menjalankan aksi **"Tetapkan Ongkir Kargo & Kirim Invoice"** di `OrderResource`, lalu status berubah menjadi `pending` dan email notifikasi dikirim ke pembeli.
- **Invoice Formal PDF**: nomor invoice otomatis `INV/YYYYMM/XXXX` dengan kop toko dari `SiteSettings`, SKU, tier harga, berat/volumetrik, ongkir/kargo, badge status, dan info pembayaran. Bisa diunduh pembeli (`/api/orders/{id}/invoice-pdf`) maupun admin (`/admin/orders/{order}/invoice-pdf`).
- **Export Katalog Grosir**: unduh katalog produk dalam format PDF atau Excel (`.xlsx`) via `/api/catalog/export?format=pdf|xlsx`.

### 3. Storefront B2B & Panel Tunggal `/admin`
- Panel `/cms` sudah digabung ke `/admin` (akses khusus role `admin`; rute `/cms` redirect ke `/admin`). Resource CMS esensial berada di grup navigasi **Konten & Tampilan** (`SiteSettings`, `BannerResource`, `PageResource`).
- Endpoint publik `/api/cms/*` tetap aktif untuk banner, halaman informasi (syarat grosir/retur), menu, dan footer.
- `ProductsPage` menyediakan filter kategori, rentang usia, toggle SNI, serta toggle **Tampilan Grid** vs **Mode Order Cepat (Tabel Grosir)** dengan highlight tier langsung dan tombol tambah massal ke keranjang.
- `ProductDetailPage` menampilkan tabel harga grosir bertingkat aktif, pemilih varian sederhana, dan info berat/dimensi volumetrik.
- `DashboardPage` menampilkan badge `Menunggu Konfirmasi Ongkir Kargo`, tombol bayar Midtrans saat status `pending`, dan tombol **Download Invoice (PDF)**.

---

## Referensi API

Seluruh endpoint berada di bawah prefix `/api`.

### Endpoint Publik
| Method | Endpoint | Keterangan |
|---|---|---|
| `POST` | `/api/auth/register` | Registrasi akun pembeli |
| `POST` | `/api/auth/login` | Login dan ambil Sanctum bearer token |
| `POST` | `/api/auth/forgot-password` | Kirim tautan reset password |
| `POST` | `/api/auth/reset-password` | Reset password dengan token |
| `GET` | `/api/auth/email/verify/{id}/{hash}` | Verifikasi email |
| `GET` | `/api/auth/google/redirect` | Redirect Google OAuth |
| `POST` | `/api/auth/google/token` | Tukar token Google OAuth |
| `GET` | `/api/products` | Daftar produk (filter kategori, search, `age_range`, `is_sni`) |
| `GET` | `/api/products/featured` | Produk unggulan |
| `GET` | `/api/products/best-sellers` | Produk terlaris |
| `GET` | `/api/products/new-arrivals` | Produk terbaru |
| `GET` | `/api/products/{slug}` | Detail produk beserta `price_tiers` (sesuai visibilitas) |
| `GET` | `/api/categories` | Daftar kategori |
| `GET` | `/api/categories/{slug}` | Detail kategori |
| `GET` | `/api/products/{productId}/reviews` | Ulasan produk |
| `GET` | `/api/settings/public` | Pengaturan publik & toggle grosir |
| `POST` | `/api/shipping/rates` | Estimasi ongkir reguler & kargo berdasarkan berat volumetrik |
| `GET` | `/api/shipping/areas?q=...` | Pencarian area/kode pos tujuan |
| `GET` | `/api/catalog/export?format=pdf\|xlsx` | Unduh katalog grosir (PDF atau Excel) |
| `GET\|POST` | `/api/payments/notification` | Webhook notifikasi Midtrans (alias: `/api/payments/notifications`) |
| `GET` | `/api/cms/bootstrap` | Payload awal CMS (cache) |
| `GET` | `/api/cms/settings`, `/homepage`, `/menus/{location}`, `/pages`, `/pages/{slug}`, `/banners/{placement?}`, `/footer`, `/popups` | Endpoint konten publik CMS |

### Endpoint Terproteksi (`Authorization: Bearer <token>`)
| Method | Endpoint | Keterangan |
|---|---|---|
| `GET` | `/api/auth/user` | Profil pengguna aktif |
| `POST` | `/api/auth/logout` | Logout & cabut token |
| `POST` | `/api/auth/panel-link` | SSO tautan masuk ke panel `/admin` (admin only) |
| `PUT\|POST` | `/api/auth/profile` | Ubah profil |
| `PUT` | `/api/auth/password` | Ubah password |
| `POST` | `/api/auth/email/resend` | Kirim ulang email verifikasi |
| `GET\|POST\|PUT\|DELETE` | `/api/addresses`, `/api/addresses/{address}`, `/api/addresses/{address}/primary` | Buku alamat (termasuk `postal_code` & `area_id`) |
| `GET\|POST\|PUT\|DELETE` | `/api/cart`, `/api/cart/items`, `/api/cart/items/{id}`, `/api/cart/clear` | Keranjang dengan harga tier otomatis |
| `GET\|POST` | `/api/orders`, `/api/orders/{id}` | Riwayat, detail, dan pembuatan order (`auto_courier` / `manual_cargo_quote`) |
| `PUT` | `/api/orders/{id}/cancel` | Batalkan order |
| `POST` | `/api/orders/{id}/confirm-delivery` | Konfirmasi pesanan diterima |
| `GET` | `/api/orders/{id}/invoice-pdf` | Unduh Invoice Formal PDF milik pembeli |
| `GET` | `/api/payments/{orderId}/snap-token` | Ambil token Midtrans Snap |
| `GET` | `/api/payments/{orderId}/status` | Cek status pembayaran ke Midtrans |
| `GET\|POST\|DELETE` | `/api/wishlist`, `/api/wishlist/toggle`, `/api/wishlist/{productId}` | Wishlist pengguna |
| `POST\|DELETE` | `/api/products/{productId}/reviews`, `/api/reviews/{id}` | Tambah / hapus ulasan |

---

## Menjalankan di Lokal (Development)

### Prasyarat
- PHP `>= 8.3` (ekstensi: `pdo_mysql`/`pdo_sqlite`, `mbstring`, `openssl`, `curl`, `gd` dengan WebP, `zip`, `intl`, `bcmath`, `exif`)
- Composer `>= 2.x`
- Node.js `>= 20` & `npm`
- MariaDB 11 / MySQL 8 (atau SQLite untuk test lokal)

### Backend
```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan db:seed --class=WholesaleSettingsSeeder
php artisan db:seed --class=CmsSeeder
php artisan storage:link
php artisan serve
```
API tersedia di `http://127.0.0.1:8000` dan panel admin di `http://127.0.0.1:8000/admin`.

### Frontend
```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```
Storefront berjalan di `http://localhost:5173`.

---

## Deploy Produksi (Docker Terisolasi)

Konfigurasi `docker-compose.yml` diisolasi penuh dengan nama project `grosir-mainan`, network `grosir-net`, volume `grosir_db_data` & `grosir_valkey_data`, serta binding host loopback `${APP_HTTP_PORT:-127.0.0.1:8085:80}` (tanpa mengikat port `80`/`443` agar aman di belakang reverse proxy host).

1. Salin template env produksi:
   - Root `.env` (berisi variabel interpolasi Compose: `APP_HTTP_PORT`, `DB_*`, `REDIS_*`, `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION`)
   - `backend/.env` dari `backend/.env.production.example` (set `APP_ENV=production`, `APP_DEBUG=false`, `DB_HOST=grosir-db`, `REDIS_HOST=grosir-valkey`, `SANCTUM_STATEFUL_DOMAINS`, password DB kuat, dan izin baca grup `www-data`)
   - `frontend/.env` dari `frontend/.env.production.example`
2. Jika server memakai reverse proxy berbasis Docker network (seperti `proxy-net`), aktifkan network eksternal `proxy-net` pada service `grosir-web` di `docker-compose.yml`.
3. Build frontend SPA dan jalankan container:
   ```bash
   cd frontend && npm ci && npm run build
   cd .. && docker compose up -d --build
   ```
4. Inisialisasi Laravel di dalam `grosir-app`:
   ```bash
   docker compose exec -T -u root grosir-app composer install --no-dev --optimize-autoloader --no-interaction
   docker compose exec -T grosir-app php artisan key:generate --force   # jika APP_KEY masih kosong
   docker compose exec -T grosir-app php artisan migrate --force
   docker compose exec -T grosir-app php artisan db:seed --class=WholesaleSettingsSeeder --force
   docker compose exec -T grosir-app php artisan db:seed --class=CmsSeeder --force
   docker compose exec -T -u root grosir-app php artisan storage:link
   docker compose exec -T grosir-app php artisan optimize
   docker compose exec -T grosir-app php artisan filament:optimize
   docker compose exec -T -u root grosir-app chown -R www-data:www-data storage bootstrap/cache
   docker compose restart grosir-app grosir-worker grosir-web
   ```
   > **Catatan OPcache:** `docker/php/custom.ini` menggunakan `opcache.validate_timestamps = 0`. Setiap perubahan kode atau `backend/.env`, jalankan ulang `php artisan optimize` lalu restart `grosir-app`, `grosir-worker`, dan `grosir-web`.

5. Buat akun admin awal (atau ganti password bawaan) dengan `php artisan make:filament-user` dan pastikan akun contoh `cms@radiantcode.web.id` dari `CmsSeeder` diamankan/diganti passwordnya di lingkungan produksi.

---

## Konfigurasi Environment

Template lengkap tersedia di:
- `backend/.env.example` & `backend/.env.production.example`
- `frontend/.env.example` & `frontend/.env.production.example`

### Variabel Penting Backend (`backend/.env`)
| Variabel | Keterangan |
|---|---|
| `APP_URL`, `FRONTEND_URL`, `FRONTEND_URLS`, `SANCTUM_STATEFUL_DOMAINS` | Domain aplikasi dan whitelist Sanctum/CORS |
| `DB_CONNECTION`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Koneksi MariaDB (`grosir-db` di Docker) |
| `CACHE_STORE`, `SESSION_DRIVER`, `QUEUE_CONNECTION`, `REDIS_HOST` | Default produksi `redis` ke `grosir-valkey` |
| `MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` | Konfigurasi SMTP (gunakan `log` sementara bila belum ada kredensial SMTP) |
| `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, `MIDTRANS_MERCHANT_ID`, `MIDTRANS_IS_PRODUCTION` | Kredensial Midtrans (`false` untuk sandbox/staging) |
| `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Login Google OAuth |
| `SHIPPING_DRIVER`, `BITESHIP_API_KEY`, `BITESHIP_BASE_URL`, `RAJAONGKIR_API_KEY`, `RAJAONGKIR_BASE_URL` | Driver ongkir (`mock` \| `biteship` \| `rajaongkir`) |

### Variabel Penting Frontend (`frontend/.env`)
| Variabel | Keterangan |
|---|---|
| `VITE_API_URL` | Base URL API backend (misal `https://grosir.radiantcode.web.id/api`) |
| `VITE_MIDTRANS_CLIENT_KEY` | Client key Midtrans untuk Snap JS SDK |
| `VITE_MIDTRANS_IS_PRODUCTION` | `false` untuk URL Snap sandbox, `true` untuk produksi |

*(Setelah mengubah variabel `VITE_*`, jalankan ulang `npm run build` di `frontend/`).*

---

## Integrasi Midtrans & Ongkir

- **Midtrans**: `shared/utils/midtransSnap.js` otomatis memilih URL Snap sandbox vs production berdasarkan `VITE_MIDTRANS_IS_PRODUCTION` dan membaca `VITE_MIDTRANS_CLIENT_KEY`. Arahkan Payment Notification URL di dashboard Midtrans ke:
  ```text
  https://grosir.radiantcode.web.id/api/payments/notification
  ```
- **Ongkir Ekspedisi/Kargo**: default `SHIPPING_DRIVER=mock` mengembalikan estimasi JNE REG, J&T EZ, JNE JTR, Indah Cargo, dan Sentral Cargo berbasis berat volumetrik. Isi API key `BITESHIP_API_KEY` atau `RAJAONGKIR_API_KEY` lalu ubah `SHIPPING_DRIVER` saat siap live.

---

## Pengujian & Validasi

### Backend (PHPUnit)
```bash
cd backend
php artisan test --filter="WholesalePricingTest|ShippingAndInvoiceTest"
```
> Untuk menjalankan test tanpa MariaDB lokal, gunakan `DB_CONNECTION=sqlite DB_DATABASE=:memory:`.

### Frontend (Lint & Build)
```bash
cd frontend
npm run lint
npm run build
```

---

## Catatan Penting & Lisensi

- **Seeders Produksi**: Jangan menjalankan `DatabaseSeeder` langsung di produksi untuk toko mainan karena masih berisi data dummy elektronik dan bug kunci kategori `elektronik-gadget`. Gunakan `WholesaleSettingsSeeder` dan `CmsSeeder` secara terpisah.
- **Migrasi Lama**: Migrasi `2026_09_27_200001_add_content_editor_role_to_users.php` memakai sintaks MySQL/MariaDB (`MODIFY COLUMN ENUM`).
- **Lisensi**: Proyek ini dirilis di bawah lisensi [MIT](https://opensource.org/licenses/MIT).
