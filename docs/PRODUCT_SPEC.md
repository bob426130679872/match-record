# 🏓 match-record — 產品功能與系統架構規格書（PRD & Technical Spec）

> 最後更新：2026-11-17
> 技術棧沿用 `predict-web` 已在正式機驗證過的組合，減少重新摸索的成本。

## 目錄

1. [專案概述](#1-專案概述)
2. [技術棧與基礎設施規格](#2-技術棧與基礎設施規格)
3. [核心功能模組詳述](#3-核心功能模組詳述)
4. [資料庫設計](#4-資料庫設計)
5. [路由規劃](#5-路由規劃-web-routes)
6. [開發階段里程碑](#6-開發階段里程碑-roadmap)
7. [待決定事項](#7-待決定事項)

---

## 1. 專案概述

- **產品定位**：專為桌球選手與愛好者打造的「個人圖文戰績牆與賽事復盤平台」。解決傳統積分網站缺乏圖文故事、筆記軟體缺乏運動結構的痛點。
- **核心價值**：讓使用者能自由建立參與過的各類賽事（公開賽、大專盃、社團賽、友誼賽），記錄逐場對戰比分與對手打法、上傳現場相簿、撰寫賽後復盤心得，並生成專屬公開網址分享給球友。
- **目標客群**：業餘桌球選手、校隊／系隊成員、球館球友。

---

## 2. 技術棧與基礎設施規格

### 2.1 技術選型

| 層面 | 選擇 | 理由 |
|------|------|------|
| 後端框架 | **Laravel 13** + PHP 8.4 以上（開發與 CI 用 8.5） | 與 predict-web 相同；內建佇列、檔案儲存、授權（Policy） |
| 前端 | **Inertia.js 3 + Vue 3 + TypeScript + Tailwind CSS 4** | 用 Laravel 路由與 Controller 直接渲染 Vue 頁面，不用另外寫 API；動態新增對戰／團體賽各點的表單用 Vue 寫起來最順 |
| UI 元件 | **reka-ui**（shadcn-vue 風格）+ **lucide** 圖示 + **vue-sonner**（提示訊息） | Starter Kit 內建，與 predict-web 一致 |
| 前端路由輔助 | **Laravel Wayfinder** | 在 TypeScript 中型別安全地呼叫 Laravel 路由 |
| SSR | **Inertia SSR** | 公開戰績頁與賽事頁要讓 LINE／Threads／FB 抓得到 Open Graph 卡片 |
| 登入 | **Laravel Vue Starter Kit（Fortify）** + **Socialite（Google）** | Laravel 13 的官方 Starter Kit 已取代 Breeze，等同原規劃的「Breeze 登入」 |
| 資料庫 | **MySQL 8.4** | 一般關聯式資料 |
| 快取／佇列 | **Redis** | 快取、佇列（圖片壓縮、縮圖） |
| 圖片處理 | **Imagick**（PHP 擴充，直接使用） | 轉正、去除 EXIF、產生 WebP 與縮圖；HEIC 需要 libheif 的 HEVC 解碼器，見 [3.2 相簿](#賽事相簿管理-photo-gallery) |
| Markdown | 後端 **league/commonmark**（GitHub 風格、關閉原始 HTML）轉成 HTML 後輸出 | 賽後心得；不讓使用者塞 HTML，避免 XSS |
| 後台 | **Filament 5** | 管理員處理使用者與違規內容（Phase 1 可先不做） |
| 錯誤追蹤 | **Sentry**（`SENTRY_LARAVEL_DSN` 留空就不送） | 與 predict-web 相同 |
| 人機驗證 | **Cloudflare Turnstile**（註冊頁，金鑰留空就不啟用） | 開放大眾註冊後防機器人 |
| 測試 | **Pest** + **Larastan（PHPStan）** + **Pint** | 與 predict-web 相同的 `composer ci:check` |
| 本機開發 | **Laravel Sail**（Docker：Laravel、MySQL、Redis、Mailpit） | 本機只要 Docker |

### 2.2 系統架構

```mermaid
flowchart LR
    U[使用者瀏覽器] -->|HTTPS| N[Nginx]
    N --> L[Laravel App<br/>Inertia + Vue 頁面]
    L <--> SSR[Inertia SSR<br/>Node 程序]
    L --> DB[(MySQL)]
    L --> R[(Redis<br/>快取 / 佇列)]
    L --> FS[(檔案儲存<br/>本機 public disk → 之後 R2)]
    R --> Q[Queue Worker] --> FS
```

- **Laravel App**：所有頁面與商業邏輯。
- **Queue Worker**：上傳後的圖片壓縮、轉檔、產生縮圖（Phase 2）。Phase 1 可先同步處理。
- **檔案儲存**：照片走 Laravel `Storage`，一開始用本機 `public` disk；流量或容量變大時只改 `FILESYSTEM_DISK` 就能換到 Cloudflare R2（S3 相容，免出站流量費）。

### 2.3 程式結構

沿用 predict-web 的慣例：**商業邏輯放在 Action 類別**，Controller 只做「Form Request 驗證 → 呼叫 Action → `Inertia::render()`」。

```
app/
├── Actions/Tournaments/    # SaveTournament：賽事＋對戰＋團體賽各點，整包放在 transaction 裡
├── Enums/                  # TournamentCategory, MatchFormat, PlayStyle
├── Http/
│   ├── Controllers/        # Home, Player, Dashboard, Tournament, Photo, Settings/Avatar
│   ├── Requests/           # TournamentRequest（巢狀陣列驗證＋比分規則）
│   └── Resources/          # TournamentResource, TeamTieResource, MatchupResource
├── Models/                 # User, Tournament, TeamTie, Matchup, Photo
├── Policies/               # TournamentPolicy：私人賽事只有本人能看
├── Queries/                # PlayerStats（生涯數據、常交手對手、每場賽事勝敗）
└── Support/                # MatchScore（桌球比分規則）、ImageProcessor（照片處理）
resources/js/
├── layouts/PublicLayout.vue          # 公開頁（訪客也能看）的版面
├── pages/
│   ├── public/{Home,Player,Tournament}.vue   # /、/@username、賽事詳情
│   ├── Dashboard.vue
│   └── tournaments/{Create,Edit}.vue
└── components/
    ├── match/                        # 顯示用：TournamentCard、MatchupView、TeamTieView…
    └── tournament-form/              # 表單：MatchupFields、TeamTieFields、GameScoresInput、PlayStyleTags、PhotoManager
```

### 2.4 部署與維運

| 項目 | 規劃 |
|------|------|
| 主機 | 先與 predict-web 相同等級的 **AWS Lightsail**（Ubuntu 24.04、Nginx、PHP 8.4-FPM、Node 22）；要不要和 predict-web 共用一台待決定。需要 `php-imagick`；要支援 HEIC 再裝 `libheif-plugin-libde265` |
| 背景程式 | Supervisor：`queue:work`、`inertia:start-ssr`；Cron 每分鐘 `schedule:run` |
| 部署 | 複製 predict-web 的 `deploy.sh`：拉 GitHub `main` → `composer install` → `npm run build:ssr` → `migrate` → `optimize` → 重啟背景程式 → 檢查首頁 200 |
| HTTPS | Let's Encrypt（certbot 自動續期） |
| 備份 | 每天備份資料庫**與照片**，加密上傳 Cloudflare R2（照片是使用者無法重建的資料，一定要備份） |
| 寄信 | 本機 Mailpit；正式機 Resend SMTP，沿用每日寄信額度保護 |
| CI | GitHub Actions：Pint、PHPStan、前端 check、vue-tsc、Pest |
| 上傳限制 | Nginx `client_max_body_size` 與 PHP `upload_max_filesize`／`post_max_size` 要配合單張 15MB 的規格調整 |

---

## 3. 核心功能模組詳述

### 3.1 模組一：會員帳號與個人品牌主頁（User & Public Profile）

**註冊與登入**

- 支援 Email 註冊與 Google 一鍵登入。
- 首次註冊引導設定 `username`（英文／數字／底線，用於生成公開短網址，如 `domain.com/@username`）。
  - 不分大小寫唯一；保留 `admin`、`dashboard`、`settings`、`login` 等系統字。

**個人檔案設定（Profile Settings）**

- 頭像上傳、顯示名稱、球風簡介（Bio，例如：「右手橫拍兩面反膠／球齡 3 年」）、主力器材配置（底板與正反手膠皮，選填）。

**公開戰績主頁（`/@username`）**

- **生涯數據看板**：總參賽數＋**單打**的場次、勝 - 敗、勝率（%）與局數；**雙打另外一區**，不和單打混算。只計算**公開**賽事。
- **勝率分析**：可依比賽來源（個人賽／團體賽各點）、年份、賽事組別、賽程階段、對手打法、對手姓名篩選並重新計算（單打、雙打各自重算）。條件放在網址 `stats[...]`，可以直接分享。
- **賽事圖文時間軸**：依比賽日期由新到舊排列該選手的所有公開賽事卡片（封面圖、比賽名稱、日期、成績標籤、該賽事勝敗比）。

> **統計口徑（已確認 2026-11-18）**：勝率以「使用者本人有出賽的每一場對戰」計算，不是團體對決的隊伍勝負——個人賽每一場算一場；團體賽只算使用者本人出賽的那幾點，隊友出賽的點不計入。單打與雙打**一律分開計算**：生涯勝率、常交手、交手紀錄只看單打（個人賽與團體賽裡的單打點都算）；雙打另列，賽事卡片與賽事頁也分別顯示單打、雙打勝敗。

### 3.2 模組二：賽事管理系統（Tournament Management）

使用者登入後可執行賽事的 CRUD：

**建立／編輯賽事表單**

- 比賽名稱（必填，如：115 年大專盃桌球錦標賽）
- 比賽日期（必填，支援單日或起訖日期）
- 比賽地點／球館（選填）
- 參賽組別（單選標籤：個人單打、雙打、團體賽、友誼賽／積分賽）
- 最終成績／名次標籤（選填，如：冠軍、八強、小組賽止步）
- 賽後總結與心得（Markdown 編輯器，支援分段記錄整場比賽的狀態與檢討）
- 公開權限開關（`is_public`）：預設公開（顯示於個人主頁並可分享連結）；關閉則僅限本人登入後可見。

**賽事相關文件（Documents）**（2026-11-19 新增）

- 每場賽事可以上傳秩序冊、賽程表、成績公告等檔案：PDF、Word、Excel、PowerPoint、OpenDocument、CSV、文字檔與圖片，單檔 15MB、每場最多 30 個。不接受 HTML、SVG、程式檔等可能被瀏覽器執行的格式。
- 原檔原樣保存在**不對外的 local disk**，只能透過下載路由取得，下載一律以附件（attachment）方式回應並帶 `nosniff`，不在瀏覽器裡直接開啟。
- **預設不公開**：文件常含個資（秩序冊上的姓名、學校），只有建立者與共編者看得到；勾「公開」後，公開賽事頁才會列出，訪客才能下載。賽事本身改成私人時，公開的文件也一併看不到。
- 可以改檔名（沒打副檔名會沿用原本的）、切換公開、刪除；共編者權限與建立者相同。

**賽事相簿管理（Photo Gallery）**

- 支援一次多張圖片拖曳上傳（JPG／PNG／WebP／HEIC，單張上限 15MB）。
- 支援設定其中一張為「賽事封面照」、調整排序、刪除單張照片，並可為照片加上簡短圖說（Caption）。
- 技術做法（Phase 1 已實作）：
  - 照片**逐張上傳**到獨立端點（不跟賽事表單一起送），一張失敗不影響其他張，也能顯示個別進度。新增賽事時先建立賽事，存檔後轉到編輯頁上傳相簿。
  - 只存處理過的版本：長邊 2048px 的 WebP（展示用）與 640px 縮圖（卡片與相簿格狀列表），**不保留原檔**（省硬碟，也避免原檔的中繼資料外流）。
  - 讀取 EXIF 方向後轉正，並**移除 EXIF（含 GPS 位置）**，避免公開照片洩漏拍攝地點。
  - 第一張照片自動成為封面；刪掉封面時改用下一張。每個賽事最多 60 張。
  - HEIC：前端選檔用 `image/*`，iPhone 會自動轉成 JPEG 上傳。直接拖曳 HEIC 檔時，伺服器要有 HEVC 解碼器（`libheif-plugin-libde265`）才能轉檔，沒有的話會回覆「無法讀取，請轉成 JPG」。Sail 開發環境沒有這個解碼器。
  - Phase 1 在請求中同步處理；Phase 2 改成背景佇列。

#### 共同編輯（Collaborators，2026-11-18 加入）
- 建立者在編輯頁輸入對方的 `@帳號代稱`，對方**直接**成為共同編輯者（不需接受邀請，一場最多 10 位）。
- 共編者權限與建立者相同：編輯賽事與對戰、改公開設定、管理相簿、新增／移除其他共編者；**只有建立者能刪除賽事**。共編者可以自己退出。
- 賽事永遠屬於建立者：只出現在建立者的戰績牆、只算建立者的戰績；表單裡的「我有出賽」指的是建立者。共編者的後台另有一區「共同編輯的賽事」。
- 私人賽事對共編者也看得到。
- 防止互相覆蓋：`tournaments.lock_version` 每次存檔 +1；送出時帶表單載入當下的版本，期間有人先存過就擋下並提示重新整理（整批重建的資料不能靜默覆蓋）。

### 3.3 模組三：對戰紀錄模組（Match & Team Tie Logs）

在建立或編輯賽事的同一頁面中，使用者可依據賽事性質選擇「＋新增個人對戰」或「＋新增團體對決」。

#### 模式 A：個人賽模式（單打／雙打）

適用於個人賽或一般友誼賽，直接記錄「我方 vs 對手」的單場勝負。

- **基本資訊**
  - 對戰類型：單打（Singles）／雙打（Doubles）
  - 賽程階段（選填）：如小組循環賽、32 強、八強、決賽
  - 我方隊友（選填，雙打時顯示）：雙打搭檔姓名
- **對手資訊**
  - 對手姓名／暱稱（必填，雙打可填 王小明 / 李大華）
  - 對手打法（2026-11-23 改為四區，各自單選）：持拍手（右手／左手）、持拍方式（橫板／直板／其他）、正手配置、反手配置（平面、短顆、中顆、長顆、Anti，或自訂文字）。勝率分析可依其中一項篩選（自訂文字不列入篩選選項）。舊的右手／左手、橫拍／直拍搬到對應的區；反膠、長顆、生顆、削球分不出正反手，搬遷時寫進該場備註。
- **比分與筆記**
  - 大比分：我方局數 vs 對方局數（如 3 : 1），系統自動判定勝（Win）或敗（Loss）
  - 逐局小分明細（選填）：展開輸入每局比分（如 11-8, 9-11, 11-6, 11-7）
  - 單場戰術筆記：記錄臨場應對與關鍵球檢討

#### 模式 B：團體賽模式（Team Tie／團體對抗）

適用於系際盃、大專盃團體賽、社團交流賽（如五點三勝制、三點兩勝制）。

- **團體對決總覽（第一層）**
  - 對手隊伍名稱（必填，如：台大電機系隊、XX 桌球俱樂部 A 隊）
  - 賽程階段（選填）：如預賽第一場、複賽八強
  - 團體總點數比分：我方勝點 vs 對方勝點（例如 3 : 2 勝出，可手動填寫或由系統依據下方各點自動加總）
  - 團體賽整體備註：記錄排點策略、團隊氣氛或整體檢討
- **各點明細展開（第二層，動態點擊「＋新增第 N 點」）**：可只記錄自己下場的那一點，或完整記錄全部五點。
  - 點次與項目：第幾點（第 1～5 點）＋ 項目（單打／雙打）
  - 出賽選手：我方出賽選手（預設帶入使用者本人，亦可填寫其他隊友名字）；對方出賽選手姓名 ＋ 對手打法標籤
  - 該點比分：大比分（如 3 : 1）＋ 逐局小分明細（選填）
  - 該點筆記：針對該點對戰的簡短檢討

**比分驗證規則**

- 大比分不能平手（如 2 : 2），局數合理範圍 0～4（支援三戰兩勝、五戰三勝、七戰四勝）。
- **比分不詳**（2026-11-19 新增）：補登舊比賽常常只記得勝負，可以勾「比分不詳」只選勝／敗，不填局數與逐局小分。勝率照算，局數統計跳過這些場次。
- **只記部分點次**（2026-11-20 新增）：團體賽的每一點都可以只填記得的部分，我方選手、對手、勝負都可以留白。點次在每點標題直接選；賽事頁從第 1 點排到最後一點（有記錄的最大點次與總點數取大者），沒記到的點次顯示「沒有紀錄」，沒填的欄位顯示「（未記錄）」或「勝負未記錄」。沒有勝負的點不列入勝率、戰績與自動加總；沒有對手的點不列入常交手對手。
- 有填逐局小分時，局數必須和大比分一致，且每局符合桌球規則：先到 11 分且領先 2 分（10 平後須領先 2 分）。
- 團體總點數：有填各點時，預設由各點自動加總；使用者也可手動覆寫（只記錄部分點次時需要）。

### 3.4 模組四：數據統計與篩選（Stats & Filtering）

- **個人主頁篩選器**：訪客與本人可依「年份」、「組別（單打／雙打／團體）」或「關鍵字（搜尋比賽名稱或對手名字）」篩選歷史紀錄。篩選條件放在網址 query string，方便分享。
- **交手紀錄查詢（Head-to-Head）**：點擊某位常遇到的對手名字，可快速篩選出與該對手的歷史交手總戰績。
  - 對手目前是**純文字**，同名比對時會去除前後空白並忽略大小寫；同名不同人、或同一人不同寫法目前無法區分（見[待決定事項](#7-待決定事項)）。

---

## 4. 資料庫設計

```mermaid
erDiagram
    users ||--o{ tournaments : has
    tournaments ||--o{ tournament_photos : has
    tournaments ||--o{ matches : has
    tournaments ||--o{ team_ties : has
    team_ties ||--o{ matches : "各點 rubbers"
```

把「個人賽的一場」和「團體賽的一點」都存進同一張 `matchups` 表（`match` 是 PHP 保留字，Model 不能叫 `Match`）：兩者欄位幾乎一樣（對手、打法、大比分、小分、筆記），統計勝率與交手紀錄時只要查一張表。

| 資料表 | 主要欄位 |
|--------|----------|
| `users` | `username`（unique，一律小寫）、`name`、`email`、`avatar_path`、`bio`、`blade`、`forehand_rubber`、`backhand_rubber`（`google_id` 在 Phase 2 加） |
| `tournaments` | `user_id`、`title`、`starts_on`、`ends_on`（nullable，單日時為空）、`venue`、`category`（singles／doubles／team／friendly）、`result_label`、`summary`（Markdown）、`is_public`（預設 true）、`lock_version`（共編衝突偵測）、`cover_photo_id`（nullable） |
| `tournament_collaborators` | `tournament_id`、`user_id`（unique 組合）、`added_by`；刪賽事或刪帳號時一併刪除 |
| `photos` | `tournament_id`、`display_path`、`thumb_path`、`width`、`height`、`caption`、`sort_order`；檔案放在 `tournaments/{id}/`，刪賽事時整個資料夾刪掉 |
| `tournament_documents` | `tournament_id`、`uploaded_by`、`name`（原始檔名）、`path`、`mime_type`、`size`、`is_public`、`sort_order`；檔案放在 local disk（不對外）的 `documents/tournaments/{id}/`，刪賽事時整個資料夾刪掉 |
| `team_ties` | `tournament_id`、`opponent_team`、`stage`、`our_points`、`their_points`、`points_manual`（是否手動覆寫）、`notes`、`sort_order` |
| `matchups` | `tournament_id`、`team_tie_id`（nullable，有值代表團體賽的一點）、`rubber_no`（第幾點）、`format`（singles／doubles）、`stage`、`involves_owner`（本人是否出賽，統計用）、`teammates`（本人出賽的雙打填搭檔；本人沒出賽時填實際出賽的隊友）、`opponent_name`（團體賽未記錄的點為 null）、`play_styles`（JSON 陣列）、`our_games`、`their_games`（比分不詳時為 null）、`won`、`game_scores`（JSON，如 `[[11,8],[9,11]]`）、`notes`、`sort_order` |

- 勝敗存在 `won`：有大比分時存檔一律由 `our_games > their_games` 算出（忽略表單送來的值），比分不詳時才用使用者選的勝負；團體賽未記錄的點 `won` 為 null，統計查詢一律排除。
- `matches.opponent_name` 建索引，給交手紀錄與關鍵字搜尋使用。
- 刪除賽事時一併刪除對戰、團體對決與照片檔案；刪除帳號時一併刪除所有賽事、照片與頭像。
- 編輯賽事時，對戰與團體對決整批重建（照片不動）；表單送來的順序就是顯示順序。

---

## 5. 路由規劃（Web Routes）

**公開瀏覽路由（不需登入）**

| 方法 | 路徑 | 說明 |
|------|------|------|
| GET | `/` | 產品首頁（只介紹功能；網站是個人戰績紀錄，不列出其他使用者的賽事） |
| GET | `/@{username}` | 選手個人公開戰績主頁（含篩選 query：`?year=&category=&q=&opponent=`） |
| GET | `/@{username}/tournaments/{tournament}` | 單一賽事詳情頁（Roadmap 有列，原路由表漏了；私人賽事只有本人看得到，其他人回 404） |

**會員操作路由（需登入 `auth` middleware）**

| 方法 | 路徑 | 說明 |
|------|------|------|
| GET | `/dashboard` | 個人管理後台（快速新增按鈕、所有公開／私人賽事列表） |
| GET | `/tournaments/create` | 新增賽事與對戰紀錄表單頁 |
| POST | `/tournaments` | 儲存賽事與對戰明細 |
| GET | `/tournaments/{tournament}/edit` | 編輯賽事頁 |
| PUT | `/tournaments/{tournament}` | 更新賽事資料 |
| DELETE | `/tournaments/{tournament}` | 刪除賽事 |
| POST | `/tournaments/{tournament}/collaborators` | 用帳號代稱加入共同編輯者 |
| DELETE | `/tournaments/{tournament}/collaborators/{username}` | 移除共同編輯者（或自己退出） |
| POST | `/tournaments/{tournament}/photos` | 上傳一張照片 |
| PATCH | `/tournaments/{tournament}/photos/order` | 調整排序 |
| PATCH | `/photos/{photo}` | 修改圖說、設為封面 |
| DELETE | `/photos/{photo}` | 刪除照片 |
| POST | `/tournaments/{tournament}/documents` | 上傳一個文件 |
| PATCH | `/documents/{document}` | 改檔名、切換公開 |
| DELETE | `/documents/{document}` | 刪除文件 |
| GET | `/documents/{document}/download` | 下載（不需登入；不公開的文件只有編輯者能下載，其他人一律 404） |
| GET | `/settings/profile` | 個人檔案設定（Starter Kit 內建，擴充 username、Bio、器材、頭像） |

> 照片獨立成自己的路由，原因見 [3.2 相簿](#賽事相簿管理-photo-gallery)。所有 `/tournaments/*` 與 `/photos/*` 都要經過 `TournamentPolicy`：建立者與共同編輯者能操作，刪除賽事只限建立者。

---

## 6. 開發階段里程碑（Roadmap）

**Phase 1：核心骨架與單人可用版（MVP）** ✅ 2026-11-17 完成

- ✅ Laravel 專案建置（以 predict-web 的 Phase 0 骨架為基礎：Vue Starter Kit + Sail + SSR + Pest + CI）、Email 註冊登入（含 username）、資料庫 Migrations。
- ✅「新增／編輯賽事（含動態新增個人對戰與團體對決）」表單、比分規則檢查、相簿上傳（轉正、去 EXIF、WebP、封面、排序、圖說）。
- ✅ 個人公開戰績牆（生涯數據、年份分組時間軸、年份／組別／關鍵字篩選、常交手對手與交手紀錄）與單一賽事詳情頁（含相簿燈箱）。
- ✅ 個人檔案設定：username、球風簡介、器材、頭像。
- ✅ Starter Kit 的登入、註冊、設定頁面中文化。

**Phase 2：體驗優化與社交分享**

- 串接 Google 一鍵登入（Socialite）。
- 加入 Open Graph Meta Tags（讓分享網址到 LINE／Threads 時自動帶出賽事封面與戰績摘要），參考 predict-web 的 `PageMeta`。
- 實作背景佇列壓縮圖片（Queue + Supervisor）；相簿燈箱加上左右切換。
- 照片拖曳排序（Phase 1 先用左右箭頭）。

**Phase 3：社群擴展功能（開放大眾註冊後）**

- 支援「雙打隊友」標記（連結到站內使用者）。
- 支援匯出單場賽事的「IG 限動戰報圖片（自動排版成 9:16 分享圖）」，參考 predict-web 的 `ShareImage`。

---

## 7. 待決定事項

| # | 問題 | 建議 |
|---|------|------|
| 1 | 團體賽中隊友出賽的點，要不要算進使用者的個人勝率？ | Phase 1 先照建議實作：不算，只算本人出賽的點（見 3.1 統計口徑） |
| 2 | 對手只存文字，同名不同人怎麼辦？ | Phase 1 先用純文字；之後可加「我的對手清單」讓使用者合併同一人 |
| 3 | 與 predict-web 共用同一台主機嗎？ | 初期可共用（多一個 Nginx 站台與資料庫），但照片會吃硬碟，要留意容量 |
| 4 | 網域名稱 | 待定 |
| 5 | Phase 1 是否開放大眾註冊？ | 若不開放，可先用邀請或關閉註冊，Turnstile 延後 |
