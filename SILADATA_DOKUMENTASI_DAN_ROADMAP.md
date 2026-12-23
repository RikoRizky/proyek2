# SILADATA — Dokumentasi Sistem, Arsitektur, & Roadmap Aplikasi

Dokumen ini merupakan ringkasan teknis dan fungsional menyeluruh aplikasi **SILADATA (Sistem Informasi Layanan Data Akreditasi)**, disusun sebagai referensi konteks lengkap untuk penyusunan **jurnal ilmiah, laporan penelitian, dokumentasi proyek, maupun onboarding developer/AI**.

---

## 1. Ringkasan Eksekutif & Identitas Sistem

- **Nama Aplikasi:** SILADATA (Sistem Informasi Layanan Data Akreditasi)
- **Jenis Sistem:** Platform SaaS (*Software as a Service*) Multi-Tenant berbasis Web untuk manajemen, pengisian, validasi internal, dan pelaporan data akreditasi Perguruan Tinggi & Program Studi.
- **Stack Teknologi Utama:**
  - **Backend:** PHP `8.5.12` (requirement `^8.2`), Laravel Framework `11.54.0` (`^11.31`)
  - **Frontend:** Blade Templates, Tailwind CSS `^3.1.0`, Alpine.js `^3.4.2`, Vite `^6.0.11`, Axios `^1.7.4`
  - **Autentikasi & OAuth:** Laravel Breeze `^2.4`, Laravel Socialite `^5.29` (Google OAuth)
  - **Pemrosesan Dokumen & Spreadsheet:** `phpoffice/phpspreadsheet` `^5.10` (import/export LKPS `.xlsx`), `barryvdh/laravel-dompdf` `^3.1` (ekspor laporan PDF)
  - **Payment Gateway:** `midtrans/midtrans-php` `^2.6` (Snap Payment & Webhook)
  - **Testing & Coverage:** PHPUnit `^11.0.1` + PCOV (`125` tests, `1210` assertions)

---

## 2. Latar Belakang & Permasalahan yang Diselesaikan

Dalam proses penyusunan dokumen akreditasi perguruan tinggi (khususnya **LED — Laporan Evaluasi Diri** dan **LKPS — Laporan Kinerja Program Studi**), institusi sering menghadapi kendala berikut:
1. **Fragmentasi Dokumen & Versi Tidak Terkontrol:** Dokumen LED dan bukti pendukung tersebar di banyak folder lokal/Google Drive tanpa riwayat versi (*versioning*) dan status validasi yang jelas.
2. **Kerumitan Pengisian Tabel LKPS:** Format tabel LKPS di Excel memiliki struktur kompleks (header bertingkat/2D *merged headers*, *row merges*, rumus total, dan validasi kolom) yang menyulitkan kolaborasi antar-unit.
3. **Proses Review & Revisi Lambat:** Tim penjaminan mutu internal Perguruan Tinggi/UPPS kesulitan melacak bagian mana yang sudah sesuai, mana yang menunggu validasi, dan berkas/tautan spesifik mana yang perlu direvisi oleh Program Studi.
4. **Ketiadaan Monitoring Progres Real-Time:** Pimpinan PT/UPPS membutuhkan ringkasan capaian LED dan LKPS per program studi secara terukur beserta laporan PDF siap cetak.

**SILADATA** menyelesaikan permasalahan tersebut melalui satu platform terpadu dengan pemisahan instrumen **LED** dan **LKPS**, editor tabel LKPS interaktif ala Excel langsung di browser, mekanisme validasi berjenjang dengan target revisi spesifik, notifikasi real-time (in-app & email), arsip dokumen terhubung, serta model berlangganan SaaS multi-institusi.

---

## 3. Aktor, Role, & Kontrol Akses (RBAC Multi-Tenant)

Sistem menerapkan 3 peran utama (`App\Enums\UserRole`) yang dilindungi oleh middleware `EnsureUserRole` dan `CheckSubscriptionStatus`:

