# Anonymized Replication Package — Resilient Asynchronous Notification & Rate-Limited Dispatch

This repository contains the reproducible benchmark harness, sliding-window Mock SMTP gateway, raw per-run CSV datasets, and statistical analysis scripts for the double-blind manuscript submission.

## Contents
- `mock_resend_smtp.py`: Local sliding-window SMTP gateway (`2 req/1.0s`, `180 ± 30 ms` latency, optional `--fault-rate` for transient SMTP 450 injection).
- `harness/`:
  - `RunSiladataBenchmarkV7.php`: Artisan benchmark suite (`Experiments 1, 2, 3, 4, 5A, 5B, 6A`).
  - `BenchTenantWorker.php`: Concurrent multi-tenant & mid-flight crash child worker.
  - `GlobalSmtpRateLimiter.php`: Cross-process atomic cache-lock sliding-window rate limiter.
  - `SendBroadcastEmailRateLimited.php`: Laravel native `RateLimited` database-queued job baseline (`M5`).
  - `RunRealSmtpValidation.php`: Paced real-SMTP RTT validation command (`Scenario 6B`, reads credentials exclusively from `.env`).
- `analyze_v7_benchmarks.py`: Computes Median, IQR (Q1–Q3), p95, 95% CI, and exact per-batch Mann-Whitney U tests (`one-sided` & `two-sided`).
- `raw_csv/`: Raw per-run CSV files from all benchmark runs.

## Reproduction Steps
1. Start the mock SMTP gateway:
   ```bash
   python3 mock_resend_smtp.py --port 2525 --rate-limit 2 --window-sec 1.0 --latency-ms 180 --jitter-ms 30
   ```
2. Run the Laravel benchmark harness (for fault injection, add `--fault-rate 0.20` on the mock server):
   ```bash
   php artisan siladata:benchmark-v7 --only=all --smtp-port=2525
   ```
3. Run statistical analysis:
   ```bash
   python3 analyze_v7_benchmarks.py
   ```
