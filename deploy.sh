#!/usr/bin/env bash
#
# 部署 GitHub 上 main 分支的最新程式到正式機（與 predict-web 共用同一台 Lightsail）。
#
# 用法：
#   ./deploy.sh
#
# 可用環境變數覆寫預設值：
#   DEPLOY_HOST  伺服器位址（預設 ubuntu@18.180.69.20）
#   DEPLOY_KEY   SSH 私鑰路徑（預設 ../predict-web/.keys/lightsail.pem）
#
set -euo pipefail

cd "$(dirname "$0")"

HOST="${DEPLOY_HOST:-ubuntu@18.180.69.20}"
KEY="${DEPLOY_KEY:-../predict-web/.keys/lightsail.pem}"
BRANCH=main

if [ ! -f "$KEY" ]; then
    echo "找不到 SSH 私鑰：$KEY" >&2
    exit 1
fi

# 伺服器拉的是 GitHub 上的程式，本機沒 push 的 commit 不會被部署，先提醒。
git fetch --quiet origin "$BRANCH"
AHEAD=$(git rev-list --count "origin/$BRANCH..$BRANCH")
if [ "$AHEAD" -gt 0 ]; then
    echo "注意：本機 $BRANCH 有 $AHEAD 個 commit 還沒 push，這些改動不會被部署。"
    read -r -p "仍要繼續部署 GitHub 上的版本嗎？[y/N] " ans
    [[ "$ans" =~ ^[Yy]$ ]] || exit 1
fi

echo "==> 部署 origin/$BRANCH ($(git rev-parse --short "origin/$BRANCH")) 到 $HOST"

ssh -i "$KEY" "$HOST" "BRANCH=$BRANCH bash -s" <<'REMOTE'
set -euo pipefail
cd /var/www/match-record

echo "==> 拉取程式"
git fetch origin "$BRANCH"
git reset --hard "origin/$BRANCH"
echo "    現在版本：$(git log --oneline -1)"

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
REMOTE

echo "==> 部署完成"