| Role | Deskripsi Aktor | Hak Akses & Tanggung Jawab Utama |
| :--- | :--- | :--- |
| **Admin** (`admin`) | Pengelola Platform SILADATA | Mengelola akun Admin, Perti (Perguruan Tinggi), dan Prodi; mengelola modul & persyaratan instrumen akreditasi; memantau transaksi pembayaran Midtrans, diskusi/pesan publik, overview pengajuan seluruh unit, mengirim *Broadcast Notification* (in-app + email massal), serta mengunduh laporan PDF per Perti/Prodi. |
| **Perti** (`perti`) | Perguruan Tinggi / UPPS (Tenant) | Mengelola akun Program Studi di bawah naungannya (sesuai kuota paket langganan); memantau progres LED & LKPS tiap Prodi; melakukan review & validasi (Approve / Revisi dengan catatan & target file/link spesifik) per item maupun *batch validate*; mengulas & mengekspor tabel LKPS Prodi; mengelola arsip dokumen institusi; serta mengunduh laporan PDF PT. |
| **Prodi** (`prodi`) | Program Studi / Unit Kerja | Mengunggah dokumen LED (file lokal multi-upload atau tautan Google Drive) dengan *versioning* otomatis; mengisi/mengedit/mengimpor/mengekspor tabel LKPS interaktif; mengelola arsip dokumen pendukung yang terhubung dengan syarat LED/LKPS; mencari data lintas modul/arsip; menerima notifikasi revisi/persetujuan real-time; serta mengunduh laporan PDF Prodi. |

**Isolasi Multi-Tenant & Kuota Paket Langganan:**
- Setiap user `Perti` memiliki profil `Perti`, dan setiap user `Prodi` terhubung melalui `prodis.perti_id`. Seluruh controller Perti (`ProdiController`, `ProdiProgressController`, `LkpsReviewController`, `SubmissionController`) memvalidasi kepemilikan `perti_id` agar satu institusi tidak dapat mengakses data institusi lain.
- Paket langganan terdiri dari:
  - **Starter** (Rp 1.500.000/tahun): Maksimal 3 akun Prodi, unggah dokumen via tautan Google Drive (unggah file langsung & arsip file diblokir).
  - **Pro** (Rp 3.500.000/tahun): Maksimal 10 akun Prodi, unggah file langsung & arsip dokumen, ekspor laporan PDF.
  - **Enterprise** (Rp 7.500.000/tahun): Akun Prodi tidak terbatas, unggah file langsung, ekspor laporan PDF.

---

## 4. Fitur Inti & Alur Bisnis Sistem

### 4.1. Pemisahan Instrumen Resmi LED & LKPS
- Katalog instrumen dikelola melalui `App\Support\LedInstrumentCatalog` dan tabel `modules` + `requirements` (dengan kolom `input_type` dan `table_code`).
- Struktur LED mengikuti sistematika instrumen resmi:
  - **I. Pendahuluan** (Dasar Penyusunan, Tim Penyusun, Mekanisme Kerja)
  - **A. Kondisi Eksternal** (Lingkungan Makro, Lingkungan Mikro & Data Sekunder, Peluang & Ancaman)
  - **B. Profil Unit Pengelola Program Studi** (Sejarah, VMTS & Tata Nilai, SOTK, Mahasiswa & Lulusan, Dosen & Tendik, Keuangan/Sarpras, SPMI, Kinerja UPPS & PS)
  - **C. Kriteria Akreditasi** (Kriteria 1–8 beserta indikator dokumen LED dan kode tabel LKPS)
  - **D. Analisis & Penutup**
- Pada halaman modul Prodi maupun monitoring Perti, tampilan dipisah tegas antara tab **Dokumen LED** dan tab **Tabel LKPS**, serta perhitungan progres (`UploadProgress`) memisahkan capaian `led_uploaded` / `led_total` dan `lkps_uploaded` / `lkps_total`.

### 4.2. Pengajuan Dokumen LED & Versioning (`UnitKerja\SubmissionController`)
- Mendukung **Single Upload** (AJAX JSON maupun Form) dan **Batch Upload** per modul (`batchStore`).
- Prodi dapat menggabungkan **multiple files** dan **multiple Google Drive links**, serta mempertahankan file/link lama (`keep_files`, `keep_links`) saat mengunggah revisi.
- Setiap unggahan baru otomatis menaikkan nomor `version` dan mereset status menjadi `uploaded` (menunggu validasi).
- Dilengkapi deteksi batas unggahan PHP (`AccreditationUpload`: ukuran maks per file, jumlah file per batch, dan pesan kesalahan terstruktur).

