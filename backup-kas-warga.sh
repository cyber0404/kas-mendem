#!/bin/bash
set -euo pipefail
BASE=/root/kas-warga-backups
APP=/root/kas-warga
TS=$(date +%Y%m%d-%H%M%S)
DIR="$BASE/auto-$TS"
LOG="$BASE/backup.log"
mkdir -p "$DIR"
log(){ echo "$(date '+%Y-%m-%d %H:%M:%S %Z') $*" >> "$LOG"; }
trap 'log "GAGAL backup auto-$TS"' ERR
log "MULAI backup auto-$TS"
docker exec kas-warga-db sh -c 'mariadb-dump -uroot -p"$MYSQL_ROOT_PASSWORD" --single-transaction --routines --triggers db_kas_warga' | gzip > "$DIR/db_kas_warga-$TS.sql.gz"
tar czf "$DIR/kas-warga-files-$TS.tar.gz" -C "$APP" html docker-compose.yml 2>/dev/null || tar czf "$DIR/kas-warga-files-$TS.tar.gz" -C "$APP" html
(cd "$DIR" && sha256sum db_kas_warga-$TS.sql.gz kas-warga-files-$TS.tar.gz > SHA256SUMS && sha256sum -c SHA256SUMS >> "$LOG")
find "$BASE" -maxdepth 1 -type d -name 'auto-*' -mtime +14 -exec rm -rf {} +
log "SUKSES backup auto-$TS $(du -sh "$DIR" | cut -f1)"
echo "$DIR"
