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
