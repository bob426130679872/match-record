#!/usr/bin/env bash
#
# 在正式機上、程式已更新到 origin/main 之後執行的部署步驟。
# 手動部署（./deploy.sh）與 GitHub Actions 自動部署都跑這支。
#
# 拉程式（git fetch + reset）不在這裡做，而是由呼叫端先做完再執行本檔，
# 這樣 bash 讀到的一定是新版的腳本，不會執行到一半檔案被換掉。
#
set -euo pipefail

cd /var/www/match-record

echo "==> 現在版本：$(git log --oneline -1)"

echo "==> 安裝 PHP 套件"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress

echo "==> 編譯前端"
# Wayfinder 編譯時會依路由產生前端的路由檔；先清掉上次的 route／config 快取，
# 否則讀到舊路由，新加的 controller 不會被產生（後面 optimize 會再重建快取）
php artisan optimize:clear
npm ci --no-audit --no-fund
npm run build

echo "==> 更新資料庫結構"
php artisan migrate --force

echo "==> 重建快取"
php artisan optimize

echo "==> 重啟背景程式"
php artisan queue:restart

echo "==> 檢查網站"
code=$(curl -s -o /dev/null -w '%{http_code}' --resolve match.predictfuture.app:443:127.0.0.1 https://match.predictfuture.app/)
if [ "$code" != "200" ]; then
    echo "網站回應 $code，請檢查 storage/logs/" >&2
    exit 1
fi
echo "    首頁回應 $code"
echo "==> 部署完成"
