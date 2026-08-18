# PROJECT AUDIT — Blog CMS (Vanilla PHP)

> Audit ini bersifat **read-only** (tidak ada kode yang diubah). Status per item menggunakan:
> **[DONE]** = berfungsi penuh, **[PARTIAL]** = ada tapi cacat/tidak lengkap, **[MISSING]** = tidak ada / tidak berfungsi sama sekali.

Tanggal audit: 2026-08-16
Cakupan: `app/`, `routes/`, `config/`, `database/migrations/`, `public/`, `tests/`, `composer.json`, `phpunit.xml`, `README.md`.

---

## 🚨 TEMUAN PALING KRITIS (baca ini dulu)

**Router (`app/Core/App.php`) tidak mendukung parameter dinamis sama sekali.**
`run()` melakukan exact-match `$this->routes[$method][$uri]` — tidak ada konversi `{slug}` / `{id}` menjadi regex. Karena route didaftarkan secara literal (`/blog/{slug}`, `/posts/{id}/edit`, `/posts/{id}`, `/posts/{id}/delete`), request nyata seperti `/blog/hello-world` **tidak akan pernah match** dan selalu 404.

Dampaknya ke fitur CRUD Post via HTTP (bukan via test yang memanggil Controller langsung):
| Route | Status nyata di HTTP layer |
|---|---|
| `GET /blog` | [DONE] — route statis, cocok |
| `GET /blog/{slug}` (lihat 1 artikel) | **[MISSING]** — 404 selalu |
| `GET /posts` | [DONE] |
| `GET /posts/create`, `POST /posts` | [DONE] |
| `GET /posts/{id}/edit` | **[MISSING]** — 404 selalu |
| `POST /posts/{id}` (update) | **[MISSING]** — 404 selalu |
| `POST /posts/{id}/delete` | **[MISSING]** — 404 selalu |

Bahkan seandainya matching diperbaiki, `App::run()` memanggil `call_user_func($route['handler'])` **tanpa argumen**, padahal handler-nya `function (int $id) use (...)`. Dan middleware dijalankan lewat `$middlewareClass::handle()` tanpa argumen, padahal `AuthorMiddleware::handle(int $postId, ...)` mewajibkan parameter tanpa default → akan menghasilkan `ArgumentCountError` (fatal) begitu route benar-benar match.

**Kesimpulan: fitur Update & Delete Post, serta halaman "lihat 1 artikel", secara fungsional TIDAK BISA diakses lewat browser sama sekali di kondisi kode saat ini**, walaupun logikanya (Controller, Model, Middleware, View, test) sudah lengkap dan sebagian besar sudah benar secara terisolasi. Ini adalah gap antara "kode yang diuji" dan "kode yang benar-benar jalan end-to-end", karena test memanggil method Controller/Middleware secara langsung (bypass router), bukan lewat `App::run()`.

---

## 1. STRUKTUR PROYEK

