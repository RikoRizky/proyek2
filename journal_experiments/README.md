# Kumpulan Lengkap File Eksperimen Jurnal (SILADATA JIKI UI)

Folder ini berisi salinan lengkap seluruh file eksperimen, komponen kode, skrip orkestrasi & analisis statistik, data CSV mentah, log eksekusi, serta paket replikasi anonim yang digunakan untuk penyusunan/revisi artikel jurnal.

*(Catatan: File asli di `app/`, `tests/`, `scripts/`, `storage/benchmarks/`, dan `replication_package_anon/` tetap dipertahankan di tempatnya agar aplikasi dan PHPUnit test tetap berjalan normal.)*

## Struktur Folder
- `01_summary/`:
  - `benchmark_v7_summary.md` — Ringkasan hasil statistik lengkap (Median, IQR, p95, 95% CI, uji Mann-Whitney U one-sided & two-sided per ukuran batch, Eksperimen 1–6B, serta hasil PHPUnit + PCOV).
- `02_raw_csv_and_logs/`:
  - Seluruh CSV mentah hasil eksperimen (`exp1_broadcast_modes_v7.csv`, `exp1_http_real_m4.csv`, `exp2_cron_drain_v7.csv`, `exp3_consolidation_v7.csv`, `exp4_concurrency_v7.csv`, `exp5a_fault_injection_v7.csv`, `exp5b_worker_crash_v7.csv`, `exp6a_m4_scale_v7.csv`, `exp6b_real_smtp.csv`), CSV event Mock SMTP (`mock_smtp_*.csv`), dan log eksekusi (`track_*.log`, `mock_*.log`, `http_8099.log`).
- `03_mock_smtp/`:
  - `mock_resend_smtp.py` — Server Mock SMTP lokal dengan sliding-window rate limiter (`2 req/1.0s`), latensi `180 ± 30 ms`, dan `--fault-rate` untuk injeksi fault 450.
- `04_laravel_components/`:
  - `RunSiladataBenchmark.php`, `RunSiladataBenchmarkV7.php`, `BenchTenantWorker.php`, `RunRealSmtpValidation.php`
  - `GlobalSmtpRateLimiter.php`, `SendBroadcastEmail.php`, `SendBroadcastEmailRateLimited.php`, `NotificationDispatcher.php`, `BroadcastController.php`
- `05_scripts/`:
  - `analyze_v7_benchmarks.py`, `bench_http_real_m4.php`, `run_all_v7_benchmarks.sh`
- `06_tests/`:
  - `RateLimiterAndBroadcastJobTest.php`, `RealtimeNotificationTest.php`
- `07_replication_package_anon/`:
  - Salinan lengkap paket replikasi anonim (bebas PII & kredensial) siap unggah ke Anonymous GitHub.
