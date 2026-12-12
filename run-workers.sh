#!/usr/bin/env bash
set -u

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
cd "$SCRIPT_DIR" || {
    echo "[ERROR] Gagal berpindah ke direktori $SCRIPT_DIR."
    exit 1
}

LOG_DIR="$SCRIPT_DIR/storage/logs"
mkdir -p "$LOG_DIR"

WORKERS=(
    "excel-imports|php -d memory_limit=2048M artisan queue:work --queue=excel-imports --sleep=1 --tries=1 --timeout=1800|$LOG_DIR/worker-excel-imports.log"
    "kusuka-enrichment|php artisan queue:work --queue=kusuka-enrichment --sleep=1 --tries=0 --timeout=90|$LOG_DIR/worker-kusuka-enrichment.log"
    "link-checks|php artisan queue:work --queue=link-checks --sleep=1 --tries=0 --timeout=130|$LOG_DIR/worker-link-checks.log"
)

find_worker_pids() {
    local queue_name="$1"
    ps -eo pid=,args= | awk -v q="--queue=${queue_name}" '
        $0 ~ /artisan[[:space:]]+queue:work/ && $0 ~ q && $0 !~ /awk/ { print $1 }
    '
}

show_status() {
    echo "Status worker PRADATA-MQ (${SCRIPT_DIR}):"
    local any_running=0

    for entry in "${WORKERS[@]}"; do
        IFS='|' read -r name _cmd log_file <<< "$entry"
        pids=$(find_worker_pids "$name" | tr '\n' ' ' | xargs)

        if [ -n "$pids" ]; then
            any_running=1
            echo "  [RUNNING] $name (PID: $pids) -> log: $log_file"
        else
            echo "  [STOPPED] $name"
        fi
    done

    if [ "$any_running" -eq 0 ]; then
        return 1
    fi
    return 0
}

stop_workers() {
    echo "Menghentikan worker PRADATA-MQ..."
    local stopped_any=0

    for entry in "${WORKERS[@]}"; do
        IFS='|' read -r name _cmd _log_file <<< "$entry"
        pids=$(find_worker_pids "$name")

        if [ -z "$pids" ]; then
            echo "  [INFO] $name sudah tidak berjalan."
            continue
        fi

        stopped_any=1
        for pid in $pids; do
            kill "$pid" 2>/dev/null || true
        done
    done

    if [ "$stopped_any" -eq 1 ]; then
        sleep 1
    fi

    # Paksa hentikan jika masih ada proses yang membandel
    for entry in "${WORKERS[@]}"; do
        IFS='|' read -r name _cmd _log_file <<< "$entry"
        remaining_pids=$(find_worker_pids "$name")
        if [ -n "$remaining_pids" ]; then
            for pid in $remaining_pids; do
                kill -9 "$pid" 2>/dev/null || true
            done
        fi
    done

    for entry in "${WORKERS[@]}"; do
        IFS='|' read -r name _cmd _log_file <<< "$entry"
        if [ -z "$(find_worker_pids "$name")" ]; then
            echo "  [OK] $name dihentikan."
        else
            echo "  [ERROR] $name gagal dihentikan."
        fi
    done
}

case "${1:-}" in
    --status)
        show_status
        exit $?
        ;;
    --stop)
        stop_workers
        exit 0
        ;;
    --check|"")
        ;;
    *)
        echo "[ERROR] Opsi tidak dikenal: ${1}"
        echo "Penggunaan: $0 [--check | --status | --stop]"
        exit 1
        ;;
esac

if [ ! -f "artisan" ]; then
    echo "[ERROR] File artisan tidak ditemukan di $PWD."
    exit 1
fi

if ! command -v php >/dev/null 2>&1; then
    echo "[ERROR] PHP tidak ditemukan di PATH. Pastikan PHP CLI sudah terinstal di WSL Ubuntu."
    exit 1
fi

if ! php artisan --version >/dev/null 2>&1; then
    echo "[ERROR] Laravel tidak dapat dijalankan. Pastikan composer install dan konfigurasi .env sudah selesai."
    exit 1
fi

if [ "${1:-}" = "--check" ]; then
    echo "[OK] Lingkungan worker PRADATA-MQ siap."
    exit 0
fi

start_worker() {
    local name="$1"
    local log_file="$2"
    shift 2

    local existing_pids
    existing_pids=$(find_worker_pids "$name" | tr '\n' ' ' | xargs)
    if [ -n "$existing_pids" ]; then
        echo "[INFO] $name sudah berjalan (PID: $existing_pids), dilewati."
        return 0
    fi

    nohup "$@" >>"$log_file" 2>&1 &
    local pid=$!
    sleep 0.3

    if ! kill -0 "$pid" 2>/dev/null; then
        echo "[ERROR] Worker $name gagal dijalankan."
        exit 1
    fi

    echo "[OK] $name berjalan (PID: $pid) -> log: $log_file"
}

echo "Menjalankan worker PRADATA-MQ..."

start_worker "excel-imports" "$LOG_DIR/worker-excel-imports.log" \
    php -d memory_limit=2048M artisan queue:work --queue=excel-imports --memory=1536 --sleep=1 --tries=1 --timeout=1800

start_worker "kusuka-enrichment" "$LOG_DIR/worker-kusuka-enrichment.log" \
    php artisan queue:work --queue=kusuka-enrichment --sleep=1 --tries=0 --timeout=90

start_worker "link-checks" "$LOG_DIR/worker-link-checks.log" \
    php artisan queue:work --queue=link-checks --sleep=1 --tries=0 --timeout=130

echo "[OK] Tiga worker telah dijalankan di latar belakang. Biarkan semuanya tetap berjalan."