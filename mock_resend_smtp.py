#!/usr/bin/env python3
"""
Mock Resend SMTP Server for SILADATA JIKI UI Benchmark.

Listens on 127.0.0.1:2525 (standard SMTP) and enforces a strict sliding-window
rate limit (default: 2 requests / 1.0 second) with realistic network latency
(default: 180 ms +/- 30 ms). When the rate limit is exceeded, it returns
Resend's exact SMTP error string handled by App\\Jobs\\SendBroadcastEmail:
    450 4.7.1 Too many requests - rate limit exceeded

Usage:
    python3 mock_resend_smtp.py
    python3 mock_resend_smtp.py --port 2525 --rate-limit 2 --latency-ms 180 --jitter-ms 30
"""

from __future__ import annotations

import argparse
import csv
import os
import random
import socket
import threading
import time
from collections import deque
from datetime import datetime, timezone


class SlidingWindowRateLimiter:
    def __init__(self, max_requests: int, window_seconds: float) -> None:
        self.max_requests = max_requests
        self.window_seconds = window_seconds
        self._timestamps: deque[float] = deque()
        self._lock = threading.Lock()

    def allow(self) -> bool:
        now = time.monotonic()
        with self._lock:
            while self._timestamps and (now - self._timestamps[0]) >= self.window_seconds:
                self._timestamps.popleft()
            if len(self._timestamps) < self.max_requests:
                self._timestamps.append(now)
                return True
            return False


class StatsTracker:
    def __init__(self, log_csv: str | None) -> None:
        self._lock = threading.Lock()
        self.accepted = 0
        self.rate_limited = 0
        self.log_csv = log_csv
        if self.log_csv:
            os.makedirs(os.path.dirname(os.path.abspath(self.log_csv)), exist_ok=True)
            with open(self.log_csv, "w", newline="", encoding="utf-8") as fh:
                writer = csv.writer(fh)
                writer.writerow(["timestamp_utc", "recipient", "status_code", "latency_ms"])

    def record(self, recipient: str, status_code: int, latency_ms: float) -> None:
        with self._lock:
            if status_code == 250:
                self.accepted += 1
            elif status_code == 450:
                self.rate_limited += 1
            if self.log_csv:
                with open(self.log_csv, "a", newline="", encoding="utf-8") as fh:
                    writer = csv.writer(fh)
                    writer.writerow([
                        datetime.now(timezone.utc).isoformat(),
                        recipient,
                        status_code,
                        f"{latency_ms:.2f}",
                    ])


def send_line(conn: socket.socket, text: str) -> None:
    conn.sendall((text + "\r\n").encode("utf-8"))


def handle_client(
    conn: socket.socket,
    limiter: SlidingWindowRateLimiter,
    stats: StatsTracker,
    latency_ms: float,
    jitter_ms: float,
    fault_rate: float = 0.0,
) -> None:
    conn.settimeout(30.0)
    reader = conn.makefile("r", encoding="utf-8", errors="replace", newline="\n")
    recipient = ""
    try:
        send_line(conn, "220 mock-resend.local ESMTP Ready")
        while True:
            raw = reader.readline()
            if not raw:
                break
            line = raw.rstrip("\r\n")
            upper = line.upper()

            if upper.startswith("EHLO"):
                send_line(conn, "250-mock-resend.local")
                send_line(conn, "250-SIZE 10485760")
                send_line(conn, "250-8BITMIME")
                send_line(conn, "250 AUTH PLAIN LOGIN")
            elif upper.startswith("HELO"):
                send_line(conn, "250 mock-resend.local")
            elif upper.startswith("AUTH"):
                send_line(conn, "235 2.7.0 Authentication successful")
            elif upper.startswith("MAIL FROM:"):
                send_line(conn, "250 2.1.0 OK")
            elif upper.startswith("RCPT TO:"):
                recipient = line[8:].strip().strip("<>")
                send_line(conn, "250 2.1.5 OK")
            elif upper == "RSET":
                recipient = ""
                send_line(conn, "250 2.0.0 Reset OK")
            elif upper == "NOOP":
                send_line(conn, "250 2.0.0 OK")
            elif upper == "DATA":
                send_line(conn, "354 End data with <CR><LF>.<CR><LF>")
                while True:
                    data_line = reader.readline()
                    if not data_line:
                        return
                    if data_line.rstrip("\r\n") == ".":
                        break

                sim_latency = max(10.0, latency_ms + random.uniform(-jitter_ms, jitter_ms))
                time.sleep(sim_latency / 1000.0)

                if fault_rate > 0.0 and random.random() < fault_rate:
                    stats.record(recipient, 450, sim_latency)
                    send_line(conn, "450 4.7.1 Too many requests - injected transient fault")
                elif limiter.allow():
                    stats.record(recipient, 250, sim_latency)
                    send_line(conn, "250 2.0.0 OK queued as mock-id")
                else:
                    stats.record(recipient, 450, sim_latency)
                    send_line(conn, "450 4.7.1 Too many requests - rate limit exceeded")
            elif upper == "QUIT":
                send_line(conn, "221 2.0.0 Bye")
                break
            else:
                send_line(conn, "250 OK")
    except (socket.timeout, ConnectionResetError, BrokenPipeError):
        pass
    finally:
        try:
            reader.close()
        except Exception:
            pass
        try:
            conn.close()
        except Exception:
            pass


def main() -> None:
    parser = argparse.ArgumentParser(description="Mock Resend SMTP server with sliding-window rate limit.")
    parser.add_argument("--host", default="127.0.0.1")
    parser.add_argument("--port", type=int, default=2525)
    parser.add_argument("--rate-limit", type=int, default=2, help="Max emails allowed per window (default: 2)")
    parser.add_argument("--window-sec", type=float, default=1.0, help="Sliding window in seconds (default: 1.0)")
    parser.add_argument("--latency-ms", type=float, default=180.0, help="Simulated API/SMTP latency in ms")
    parser.add_argument("--jitter-ms", type=float, default=30.0, help="Latency +/- jitter in ms")
    parser.add_argument("--fault-rate", type=float, default=0.0, help="Random 450 fault injection probability (0.0-1.0)")
    parser.add_argument("--log-csv", default="mock_smtp_events.csv", help="CSV file to log every SMTP attempt")
    args = parser.parse_args()

    limiter = SlidingWindowRateLimiter(args.rate_limit, args.window_sec)
    stats = StatsTracker(args.log_csv)

    server = socket.socket(socket.AF_INET, socket.SOCK_STREAM)
    server.setsockopt(socket.SOL_SOCKET, socket.SO_REUSEADDR, 1)
    server.bind((args.host, args.port))
    server.listen(128)

    print(
        f"[MockResendSMTP] Listening on {args.host}:{args.port} | "
        f"Limit={args.rate_limit} req/{args.window_sec}s | "
        f"Latency={args.latency_ms}±{args.jitter_ms}ms | Fault={args.fault_rate:.2f} | Log={args.log_csv}",
        flush=True,
    )

    try:
        while True:
            conn, _ = server.accept()
            t = threading.Thread(
                target=handle_client,
                args=(conn, limiter, stats, args.latency_ms, args.jitter_ms, args.fault_rate),
                daemon=True,
            )
            t.start()
    except KeyboardInterrupt:
        print(
            f"\n[MockResendSMTP] Stopped. Total 250 OK={stats.accepted}, 450 Rate-Limited={stats.rate_limited}",
            flush=True,
        )
    finally:
        server.close()


if __name__ == "__main__":
    main()