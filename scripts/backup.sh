#!/bin/bash
# 每日備份 match-record 的資料庫、照片與文件到 Cloudflare R2（rclone crypt 加密），和 predict-web 共用同一組 R2 設定。
#
# 安裝到伺服器：
#   sudo cp scripts/backup.sh /usr/local/bin/backup-match-record.sh
#   sudo chmod 700 /usr/local/bin/backup-match-record.sh
#   echo '45 4 * * * root /usr/local/bin/backup-match-record.sh >> /var/log/match-record-backup.log 2>&1' | sudo tee /etc/cron.d/match-record-backup
#
# 需要（root）：
#   MySQL root 可以免密碼登入（unix socket），mysqldump 才能匯出
#   /root/.config/rclone/rclone.conf 的 "r2crypt" remote
#
# 還原：
#   sudo rclone lsf r2crypt:match-record/db/
#   sudo rclone cat r2crypt:match-record/db/match_record-YYYY-MM-DD.sql.gz | gunzip | sudo mysql match_record
#   sudo rclone copy r2crypt:match-record/photos /var/www/match-record/storage/app/public
#   sudo rclone copy r2crypt:match-record/documents /var/www/match-record/storage/app/private/documents
#
# 選填：在 /etc/default/match-record-backup 設 HEALTHCHECK_URL，漏跑時可以收到通知。

set -euo pipefail

[ -f /etc/default/match-record-backup ] && . /etc/default/match-record-backup

DB=match_record
APP=/var/www/match-record
REMOTE=r2crypt:match-record
NAME="${DB}-$(date -u +%F).sql.gz"

mysqldump --single-transaction --routines --triggers --no-tablespaces "$DB" \
  | gzip \
  | rclone rcat "${REMOTE}/db/${NAME}"

echo "$(date -u +%FT%TZ) uploaded db/${NAME}"

# 照片與文件只增不刪：網站上刪掉的檔案在備份裡還留著，誤刪也救得回來
rclone copy "${APP}/storage/app/public" "${REMOTE}/photos"
if [ -d "${APP}/storage/app/private/documents" ]; then
  rclone copy "${APP}/storage/app/private/documents" "${REMOTE}/documents"
fi

echo "$(date -u +%FT%TZ) synced photos and documents"

if [ -n "${HEALTHCHECK_URL:-}" ]; then
  curl -fsS -m 10 --retry 3 "$HEALTHCHECK_URL" > /dev/null || true
fi