### 4.3. Editor, Viewer, Import & Export LKPS Ala Spreadsheet (`LkpsExcelService`, `UnitKerja\LkpsController`, `Perti\LkpsReviewController`)
- **Import & Export Excel (`.xlsx`/`.xls`):** Menggunakan `PhpOffice\PhpSpreadsheet` untuk mem-parsing berbagai pola tabel LKPS resmi (termasuk tabel matriks seperti `2B1` dan tabel header bertingkat seperti `1A5`).
- **Editor Tabel Interaktif di Browser (`lkps.viewer` / `lkps.edit`):**
  - Mendukung penggabungan sel header 2D (*colspan* & *rowspan* pada `header_structure`) dan penggabungan baris (`row_merges`).
  - Mendukung navigasi keyboard & *copy-paste* langsung dari Microsoft Excel / Google Sheets.
  - Dilengkapi **auto-save draft lokal** sehingga pengguna yang keluar sebelum menyimpan mendapat konfirmasi untuk melanjutkan pekerjaan terakhir.
  - Menjaga judul sub-kolom yang dikosongkan tetap kosong saat disimpan dan memisahkan kolom aksi dari mode pratinjau.

### 4.4. Validasi Perti & Revisi Terarah (`Perti\SubmissionController`, `Perti\ProdiProgressController`, `Perti\LkpsReviewController`)
- Perti dapat memvalidasi satu per satu dokumen LED maupun tabel LKPS dengan status **Sesuai (`approved`)** atau **Perlu Revisi (`revision`)**.
- Khusus status **Revisi**, Perti dapat mencentang **target berkas atau tautan Google Drive tertentu** (`target_files`, `target_links`) beserta catatan (`validation_notes`) agar Prodi langsung tahu item mana yang harus diperbaiki.
- Perti juga dapat melakukan **Batch Validate** untuk menyetujui banyak item sekaligus dalam satu modul.

### 4.5. Sistem Notifikasi Real-Time & Broadcast (`NotificationDispatcher`, `BroadcastController`, `SendBroadcastEmail`)
- **Notifikasi Aktivitas Akreditasi (`AccreditationActivityNotification`):**
  - Mengirim notifikasi **in-app (lonceng web)** dan **email** secara real-time saat Prodi mengunggah LED/LKPS (diagregasi per Prodi agar lonceng Perti tetap ringkas, misalnya *"Prodi X perlu divalidasi"*) dan saat Perti menyetujui atau meminta revisi ke Prodi.
- **Admin Broadcast (`BroadcastController`):**
  - Admin dapat mengirim pengumuman ke seluruh user, khusus Perti, atau khusus Prodi.
  - Notifikasi lonceng web disimpan instan (<50ms), sedangkan email massal dikirim di latar belakang menggunakan `defer()->always()` dengan *rate-limiting* (`600ms`/email) agar aman berjalan di shared hosting (Hostinger LiteSpeed/PHP-FPM) tanpa bergantung pada cron queue worker.
  - Tersedia tabel **Riwayat Notifikasi Terkirim (`broadcast_logs`)** beserta fitur hapus satuan dan hapus selektif (*sisakan 7 hari terakhir*, *sisakan 30 hari terakhir*, atau *hapus semua*).

### 4.6. Arsip Dokumen Pendukung & Pencarian Terpadu (`SupportingDocumentService`, `UnifiedSearchService`)
- Prodi dan Perti dapat menyimpan dokumen arsip pendukung (SK, SOP, Sertifikat, Laporan, dll.) dengan metadata tahun akademik, kategori, berkas, dan tautan Drive.
- Setiap arsip dapat ditautkan ke `requirement_id` atau `table_code` tertentu (`RelatedArchiveLinkage`), sehingga muncul otomatis sebagai referensi di halaman modul LED, tabel LKPS, dan viewer pengajuan.
- Fitur **Unified Search** (`perti.search`, `unit.search`) memungkinkan pencarian instan berdasarkan judul, modul, tabel LKPS, maupun arsip dengan filter kategori.

