# 🏓 match-record — 桌球個人戰績牆

桌球選手的個人圖文戰績牆與賽事復盤平台：記錄參加過的賽事、逐場對戰比分與對手打法、上傳現場相簿、寫賽後心得，並用 `/@username` 公開網址分享給球友。

## 文件

- [產品功能與系統架構規格書](docs/PRODUCT_SPEC.md)

## 技術棧

Laravel 13 · Inertia.js · Vue 3 · TypeScript · Tailwind CSS · MySQL · Redis

## 本機開發

開發環境使用 [Laravel Sail](https://laravel.com/docs/sail)（Docker），本機只需要 Docker。Windows 請在 WSL2 裡操作，專案放在 WSL 的資料夾（例如 `~/match-record`）。

port 已經跟 predict-web 錯開，兩個專案可以同時開；有衝突時改 `.env` 的 `APP_PORT`、`FORWARD_*_PORT`、`VITE_PORT`。

```bash
# 第一次設定
cp .env.example .env
docker run --rm -u "$(id -u):$(id -g)" -v "$PWD":/app -w /app composer:latest \
    composer install --ignore-platform-reqs
./vendor/bin/sail up -d --wait
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed   # 建立資料表與測試帳號
./vendor/bin/sail artisan storage:link     # 讓上傳的照片可以從網址讀取
./vendor/bin/sail npm ci
./vendor/bin/sail npm run build

# 日常開發
./vendor/bin/sail up -d
./vendor/bin/sail npm run dev              # Vite 開發伺服器（熱更新）
```

`migrate --seed` 會建立測試帳號 `test@example.com`／`password`。

| 服務                | 網址                  |
| ------------------- | --------------------- |
| 網站                | http://localhost:8080 |
| Mailpit（本機收信） | http://localhost:8027 |

### 常用指令

| 指令                     | 用途                                                       |
| ------------------------ | ---------------------------------------------------------- |
| `sail composer ci:check` | 完整 CI 檢查（前端格式與 lint、型別、Pint、PHPStan、測試） |
| `sail artisan test`      | 只跑測試（Pest）                                           |
| `sail composer lint`     | 自動修正 PHP 格式                                          |
| `sail npm run check:fix` | 自動修正前端格式與 lint                                    |

## 正式機

網址：https://match.predictfuture.app

與 predict-web 共用同一台 AWS Lightsail（`ubuntu@18.180.69.20`，2 vCPU／2 GB），程式在 `/var/www/match-record`。

| 項目     | 設定                                                                                                                              |
| -------- | --------------------------------------------------------------------------------------------------------------------------------- |
| 部署     | push 到 `main` 且 CI 通過後由 GitHub Actions 自動部署，手動重跑用 `./deploy.sh`（見下方「部署」）                                 |
| SSH 金鑰 | 用 predict-web 的 `../predict-web/.keys/lightsail.pem`（可用 `DEPLOY_KEY` 覆寫）                                                  |
| Nginx    | `/etc/nginx/sites-available/match-record`；上傳限制只對這個站台放寬到 16 MB（`fastcgi_param PHP_VALUE`），全域 php.ini 不動       |
| HTTPS    | Let's Encrypt（webroot），certbot.timer 自動續期，續期後由 `/etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh` 重新載入 Nginx |
| 資料庫   | 共用 MySQL，資料庫與帳號都叫 `match_record`，只有這個資料庫的權限                                                                 |
| Redis    | 共用，用 2、3 號資料庫並加 `matchrecord-` 前綴（predict-web 用 0、1 號）                                                          |
| 背景程式 | Supervisor `match-queue`（`/etc/supervisor/conf.d/match-record.conf`）；沒有開 SSR，省記憶體                                      |
| 寄信     | 共用 predict-web 的 Resend 帳號，寄件人 `noreply@predictfuture.app`                                                               |
| 照片     | `storage/app/public`，Imagick 記憶體上限 256 MB；主機有 `libheif-plugin-libde265`，可直接轉 HEIC                                  |
| 錯誤追蹤 | Sentry（後端）：`SENTRY_LARAVEL_DSN` 設在正式機 `.env`，留空就不送；不附上 request body                                           |

### 部署

伺服器從 GitHub 拉 `main`（deploy key `~/.ssh/github_match_record`，SSH 別名 `github-match-record`），再執行 `scripts/deploy-remote.sh`：裝套件、編譯前端、migrate、重建快取、重啟 queue、檢查首頁。

`.github/workflows/tests.yml` 的 `deploy` job 在 push 到 `main` 且 `ci` 通過後，用一把專用 SSH 金鑰連到正式機。這把金鑰在伺服器上設了 forced command，只能拉 `origin/main` 並執行 `scripts/deploy-remote.sh`，不能開 shell 或跑其他指令；和 predict-web 共用的 `lightsail.pem` 不交給 GitHub。

設定步驟（只需做一次）：

1. 本機產生專用金鑰：`ssh-keygen -t ed25519 -N '' -C github-actions-deploy -f ~/.ssh/match_record_actions`
2. 把公鑰加到伺服器 `ubuntu` 的 `~/.ssh/authorized_keys`，前面加上限制（整行一行）：

    ```
    restrict,command="cd /var/www/match-record && git fetch origin main && git reset --hard origin/main && exec bash scripts/deploy-remote.sh" ssh-ed25519 AAAA... github-actions-deploy
    ```

3. 取得伺服器的 host key：`ssh-keyscan -t ed25519 18.180.69.20`
4. GitHub repo → Settings → Environments 建立 `production`，在裡面加三個 secret：
    - `DEPLOY_HOST`：`ubuntu@18.180.69.20`
    - `DEPLOY_SSH_KEY`：`~/.ssh/match_record_actions` 私鑰的完整內容
    - `DEPLOY_KNOWN_HOSTS`：第 3 步的輸出
