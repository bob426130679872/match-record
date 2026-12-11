#!/usr/bin/env bash
#
# 手動部署 GitHub 上 main 分支的最新程式到正式機（與 predict-web 共用同一台 Lightsail）。
# 平常 push 到 main 且 CI 通過後，GitHub Actions 會自動部署；這支留給需要手動重跑時使用。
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

# 先拉程式再執行新版的部署腳本；與 GitHub Actions 部署金鑰的 forced command 相同
# （見 scripts/deploy-remote.sh 與 README「部署」）。
ssh -i "$KEY" "$HOST" \
    "cd /var/www/match-record && git fetch origin $BRANCH && git reset --hard origin/$BRANCH && exec bash scripts/deploy-remote.sh"