### 4.7. Pembayaran SaaS Midtrans, Registrasi Perti, & Google OAuth
- Alur publik: Landing page (`/`) -> Halaman Harga (`/harga`) -> Form Checkout (`/checkout/{package}`) -> Pembayaran Midtrans Snap (`/checkout/payment/{order_id}`) -> Halaman Selesai (`/payment/finish` yang juga melakukan pengecekan status aktif ke API Midtrans sebagai cadangan jika webhook terlambat).
- `MidtransWebhookController` menangani callback `capture`, `settlement`, `pending`, `deny`, `expire`, dan `cancel`, otomatis mengaktifkan/memperpanjang paket (`package_valid_until`), dan mengirim `PaymentSuccessMail`.
- Pendaftaran akun Perti baru setelah pembayaran mendukung form registrasi bertoken (`/register-perti/{token}`) maupun login/registrasi cepat via **Google OAuth** (`/auth/google`).

### 4.8. Ringkasan Progres & Ekspor Laporan PDF (`Admin\ReportController`)
- Menghitung progres kelengkapan LED dan LKPS secara akurat per Prodi dan agregat per Perti.
- Menghasilkan dokumen PDF resmi berukuran A4 (*portrait*) melalui `Barryvdh\DomPDF` lengkap dengan kop/logo SILADATA, ringkasan persentase, status tiap kriteria LED & tabel LKPS, serta catatan validasi.

---

## 5. Arsitektur Kode & Struktur Direktori Utama

```text
app/
├── Enums/
│   ├── SubmissionStatus.php          # pending, uploaded, revision, approved
│   └── UserRole.php                  # admin, perti, prodi
├── Http/
│   ├── Controllers/
│   │   ├── Admin/                    # Dashboard, Analytics, User, Perti, Prodi, Module, Requirement,
│   │   │                             # SubmissionOverview, Transaction, Discussion, Broadcast, Report
│   │   ├── Auth/                     # Login, Register, Password Reset, Email Verification, Google OAuth
│   │   ├── Concerns/                 # Trait ManagesSupportingDocuments, SendsSubmissionFile
│   │   ├── Perti/                    # Prodi CRUD, ProdiProgress, SubmissionController, LkpsReview, Search, Archives
│   │   ├── UnitKerja/                # SubmissionController, LkpsController, Search, Archives
│   │   ├── CheckoutController.php    # Checkout publik & Upgrade paket langganan
│   │   ├── MidtransWebhookController.php
│   │   ├── NotificationController.php
│   │   ├── PertiRegistrationController.php
│   │   ├── DashboardController.php
│   │   ├── DiscussionController.php
│   │   ├── HomeController.php
│   │   └── ProfileController.php
│   └── Middleware/                   # EnsureUserRole, CheckSubscriptionStatus
├── Jobs/ & Mail/ & Notifications/    # SendBroadcastEmail, BroadcastMail, PaymentSuccessMail, AccreditationActivityNotification
├── Models/                           # User, Perti, Prodi, Module, Requirement, Submission, LkpsSubmission,
│                                     # SupportingDocument, Transaction, Discussion, BroadcastLog
├── Services/
│   ├── LkpsExcelService.php          # Parser & exporter Excel LKPS (header 2D, merge cells, matrix)
│   ├── NotificationDispatcher.php    # Pengiriman & agregasi notifikasi in-app + email
│   ├── SupportingDocumentService.php # Manajemen arsip & relasi ke LED/LKPS
│   └── UnifiedSearchService.php      # Pencarian terpadu lintas modul, tabel, dan arsip
└── Support/
    ├── AccreditationUpload.php       # Validasi ukuran, mime, & batas upload PHP
    ├── LedInstrumentCatalog.php      # Katalog resmi instrumen LED & kode tabel LKPS
    └── UploadProgress.php            # Kalkulasi progres LED + LKPS per unit & per Perti
```

**Skema Tabel Database Utama (`database/migrations/`):**
`users`, `pertis`, `prodis`, `modules`, `requirements`, `submissions`, `lkps_submissions`, `supporting_documents`, `transactions`, `discussions`, `notifications`, `broadcast_logs`, `jobs`, `cache`.

---

## 6. Kualitas Pengujian Otomatis & Code Coverage

