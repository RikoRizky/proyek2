#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT_DIR"

RAW_DIR="$ROOT_DIR/storage/benchmarks/v7_raw"
mkdir -p "$RAW_DIR"

PIDS=()
cleanup() {
    for p in "${PIDS[@]:-}"; do
        kill "$p" 2>/dev/null || true
    done
}
trap cleanup EXIT

# Start isolated Mock Resend SMTP servers per parallel track
python3 mock_resend_smtp.py --port 2525 --log-csv "$RAW_DIR/mock_smtp_exp1.csv" > "$RAW_DIR/mock_2525.log" 2>&1 &
PIDS+=($!)
python3 mock_resend_smtp.py --port 2526 --log-csv "$RAW_DIR/mock_smtp_exp2.csv" > "$RAW_DIR/mock_2526.log" 2>&1 &
PIDS+=($!)
python3 mock_resend_smtp.py --port 2527 --log-csv "$RAW_DIR/mock_smtp_exp3.csv" > "$RAW_DIR/mock_2527.log" 2>&1 &
PIDS+=($!)
python3 mock_resend_smtp.py --port 2528 --log-csv "$RAW_DIR/mock_smtp_exp4_5b_6a.csv" > "$RAW_DIR/mock_2528.log" 2>&1 &
PIDS+=($!)
python3 mock_resend_smtp.py --port 2529 --fault-rate 0.20 --log-csv "$RAW_DIR/mock_smtp_exp5a.csv" > "$RAW_DIR/mock_2529.log" 2>&1 &
PIDS+=($!)
python3 mock_resend_smtp.py --port 2530 --log-csv "$RAW_DIR/mock_smtp_http_m4.csv" > "$RAW_DIR/mock_2530.log" 2>&1 &
PIDS+=($!)

# Start local PHP HTTP server for real HTTP M4 defer() verification
MAIL_MAILER=smtp MAIL_HOST=127.0.0.1 MAIL_PORT=2530 MAIL_SCHEME=null MAIL_USERNAME=null MAIL_PASSWORD=null MAIL_ENCRYPTION=null \
    /opt/homebrew/bin/php -S 127.0.0.1:8099 -t public > "$RAW_DIR/http_8099.log" 2>&1 &
PIDS+=($!)

sleep 2

echo "All 6 Mock SMTP servers + HTTP server started. Launching benchmark tracks..."

/opt/homebrew/bin/php artisan siladata:benchmark-v7 --only=exp1 --smtp-port=2525 > "$RAW_DIR/track_exp1.log" 2>&1 &
T1=$!

/opt/homebrew/bin/php artisan siladata:benchmark-v7 --only=exp2 --smtp-port=2526 > "$RAW_DIR/track_exp2.log" 2>&1 &
T2=$!

/opt/homebrew/bin/php artisan siladata:benchmark-v7 --only=exp3 --smtp-port=2527 > "$RAW_DIR/track_exp3.log" 2>&1 &
T3=$!

(
    /opt/homebrew/bin/php artisan siladata:benchmark-v7 --only=exp4 --smtp-port=2528
    /opt/homebrew/bin/php artisan siladata:benchmark-v7 --only=exp5b --smtp-port=2528
    /opt/homebrew/bin/php artisan siladata:benchmark-v7 --only=exp6a --smtp-port=2528
) > "$RAW_DIR/track_exp4_5b_6a.log" 2>&1 &
T4=$!

/opt/homebrew/bin/php artisan siladata:benchmark-v7 --only=exp5a --smtp-port=2529 > "$RAW_DIR/track_exp5a.log" 2>&1 &
T5=$!

/opt/homebrew/bin/php scripts/bench_http_real_m4.php > "$RAW_DIR/track_http_m4.log" 2>&1 &
T6=$!

wait $T1 $T2 $T3 $T4 $T5 $T6
echo "ALL V7 BENCHMARK TRACKS COMPLETED."
