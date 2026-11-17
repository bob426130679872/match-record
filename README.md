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

| 項目     | 設定                                                                                                                                                                          |
| -------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| 部署     | 本機執行 `./deploy.sh`：伺服器從 GitHub 拉 `main`（deploy key `~/.ssh/github_match_record`，SSH 別名 `github-match-record`），裝套件、編譯前端、migrate、重建快取、重啟 queue |
| SSH 金鑰 | 用 predict-web 的 `../predict-web/.keys/lightsail.pem`（可用 `DEPLOY_KEY` 覆寫）                                                                                              |
| Nginx    | `/etc/nginx/sites-available/match-record`；上傳限制只對這個站台放寬到 16 MB（`fastcgi_param PHP_VALUE`），全域 php.ini 不動                                                   |
| HTTPS    | Let's Encrypt（webroot），certbot.timer 自動續期，續期後由 `/etc/letsencrypt/renewal-hooks/deploy/reload-nginx.sh` 重新載入 Nginx                                             |
| 資料庫   | 共用 MySQL，資料庫與帳號都叫 `match_record`，只有這個資料庫的權限                                                                                                             |
| Redis    | 共用，用 2、3 號資料庫並加 `matchrecord-` 前綴（predict-web 用 0、1 號）                                                                                                      |
| 背景程式 | Supervisor `match-queue`（`/etc/supervisor/conf.d/match-record.conf`）；沒有開 SSR，省記憶體                                                                                  |
| 寄信     | 共用 predict-web 的 Resend 帳號，寄件人 `noreply@predictfuture.app`                                                                                                           |
| 照片     | `storage/app/public`，Imagick 記憶體上限 256 MB；主機有 `libheif-plugin-libde265`，可直接轉 HEIC                                                                              |