Seluruh fungsionalitas inti telah diverifikasi dengan test suite otomatis menggunakan **PHPUnit 11 + PCOV**:
- **Total Pengujian:** **125 Feature & Unit Tests** (`1210 assertions`, `0 failed`)
- **Metrik Code Coverage (PCOV):**
  - **Lines:** **99.60%** (`5515 / 5537`)
  - **Functions & Methods:** **98.40%** (`308 / 313`)
  - **Classes & Traits:** **94.59%** (`70 / 74`)
- **Cakupan Pengujian (`tests/Feature/`):**
  - `AdminCrudOauthAndDocumentStreamTest`, `PertiManagementTest`, `PertiValidationTest`
  - `LedOutlineStructureTest`, `LkpsFullParserAndReviewTest`, `LkpsMergedTableTest`, `LkpsViewerEditorTest`
  - `UnitSubmissionBatchUploadTest`, `SupportingDocumentArchiveTest`, `RelatedArchiveLinkageTest`
  - `RealtimeNotificationTest`, `CheckoutSubscriptionAndWebhookTest`, `DashboardAndPdfProgressTest`, `ReportExportLkpsTest`
  - `FinalCoveragePolishTest`, `CoverageBoostTest`, `HttpCoverageTest`, `Auth/*`, `ProfileTest`

---

## 7. Roadmap Pengembangan Aplikasi (Evolusi & Rencana Lanjutan)

### Fase yang Telah Diselesaikan (v1.0 – v2.0)
1. **Fase 1 — Fondasi Sistem & RBAC:** Autentikasi multi-role (`Admin`, `Perti`, `Prodi`), manajemen modul & syarat akreditasi, unggah berkas LED, dan validasi dasar.
2. **Fase 2 — Komersialisasi SaaS & OAuth:** Integrasi payment gateway Midtrans Snap + Webhook, manajemen masa aktif paket (`Starter`, `Pro`, `Enterprise`), registrasi bertoken, dan Google OAuth.
3. **Fase 3 — Digitalisasi LKPS Interaktif:** Implementasi `LkpsExcelService`, editor tabel web ala spreadsheet, dukungan *2D merged headers* & *row merges*, *auto-save draft*, serta import/export `.xlsx`.
4. **Fase 4 — Notifikasi Real-Time & Broadcast:** Implementasi `NotificationDispatcher` (lonceng web + email), target revisi spesifik per berkas/link, dan Admin Broadcast dengan `defer()` background delivery serta riwayat terkirim.
5. **Fase 5 — Penyelarasan Instrumen Resmi & Arsip Terpadu:** Restrukturisasi penuh katalog LED/LKPS (`LedInstrumentCatalog`), pemisahan UI LED vs LKPS, arsip dokumen pendukung terhubung (`RelatedArchiveLinkage`), pencarian terpadu, dan pembaruan ringkasan + ekspor PDF.
6. **Fase 6 — Penguatan Kualitas & Pengujian (Quality Assurance):** Penyempurnaan UX/UI responsif, pembersihan kode mati, dan peningkatan test suite hingga **125 test lulus** dengan **99.60% line coverage**.

### Rencana Pengembangan Selanjutnya (*Future Work* / Bahan Saran Jurnal)
1. **Real-Time WebSocket / Broadcasting (Laravel Reverb / Echo):** Meningkatkan mekanisme notifikasi lonceng dan status validasi dari polling/refresh menjadi *push* real-time berbasis WebSocket.
2. **Integrasi AI / Asisten Pemeriksaan Kelengkapan Dokumen:** Pengecekan otomatis kesesuaian isi dokumen LED terhadap rubrik/matriks penilaian akreditasi sebelum diajukan ke Perti.
3. **Multi-Lembaga Akreditasi Template Engine:** Kemampuan admin untuk mengonfigurasi template instrumen dinamis untuk berbagai lembaga akreditasi (BAN-PT, LAM INFOKOM, LAMEMBA, LAMDIK, LAM-PTKes) dalam satu platform.
4. **Audit Trail & Digital Signature:** Pencatatan log aktivitas perubahan data secara detail dan tanda tangan digital/QR verification pada dokumen laporan PDF akhir.
