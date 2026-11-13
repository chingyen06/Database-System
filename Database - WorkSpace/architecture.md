# Forge 數位遊戲發行與商城平台 — 系統架構與設計手冊

> **專案簡介**  
> 本專案為國立臺北科技大學「資料庫系統」團隊期末專案，專案代號 **「Forge」**。  
> 目標為打造一個現代化、高擴展性、嚴格遵循關聯式資料庫正規化設計（3NF）的**數位遊戲發行與線上商城平台**（類似 Steam、GOG、Epic Games）。  
> 本文件詳盡記錄了系統架構、容器化編排、資料庫領域模型、實體關聯圖（ERD）、29 張資料表詳細結構、Eloquent ORM 映射、業務約束機制、端到端資料流與種子資料管線，協助團隊成員、指導教授與評審全面了解本專案的底層設計與實作全貌。

Forge 是國立臺北科技大學「資料庫系統」課程的團隊期末專案。本文件對應 `frontend` 分支的程式狀態（2026-11-13，`4533e4e`），以路由、控制器、migration 與 Seeder 為準。

## 目錄

- [一、功能範圍](#一功能範圍)
- [二、三層架構與容器](#二三層架構與容器)
- [三、資料庫結構](#三資料庫結構)
- [四、Eloquent 模型與關聯](#四eloquent-模型與關聯)
- [五、前端資料流與 API](#五前端資料流與-api)
- [六、種子資料](#六種子資料)
- [七、專案目錄](#七專案目錄)
- [八、啟動與檢查](#八啟動與檢查)

## 一、功能範圍

| 領域 | `frontend` 分支現況 |
| --- | --- |
| 遊戲商城 | Vue 提供首頁、遊戲列表與遊戲詳情。Laravel 提供遊戲列表、精選、詳情、分類與標籤查詢。 |
| 玩家與商家 | Laravel 提供玩家和商家的列表、搜尋及詳情查詢。遊戲頁可顯示關聯商家。Vue 尚未提供玩家或商家專頁。 |
| 交易與數位庫藏 | Migration 定義購物車、訂單、訂單明細和庫藏。加入購物車按鈕停用，結帳、錢包扣款和購買入庫尚無 API。 |
| 社群與管理 | Migration 定義評論、好友、檢舉、管理員分派與稽核資料。對應操作尚無 API，遊戲詳情的評論區為占位。 |

目前 `routes/api.php` 註冊的端點均為 GET，且未套用登入驗證中介層。資料表設計涵蓋玩家、商家成員與管理員三種角色。

## 二、三層架構與容器

```mermaid
flowchart LR
    Browser["瀏覽器"]
    Tools["psql 或資料庫管理工具"]

    subgraph Compose["Docker Compose 專案 dbsystem"]
        Frontend["frontend · Nginx 提供 Vue SPA"]
        Backend["backend · Laravel API"]
        DB[("db · PostgreSQL 18")]
        Volume[("db-data 資料卷")]
        DB --- Volume
        Backend -->|"db:5432"| DB
    end

    Browser -->|"localhost:5173 · 頁面與靜態檔"| Frontend
    Browser -->|"localhost:8000 · JSON API"| Backend
    Tools -->|"localhost:5432"| DB
```

| 服務 | 容器內部埠 | 預設主機埠 | 實作 |
| --- | --- | --- | --- |
| `frontend` | `80` | `5173`（`FRONTEND_PORT`） | Node 22 建置 Vue 3、Vue Router 5、Pinia 及 Vite 8 前端。Nginx Alpine 提供靜態檔，並將 SPA 路徑回退至 `index.html`。 |
| `backend` | `8000` | `8000`（`BACKEND_PORT`） | Laravel 13（鎖定 `v13.32.0`）。Composer 2 安裝 PHP 依賴，Node 22 建置 Laravel 資產，PHP 8.4.27 CLI Alpine 執行 `artisan serve`。 |
| `db` | `5432` | `5432`（`DB_PORT`） | PostgreSQL 18。資料存放於掛載到 `/var/lib/postgresql` 的具名資料卷 `db-data`。 |

- `backend` 等待 `db` 的 `pg_isready` 健康檢查通過再啟動。`frontend` 依 Compose 的啟動順序接在 `backend` 之後。資料表仍由 Artisan migration 建立。
- Compose 將工作目錄的 `.env` 掛載到 `/var/www/html/.env`，將 `database/seed-data` 掛載到 `/var/www/seed-data`。後端透過容器網路連到 `db:5432`，`DB_PORT` 變更的是主機端的連接埠。
- 瀏覽器使用建置時注入的 `VITE_API_URL` 直連 Laravel。Compose 會設成 `http://localhost:<BACKEND_PORT>`。直接用 Vite 開發時，`ApiClient.js` 的預設值是 `http://localhost:8000`。
- `/api/health` 只回傳 Laravel 後端狀態，不查詢資料庫。Laravel 也註冊了 `/up`。前端根元件 `App.vue` 負責版面與路由內容，沒有健康狀態指示器。

設定來源：[docker-compose.yml](docker-compose.yml)、[前端 Dockerfile](frontend/Dockerfile)、[Nginx 設定](frontend/nginx.conf)、[後端 Dockerfile](backend/Dockerfile)。

## 三、資料庫結構

目前有 **28 個 migration 檔案**，其中宣告 **25 張業務資料表**和 **6 張 Laravel／Sanctum 支援表**。支援表為 `cache`、`cache_locks`、`jobs`、`job_batches`、`failed_jobs` 和 `personal_access_tokens`。這個數量依 migration 的建表定義計算，另有 Laravel 執行遷移時維護的 `migrations` 表。新資料庫的遷移問題見[啟動與檢查](#八啟動與檢查)。

### 3.1 實體關係圖

```mermaid
erDiagram
    users ||--o| players : "玩家身分"
    users ||--o| merchant_members : "商家成員身分"
    users ||--o| admins : "管理員身分"
    users ||--o{ operate_records : "操作"
    merchants ||--o{ merchant_members : "成員"
    merchants |o--o{ games : "關聯商家"
    categories ||--o{ games : "主分類"

    games ||--o{ game_tag : "標籤關聯"
    tags ||--o{ game_tag : "被關聯"
    games ||--o{ game_languages : "語言"
    games ||--o{ game_platforms : "平台"
    games ||--o{ requirements : "系統需求"
    games ||--o{ media : "媒體素材"

    players ||--o| carts : "購物車"
    players ||--o| libraries : "數位庫藏"
    players ||--o{ orders : "下單"
    orders ||--o{ order_items : "明細"
    games ||--o{ order_items : "訂單品項"
    carts ||--o{ cart_game : "購物項目"
    games ||--o{ cart_game : "加入購物車"
    libraries ||--o{ library_game : "庫藏項目"
    games ||--o{ library_game : "收錄遊戲"

    players ||--o{ reviews : "評論"
    games ||--o{ reviews : "收到評論"
    players ||--o{ friend : "發送"
    players ||--o{ friend : "接收"

    players |o--o{ reports : "玩家檢舉"
    merchant_members |o--o{ reports : "商家成員檢舉"
    admins ||--o{ admin_report : "分派"
    reports ||--o{ admin_report : "處理案件"
    admins ||--o{ admin_operate_record : "稽核關聯"
    operate_records ||--o{ admin_operate_record : "關聯紀錄"
```

### 3.2 業務資料表與主鍵

| 資料表 | 主鍵 | 用途與欄位 |
| --- | --- | --- |
| `users` | `id` | 帳號，包含唯一的 `email`、`password`、錢包餘額 `wallet` 和 `register_date`。 |
| `players` | `user_id` | 外鍵指向 `users.id`，記錄玩家 `name`。 |
| `merchants` | `id` | 商家名稱、描述、地區 `region`、成立日期 `found_date`。 |
| `merchant_members` | `user_id` | 帳號延伸身分，經 `merchant_id` 隸屬商家，記錄姓名、`join_date` 和 `level`。 |
| `admins` | `user_id` | 帳號延伸身分，記錄管理員姓名與 `level`。 |
| `games` | `id` | 遊戲名稱、描述、發行日、版本、分級、更新時間與 `price`。每款遊戲屬於一個分類，可連結一個商家（`merchant_id` 可空）。 |
| `categories` | `id` | 遊戲主分類，名稱唯一。 |
| `tags` | `id` | 標籤字典，名稱唯一。 |
| `game_tag` | `(game_id, tag_id)` | 遊戲與標籤的多對多關聯。 |
| `game_languages` | `(game_id, language)` | 每款遊戲支援的語言。 |
| `game_platforms` | `(game_id, platform)` | 每款遊戲支援的平台。 |
| `requirements` | 宣告 `(game_id, requirement_id)`，另有衝突的主鍵宣告 | 記錄最低或建議配備的 `type`、`os`、`cpu`、`ram`、`gpu`、`storage` 和 JSONB `others`。第二個主鍵引用了未宣告的 `platform`。 |
| `media` | `(game_id, url_no)` | 每款遊戲的媒體序號、類型與 URL。 |
| `carts` | `player_id` | 每位玩家至多一筆購物車。 |
| `cart_game` | `(cart_id, game_id)` | 購物車項目，`cart_id` 參照 `carts.player_id`。 |
| `orders` | `id` | 訂單表頭，記錄 `player_id` 與 `datetime`。 |
| `order_items` | `(order_id, item_no)` | 以訂單內品項序號區分明細，每筆明細參照一款遊戲。 |
| `libraries` | `player_id` | 每位玩家至多一筆庫藏。 |
| `library_game` | `(player_id, game_id)` | 庫藏收錄的遊戲，`player_id` 參照 `libraries.player_id`。 |
| `reviews` | `id` | 連結玩家與遊戲，記錄評論內容和時間。 |
| `friend` | `(requester_id, receiver_id)` | 有方向的好友關聯，兩個欄位都參照 `players.user_id`。 |
| `reports` | `id` | 檢舉來源、時間、狀態、結果與內容。來源包含 `reporter_role` 和兩個可空的來源外鍵。 |
| `admin_report` | `(admin_id, report_id)` | 管理員與檢舉案件的多對多關聯。 |
| `operate_records` | `id` | 記錄使用者、操作時間與 `log`。 |
| `admin_operate_record` | `(admin_id, operate_record_id)` | 管理員與操作紀錄的多對多關聯。 |

### 3.3 資料完整性

- `games.price` 是 `decimal(12,2)`，`games_price_nonnegative` 限制金額須大於或等於零。銷量由訂單明細的筆數算出，API 仍使用 `sell_num` 欄名。
- `friend_no_self_reference_check` 要求 `requester_id` 與 `receiver_id` 不同。複合主鍵限制同方向的關聯只能出現一次。
- `reports_reporter_role_check` 要求 `reporter_role = player` 時填 `player_id`，`reporter_role = merchant_member` 時填 `merchant_member_id`。另一個來源外鍵須為空。
- 遊戲仍被訂單明細引用時，外鍵限制刪除該遊戲。分類或商家仍被遊戲引用時，同樣限制刪除。檢舉及操作紀錄也會限制刪除其來源身分或帳號。
- 級聯刪除用於角色資料、購物車、庫藏和多張明細／關聯表。能否刪除父列仍取決於其他表上的限制外鍵。

結構來源：[Laravel migrations](backend/database/migrations)。

## 四、Eloquent 模型與關聯

下表以模型已宣告的方法為準。資料表主鍵與欄位由上一節的 migration 定義。

| 模型 | 主要關聯與轉型 |
| --- | --- |
| `User` | `player()`、`admin()`、`merchantMember()`。錢包轉為兩位小數，密碼雜湊且在序列化時隱藏，註冊時間轉為日期時間。 |
| `Player` | `user()`、`library()`，另宣告 `sentFriendships()`、`receivedFriendships()`。 |
| `Admin` | `user()` 連回帳號。 |
| `Merchant` | `games()` 透過 `games.merchant_id` 取得遊戲，`found_date` 轉為日期。 |
| `MerchantMember` | `user()` 及 `merchant()`。 |
| `Category` | `games()` 取得該分類下的遊戲。 |
| `Tag` | `games()` 透過 `game_tag` 取得關聯遊戲。 |
| `Game` | `category()`、`merchant()`、`tags()`、`libraries()`、`requirements()`、`media()`、`orderItems()`。價格轉為兩位小數，發行與更新時間轉為日期時間。 |
| `Cart` | `player()`，`games()` 透過 `cart_game` 取得購物車項目。 |
| `Order` | `player()`、`orderItems()`。 |
| `OrderItem` | `order()`、`game()`。 |
| `Library` | `player()`，`games()` 透過 `library_game` 取得庫藏遊戲。 |
| `Requirement` | `game()`，`others` 轉為陣列。 |
| `Media` | `game()`。 |
| `Review` | `player()`、`game()`。 |
| `Report` | `player()`、`merchantMember()`、`admin()`，`reporter` 存取器依 `reporter_role` 取回來源。 |
| `OperateRecord` | `user()`，`admin()` 透過 `admin_operate_record` 取得管理員。 |

`OrderItem`、`Media` 與 `Requirement` 使用複合主鍵的資料表，模型尚未配置對應的單筆寫入行為。另有兩處模型關聯尚未與 migration 對齊。`Cart::player()` 指向 `players.id`，而資料表主鍵是 `players.user_id`。`Player` 的好友方法引用了目前缺少的 `Friend` 模型，且 `HasMany` 的匯入名稱拼成 `HaMany`。目前玩家查詢端點只使用玩家本身欄位。

模型來源：[backend/app/Models](backend/app/Models)。

## 五、前端資料流與 API

### 5.1 前端頁面

| Vue 路由 | 資料來源與畫面行為 |
| --- | --- |
| `/` | `HomeView` 透過 Pinia 載入 `GET /api/games` 的第一頁，在前端選出最多 5 款精選，並產生新品、熱門、價格區間和分類／標籤區塊。 |
| `/games` | `GamesView` 將關鍵字、分類、標籤和排序放入網址 query，由 `GameRepository` 傳給 `GET /api/games`。分類和標籤選項由已載入的遊戲型錄擷取。 |
| `/games/:id` | `GameDetailView` 使用 `GET /api/games/{id}`，呈現商家、媒體、語言、平台、版本、銷量和配備。配備分頁由前端依 `os` 文字判斷。 |

```mermaid
sequenceDiagram
    actor Player as 玩家瀏覽器
    participant Vue as Vue 頁面
    participant Store as Pinia 與 GameRepository
    participant API as Laravel GameController
    participant DB as PostgreSQL

    Player->>Vue: 開啟遊戲詳情
    Vue->>Store: 依路由 id 載入資料
    Store->>API: GET /api/games/{id}
    API->>DB: 查詢遊戲、訂單明細筆數及關聯資料
    alt 找到遊戲
        DB-->>API: 遊戲、分類、標籤、媒體、商家及規格
        API-->>Store: GameResource JSON
        Store-->>Vue: Game、Media、Requirement 顯示模型
        Vue-->>Player: 顯示遊戲詳情
    else 找不到遊戲
        API-->>Store: 404
        Store-->>Vue: 載入失敗訊息
        Vue-->>Player: 顯示錯誤狀態
    end
```

`GameRepository` 目前只取 `response.data`，未處理分頁的 `links` 和 `meta`。因此首頁精選只依第一頁資料計算，列表也只呈現第一頁。前端尚未接上精選、分類、標籤、商家及玩家的獨立 API，也未接上價格範圍、排除免費、語言、平台與商家篩選。

### 5.2 已註冊的 API

| 方法與路徑 | 查詢或回傳內容 |
| --- | --- |
| `GET /api/health` | 回傳 `status: ok` 和後端啟動訊息。 |
| `GET /api/games` | 分頁遊戲列表。支援名稱搜尋（`ILIKE`）、分類、標籤、價格、排除免費、語言、平台與商家條件。 |
| `GET /api/games/featured` | 依訂單明細筆數降冪、遊戲 ID 升冪取前 5 筆。 |
| `GET /api/games/{id}` | 遊戲詳情，額外回傳 `requirements`、`languages`、`platforms`。 |
| `GET /api/categories` | 分類的 `id`、`name`，依 ID 排序。 |
| `GET /api/tags` | 標籤的 `id`、`name`，依名稱排序。 |
| `GET /api/merchants` | 分頁商家列表。支援 `search` 以 `LIKE` 搜尋名稱，依 ID 排序。 |
| `GET /api/merchants/{id}` | 單筆商家資料，包含 `games_count`。 |
| `GET /api/players` | 分頁玩家列表。支援 `search` 以 `ILIKE` 搜尋名稱，依 `user_id` 排序。 |
| `GET /api/players/{id}` | 以 `players.user_id` 查詢單筆玩家，回傳 `user_id` 和 `name`。 |

- 遊戲、商家與玩家的列表都接受 `page` 與 `per_page`，預設每頁 10 筆，上限 100 筆。數字 ID 查無資料時，詳情端點回傳 404。
- 遊戲列表的條件參數為 `search`、`category_id`、`tag_id`、`min_price`、`max_price`、`exclude_free`、`language`、`platform`、`merchant_id` 和 `sort`。語言與平台以資料庫欄位值比對，例如 `Traditional_Chinese` 和 `windows`。
- 遊戲排序預設為 `latest`，控制器也有 `oldest`、`price_asc`、`price_desc`、`popular` 的分支。現有 `in:` 驗證規則在逗號後保留空白，前端送出的後四種值會被判為無效（422）。[Laravel 規則參數解析](https://github.com/laravel/framework/blob/v13.32.0/src/Illuminate/Validation/ValidationRuleParser.php#L290-L292)
- `GameResource` 將 `order_items_count` 輸出為 `sell_num`，並回傳分類、標籤、媒體和可空的商家資訊。`MerchantResource` 包含名稱、描述、地區、成立日期及查出的遊戲數量。

查詢來源：[API 路由](backend/routes/api.php)、[API 控制器](backend/app/Http/Controllers/Api)、[JSON Resource](backend/app/Http/Resources)、[前端遊戲資料存取](frontend/src/api/GameRepository.js)、[Pinia store](frontend/src/stores/gameStore.js)。

## 六、種子資料

`database/seed-data/` 的 PHP 陣列由 Laravel Seeder 載入。`DatabaseSeeder` 的執行順序如下。

1. `CategorySeeder` → `TagSeeder` → `MerchantSeeder`
2. `GameSeeder` → `RequirementSeeder` → `MediaSeeder`
3. `UserSeeder` → `PlayerSeeder` → `AdminSeeder` → `MerchantMemberSeeder`
4. `CartSeeder` → `LibrarySeeder`

`GameSeeder` 依遊戲名稱新增或更新資料，同步標籤，並依差異新增或刪除語言、平台。規格與媒體 Seeder 會在交易中刪除受影響遊戲的既有資料，再寫入範例資料。重跑 Seeder 可能改寫資料。

| 現況 | 影響 |
| --- | --- |
| `TagSeeder` 讀取 `tags.php`，版本庫中的檔名是 `Tags.php`。 | 掛載目錄若區分大小寫，執行會在標籤 Seeder 中止。 |
| `GameSeeder` 仍寫入已移除的 `sell_num` 欄位。 | Artisan `db:seed` 執行時會停用模型的批次賦值限制，因此 `games` 寫入仍會帶入該欄位，與目前的表結構不符。[Laravel SeedCommand](https://github.com/laravel/framework/blob/v13.32.0/src/Illuminate/Database/Console/Seeds/SeedCommand.php#L80-L83) |
| `RequirementSeeder` 插入時未填 `requirement_id`。 | 規格表若按 `(game_id, requirement_id)` 建立，規格 Seeder 仍缺少必填主鍵欄位。 |
| `GameSeeder` 未填入 `merchant_id`。 | 全新種入的遊戲可以沒有關聯商家。 |
| `OrderSeeder` 與 `Orders.php` 已存在，預設 `DatabaseSeeder` 未呼叫 `OrderSeeder`。 | 預設播種不會新增範例訂單。新資料庫在沒有訂單明細時，遊戲的 `sell_num` 為 0。個別重跑 `OrderSeeder` 會新增訂單。 |

資料來源：[Seeder 執行入口](backend/database/seeders/DatabaseSeeder.php)、[種子資料目錄](database/seed-data)。

## 七、專案目錄

```text
Database - WorkSpace/
├── docker-compose.yml
├── .env.example
├── README.md
├── architecture.md
├── database/
│   └── seed-data/             # 範例資料
├── backend/
│   ├── Dockerfile
│   ├── app/
│   │   ├── Http/Controllers/  # 查詢端點與健康檢查
│   │   ├── Http/Resources/    # 遊戲、商家、玩家的 JSON 資料格式
│   │   └── Models/            # 17 個 Eloquent 模型
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   └── routes/api.php
└── frontend/
    ├── Dockerfile
    ├── nginx.conf
    └── src/
        ├── api/               # ApiClient.js、GameRepository.js
        ├── models/            # Game、Media、Requirement
        ├── stores/            # Pinia 遊戲狀態
        ├── router/            # 首頁、列表、詳情路由
        ├── views/
        └── components/
```

## 八、啟動與檢查

> [!IMPORTANT]
> 此分支的 [requirements migration](backend/database/migrations/2026_10_11_081350_create_requirements_table.php) 同時宣告兩個主鍵，其中一個還引用未定義的 `platform`。全新 PostgreSQL 資料庫執行 `migrate` 時會在這一步中止。容器顯示運作中或 `/api/health` 回傳成功，仍需透過 `migrate:status` 與資料查詢確認型錄可用。

### 8.1 第一次啟動

1. 開啟 Docker Desktop，確認 Linux 引擎運作。在專案根目錄用 PowerShell 切到 `frontend` 並進入工作目錄。

   ```powershell
   git switch frontend
   Set-Location 'Database - WorkSpace'
   ```

2. 如果工作目錄還沒有 `.env`，執行 `Copy-Item .env.example .env`，再在 `.env` 設定 `DB_PASSWORD`。如果 `APP_KEY` 為空，執行下列指令，將輸出的 `base64:...` 貼到 `APP_KEY=` 後面。

   ```powershell
   docker compose run --rm --no-deps --build backend php artisan key:generate --show
   ```

3. 建置及啟動容器，檢查服務與 migration 狀態。

   ```powershell
   docker compose up -d --build
   docker compose ps
   docker compose exec backend php artisan migrate
   docker compose exec backend php artisan migrate:status
   ```

4. Migration 全部通過後，才在開發資料庫執行 `docker compose exec backend php artisan db:seed`。此分支的播種限制見[種子資料](#六種子資料)。如需開啟 Laravel 自帶的根頁面，也要留意 `.env.example` 設為資料庫 Session，現有 migrations 未建立 `sessions` 表。

### 8.2 預設連線與日常指令

| 用途 | 網址或指令 |
| --- | --- |
| 前端商城 | [http://localhost:5173](http://localhost:5173) |
| 後端健康檢查 | [http://localhost:8000/api/health](http://localhost:8000/api/health) |
| 查詢遊戲型錄 | [http://localhost:8000/api/games](http://localhost:8000/api/games) |
| PostgreSQL 工具 | 主機 `localhost`、埠 `5432`、資料庫 `workspace`、使用者 `postgres`，密碼用 `.env` 的 `DB_PASSWORD`。 |
| 只啟動 PostgreSQL | `docker compose up -d db`。建表仍須執行 Laravel migration。 |
| 進入 PostgreSQL | `docker compose exec db psql -U postgres -d workspace`（使用範本的帳號與資料庫名稱）。 |
| 重新啟動服務 | `docker compose up -d`。修改前後端檔案或 `BACKEND_PORT` 後，以 `docker compose up -d --build` 重新建置。 |
| 查看服務與日誌 | `docker compose ps`、`docker compose logs -f backend`。 |
| 停止容器並保留資料 | `docker compose down`。附加 `-v` 會刪除資料庫資料卷。 |

環境變數與基本操作另見 [WorkSpace README](README.md)。
