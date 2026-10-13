# Forge 數位遊戲發行與商城平台 — 系統架構與設計手冊 (Architecture & System Design)

> **專案簡介**  
> 本專案為國立臺北科技大學「資料庫系統」課程專案，代號 **「Forge」**。  
> 目標是打造一個現代化、高擴展性且遵循關聯式資料庫正規化設計的**數位遊戲發行與線上商城平台**（類似 Steam、GOG、Epic Games）。  
> 本手冊旨在詳細說明系統架構、容器編排、資料庫實體關係（ER）、核心業務邏輯與模組劃分，幫助開發者與評審老師能一目了然本專案的底層設計與運作原理。

---

## 目錄

- [一、系統全景與設計定位](#一系統全景與設計定位)
- [二、總體架構與容器編排 (Three-Tier Architecture)](#二總體架構與容器編排-three-tier-architecture)
- [三、資料庫領域模型與 ER 詳解 (Database Domain & ERD)](#三資料庫領域模型與-er-詳解-database-domain--erd)
  - [3.1 完整實體關係圖 (ER Diagram)](#31-完整實體關係圖-er-diagram)
  - [3.2 五大核心業務模組解析](#32-五大核心業務模組解析)
  - [3.3 嚴謹的資料完整性與約束設計 (Integrity Constraints)](#33-嚴謹的資料完整性與約束設計-integrity-constraints)
- [四、模組職責與技術棧 (Tech Stack & Responsibilities)](#四模組職責與技術棧-tech-stack--responsibilities)
  - [4.1 前端層 (Frontend)](#41-前端層-frontend)
  - [4.2 後端層 (Backend)](#42-後端層-backend)
  - [4.3 資料庫層 (Database)](#43-資料庫層-database)
- [五、專案目錄結構導覽 (Project Structure)](#五專案目錄結構導覽-project-structure)
- [六、端到端核心業務流程 (End-to-End Business Flow)](#六端到端核心業務流程-end-to-end-business-flow)
- [七、種子資料管線 (Database Seeder Pipeline)](#七種子資料管線-database-seeder-pipeline)
- [八、維運與常用指令速查 (Operations & Cheatsheet)](#八維運與常用指令速查-operations--cheatsheet)

---

## 一、系統全景與設計定位

「Forge」平台旨在滿足數位遊戲發行生態中的三大關鍵角色：
1. **玩家 (Player)**：瀏覽遊戲型錄、加入購物車、儲值錢包並結帳購置遊戲、管理個人遊戲庫藏、紀錄遊玩時數、撰寫評價、結交好友與發送檢舉案件。
2. **商戶與開發團隊 (Merchant & Merchant Member)**：註冊成立遊戲工作室或發行公司，由成員上架管理遊戲、訂定規格、維護影音宣傳資料與提交商戶申訴。
3. **平台管理員 (Admin)**：審核發行內容、處理爭議與違規檢舉單（Reports）、追蹤平台操作稽核日誌（Operate Records），確保平台秩序。

整個系統以 **資料庫正規化（Relational Normalization）** 與 **強型別約束（Integrity Constraints）** 為核心基石，搭配現代微服務化容器部署（Docker Compose），實現前端獨立渲染、後端無狀態 API、資料庫高可用持久化的架構。

---

## 二、總體架構與容器編排 (Three-Tier Architecture)

系統採用標準的經典三層架構（三層式分離架構），所有服務皆容器化封裝，彼此透過 Docker 內部虛擬橋接網路（Bridge Network）通訊，各司其職且互不干擾：

```mermaid
flowchart TB
    subgraph Client["客戶端 (Client Browser)"]
        UserBrowser["使用者瀏覽器"]
    end

    subgraph DockerCompose["Docker Compose 容器網路 (dbsystem)"]
        subgraph FrontendContainer["前端容器 : dbsystem-frontend-1 (Port 5173 -> 80)"]
            Nginx["Nginx Web Server"]
            VueSPA["Vue 3 SPA (HTML/JS/CSS Dist)"]
            Nginx --> VueSPA
        end

        subgraph BackendContainer["後端容器 : dbsystem-backend-1 (Port 8000)"]
            ArtisanServer["PHP 8.4 Alpine CLI / Laravel 13"]
            Router["API Router (routes/api.php)"]
            Controllers["Controllers / Business Logic"]
            Eloquent["Eloquent ORM / Query Builder"]
            ArtisanServer --> Router --> Controllers --> Eloquent
        end

        subgraph DatabaseContainer["資料庫容器 : dbsystem-db-1 (Port 5432)"]
            Postgres["PostgreSQL 18 Server"]
            NamedVolume[("具名資料卷 (db-data 持久化儲存)")]
            Postgres --- NamedVolume
        end
    end

    UserBrowser -->|"1. 瀏覽頁面 (HTTP :5173)"| Nginx
    UserBrowser -->|"2. API 請求 (RESTful :8000)"| ArtisanServer
    Eloquent -->|"3. 內部 SQL 查詢 (db:5432)"| Postgres
```

### 通訊與網路架構細節

| 服務名稱 | 容器名稱 | 內部監聽 | 宿主機對外 Port | 核心職責 |
| :--- | :--- | :--- | :--- | :--- |
| **frontend** | `dbsystem-frontend-1` | `80` (Nginx) | `5173` (`${FRONTEND_PORT}`) | 提供已建置好的靜態單頁應用 (SPA)，並利用 `try_files` 處理前端路由。 |
| **backend** | `dbsystem-backend-1` | `8000` (Artisan Serve) | `8000` (`${BACKEND_PORT}`) | 處理業務邏輯、API 認證授權、資料庫操作與種子填入。 |
| **db** | `dbsystem-db-1` | `5432` (PostgreSQL) | `5432` (`${DB_PORT}`) | 提供關聯式資料庫引擎，支援嚴格外鍵限制、CHECK 約束與 JSONB 查詢。 |

> [!NOTE]
> **啟動相依性控制 (Healthcheck)**：
> 在 `docker-compose.yml` 中，`db` 容器設定了 `pg_isready` 的健康檢查。後端 `backend` 容器設定了 `depends_on: { db: { condition: service_healthy } }`，保證只有在資料庫真正就緒並能接收連線時，後端才會啟動，避免了容器同時啟動時常見的「Database Connection Refused」錯誤。

---

## 三、資料庫領域模型與 ER 詳解 (Database Domain & ERD)

本系統資料庫經過嚴格的關聯式設計，消除多餘相依與冗餘（滿足 3NF），同時利用中介關聯表（Pivot Tables）處理複雜的多對多關聯。

### 3.1 完整實體關係圖 (ER Diagram)

```mermaid
erDiagram
    USERS ||--o| PLAYERS : "1:1 類別特化"
    USERS ||--o| MERCHANT_MEMBERS : "1:1 類別特化"
    USERS ||--o| ADMINS : "1:1 類別特化"
    USERS ||--o{ OPERATE_RECORDS : "記錄操作日誌"
    
    MERCHANTS ||--o{ MERCHANT_MEMBERS : "隸屬"
    
    PLAYERS ||--|| CARTS : "擁有購物車 (1:1)"
    PLAYERS ||--|| LIBRARIES : "擁有遊戲庫 (1:1)"
    PLAYERS ||--o{ ORDERS : "成立訂單"
    PLAYERS ||--o{ REVIEWS : "撰寫遊戲評分評論"
    PLAYERS ||--o{ PLAYER_GAME : "統計遊戲時數/紀錄"
    PLAYERS ||--o{ FRIEND : "玩家好友名冊 (雙向自關聯)"
    PLAYERS ||--o{ REPORTS : "發起投訴"
    MERCHANT_MEMBERS ||--o{ REPORTS : "發起商戶申訴"
    
    ADMINS ||--o{ ADMIN_REPORT : "簽核分配檢舉案"
    REPORTS ||--o{ ADMIN_REPORT : "被管理員審理"
    ADMINS ||--o{ ADMIN_OPERATE_RECORD : "管理員特殊操作註記"
    OPERATE_RECORDS ||--o{ ADMIN_OPERATE_RECORD : "關聯操作"

    ORDERS ||--|{ ORDER_ITEMS : "包含項目明細"
    CARTS ||--o{ CART_GAME : "購物車選購品項"
    LIBRARIES ||--o{ LIBRARY_GAME : "庫藏已購遊戲"
    
    GAMES ||--o{ CART_GAME : "被加入"
    GAMES ||--o{ LIBRARY_GAME : "被收藏"
    GAMES ||--o{ PLAYER_GAME : "被遊玩"
    GAMES ||--o{ REVIEWS : "被評分"
    
    CATEGORIES ||--o{ GAMES : "主類別分類 (1:N)"
    GAMES ||--o{ GAME_TAG : "遊戲所屬標籤 (N:M)"
    TAGS ||--o{ GAME_TAG : "標籤引用"
    
    GAMES ||--o{ GAME_LANGUAGES : "支援多語系 (1:N)"
    GAMES ||--o{ GAME_PLATFORMS : "支援作業系統/主機 (1:N)"
    GAMES ||--o{ REQUIREMENTS : "硬體配備規格需求 (1:N)"
    GAMES ||--o{ MEDIA : "影片、宣傳圖集 (1:N)"
```

---

### 3.2 五大核心業務模組解析

#### 模組 1：使用者與身份鑑別系統 (User & Role Specialization)
系統採用 **類別表格繼承 (Class Table Inheritance / Table-per-Type)** 模式：
- `users` 表作為統一的帳號與憑證根基，儲存共用欄位：`email`（唯一）、`password`（雜湊）、`wallet`（數位錢包金額）與 `register_date`。
- 透過共用主鍵（`user_id` 同時是各子表之 PK，且為 FK 指向 `users.id`，具備 `ON DELETE CASCADE`）：
  - `players`：一般消費玩家，包含遊戲暱稱 `name`。
  - `merchant_members`：廠商開發人員，除自身姓名外，透過 `merchant_id` 外鍵關聯至實體公司 `merchants`。
  - `admins`：後台最高管理者，具備管理等級權限欄位 `level`。
- `merchants`：獨立的公司/工作室實體，包含廠商名稱、登記簡介、所在區域、成立日期與發放分潤的銀行帳號（`bank_account`）。

#### 模組 2：遊戲商品型錄與規格多媒體 (Game Catalog & Specifications)
- `games`：平台核心商品表，紀錄名稱、定價 `price`、銷售數量 `sell_num`、發售日 `publish_at`、分級 `age_rate` 與版本號 `version`。
- `categories`：遊戲大分類（如 Adventure、Indie），每款遊戲外鍵關聯至單一主要分類。
- `tags` 與 `game_tag`：多對多（M:N）彈性標籤機制（如 Metroidvania、Souls-like、Puzzle），輔助玩家精準搜尋與推薦引擎。
- `game_languages`：以複合主鍵 `(game_id, language)` 儲存遊戲支援的語系，避免字串反正規化。
- `game_platforms`：以複合主鍵 `(game_id, platform)` 標註支援平台（Windows, macOS, Linux, Steam Deck 等）。
- `requirements`：硬體規格需求表，針對同一遊戲以 `(game_id, type)` 為 UNIQUE 約束（例如 `type = 'minimum'` 最低配備，`type = 'recommended'` 建議配備），欄位包含 `os`, `cpu`, `ram`, `gpu`, `storage`，並預留 `others`（PostgreSQL 原生 `JSONB` 欄位），可彈性擴充特殊外設或 DirectX 版本要求。
- `media`：宣傳素材庫，儲存圖片（Screenshots/Capsules）或預告片（Trailers）之 URL 及型態 `type`。

#### 模組 3：數位商務、訂單與遊戲庫藏 (E-Commerce & Digital Inventory)
- `carts` & `cart_game`：
  - 玩家擁有專屬的單一購物車（`player_id` 為主鍵，1:1 綁定）。
  - `cart_game` 以複合主鍵 `(cart_id, game_id)` 實現購物車商品明細，並具備聯級刪除。
- `orders` & `order_items`：
  - 當玩家完成結帳時產生 `orders` 訂單記錄，以 `player_id` 與時間戳 `datetime` 留痕。
  - `order_items` 採弱實體/複合主鍵設計 `(order_id, id)`，明確記錄單筆訂單購買的每一筆品項。
- `libraries` & `library_game`：
  - 代表玩家的數位資產庫（Digital Rights），每個玩家擁有唯一的 `libraries`（1:1）。
  - 結帳成功後，遊戲寫入 `library_game (player_id, game_id)`。
- `player_game`：
  - 統計玩家與特定遊戲之間的遊玩歷程數據（如遊玩時長、成就進度等）。

#### 模組 4：社群評價與雙向好友 (Community & Social Interactions)
- `reviews`：玩家對遊戲的評分與評論，外鍵分別指向 `players.user_id` 與 `games.id`，帶有發布時間與 `content` 內文。
- `friend`：玩家社交好友網絡，採用複合主鍵 `(player_id, friend_id)` 建立關係。
  - 具備資料庫級防止自己加自己為好友的檢查約束。

#### 模組 5：客服檢舉、申訴分派與日誌審計 (Moderation & Audit System)
- `reports`：跨角色的平台檢舉申訴中心。
  - 檢舉人可能是玩家（檢舉遊戲或惡意玩家），也可能是商戶成員（申訴版權侵權或爭議）。
  - 內含極為精準的互斥約束（詳見 3.3 節）。
- `admin_report`：管理員與檢舉單的指派中介表，以 `(admin_id, report_id)` 複合主鍵確保專責審理。
- `operate_records` & `admin_operate_record`：平台系統操作日誌與管理員異動審計紀錄，符合企業級系統安全規範。

---

### 3.3 嚴謹的資料完整性與約束設計 (Integrity Constraints)

本資料庫不只依賴程式碼驗證，更在 PostgreSQL 底層直接設置了強健的約束條件（Constraints），杜絕髒資料產生：

1. **金額與銷售量非負數約束** (`games` 表)：
   ```sql
   ALTER TABLE games ADD CONSTRAINT games_price_nonnegative CHECK (price >= 0);
   ALTER TABLE games ADD CONSTRAINT games_sell_num_nonnegative CHECK (sell_num >= 0);
   ```
2. **好友關係防自環約束** (`friend` 表)：
   ```sql
   ALTER TABLE friend ADD CONSTRAINT friend_no_self_reference_check CHECK (player_id <> friend_id);
   ```
   *防止使用者在資料庫中成為自身的好友。*
3. **檢舉來源嚴格互斥約束 (XOR)** (`reports` 表)：
   ```sql
   ALTER TABLE reports
   ADD CONSTRAINT reports_exactly_one_reporter_check
   CHECK (
       (player_id IS NOT NULL AND merchant_member_id IS NULL)
       OR
       (player_id IS NULL AND merchant_member_id IS NOT NULL)
   );
   ```
   *在關聯式設計中優雅解決了多態檢舉人（Polymorphic Reporter）問題：強制單一檢舉案必定只能由「玩家」或「商戶成員」其中一方提出，不會有雙重身分或匿名空單。*
4. **配備規格唯一性** (`requirements` 表)：
   `UNIQUE(game_id, type)`，防止同一款遊戲重複定義兩份最低需求或建議需求。

---

## 四、模組職責與技術棧 (Tech Stack & Responsibilities)

### 4.1 前端層 (Frontend)
- **核心技術**：Vue 3、Vite 6、Vue Router 5、Pinia、ESLint、Oxlint、Prettier。
- **打包與伺服**：利用 Multi-stage Dockerfile（先以 `node:22-alpine` 執行 `npm run build`，產出的 `dist` 靜態檔案複製入輕量版 `nginx:alpine` 映像檔中運行）。
- **API 通訊架構**：
  - 封裝於 `frontend/src/api/client.js`。
  - 自動透過環境變數 `import.meta.env.VITE_API_URL` 判定後端通訊位址，預設指向 `http://localhost:8000`。
  - 統一攔截非 2xx HTTP 狀態碼並拋出結構化例外，維持前端程式碼乾淨。
- **健康監控介面**：`frontend/src/App.vue` 在掛載時 (`onMounted`) 會主動呼叫後端 `/api/health` 路由，即時視覺化顯示系統前後端連線狀態。

### 4.2 後端層 (Backend)
- **核心技術**：PHP 8.4、Laravel 13、Composer 2、Eloquent ORM、Sanctum。
- **執行環境**：自建 PHP 8.4 CLI Alpine 映像檔，編譯安裝原生 `pdo_pgsql`、`pgsql`、`bcmath`（處理貨幣高精確度計算）、`intl`、`zip` 與 `opcache` 加速模組。
- **服務啟動**：透過容器內 `php artisan serve --host=0.0.0.0 --port=8000 --no-reload` 進行輕量化對外監聽。
- **資料庫管理 (Migrations)**：利用 29 支順序明確的 Migration 檔案，精確掌握每一張資料表、外鍵與約束的建置順序。
- **健康檢查端點**：`HealthController@check` 提供標準 JSON 回應：`{ "status": "ok", "message": "Backend is running" }`。

### 4.3 資料庫層 (Database)
- **核心技術**：PostgreSQL 18。
- **儲存持久化**：使用 Docker 具名 Volume `db-data` 掛載在 `/var/lib/postgresql`，即使重啟或重新建置容器，資料庫內容依然完整保留。

---

## 五、專案目錄結構導覽 (Project Structure)

```text
Database - WorkSpace/
│
├── docker-compose.yml          # 全系統容器編排檔 (定義 db, backend, frontend 服務)
├── .env.example                # 全域環境變數範本 (定義 Port、DB 帳密、Laravel 金鑰)
├── README.md                   # 快速入門與操作手冊
├── architecture.md             # 本檔案：系統架構與設計手冊
│
├── database/                   # 資料庫輔助資源
│   └── seed-data/              # 種子初始資料來源 (PHP 陣列檔，由宿主機掛載入容器)
│       ├── Categories.php      # 遊戲分類預設資料 (Adventure, Indie 等)
│       ├── Games.php           # 範例遊戲資料 (Hollow Knight, Database Detective 等)
│       ├── Merchants.php       # 發行商與開發團隊 (Team Cherry 等)
│       └── Tags.php            # 標籤資料 (Metroidvania, Puzzle, Souls-like 等)
│
├── backend/                    # Laravel 13 後端專案
│   ├── Dockerfile              # 多階段 Alpine 建置檔 (Composer + Node + PHP 8.4)
│   ├── app/
│   │   ├── Http/Controllers/   # API 控制器 (如 HealthController.php)
│   │   └── Models/             # Eloquent 模型 (Game, Category, Merchant, User 等)
│   ├── config/                 # Laravel 設定檔 (database.php, app.php 等)
│   ├── database/
│   │   ├── migrations/         # 29 支關聯式資料庫 Migration 定義檔
│   │   └── seeders/            # 資料庫填充程式 (DatabaseSeeder, GameSeeder 等)
│   └── routes/
│       └── api.php             # RESTful API 路由註冊
│
└── frontend/                   # Vue 3 前端專案
    ├── Dockerfile              # 前端多階段建置 (Node 22 編譯 -> Nginx Alpine 託管)
    ├── nginx.conf              # Nginx 伺服器設定 (支援 Vue Router HTML5 History 模式)
    ├── package.json            # 前端相依套件清單 (Vue 3, Pinia, Vite 等)
    └── src/
        ├── api/                # 前端 HTTP 客戶端工具模組 (client.js)
        ├── views/              # 頁面視圖元件
        ├── components/         # 可重用 UI 元件
        └── App.vue             # 根元件 (內建後端健康狀態探測面板)
```

---

## 六、端到端核心業務流程 (End-to-End Business Flow)

以下展示平台最核心的**「購買與入庫流程」**，呈現資料如何在各模組間精準流動：

```mermaid
sequenceDiagram
    autonumber
    actor Player as 玩家 (Client)
    participant Vue as 前端 (Vue 3 SPA)
    participant API as 後端 (Laravel API)
    participant DB as 資料庫 (PostgreSQL 18)

    Player->>Vue: 1. 瀏覽遊戲商城頁面
    Vue->>API: GET /api/games
    API->>DB: 查詢 games, categories, tags, media
    DB-->>API: 回傳遊戲詳細清單
    API-->>Vue: 200 OK (JSON)
    
    Player->>Vue: 2. 點擊「加入購物車」
    Vue->>API: POST /api/cart/items (game_id)
    API->>DB: INSERT INTO cart_game (cart_id, game_id)
    DB-->>API: 寫入成功
    API-->>Vue: 200 OK (購物車更新)

    Player->>Vue: 3. 點選「錢包扣款結帳」
    Vue->>API: POST /api/orders/checkout
    Note over API,DB: 開始資料庫交易 (DB Transaction)
    API->>DB: 驗證玩家錢包餘額 (users.wallet >= total_price)
    API->>DB: 扣減錢包餘額 (UPDATE users SET wallet = wallet - total)
    API->>DB: 建立訂單 (INSERT INTO orders)
    API->>DB: 建立訂單明細 (INSERT INTO order_items)
    API->>DB: 將遊戲放入玩家個人庫 (INSERT INTO library_game)
    API->>DB: 清空該品項購物車 (DELETE FROM cart_game)
    API->>DB: 增加遊戲累計銷售數 (UPDATE games SET sell_num = sell_num + 1)
    Note over API,DB: 提交交易 (Commit Transaction)
    API-->>Vue: 200 OK (結帳成功)
    Vue-->>Player: 顯示購買成功，遊戲已入庫！
```

---

## 七、種子資料管線 (Database Seeder Pipeline)

專案設計了極具彈性的**種子資料管線**。外部靜態資料與程式邏輯分離，維護容易：

```mermaid
flowchart LR
    SeedFiles["宿主機目錄: ./database/seed-data/*.php"] -->|"Docker Volume 掛載"| ContainerPath["容器內部目錄: /var/www/seed-data/*.php"]
    ContainerPath -->|"require 載入"| Seeders["Laravel Seeders (Category, Tag, Merchant, Game)"]
    Seeders -->|"updateOrCreate & sync()"| PostgreSQL[("PostgreSQL 資料庫")]
```

1. **資料定義**：在 `database/seed-data/` 下撰寫直觀的 PHP 宣告陣列（如分類、標籤、廠商、遊戲本體）。
2. **掛載傳遞**：透過 `docker-compose.yml` 中的 `backend.volumes: - ./database/seed-data:/var/www/seed-data` 即時掛載。
3. **智慧同步 (Sync & Upsert)**：
   - `GameSeeder` 呼叫 `Game::updateOrCreate` 避免重複建立。
   - 利用 Eloquent 的 `sync()` 方法，依據名稱即時查詢關聯 ID 並填入多對多中介表（`game_tag`、`game_categories`、`merchants`）。

---

## 八、維運與常用指令速查 (Operations & Cheatsheet)

在 `Database - WorkSpace` 目錄中，可透過以下標準指令掌控整體環境：

| 操作場景 | 指令 | 說明 |
| :--- | :--- | :--- |
| **環境初始化** | `cp .env.example .env` | 建立環境設定檔，並填寫 `DB_PASSWORD` |
| **金鑰產生** | `docker compose run --rm --no-deps backend php artisan key:generate --show` | 產生 Laravel `APP_KEY` 後填入 `.env` |
| **全系統啟動** | `docker compose up -d --build` | 自動建置前、後端 Image 並於背景啟動 |
| **資料庫遷移** | `docker compose exec backend php artisan migrate` | 於 PostgreSQL 中建立所有 29 張資料表與約束 |
| **執行種子資料** | `docker compose exec backend php artisan db:seed` | 將 `seed-data/` 範例遊戲與標籤填入資料庫 |
| **檢視服務日誌** | `docker compose logs -f backend`<br>`docker compose logs -f frontend` | 即時監看 API 或 Nginx 存取日誌與錯誤訊息 |
| **進入資料庫 CLI**| `docker compose exec db psql -U postgres -d workspace` | 直接使用 PostgreSQL 原生交互式命令行 |
| **重置全系統資料**| `docker compose down -v` | 停止所有容器並**徹底抹除具名 Volume 內的所有資料** |

---

## 九、總結

`Database - WorkSpace` 是一個架構完整、符合生產環境規範的三層式全端資料庫系統專案。它以精緻的關聯式資料庫正規化設計為骨幹，將數位遊戲商城從會員、發行商、遊戲型錄、購物車結帳、庫藏資產到社群與維運審計，做了滴水不漏的關聯約束，並以 Docker Compose 完成一鍵建置部署，具備極高的工程實踐價值與學習參考意義。
