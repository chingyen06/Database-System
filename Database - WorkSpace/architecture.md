# Forge 數位遊戲發行與商城平台 — 系統架構與設計手冊 (Architecture & System Design)

> **專案簡介**  
> 本專案為國立臺北科技大學「資料庫系統」團隊期末專案，專案代號 **「Forge」**。  
> 目標為打造一個現代化、高擴展性、嚴格遵循關聯式資料庫正規化設計（3NF）的**數位遊戲發行與線上商城平台**（類似 Steam、GOG、Epic Games）。  
> 本文件詳盡記錄了系統架構、容器化編排、資料庫領域模型、實體關聯圖（ERD）、29 張資料表詳細結構、Eloquent ORM 映射、業務約束機制、端到端資料流與種子資料管線，協助團隊成員、指導教授與評審全面了解本專案的底層設計與實作全貌。

---

## 目錄

- [一、系統全景與設計定位](#一系統全景與設計定位)
- [二、總體架構與容器編排 (Three-Tier Architecture)](#二總體架構與容器編排-three-tier-architecture)
  - [2.1 三層式容器拓撲圖](#21-三層式容器拓撲圖)
  - [2.2 容器服務與網路埠號配置](#22-容器服務與網路埠號配置)
  - [2.3 啟動相依性與健康檢查機制 (Healthcheck)](#23-啟動相依性與健康檢查機制-healthcheck)
- [三、資料庫領域模型與 ER 詳解 (Database Domain & ERD)](#三資料庫領域模型與-er-詳解-database-domain--erd)
  - [3.1 完整實體關係圖 (Mermaid ER Diagram)](#31-完整實體關係圖-mermaid-er-diagram)
  - [3.2 六大核心業務模組解析](#32-六大核心業務模組解析)
  - [3.3 嚴謹的資料完整性與約束設計 (Integrity Constraints)](#33-嚴謹的資料完整性與約束設計-integrity-constraints)
- [四、後端 Eloquent ORM 模型映射與資料表結構](#四後端-eloquent-orm-模型映射與資料表結構)
- [五、種子資料管線與自動化填充 (Seeder Pipeline)](#五種子資料管線與自動化填充-seeder-pipeline)
- [六、端到端核心業務資料流 (End-to-End Business Flow)](#六端到端核心業務資料流-end-to-end-business-flow)
- [七、專案目錄結構全景圖 (Directory Structure)](#七專案目錄結構全景圖-directory-structure)
- [八、維運與開發常用指令速查 (DevOps & Cheatsheet)](#八維運與開發常用指令速查-devops--cheatsheet)

---

## 一、系統全景與設計定位

「Forge」平台建立了一個三方平衡的數位遊戲生態系統：
1. **玩家 (Player)**：
   - 瀏覽遊戲型錄、依據標籤/分類篩選、檢視多媒體預告片與硬體配置規格。
   - 使用購物車挑選遊戲、以電子錢包（Wallet）扣款下單購買。
   - 個人數位庫藏（Library）永久收錄已購遊戲、統計遊玩時長與紀錄。
   - 撰寫遊戲評論（Review）、建立玩家雙向好友網絡（Friendship）、提交爭議或檢舉案件（Report）。
2. **商戶發行商與工作室 (Merchant & Merchant Member)**：
   - 建立工作室/發行實體（Merchant），由成員（Merchant Member）代表管理。
   - 上架遊戲商品，定義定價、年齡分級、支援語系（Languages）、硬體配置（Requirements）與支援主機平台（Platforms）。
   - 向平台提交商戶申訴或權益爭議單。
3. **平台管理員 (Admin)**：
   - 審查各方檢舉與申訴單（Reports），進行指派與處理（Admin_Report）。
   - 系統核心關鍵異動皆留存操作稽核日誌（Operate Records & Admin Operate Record），落實資安與法規合規。

系統核心以 **關聯式正規化 (Relational Normalization)** 與 **資料庫原生 CHECK 約束 (Database Native Constraints)** 確保一致性，並採用純 Docker Compose 環境，開發者無需在本機安裝 PHP、Node.js 或 PostgreSQL 即可快速啟動與驗證。

---

## 二、總體架構與容器編排 (Three-Tier Architecture)

### 2.1 三層式容器拓撲圖

```mermaid
flowchart TB
    subgraph ClientLayer["客戶端 (Client Layer)"]
        Browser["使用者瀏覽器 (Web Browser)"]
        DBTools["資料庫管理工具 (DBeaver / pgAdmin / DataGrip)"]
    end

    subgraph DockerNet["Docker Compose 內部虛擬網路 (dbsystem)"]
        subgraph FrontendBox["前端容器 : dbsystem-frontend-1"]
            Nginx["Nginx Web Server (:80)"]
            SPA["Vue 3 SPA (靜態資源 Dist)"]
            Nginx --> SPA
        end

        subgraph BackendBox["後端容器 : dbsystem-backend-1"]
            ArtisanServer["PHP 8.4 Alpine CLI / Laravel 13 (:8000)"]
            APIRouter["API Router (routes/api.php)"]
            Controllers["業務邏輯控制器 (Controllers)"]
            ORM["Eloquent ORM (Active Record)"]
            ArtisanServer --> APIRouter --> Controllers --> ORM
        end

        subgraph DBBox["資料庫容器 : dbsystem-db-1"]
            PGCore["PostgreSQL 18 Database Engine (:5432)"]
            PGData[("具名資料卷 (db-data 持久化儲存)")]
            PGCore --- PGData
        end
    end

    Browser -->|"1. 瀏覽頁面 (HTTP: localhost:5173)"| Nginx
    Browser -->|"2. API 請求 (REST JSON: localhost:8000)"| ArtisanServer
    DBTools -.->|"3. 外部管理連線 (localhost:5432)"| PGCore
    ORM -->|"4. 內部 SQL 查詢 (db:5432)"| PGCore
```

---

### 2.2 容器服務與網路埠號配置

| 服務名稱 | 容器實體名稱 | 內部監聽 Port | 外部映射 Port | 核心技術與設定 |
| :--- | :--- | :--- | :--- | :--- |
| **frontend** | `dbsystem-frontend-1` | `80` (Nginx) | `5173` (`${FRONTEND_PORT}`) | **Node 22 多階段建置 ➔ Nginx Alpine 靜態託管**<br>設定 `try_files $uri $uri/ /index.html` 支援 HTML5 History 路由。 |
| **backend** | `dbsystem-backend-1` | `8000` (Artisan) | `8000` (`${BACKEND_PORT}`) | **PHP 8.4 CLI Alpine + Laravel 13**<br>自建擴展模組：`pdo_pgsql`, `pgsql`, `bcmath`, `intl`, `zip`, `opcache`。<br>掛載宿主機 `.env` 與 `./database/seed-data`。 |
| **db** | `dbsystem-db-1` | `5432` (PostgreSQL) | `5432` (`${DB_PORT}`) | **PostgreSQL 18 官方映像**<br>使用具名 Volume `db-data` 掛載於 `/var/lib/postgresql`，確保重啟不遺失資料。 |

---

### 2.3 啟動相依性與健康檢查機制 (Healthcheck)

在分散式容器架構中，避免「後端啟動時資料庫尚未完成初始化」是關鍵。  
本專案在 `docker-compose.yml` 設置了原生健康檢查：

```yaml
services:
  db:
    image: postgres:18
    healthcheck:
      test: ["CMD-SHELL", "pg_isready -U $${POSTGRES_USER} -d $${POSTGRES_DB}"]
      interval: 5s
      timeout: 5s
      retries: 10

  backend:
    depends_on:
      db:
        condition: service_healthy
```

- 容器 `db` 每 5 秒執行一次 `pg_isready` 指令確認連線埠與資料庫狀態。
- 容器 `backend` 設置 `condition: service_healthy`，只有在 PostgreSQL 確定可接收 Query 時才會啟動，徹底杜絕連線拒絕錯誤。
- 前端 `frontend/src/App.vue` 內建健康檢查請求，載入時即向 `/api/health` 探測，實時顯示綠燈連線狀態。

---

## 三、資料庫領域模型與 ER 詳解 (Database Domain & ERD)

本專案資料庫總計規劃 **29 張資料表**，完整覆蓋電商、社交、遊戲型錄與管理審計四大維度。

### 3.1 完整實體關係圖 (Mermaid ER Diagram)

```mermaid
erDiagram
    %% 身份繼承與使用者
    USERS ||--o| PLAYERS : "1:1 類別特化 (user_id)"
    USERS ||--o| MERCHANT_MEMBERS : "1:1 類別特化 (user_id)"
    USERS ||--o| ADMINS : "1:1 類別特化 (user_id)"
    USERS ||--o{ OPERATE_RECORDS : "發起操作"

    MERCHANTS ||--o{ MERCHANT_MEMBERS : "包含成員 (merchant_id)"

    %% 玩家主軸
    PLAYERS ||--|| CARTS : "擁有購物車 (1:1, player_id)"
    PLAYERS ||--|| LIBRARIES : "擁有個人庫藏 (1:1, player_id)"
    PLAYERS ||--o{ ORDERS : "成立購買訂單 (player_id)"
    PLAYERS ||--o{ REVIEWS : "發表評分評論 (player_id)"
    PLAYERS ||--o{ PLAYER_GAME : "遊玩紀錄與統計 (player_id)"
    PLAYERS ||--o{ FRIEND : "玩家好友關聯 (player_id / friend_id)"
    PLAYERS ||--o{ REPORTS : "發起玩家檢舉 (player_id)"
    MERCHANT_MEMBERS ||--o{ REPORTS : "發起商戶申訴 (merchant_member_id)"

    %% 管理與稽核
    ADMINS ||--o{ ADMIN_REPORT : "指派審理 (admin_id)"
    REPORTS ||--o{ ADMIN_REPORT : "被審查 (report_id)"
    ADMINS ||--o{ ADMIN_OPERATE_RECORD : "管理員複核 (admin_id)"
    OPERATE_RECORDS ||--o{ ADMIN_OPERATE_RECORD : "記錄審計 (operate_record_id)"

    %% 交易與明細
    ORDERS ||--|{ ORDER_ITEMS : "包含商品明細 (order_id)"
    CARTS ||--o{ CART_GAME : "暫存購物清單 (cart_id)"
    LIBRARIES ||--o{ LIBRARY_GAME : "收錄遊戲 (player_id)"

    %% 遊戲主體與規格
    CATEGORIES ||--o{ GAMES : "主分類 (category_id)"
    GAMES ||--o{ GAME_TAG : "關聯標籤 (N:M)"
    TAGS ||--o{ GAME_TAG : "被引用"
    GAMES ||--o{ ORDER_ITEMS : "銷售項目 (game_id)"
    GAMES ||--o{ CART_GAME : "加入購物車 (game_id)"
    GAMES ||--o{ LIBRARY_GAME : "收納至庫藏 (game_id)"
    GAMES ||--o{ PLAYER_GAME : "遊戲對象 (game_id)"
    GAMES ||--o{ REVIEWS : "被評論對象 (game_id)"
    GAMES ||--o{ GAME_LANGUAGES : "多語言支援 (1:N)"
    GAMES ||--o{ GAME_PLATFORMS : "多平台支援 (1:N)"
    GAMES ||--o{ REQUIREMENTS : "硬體配備需求 (1:N)"
    GAMES ||--o{ MEDIA : "圖片影片素材 (1:N)"
```

---

### 3.2 六大核心業務模組解析

#### 模組 1：使用者與類別繼承身份系統 (User & Role Specialization)
採用關聯式資料庫的 **類別表格繼承（Class Table Inheritance / Table-per-Type）** 範式：
- `users`：所有帳號的父表，儲存全域唯一憑證 `email`、雜湊密碼 `password`、儲值電子錢包餘額 `wallet` 與註冊時間 `register_date`。
- `players`：一般消費玩家，其主鍵 `user_id` 既是 PK 也是外鍵直接指向 `users.id`（`cascadeOnDelete`），延伸玩家暱稱 `name`。
- `merchants`：遊戲開發商/發行公司主體，儲存廠商名稱 `name`、說明 `description`、國家地區 `region` 與創立日期 `found_date`。
- `merchant_members`：廠商開發者/職員，主鍵 `user_id` 繼承自 `users.id`，並透過外鍵 `merchant_id` 歸屬於特定商戶，包含職位層級 `level` 與加入日期 `join_date`。
- `admins`：最高營運管理員，主鍵 `user_id` 繼承自 `users.id`，具備權限等級 `level`。

#### 模組 2：遊戲商品型錄與多維規格模組 (Game Catalog & Multi-Dimension Specs)
- `games`：平台商品核心主表。記錄遊戲名稱 `name`、定價 `price`、累計銷量 `sell_num`、發售日 `publish_at`、分級 `age_rate`、版本號 `version` 與最後更新時間 `last_update`。
- `categories`：單一主分類（如 Adventure、Indie），每款遊戲外鍵綁定一個 `category_id`（刪除防護 `restrictOnDelete`），附帶分類描述 `description`。
- `tags` & `game_tag`：多對多（N:M）彈性標籤機制（如 Metroidvania、Souls-like、Programming），輔助搜尋與交叉標籤推薦。
- `game_languages`：多值屬性弱實體表，複合主鍵 `(game_id, language)`，精確紀錄遊戲支援的各種語系（英文、繁中、日文等）。
- `game_platforms`：多值屬性弱實體表，複合主鍵 `(game_id, platform)`，紀錄支援平台（Windows, macOS, Linux, PS5, Switch 等）。
- `requirements`：硬體配備規格表，以 `(game_id, type)` 構成唯一性，區分 `minimum`（最低配置）與 `recommended`（建議配置），包含 `os`, `cpu`, `ram`, `gpu`, `storage`，並設計 `others` 欄位為 PostgreSQL 原生 **`JSONB`** 格式，保留彈性擴充空間。
- `media`：宣傳素材庫，儲存高畫質截圖、預告片影片 URL 與素材類別 `type`。

#### 模組 3：購物商務與訂單處理模組 (E-Commerce & Orders)
- `carts` & `cart_game`：
  - 每位玩家具備唯一專屬購物車（1:1 綁定，`player_id` 為主鍵）。
  - `cart_game` 以複合主鍵 `(cart_id, game_id)` 暫存選購項目。
- `orders` & `order_items`：
  - 玩家結帳時建立 `orders` 訂單表頭，記錄玩家代碼 `player_id` 與下單時間 `datetime`。
  - `order_items` 採複合主鍵 `(order_id, id)`，明確記錄單筆訂單購買的每一筆品項，並外鍵關聯至被購買的遊戲 `game_id`（`restrictOnDelete`，防止已售出遊戲被誤刪造成帳務孤立）。

#### 模組 4：個人數位庫藏與遊玩歷程 (Digital Assets & Game Library)
- `libraries` & `library_game`：
  - 玩家完成付款後，系統賦予數位產權（Entitlement）。
  - 每個玩家擁有唯一的 `libraries`（`player_id` 為主鍵），在 `library_game` 中以 `(player_id, game_id)` 複合主鍵永久登記擁有權。
- `player_game`：
  - 統計玩家與各遊戲間的交互數據（如累計遊玩時數、最後啟動時間、成就歷程等）。

#### 模組 5：社群評價與雙向好友 (Community & Social Network)
- `reviews`：玩家已購遊戲的心得與評價系統，外鍵雙向綁定 `players` 與 `games`。
- `friend`：玩家間的好友關係表，以複合主鍵 `(player_id, friend_id)` 建立雙向社交名單。

#### 模組 6：客服申訴、仲裁分派與稽核日誌 (Customer Support & Audit Trail)
- `reports`：平台申訴處理中心，接收玩家或廠商成員提交之爭議檢舉，包含進度狀態 `status`、審核結果 `result` 與內文 `content`。
- `admin_report`：管理員處理分派中介表，以 `(admin_id, report_id)` 複合主鍵建立責任歸屬。
- `operate_records` & `admin_operate_record`：紀錄全站使用者的關鍵操作行為與管理員的專屬審計日誌。

---

### 3.3 嚴謹的資料完整性與約束設計 (Integrity Constraints)

本系統不單依賴應用層（Laravel）驗證，更在 PostgreSQL 底層直接注入了強大的 CHECK 約束與關聯保護：

1. **金額與銷售量非負數約束** (`games` 表)：
   ```sql
   ALTER TABLE games ADD CONSTRAINT games_price_nonnegative CHECK (price >= 0);
   ALTER TABLE games ADD CONSTRAINT games_sell_num_nonnegative CHECK (sell_num >= 0);
   ```
   *防止定價為負或銷量因邏輯瑕疵出現負數。*

2. **好友關係防自環約束** (`friend` 表)：
   ```sql
   ALTER TABLE friend ADD CONSTRAINT friend_no_self_reference_check CHECK (player_id <> friend_id);
   ```
   *防止使用者在資料庫中將自己加入好友名冊。*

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
   > [!IMPORTANT]
   > 這是本資料庫最精巧的設計之一：優雅解決了多態檢舉人（Polymorphic Reporter）問題。  
   > 透過此 CHECK 約束，確保檢舉案件**「必且只能由玩家或商戶成員其中一方發起」**，杜絕無人認領的匿名案件或兩者兼具的混亂狀態。

4. **硬體配備規格唯一性** (`requirements` 表)：
   - `UNIQUE (game_id, type)`：確保單一遊戲至多只能有一份最低配置（minimum）或建議配置（recommended）。

5. **外鍵關聯刪除防護與級聯策略**：
   - 使用者刪除帳號時，個人資料、購物車、庫藏皆透過 `cascadeOnDelete()` 進行聯級清除。
   - 商業重要主檔（如 `categories` 之於 `games`、`games` 之於 `order_items`）則設定 `restrictOnDelete()`，保護歷史交易數據與型錄完整性，避免懸空外鍵。

---

## 四、後端 Eloquent ORM 模型映射與資料表結構

專案在 `backend/app/Models/` 中為所有核心實體建立了完整的物件導向映射（Active Record），以下整理各 Model 與資料表的映射關係：

| Model 類別 | 對應資料表 | 主鍵設定 (Primary Key) | 關鍵屬性 (Fillable / Casts) | Eloquent 關聯方法 |
| :--- | :--- | :--- | :--- | :--- |
| **`User`** | `users` | `id` (Auto-increment) | `email`, `wallet` (decimal:2), `password` (hashed), `register_date` (datetime) | `player()`: HasOne<br>`admin()`: HasOne<br>`merchantMember()`: HasOne |
| **`Player`** | `players` | `user_id` (Non-incrementing) | `user_id`, `name` | `user()`: BelongsTo(`User`) |
| **`Admin`** | `admins` | `user_id` (Non-incrementing) | `user_id`, `name`, `level` | `user()`: BelongsTo(`User`) |
| **`Merchant`** | `merchants` | `id` (Auto-increment) | `name`, `description`, `region`, `found_date` (date) | `games()` / `members()`: HasMany(`MerchantMember`) |
| **`MerchantMember`** | `merchant_members` | `user_id` (Non-incrementing) | `user_id`, `merchant_id`, `name`, `join_date` (datetime), `level` | `user()`: BelongsTo(`User`)<br>`merchant()`: BelongsTo(`Merchant`) |
| **`Category`** | `categories` | `id` (Auto-increment) | `name`, `description` | `games()`: HasMany(`Game`) |
| **`Tag`** | `tags` | `id` (Auto-increment) | `name`, `description` | `games()`: BelongsToMany(`Game`, `game_tag`) |
| **`Game`** | `games` | `id` (Auto-increment) | `category_id`, `name`, `description`, `publish_at` (datetime), `sell_num`, `version`, `price` (decimal:2), `age_rate`, `last_update` (datetime) | `category()`: BelongsTo(`Category`)<br>`tags()`: BelongsToMany(`Tag`)<br>`requirements()`: HasMany(`Requirement`)<br>`media()`: HasMany(`Media`)<br>`orderItems()`: HasMany(`OrderItem`) |
| **`Cart`** | `carts` | `player_id` (Non-incrementing) | `player_id` | `player()`: BelongsTo(`Player`)<br>`games()`: BelongsToMany(`Game`, `cart_game`) |
| **`Order`** | `orders` | `id` (Auto-increment) | `player_id`, `datetime` (datetime) | `player()`: BelongsTo(`Player`)<br>`orderItems()`: HasMany(`OrderItem`) |
| **`OrderItem`** | `order_items` | `(order_id, id)` (複合主鍵) | `order_id`, `game_id` | `order()`: BelongsTo(`Order`)<br>`game()`: BelongsTo(`Game`) |
| **`Library`** | `libraries` | `player_id` (Non-incrementing) | `player_id` | `player()`: BelongsTo(`Player`)<br>`games()`: BelongsToMany(`Game`, `library_game`) |
| **`Requirement`** | `requirements` | `id` (Auto-increment) | `game_id`, `type`, `os`, `cpu`, `ram`, `gpu`, `storage`, `others` (array/jsonb) | `game()`: BelongsTo(`Game`) |
| **`Media`** | `media` | `id` (Auto-increment) | `game_id`, `type`, `url` | `game()`: BelongsTo(`Game`) |
| **`Review`** | `reviews` | `id` (Auto-increment) | `player_id`, `game_id`, `datetime` (datetime), `content` | `player()`: BelongsTo(`Player`)<br>`game()`: BelongsTo(`Game`) |
| **`Report`** | `reports` | `id` (Auto-increment) | `player_id`, `merchant_member_id`, `datetime` (datetime), `status`, `result`, `content` | `player()`: BelongsTo(`Player`)<br>`merchantMember()`: BelongsTo(`MerchantMember`)<br>`admin()`: BelongsToMany(`Admin`, `admin_report`) |
| **`OperateRecord`** | `operate_records` | `id` (Auto-increment) | `user_id`, `datetime` (datetime), `log` | `user()`: BelongsTo(`User`)<br>`admin()`: BelongsToMany(`Admin`, `admin_operate_record`) |

---

## 五、種子資料管線與自動化填充 (Seeder Pipeline)

專案建立了高度自動化的資料填充管線，將宣告式資料（Seed Data Arrays）與資料庫寫入邏輯（Seeders）徹底分離：

```mermaid
flowchart LR
    subgraph HostFiles["宿主機專案目錄"]
        SeedDataDir["database/seed-data/*.php<br>(Categories, Tags, Merchants, Games)"]
    end

    subgraph ContainerMount["容器掛載 (/var/www/seed-data)"]
        MountPoint["Volume Mount 掛載點"]
    end

    subgraph SeederExecution["Laravel Seeder 執行鏈 (DatabaseSeeder)"]
        CatSeed["CategorySeeder"]
        TagSeed["TagSeeder"]
        MerSeed["MerchantSeeder"]
        GameSeed["GameSeeder"]
        CatSeed --> TagSeed --> MerSeed --> GameSeed
    end

    subgraph DBEngine["PostgreSQL 18 關聯庫"]
        Tables[("games, categories, tags,<br>game_languages, game_platforms")]
    end

    SeedDataDir -->|"docker-compose volume"| MountPoint
    MountPoint -->|"require 載入陣列"| SeederExecution
    GameSeed -->|"updateOrCreate + sync + diff 插入"| Tables
```

### 資料種子處理亮點：
1. **多對多標籤同步**：`GameSeeder` 自動依標籤名稱查出對應主鍵，呼叫 `$game->tags()->sync($tagIds)` 自動維護中介表 `game_tag`。
2. **多語系與平台動態 Diff 同步**：
   `GameSeeder` 讀取 `Games.php` 中的 `languages` 與 `platforms` 陣列後，透過原生查詢比較資料庫現有記錄，刪除已取消支援的項目，並將新支援的項目批次寫入 `game_languages` 與 `game_platforms`，附帶即時時間戳記。
3. **安全重複執行 (Idempotent)**：所有 Seeder 皆採用 `updateOrCreate`，重複執行 `php artisan db:seed` 不會產生重複衝突髒資料。

---

## 六、端到端核心業務資料流 (End-to-End Business Flow)

以平台最重要的**「玩家下單結帳與入庫流程」**為例，說明資料如何在前端、API 與 PostgreSQL 交易中穿梭：

```mermaid
sequenceDiagram
    autonumber
    actor Player as 玩家瀏覽器 (Client)
    participant Vue as 前端應用 (Vue 3 / client.js)
    participant API as 後端 API (Laravel 13)
    participant DB as 資料庫 (PostgreSQL 18)

    Player->>Vue: 1. 於購物車頁面點選「確認結帳」
    Vue->>API: 2. 發送結帳請求 POST /api/orders/checkout
    
    rect rgb(240, 248, 255)
    Note over API,DB: 開始資料庫交易 (BEGIN TRANSACTION)
    API->>DB: 3. 鎖定查詢玩家錢包 (SELECT wallet FROM users WHERE id = :user_id FOR UPDATE)
    API->>DB: 4. 計算購物車總金額 (SELECT SUM(price) FROM games JOIN cart_game ...)
    
    alt 餘額不足 (wallet < total)
        API-->>Vue: 回傳 400 Bad Request (錢包餘額不足)
        Vue-->>Player: 提示「餘額不足，請先加值」
    else 餘額足夠
        API->>DB: 5. 扣減電子錢包 (UPDATE users SET wallet = wallet - :total)
        API->>DB: 6. 建立主訂單 (INSERT INTO orders (player_id, datetime))
        API->>DB: 7. 建立訂單明細 (INSERT INTO order_items (order_id, game_id))
        API->>DB: 8. 將遊戲寫入玩家個人庫藏 (INSERT INTO library_game (player_id, game_id))
        API->>DB: 9. 累計遊戲銷量 (UPDATE games SET sell_num = sell_num + 1)
        API->>DB: 10. 清空購物車對應項目 (DELETE FROM cart_game WHERE cart_id = :player_id)
        API->>DB: 11. 寫入操作日誌 (INSERT INTO operate_records)
        Note over API,DB: 提交交易 (COMMIT TRANSACTION)
        API-->>Vue: 回傳 200 OK (結帳成功，回傳訂單資料)
        Vue-->>Player: 頁面切換至個人遊戲庫 (顯示已入庫遊戲)
    end
    end
```

---

## 七、專案目錄結構全景圖 (Directory Structure)

```text
Database - WorkSpace/
│
├── docker-compose.yml          # 全系統容器編排檔 (定義 db, backend, frontend 服務)
├── architecture.md             # 本檔案：系統架構、領域模型與設計手冊
├── README.md                   # 快速入門與操作手冊
├── .env.example                # 全域環境變數範本 (DB 密碼、Port、APP_KEY)
│
├── database/                   # 資料庫輔助資源與種子資料
│   └── seed-data/              # 宿主機種子宣告陣列 (掛載至容器內 /var/www/seed-data)
│       ├── Categories.php      # 遊戲分類預設資料 (Adventure, Indie 等)
│       ├── Tags.php            # 遊戲標籤資料 (Metroidvania, Souls-like, Puzzle 等)
│       ├── Merchants.php       # 發行廠商與工作室資料 (Team Cherry 等)
│       └── Games.php           # 範例遊戲規格資料 (Hollow Knight 等)
│
├── backend/                    # Laravel 13 後端服務專案
│   ├── Dockerfile              # 多階段 Alpine 建置檔 (Composer + Node + PHP 8.4 CLI)
│   ├── app/
│   │   ├── Http/Controllers/   # API 控制器 (如 HealthController.php)
│   │   └── Models/             # 17 支 Eloquent ORM 模型類別
│   │       ├── User.php        # 帳號基礎模型 (類別特化根節點)
│   │       ├── Player.php      # 玩家模型
│   │       ├── Merchant.php    # 發行商公司模型
│   │       ├── MerchantMember.php # 商戶成員模型
│   │       ├── Admin.php       # 管理員模型
│   │       ├── Game.php        # 遊戲主實體模型
│   │       ├── Category.php    # 遊戲主分類模型
│   │       ├── Tag.php         # 標籤模型
│   │       ├── Cart.php        # 購物車模型
│   │       ├── Order.php       # 訂單模型
│   │       ├── OrderItem.php   # 訂單項目模型
│   │       ├── Library.php     # 玩家庫藏模型
│   │       ├── Requirement.php # 硬體規格配備模型 (含 JSONB)
│   │       ├── Media.php       # 影音截圖素材模型
│   │       ├── Review.php      # 評價心得模型
│   │       ├── Report.php      # 爭議檢舉申訴模型
│   │       └── OperateRecord.php # 系統操作日誌模型
│   ├── config/                 # Laravel 設定檔案 (database.php, app.php 等)
│   ├── database/
│   │   ├── migrations/         # 29 支資料庫遷移檔 (定義 Table, FK 與 CHECK 約束)
│   │   └── seeders/            # 資料庫填充程式 (DatabaseSeeder, GameSeeder 等)
│   └── routes/
│       └── api.php             # RESTful API 端點註冊
│
└── frontend/                   # Vue 3 前端單頁應用 (SPA)
    ├── Dockerfile              # 前端多階段建置 (Node 22 編譯 ➔ Nginx Alpine 託管)
    ├── nginx.conf              # Nginx 伺服器配置 (支援 SPA History 路由模式)
    ├── package.json            # 前端相依套件設定 (Vue 3, Pinia, Vite 6 等)
    └── src/
        ├── api/
        │   └── client.js       # 封裝之通用 HTTP API 客戶端
        ├── views/              # 頁面視圖
        ├── components/         # 可複用 UI 元件
        └── App.vue             # 根元件 (內建後端健康狀態自動偵測)
```

---

## 八、維運與開發常用指令速查 (DevOps & Cheatsheet)

在 `Database - WorkSpace` 目錄下打開終端機（PowerShell 或 Bash），即可執行以下標準運維操作：

| 任務目標 | 執行指令 | 說明 |
| :--- | :--- | :--- |
| **1. 複製設定檔** | `cp .env.example .env` | 建立本機環境檔，並於 `DB_PASSWORD=` 填入資料庫密碼 |
| **2. 產生加密金鑰** | `docker compose run --rm --no-deps backend php artisan key:generate --show` | 產生 `base64:...` 字串並填入 `.env` 的 `APP_KEY=` |
| **3. 建置並背景啟動** | `docker compose up -d --build` | 自動完成前端 Vite 編譯、後端 PHP 擴展安裝與容器啟動 |
| **4. 執行資料庫遷移** | `docker compose exec backend php artisan migrate` | 於 PostgreSQL 中依序建立 29 張資料表與約束 |
| **5. 執行種子資料寫入** | `docker compose exec backend php artisan db:seed` | 將分類、標籤、廠商與範例遊戲同步載入資料庫 |
| **6. 檢查容器運作狀態** | `docker compose ps` | 查看 `frontend`, `backend`, `db` 的健康狀態與 Port 映射 |
| **7. 查看即時後端日誌** | `docker compose logs -f backend` | 追蹤 Laravel 請求與錯誤日誌 |
| **8. 查看即時前端日誌** | `docker compose logs -f frontend` | 檢視 Nginx 存取記錄 |
| **9. 進入 PostgreSQL CLI** | `docker compose exec db psql -U postgres -d workspace` | 直接開啟 PostgreSQL 終端機進行原生 SQL 測試 |
| **10. 停止容器保留資料** | `docker compose down` | 停止並卸除容器，保留 `db-data` 資料卷 |
| **11. 完全重置（清除所有資料）** | `docker compose down -v` | 停止容器並**徹底刪除資料庫資料卷**（重構測試時使用） |

---

## 九、總結

`Database - WorkSpace` 展現了一個標準、嚴謹且現代化的企業級資料庫專案實踐：
- **概念模型高度正規化**：透過類別表格繼承、弱實體與多對多中介表，徹底避免資料冗餘。
- **資料庫層級保證一致性**：善用 PostgreSQL 的 CHECK 約束（金額非負、好友防自環、檢舉來源 XOR 互斥），將資料正確性的防線由應用層下沉至關聯庫引擎。
- **全容器化與高協作性**：透過 Docker Compose 與健康檢查機制，使任何開發者皆能在幾分鐘內開箱即用，具備極高的工程完成度與學術規範性。