| Item | Status | Catatan |
|---|---|---|
| Struktur MVC dasar (Controllers/Models/Views) | [DONE] | Konsisten, PSR-4 autoload (`App\` → `app/`, `Tests\` → `tests/`) |
| Folder `Core` (App/Database/SessionHelper) | [DONE] | Cukup rapi sebagai infrastruktur inti |
| Folder `Middleware` | [DONE] | Ada, tapi lihat temuan kritis di atas soal integrasi ke router |
| Layer `Service`/business-logic terpisah dari Controller | [MISSING] | Tidak ada folder `Services`. Validasi & query campur di Model (untuk aplikasi sekecil ini itu wajar, tapi mulai ada gejala Controller ikut menyimpan logic yang harusnya di Model, misal auto-excerpt di `PostController::store()`) |
| Routing terpusat (`routes/web.php`) | [PARTIAL] | Ada, tapi 9 blok route menduplikasi pola `ob_start(); require view; $content = ...; require layout;` — seharusnya jadi 1 helper `render()` di `App`/View class |
| Konfigurasi environment (`.env`, `config/`) | [DONE] | `.env` & `.env.example` ada, `config/config.php` & `config/database.php` rapi |
| File yang tidak wajar / di tempat aneh | [PARTIAL] | `app/snapshot.txt` adalah catatan kerja developer (bukan source code) yang nyasar ke folder `app/` — sebaiknya di root atau dihapus dari VCS. `public/uploads/` berisi 2 file gambar hasil upload test (`post_6a8145...jpg`, `post_6a8147...png`) yang ter-commit — harus di-`.gitignore`, bukan disimpan di repo |
| Folder `public/css/` dan `public/js/` | [MISSING] | Ada foldernya tapi **kosong** — semua CSS ditulis inline di `app/Views/layouts/main.php` dan `dashboard.php` (duplikasi style, tidak reusable, tidak di-cache browser) |
| Helper `csrf_field()` di `config/config.php` | [PARTIAL] | Didefinisikan tapi **tidak pernah dipakai** — semua view menulis ulang manual `<input type="hidden" name="_csrf_token" value="...">` (duplikasi, lihat bagian 3) |
| Migration tool | [MISSING] | Hanya file `.sql` mentah, dijalankan manual via `mysql ... < file.sql` (lihat README). Tidak ada version tracking, tidak ada rollback/down migration, tidak ada seeder |

---

## 2. FITUR PER MODUL

### Modul: Auth (Register / Login / Logout)

| Fitur | Status | Catatan |
|---|---|---|
| Register (Create user) | [DONE] | Validasi username/email/password, cek duplikat, bcrypt cost 12 |
| Tampilkan error & old input di form register | [PARTIAL] | `AuthController::showRegisterForm()` memanggil `SessionHelper::getFlash('flas_message')` — **typo key** (`flas_message` bukan `flash_message`), jadi flash message sukses/gagal register **tidak pernah muncul** di halaman itu |
| Flash message di `register.php` | [PARTIAL] | View ini malah baca `$_SESSION['flash_message']` langsung (bukan lewat `SessionHelper::getFlash()`), padahal seluruh sistem flash disimpan di `$_SESSION['_flash'][key]`. Kode ini efektif **mati** (dead code) — tidak pernah menampilkan apa pun |
| Login (Read/verify credential) | [DONE] | Password diverifikasi dengan `password_verify`, generic error message (tidak bocorkan email vs password salah) |
| Logout | [DONE] | Session di-destroy penuh dan di-restart untuk flash message |
| Session fixation prevention | [DONE] | `session_regenerate_id(true)` dipanggil di `SessionHelper::login()` |
| Ownership / role (author vs admin) | [MISSING] | Tidak ada konsep role sama sekali — semua user yang login adalah "author" untuk post miliknya sendiri, tidak ada admin/superuser |
| CSRF protection | [DONE] (logic) / [PARTIAL] (delivery) | Token dicek di semua POST action; tapi lihat temuan router — meski begitu form register/login sendiri statis (bukan lewat `{param}` route) jadi CSRF di sana **berfungsi** |
| Update/Delete User (akun sendiri) | [MISSING] | Tidak ada fitur ubah profil, ganti password, atau hapus akun |
| Lupa password / reset password | [MISSING] | Tidak ada |
| Rate limiting / brute-force protection login | [MISSING] | Tidak ada pembatasan percobaan login |

### Modul: Posts (CRUD Artikel)

| Fitur | Status | Catatan |
|---|---|---|
| Create (store) | [DONE] end-to-end | Route statis `POST /posts`, benar-benar bisa diakses via HTTP |
| Read — list milik sendiri (`/posts`) | [DONE] | Route statis, berfungsi. Tapi ada logic aneh: `if ($currentUserId !== (int) $_SESSION['user_id'])` di `PostController::index()` — ini **tautologi** (`$currentUserId` diambil dari `$_SESSION['user_id']` itu sendiri via `currentUser()`), jadi kondisi ini tidak pernah bermakna/tidak pernah true. Kemungkinan sisa refactor yang belum dibersihkan |
| Read — list publik (`/blog`) | [DONE] | Route statis, berfungsi, pagination OK |
| Read — single post (`/blog/{slug}`) | **[MISSING]** | Lihat temuan kritis — route dinamis tidak pernah match |
| Update (edit form + submit) | **[MISSING]** | Route dinamis `{id}` tidak pernah match → 404 di HTTP layer, walau `PostController::update()` sendiri sudah benar & teruji |
| Delete | **[MISSING]** | Sama seperti Update — 404 di HTTP layer |
| Slug auto-generate + unique | [DONE] | `generateUniqueSlug()` pakai `transliterator_transliterate` + suffix counter, teruji baik |
| Excerpt auto-generate | [DONE] | Ada di `PostController::store()`, tapi **tidak diterapkan ulang di `update()`** — kalau user mengedit body tanpa mengisi excerpt manual, field excerpt lama tetap dipakai apa adanya (tidak pernah di-generate ulang saat update) → [PARTIAL] sebenarnya lebih tepat untuk fitur ini secara keseluruhan |
| Upload gambar (validasi MIME + size) | [DONE] | Whitelist MIME via `finfo`, ekstensi dipetakan dari MIME (bukan dari nama file asli) — aman dari upload file eksekutabel |
| Status draft/published | [DONE] | Enum di DB, divalidasi di `PostModel::validate()` |
| Draft preview untuk owner | [DONE] secara logic di `PostController::show()`, tapi **tidak bisa diakses** karena route `/blog/{slug}` tidak match (lihat temuan kritis) |
| Authorization kepemilikan (AuthorMiddleware) | [PARTIAL] | Logic-nya benar dan diuji di `AuthorMiddlewareTest` (test memanggil `handle()` langsung dengan argumen) — tapi **tidak pernah benar-benar dijalankan lewat request HTTP asli** karena router tidak meneruskan parameter apa pun ke middleware, dan route-nya sendiri juga tidak match. Middleware ini efektif **tidak aktif** di production |
| Pagination | [DONE] | Untuk `/posts` dan `/blog`, konsisten dengan `total_pages` |
| Redirect bug di `routes/web.php` untuk `show()` | [PARTIAL] | `header('Location: ', $result['redirect']); exit;` — argumen kedua `header()` seharusnya `bool $replace`, bukan URL. Redirect akan mengirim header `Location: ` kosong (tanpa URL tujuan) |
| Bug syntax view `posts/index.php` | [PARTIAL] | Baris pertama file adalah `</php /** @var ... */ ?>` (harusnya `<?php`) — bukan tag PHP valid, sehingga teks komentar itu **tercetak literal ke halaman** sebelum `<h1>` |

---

## 3. POLA & STANDAR

| Item | Status | Catatan |
|---|---|---|
| Penamaan class/method (PascalCase/camelCase) | [DONE] | Konsisten: `PostController`, `UserModel`, `handleRegister()`, dll mengikuti konvensi PHP standar |
| Duplikasi kode — CSRF field HTML | [PARTIAL] | Pola `<input type="hidden" name="_csrf_token" value="<?= htmlspecialchars(...) ?>">` diulang manual di 6+ view (`login.php`, `register.php`, `create.php`, `edit.php`, `index.php`, `dashboard.php`, `show.php`, `main.php`) padahal helper `csrf_field()` sudah ada tapi tidak dipakai |
| Duplikasi kode — validasi CSRF di Controller | [PARTIAL] | Blok `if (!SessionHelper::validateCsrfToken(...)) { flash(...); return redirect; }` diulang identik di 6 method (`handleRegister`, `handleLogin`, `store`, `update`, `destroy`) — kandidat kuat untuk diekstrak jadi 1 method/trait `requireValidCsrf()` |
| Duplikasi kode — render view+layout di routes | [PARTIAL] | 9 blok route di `web.php` mengulang pola identik `ob_start()`/`require view`/`$content = ob_get_clean()`/`require layout` — seharusnya method `App::render($view, $data)` |
| Dependency Injection konsisten | [PARTIAL] | `AuthController`/`PostController`/`PostModel`/`UserModel` menerima `Database` via constructor (baik) — tapi `AuthorMiddleware::handle()` **membuat koneksi database sendiri** dari `config/database.php` kalau `$postModel` tidak diberikan, melanggar pola DI yang sudah dibangun (dan disebutkan sendiri sebagai utang teknis di `app/snapshot.txt`) |
| Komentar/TODO yang belum selesai | [DONE] tidak ditemukan | Tidak ada `TODO`/`FIXME` literal di kode. Tapi `app/snapshot.txt` (bukan kode, catatan kerja) berisi daftar rencana sprint yang eksplisit belum dikerjakan (lihat item "RENCANA SPRINT BERIKUTNYA": harmonisasi DI, test AuthController, test middleware, dsb — sebagian sudah dikerjakan setelah snapshot ini dibuat) |
| Placeholder / stub kosong | [MISSING] ditemukan | Tidak ada method kosong/stub |
| Konsistensi bahasa (pesan UI campur ID, nama variabel Inggris) | [DONE] | Konsisten: pesan user-facing Bahasa Indonesia, kode & nama variabel Inggris — pola yang disengaja dan rapi |
| Error handling global (uncaught exception) | [MISSING] | Tidak ada custom error handler / exception handler di `public/index.php`. `PDOException` dari `Database::connect()` bisa bocor stack trace ke user di production karena tidak ada try/catch di level bootstrap |
| Konfigurasi debug (`app_debug`) | [PARTIAL] | Didefinisikan di `config/config.php` tapi **tidak pernah dipakai** untuk mengatur `display_errors`/error reporting — dead config |
| Cookie `secure` hardcoded `false` | [PARTIAL] | `SessionHelper::start()` set `'secure' => false` dengan komentar "set true di production" — tidak env-driven, berisiko lupa diubah saat deploy HTTPS |

---

## 4. TES

| Aspek | Status | Detail |
|---|---|---|
| Jumlah file test | [DONE] | 7 file: `DatabaseTest`, `AuthControllerTest`, `LoginFlowTest`, `PostControllerTest` (integration), `AuthMiddlewareTest`, `AuthorMiddlewareTest`, `PostModelTest`, `UserModelTest` (unit) — total sekitar 45+ test method |
| Jenis test | [PARTIAL] | Semua **integration test** yang butuh koneksi MySQL nyata (`blog_cms_test`), dibungkus transaction rollback di `TestCase`. **Tidak ada unit test murni** (tanpa DB) untuk logic pure seperti `PostModel::slugify()` (private, tidak testable langsung) atau validasi format |
| Test untuk `UserModel` | [DONE] | Coverage baik: register sukses, hash bcrypt, validasi kosong/invalid/pendek, duplikat email/username, karakter spesial, verifyCredentials sukses/gagal |
| Test untuk `PostModel` | [DONE] | Create, find by id/slug, update, delete, default status — coverage baik |
| Test untuk `AuthController` | [PARTIAL] | Hanya 2 test (register sukses & gagal validasi). **Tidak ada test CSRF-invalid untuk register**, tidak ada test untuk `showRegisterForm()`/`showLoginForm()` |
| Test untuk Login/Logout flow | [DONE] | 5 test mencakup sukses, password salah, email tidak ada, logout, CSRF ditolak |
| Test untuk `PostController` | [DONE] | Cukup lengkap: store (sukses/validasi/CSRF/excerpt), update (modif/preserve image), destroy, show (published/draft-owner/draft-non-owner/404), index (isolasi antar-user) |
| Test untuk Middleware | [DONE] | `AuthMiddlewareTest` & `AuthorMiddlewareTest` — tapi **keduanya memanggil method secara langsung**, bukan lewat `App::run()`/HTTP simulation, sehingga **tidak mendeteksi bug router kritis** di atas |
| Test untuk `App` (router) | **[MISSING]** | **Tidak ada test sama sekali** untuk `App::get()`/`post()`/`run()`. Ini kenapa bug routing dinamis & pemanggilan middleware tanpa argumen tidak pernah ketahuan |
| Test untuk `SessionHelper` | [MISSING] | Tidak ada test unit langsung (hanya teruji tidak langsung lewat test lain) — misal `generateCsrfToken()`/`validateCsrfToken()` tidak punya test unit sendiri |
| Test untuk file upload (`handleFileUpload`) | [MISSING] | Tidak ada test untuk validasi MIME type/size/nama file — method `private`, sulit ditest tanpa refactor |
| Test untuk views/templates | [MISSING] | Tidak ada test render/snapshot untuk output HTML (wajar untuk aplikasi kecil, tapi berarti bug seperti `</php` di `posts/index.php` tidak akan pernah tertangkap otomatis) |
| CI/automasi test | [MISSING] | Tidak ada file CI (`.github/workflows`, dll). Test butuh MySQL manual sesuai README — tidak reproducible otomatis |

---

## 5. RINGKASAN AKHIR

### Skor kesehatan proyek: **5.5 / 10**

**Alasan:**
- **Kualitas kode per-lapisan (Model, Controller, Middleware, sebagian besar test) tergolong baik** — prepared statement konsisten, password di-hash benar, CSRF divalidasi, XSS di-escape hampir di semua tempat, testing untuk logic bisnis cukup rapi dan terstruktur (AAA pattern, transaction rollback).
- Namun ada **satu bug arsitektural fatal di `App::run()`** (router tanpa dynamic route matching, tanpa argument passing ke handler/middleware) yang membuat sebagian besar fitur inti CRUD (lihat 1 artikel, edit, update, delete) **tidak bisa diakses sama sekali lewat browser**, meskipun lapisan di bawahnya (Controller/Model) sudah benar dan teruji. Ini adalah gap klasik "unit teruji tapi integrasi end-to-end tidak pernah divalidasi" — karena tidak ada satu pun test untuk `App::run()` sendiri.
- Banyak duplikasi kode kecil-menengah (CSRF field HTML, validasi CSRF per-controller, render view+layout) yang menurunkan maintainability tapi tidak menurunkan fungsi.
- Beberapa bug kecil tapi nyata: typo flash key di register, `header('Location: ', ...)` salah argumen, `</php` di `posts/index.php`, kondisi tautologi di `PostController::index()`.

### 5 Hal Paling Penting untuk Diperbaiki/Dilengkapi Dulu

1. **Perbaiki `App::run()` agar mendukung dynamic route segments (`{id}`, `{slug}`)** dan meneruskan parameter yang di-capture ke handler **dan** ke middleware. Ini blocker nomor satu — tanpa ini, fitur Update/Delete Post dan halaman single-post tidak pernah bisa dipakai di production sama sekali.
2. **Tambahkan test untuk `App`/router** (simulasi `$_SERVER['REQUEST_URI']`/`REQUEST_METHOD` lalu assert handler & middleware dipanggil dengan argumen benar) — supaya kelas bug di atas tidak lolos lagi ke production.
3. **Perbaiki bug-bug kecil yang sudah teridentifikasi**: `</php` di `app/Views/posts/index.php`, `header('Location: ', $result['redirect'])` di `routes/web.php` (route `/blog/{slug}`), typo `getFlash('flas_message')` di `AuthController::showRegisterForm()`, dan flash message manual di `register.php` yang tidak pernah terpanggil.
4. **Rapikan integrasi CSRF & ownership check**: ekstrak validasi CSRF berulang jadi 1 helper/trait, pastikan `AuthorMiddleware` benar-benar dijalankan router (terkait poin 1) dan tidak lagi membuat koneksi `Database` sendiri di luar pola DI yang sudah dipakai di tempat lain.
5. **Tambah error handling global & harden konfigurasi produksi**: bungkus bootstrap (`public/index.php`) dengan exception handler agar `PDOException`/error lain tidak bocor ke output; jadikan `secure` cookie & `display_errors` env-driven (pakai `app_debug`/`app_env` yang sudah ada di config tapi belum dipakai).
