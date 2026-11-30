# Forge 數位遊戲發行與商城平台 — 系統架構與設計手冊

Forge 是國立臺北科技大學「資料庫系統」課程的團隊期末專案，主題為數位遊戲發行與線上商城。本文以路由、控制器、migration 與 Seeder 為準。好友與庫藏可見性更新於 2026-11-28。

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

| 領域 | 實作現況 |
| --- | --- |
| 遊戲商城 | Vue 提供首頁、遊戲列表與遊戲詳情。Laravel 提供遊戲列表、精選、詳情、分類與標籤查詢。 |
| 玩家與商家 | Laravel 提供玩家和商家的列表、搜尋及詳情查詢。每家商家由一位自家成員擔任主管，只有現任主管可交接。 |
| 數位庫藏 | 每位玩家有一筆庫藏。登入後可查看自己的庫藏，並從好友清單開啟已接受邀請的好友庫藏。兩者都支援搜尋及分頁。 |
| 交易 | 玩家登入後可加入或移除遊戲、使用錢包結帳，並查看自己的訂單。購買成功的遊戲會出現在遊戲庫。 |
| 社群與管理 | 遊戲詳情可查看及管理評論。玩家可搜尋其他玩家、發送及回覆好友邀請。玩家與賣家可提交客服回報，管理員可查詢、受理及結案。 |

商城提供公開查詢。好友、遊戲庫、購物車和訂單 API 使用玩家登入憑證。資料表設計涵蓋玩家、商家成員與管理員三種角色。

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

目前有 **30 個 migration 檔案**，共定義 **26 張業務資料表**和 **6 張 Laravel／Sanctum 支援表**。支援表為 `cache`、`cache_locks`、`jobs`、`job_batches`、`failed_jobs` 和 `personal_access_tokens`。Laravel 執行遷移時另會建立 `migrations` 表。

### 3.1 實體關係圖

```mermaid
erDiagram
    users ||--o| players : "玩家身分"
    users ||--o| merchant_members : "商家成員身分"
    users ||--o| admins : "管理員身分"
    users ||--o{ operate_records : "操作"
    merchants ||--|{ merchant_members : "隸屬"
    merchants |o--|| merchant_members : "主管"
    merchants ||--o{ games : "發行"
    categories ||--o{ games : "主分類"

    games ||--o{ game_tag : "標籤關聯"
    tags ||--o{ game_tag : "被關聯"
    games ||--o{ game_languages : "語言"
    games ||--o{ game_platforms : "平台"
    games ||--o{ requirements : "系統需求"
    games ||--o{ media : "媒體素材"

    players ||--|| carts : "擁有購物車"
    players ||--|| libraries : "擁有庫藏"
    players ||--o{ orders : "下單"
    orders ||--|{ order_items : "明細"
    games ||--o{ order_items : "訂單品項"
    carts ||--o{ cart_game : "購物項目"
    games ||--o{ cart_game : "加入購物車"
    libraries ||--o{ library_game : "庫藏項目"
    games ||--o{ library_game : "收錄遊戲"

    players ||--o{ reviews : "評論"
    games ||--o{ reviews : "收到評論"
    players ||--o{ friend : "發送"
    players ||--o{ friend : "接收"

    players |o--o| reporters : "玩家來源"
    merchant_members |o--o| reporters : "商家成員來源"
    reporters ||--o{ reports : "提交檢舉"
    admins ||--o{ admin_report : "分派"
    reports ||--|{ admin_report : "處理案件"
    admins ||--o{ admin_operate_record : "查閱"
    operate_records ||--o{ admin_operate_record : "被查閱"
```

### 3.2 業務資料表與主鍵

| 資料表 | 主鍵 | 用途與欄位 |
| --- | --- | --- |
| `users` | `id` | 帳號，包含唯一的 `email`、`password`、錢包餘額 `wallet` 和 `register_date`。 |
| `players` | `user_id` | 外鍵指向 `users.id`，記錄玩家 `name`。 |
| `merchants` | `id` | 商家名稱、描述、地區 `region`、成立日期 `found_date`，及必填的主管 `manager_id`。 |
| `merchant_members` | `user_id` | 帳號延伸身分，經 `merchant_id` 隸屬商家，記錄姓名、`join_date` 和 `level`。 |
| `admins` | `user_id` | 對應 EER 的 `Admin` 子類。`user_id` 同時參照 `users.id`，記錄 `name`、`level`、啟用狀態 `is_active` 和建立、更新時間。登入資料存於 `users`。 |
| `games` | `id` | 遊戲名稱、描述、發行日、版本、分級、更新時間與 `price`。每款遊戲屬於一個分類，由 `merchant_id` 指定唯一的發行商。 |
| `categories` | `id` | 遊戲主分類，名稱唯一。 |
| `tags` | `id` | 標籤字典，名稱唯一。 |
| `game_tag` | `(game_id, tag_id)` | 遊戲與標籤的多對多關聯。 |
| `game_languages` | `(game_id, language)` | 每款遊戲支援的語言。 |
| `game_platforms` | `(game_id, platform)` | 每款遊戲支援的平台。 |
| `requirements` | `(game_id, requirement_id)` | 記錄最低或建議配備的 `type`、`os`、`cpu`、`ram`、`gpu`、`storage` 和 JSONB `others`。 |
| `media` | `(game_id, url_no)` | 每款遊戲的媒體序號、類型與 URL。管理 API 使用 `image` 和 `video`，依媒體序號排序，第一張圖片用於封面。 |
| `carts` | `player_id` | 每位玩家恰有一筆購物車，主鍵參照 `players.user_id`。 |
| `cart_game` | `(player_id, game_id)` | 購物車與遊戲的多對多關聯，兩欄分別參照 `carts.player_id` 與 `games.id`。 |
| `orders` | `id` | 訂單表頭，記錄 `player_id` 與 `datetime`。 |
| `order_items` | `(order_id, id)` | `id` 為訂單內的明細序號。明細分別參照 `orders.id` 與 `games.id`。 |
| `libraries` | `player_id` | 每位玩家恰有一筆庫藏。主鍵同時參照 `players.user_id`。 |
| `library_game` | `(player_id, game_id)` | 庫藏收錄的遊戲，`player_id` 參照 `libraries.player_id`。 |
| `reviews` | `id` | 連結玩家與遊戲，記錄評論內容和時間。 |
| `friend` | `(requester_id, receiver_id)` | 兩個欄位都參照 `players.user_id`。單向紀錄表示待接受邀請，正反兩筆紀錄表示已成為好友。 |
| `reporters` | `id` | 檢舉人的身分，`player_id` 和 `merchant_member_id` 恰好填其中一欄，各來源可對應一筆檢舉人。 |
| `reports` | `id` | 檢舉時間、狀態、結果與內容，由必填的 `reporter_id` 指向檢舉人。 |
| `admin_report` | `(admin_id, report_id)` | 管理員與檢舉案件的多對多關聯。每件檢舉至少有一名管理員。 |
| `operate_records` | `id` | 記錄操作者 `user_id`、操作時間與 `log`。 `report_id` 有值時連到客服案件。 |
| `admin_operate_record` | `(admin_id, operate_record_id)` | EER 的 `look` 多對多關聯，`viewed_at` 記錄該管理員最近一次查閱時間。 |

### 3.3 資料完整性

- `merchants.manager_id` 唯一且必填。複合外鍵 `(manager_id, id)` 參照 `merchant_members(user_id, merchant_id)`，確保主管屬於同一家商家。外鍵預設於交易提交時檢查，建立商家與首位成員時須在同一筆交易完成。[商家 migration](backend/database/migrations/2026_10_10_024909_create_merchants_table.php)、[商家成員 migration](backend/database/migrations/2026_10_10_024910_create_merchant_members_table.php)。
- `games.price` 是 `decimal(12,2)`，`games_price_nonnegative` 限制金額須大於或等於零。銷量由訂單明細的筆數算出，API 仍使用 `sell_num` 欄名。
- EER 的 `issued_by` 由必填的 `games.merchant_id` 參照 `merchants.id`，發行商仍有遊戲時，外鍵會限制刪除。賣家新增遊戲由登入的商家身分決定發行商。[遊戲 migration](backend/database/migrations/2026_10_10_070626_create_games_table.php)。
- `friend_no_self_reference_check` 要求 `requester_id` 與 `receiver_id` 不同。複合主鍵限制同方向的關聯只能出現一次。
- `reporters_source_check` 要求檢舉人恰好參照一種身分，兩個來源外鍵各自具有唯一限制。`reports.reporter_id` 對應 EER 的 `propose` 1:N 關係，一位檢舉人可以提交多筆檢舉。[Reporter／Report migration](backend/database/migrations/2026_10_11_115014_create_reports_table.php)。
- `admin_report` 對應 EER 的 `handle` 多對多關係。建立案件、移除或轉移處理關聯時，PostgreSQL 會在交易提交時檢查受影響的案件至少還有一位管理員。[Admin／Report migration](backend/database/migrations/2026_10_11_121456_create_admin_report_table.php)。
- 遊戲仍被訂單明細引用時，外鍵限制刪除該遊戲。分類或商家仍被遊戲引用時，同樣限制刪除。檢舉及操作紀錄也會限制刪除其來源身分或帳號。
- 級聯刪除用於角色資料、購物車、庫藏和多張明細／關聯表。能否刪除父列仍取決於其他表上的限制外鍵。
- PostgreSQL 在新增玩家的同一交易內建立空庫藏。`players.user_id` 也透過延後至交易提交時檢查的外鍵參照 `libraries.player_id`，確保每位玩家都有庫藏。遷移會為既有玩家補建缺少的庫藏。[Library migration](backend/database/migrations/2026_11_14_024703_ensure_each_player_has_a_library.php)、[PostgreSQL 外鍵約束](https://www.postgresql.org/docs/18/sql-createtable.html#SQL-CREATETABLE-PARMS-DEFERRABLE)
- 購物車同樣會在新增玩家時建立，並透過延後檢查的外鍵保證一對一。遷移會補建既有玩家的購物車，並重新命名 `cart_game.cart_id` 與 `order_items.item_no`，保留原有資料與外鍵。[Order／Cart migration](backend/database/migrations/2026_11_14_034848_align_cart_and_order_with_schema.php)

結構來源：[Laravel migrations](backend/database/migrations)。

## 四、Eloquent 模型與關聯

下表以模型已宣告的方法為準。資料表主鍵與欄位由上一節的 migration 定義。

| 模型 | 主要關聯與轉型 |
| --- | --- |
| `User` | `player()`、`admin()`、`merchantMember()` 取得角色，`operateRecords()` 連到操作紀錄。錢包轉為兩位小數，密碼雜湊且在序列化時隱藏，註冊時間轉為日期時間。 |
| `Player` | `user()`、`library()`，另宣告 `sentFriendships()`、`receivedFriendships()`。 |
| `Friend` | `requester()`、`receiver()` 連回玩家，`between()` 查詢兩位玩家之間的紀錄。 |
| `Admin` | `user()` 連回帳號。 |
| `Merchant` | `games()` 查詢遊戲，`members()` 查詢隸屬成員，`manager()` 取目前主管。 |
| `MerchantMember` | `user()` 及 `merchant()`。 |
| `Category` | `games()` 取得該分類下的遊戲。 |
| `Tag` | `games()` 透過 `game_tag` 取得關聯遊戲。 |
| `Game` | `category()`、`merchant()`、`tags()`、`libraries()`、`requirements()`、`media()`、`orderItems()`。價格轉為兩位小數，發行與更新時間轉為日期時間。 |
| `Cart` | `player()` 透過 `players.user_id` 取得玩家，`games()` 透過 `cart_game` 取得購物車項目。 |
| `Order` | `player()`、`orderItems()`。 |
| `OrderItem` | `order()`、`game()`。 |
| `Library` | 以 `player_id` 為主鍵，`player()` 連回玩家，`games()` 透過 `library_game` 取得該庫藏的遊戲。 |
| `Requirement` | `game()`，`others` 轉為陣列。 |
| `Media` | `game()`。 |
| `Review` | `player()`、`game()`。 |
| `Reporter` | `player()`、`merchantMember()` 連回來源，`reports()` 取得提交的案件，`role` 由來源外鍵推得。 |
| `Report` | `reporter()`、`admin()`、`activity()` 分別連到檢舉人、處理人員與操作紀錄。 |
| `OperateRecord` | `user()` 取得操作者，`viewers()` 查詢有實際查閱時間的管理員。 |

`OrderItem`、`Media` 與 `Requirement` 使用複合主鍵。結帳新增 `OrderItem` 時會指定訂單內的明細序號。好友寫入以邀請者與接收者 ID 成對操作，沿用 `friend` 的複合主鍵。

模型來源：[backend/app/Models](backend/app/Models)。

## 五、前端資料流與 API

### 5.1 前端頁面

| Vue 路由 | 資料來源與畫面行為 |
| --- | --- |
| `/` | `HomeView` 透過 Pinia 載入 `GET /api/games` 的第一頁，在前端選出最多 5 款精選，並產生新品、熱門、價格區間和分類／標籤區塊。 |
| `/about` | 「關於」從 `GET /api/about` 載入專案介紹、平台功能、使用技術、團隊成員及 Canva 簡報連結。商店主導覽與頁尾皆可進入。 |
| `/games` | `GamesView` 將關鍵字、分類、標籤和排序放入網址 query，由 `GameRepository` 傳給 `GET /api/games`。分類和標籤選項由已載入的遊戲型錄擷取。 |
| `/games/:id` | `GameDetailView` 使用 `GET /api/games/{id}`，呈現商家、媒體、語言、平台、版本、銷量和配備。配備分頁由前端依 `os` 文字判斷。 |
| `/rankings` | 「瀏覽 → 所有榜單和統計資料」顯示全期間、最近 7、30 或 365 天的遊戲名次與取得次數。 |
| `/merchant/manage` | 賣家可維護自家遊戲與媒體，也能在「主管交接」查看現任主管與成員。現任主管可選擇同商家的其他成員接任。 |
| `/library` | `LibraryView` 預設顯示自己的庫藏。從好友清單可開啟對方的庫藏。 |
| `/preferences` | 「瀏覽 → 我的遊戲偏好」顯示從本人庫藏統計的常見分類與標籤，可點選進入篩選後的遊戲列表。 |
| `/friends` | `FriendsView` 支援搜尋玩家、邀請、接受、拒絕、取消邀請及解除好友。 |
| `/reviews`、`/reviews/mine` | 顯示全站最新玩家評論或本人的評論。登入後可在「我的評論」編輯或刪除自己的評論。 |
| `/recommendations`、`/recommendations/friends` | 登入後顯示依庫藏推薦的遊戲，或已接受邀請的好友收藏排行。首頁也顯示「為您推薦」。 |
| `/cart` | `CartView` 顯示已登入玩家的遊戲、錢包餘額及合計，支援加入、移除及結帳。 |
| `/orders` | `OrdersView` 分頁顯示已登入玩家的訂單與遊戲明細。 |
| `/support` | `SupportView` 讓玩家或賣家提交回報，並查看自己的案件與處理結果。 |
| `/admin/support` | `AdminSupportView` 提供電子郵件與密碼登入、案件篩選、受理、結案及處理紀錄。 |
| `/admin/operate-records` | 後台「操作紀錄」沿用管理員登入，支援依類型與使用者 ID 篩選、分頁，以及查看單筆紀錄的查閱者和時間。 |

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

「硬體」與「特殊欄位」選單會把所選平台帶入 `/games?platform=…`。商城列表沿用 `GET /api/games` 查詢 `game_platforms`，並在結果頁顯示可移除的平台篩選。`GameRepository` 使用回傳的 `meta` 顯示商城列表的分頁資訊，首頁則從型錄第一頁整理展示內容。

「瀏覽 → 免費遊玩」會開啟價格為 NT$0 的遊戲列表。首頁低價區的「查看更多」會帶入已選的 NT$150 或 NT$300 上限，首頁與列表都包含等於上限的遊戲。列表沿用 `GET /api/games` 的價格篩選與分頁，查無免費遊戲時會顯示提示。

首頁「話題免費商品」沿用遊戲列表 API，只取已發行且上架的 NT$0 遊戲，依全期間取得次數顯示前八款。「所有免費商品」開啟完整列表。

「商店 → 榜單」與「瀏覽 → 暢銷排行」共用 `/games?sort=popular`。列表按每款遊戲的全期間訂單明細筆數由多到少排序，銷量相同時依遊戲 ID 由小到大排序。

「瀏覽 → 即將發行」會開啟 `/games?release=upcoming`。首頁「即將發行」分頁沿用同一支遊戲列表 API 顯示前八筆，「所有即將發行」則開啟完整的分頁列表。目前沒有即將發行的遊戲時，首頁分頁會顯示提示。

### 5.2 主要 API

| 方法與路徑 | 查詢或回傳內容 |
| --- | --- |
| `GET /api/health` | 回傳 `status: ok` 和後端啟動訊息。 |
| `GET /api/about` | 公開回傳課程專案介紹與團隊成員。內容由 `AboutController` 提供，可在未連線資料庫時讀取。 |
| `GET /api/games` | 分頁遊戲列表。支援名稱搜尋（`ILIKE`）、分類、標籤、價格、排除免費、語言、平台與商家條件。 |
| `GET /api/games/featured` | 依訂單明細筆數降冪、遊戲 ID 升冪取前 5 筆。 |
| `GET /api/games/rankings` | 依 `orders.datetime` 計算至目前為止的全期間或 `days=7`、`30`、`365` 的取得次數。以 `order_items` 逐款計數，只列出已發行、上架且該期間有取得紀錄的遊戲。同次數時依遊戲 ID 排序。 |
| `GET /api/games/{id}` | 遊戲詳情，額外回傳 `requirements`、`languages`、`platforms`。 |
| `GET /api/categories` | 分類的 `id`、`name`，依 ID 排序。 |
| `GET /api/tags` | 標籤的 `id`、`name`，依名稱排序。 |
| `GET /api/merchants` | 分頁商家列表。支援 `search` 以 `LIKE` 搜尋名稱，依 ID 排序。 |
| `GET /api/merchants/{id}` | 單筆商家資料，包含 `games_count`。 |
| `GET /api/merchant/manager` | 依賣家登入身分回傳自家主管、成員清單，以及呼叫者能否交接。 |
| `PATCH /api/merchant/manager` | 現任主管提交 `manager_id`，把主管交給同一商家的成員。每次請求都以資料庫的現任主管判定。 |
| `GET /api/merchant/games/{id}/media`、`POST /api/merchant/games/{id}/media` | 依媒體序號列出自家遊戲媒體，或以 `type` 和 HTTP(S) `url` 新增一筆。 |
| `PATCH /api/merchant/games/{id}/media/{urlNo}`、`DELETE /api/merchant/games/{id}/media/{urlNo}` | 修改或刪除指定媒體。遊戲與媒體必須屬於登入的商家。 |
| `GET /api/players` | 分頁玩家列表。支援 `search` 以 `ILIKE` 搜尋名稱，依 `user_id` 排序。 |
| `GET /api/players/{id}` | 以 `players.user_id` 查詢單筆玩家，回傳 `user_id` 和 `name`。 |
| `GET /api/players/{id}/library` | 本人或已接受邀請的好友可查庫藏摘要，回傳 `player_id`、`player_name` 與 `games_count`。 |
| `GET /api/players/{id}/library/games` | 同樣檢查庫藏可見性，支援按遊戲名稱搜尋與分頁。 |
| `GET /api/friends` | 依登入玩家回傳已接受的好友、收到及送出的邀請。 |
| `POST /api/friends/{id}`、`PATCH /api/friends/{id}`、`DELETE /api/friends/{id}` | 向指定玩家邀請、接受來自該玩家的邀請，或拒絕、取消、解除雙方關係。 |
| `GET /api/reviews`、`GET /api/reviews/mine` | 分頁列出全站或本人的評論，包含遊戲名稱與作者。全站列表公開，本人列表要求玩家登入。 |
| `GET /api/recommendations`、`GET /api/recommendations/friends` | 依登入玩家的庫藏推薦遊戲，或回傳好友收藏的遊戲與收藏人數。各最多回傳 12 筆。 |
| `GET /api/preferences` | 依登入玩家的庫藏統計最常出現的五個分類與五個標籤，回傳名稱和各自的遊戲數。 |
| `POST /api/shop/session` | 驗證玩家電子郵件與密碼，簽發 8 小時有效的交易憑證。 |
| `DELETE /api/shop/session` | 撤銷目前使用的交易憑證。 |
| `GET /api/cart` | 查詢購物車、錢包餘額、遊戲與合計。玩家的購物車尚未補建，或資料庫仍缺少 `cart_game.player_id` 時，回傳 `503` 與 `cart_schema_update_required`。 |
| `PUT /api/cart/games/{gameId}` | 加入遊戲。重複加入維持一筆，已在庫藏時回傳 409。 |
| `DELETE /api/cart/games/{gameId}` | 移除遊戲並回傳更新後的購物車。 |
| `POST /api/cart/checkout` | 驗證畫面上的 `games` 清單，每筆包含遊戲 `id` 與兩位小數的 `price` 字串。結帳成功後回傳新訂單（201）。 |
| `GET /api/orders` | 分頁查詢自己的訂單與明細，預設每頁 10 筆，上限 100 筆。 |
| `GET /api/orders/{id}` | 查詢自己的單筆訂單，查無或屬於其他玩家時回傳 404。 |
| `GET /api/support/reports`、`POST /api/support/reports` | 玩家或賣家查詢自己的回報，或提交新的回報。 |
| `POST /api/admin/session`、`DELETE /api/admin/session` | 以管理員電子郵件與密碼登入，或撤銷目前的登入憑證。 |
| `GET /api/admin/reports`、`GET /api/admin/reports/{id}` | 管理員可查看案件及 `handlers` 清單。單筆詳情也包含操作紀錄。 |
| `PATCH /api/admin/reports/{id}` | 管理員受理或結案。結案時須填寫處理結果。 |
| `GET /api/admin/operate-records` | 啟用的管理員分頁查詢操作紀錄，支援 `scope=general`、`scope=report` 和 `user_id` 篩選。 |
| `GET /api/admin/operate-records/{id}` | 啟用的管理員查詢單筆紀錄及查閱者，包含各管理員最近一次查閱時間。 |
| `GET /api/admin/accounts`、`PATCH /api/admin/accounts/{id}` | 僅 `super_admin` 可查看一般管理員帳號，或變更其啟用狀態。 |

- 遊戲、商家與玩家的列表都接受 `page` 與 `per_page`，預設每頁 10 筆，上限 100 筆。數字 ID 查無資料時，詳情端點回傳 404。
- 遊戲列表的條件參數為 `search`、`category_id`、`tag_id`、`min_price`、`max_price`、`exclude_free`、`language`、`platform`、`merchant_id` 和 `sort`。語言與平台以資料庫欄位值比對，例如 `Traditional_Chinese` 和 `windows`。
- 預設只列出已發行且上架的遊戲，排序為 `latest`。加上 `release=upcoming` 時，只列出已設定上架且發行時間晚於現在的遊戲，預設依發行時間由近到遠排序。兩種列表都可使用 `latest`、`oldest`、`price_asc`、`price_desc` 或 `popular` 指定排序。
- `GameResource` 將 `order_items_count` 輸出為 `sell_num`，並回傳已載入的分類、標籤、媒體和發行商。`MerchantResource` 包含名稱、描述、地區、成立日期及查出的遊戲數量。

查詢來源：[API 路由](backend/routes/api.php)、[API 控制器](backend/app/Http/Controllers/Api)、[JSON Resource](backend/app/Http/Resources)、[前端遊戲資料存取](frontend/src/api/GameRepository.js)、[Pinia store](frontend/src/stores/gameStore.js)。

### 5.3 Library API

- `{id}` 使用 `players.user_id`，也是 `libraries.player_id`。訪客回傳 `401`，未取得庫藏查看權限的登入帳號回傳 `403`。有查看權限且庫藏為空時回傳 `200`，摘要的 `games_count` 為 `0`，遊戲列表的 `data` 為 `[]`。有權限但查無庫藏時回傳 `404`。
- 遊戲清單從 `Library::games()` 查詢 `library_game` 的關聯遊戲，依遊戲 ID 升冪排序。接受 `page`、`per_page` 與 `search`。每頁預設 10 筆，上限 100 筆，名稱搜尋不分大小寫且最多 255 字元，參數驗證失敗回傳 422。
- 摘要由 `LibraryResource` 產生。遊戲清單沿用 `GameResource`，包含商家、分類、標籤、媒體和由訂單明細計算的 `sell_num`。分頁回應包含 `data`、`links` 和 `meta`。
例如使用玩家憑證呼叫 `GET /api/players/1/library/games?search=Hollow&per_page=10`。請將 `1` 換成自己的玩家 ID 或已接受邀請的好友 ID。

實作來源：[LibraryController](backend/app/Http/Controllers/Api/LibraryController.php)、[LibraryResource](backend/app/Http/Resources/LibraryResource.php)。

### 5.4 遊戲庫頁面

從主導覽列點「遊戲庫」即可開啟自己的遊戲庫。朋友接受邀請後，可在「我的好友」點「查看遊戲庫」。遊戲詳情的「已在遊戲庫中」使用目前登入玩家的憑證查詢本人庫藏。

- 搜尋依遊戲名稱在後端篩選，頁碼依回應的 `meta.last_page` 顯示。提交搜尋時從第一頁開始。
- 選定的玩家、關鍵字及頁碼可用網址的 `player`、`search`、`page` 保存，例如 `/library?player=1&search=Hollow&page=2`。
- 訪客會看到登入入口。朋友尚未接受邀請或已解除好友時，開啟對方的舊連結會顯示權限提示。

實作來源：[LibraryView](frontend/src/views/LibraryView.vue)、[LibraryRepository](frontend/src/api/LibraryRepository.js)。

#### 好友邀請

1. 玩家從「社群」進入好友頁，依玩家名稱搜尋並送出邀請。後端在 `friend` 寫入從邀請者指向接收者的一筆紀錄。
2. 接收者可接受或拒絕。接受會補上反向紀錄，雙方即可互查庫藏。拒絕和取消都移除待接受的紀錄。
3. 任一方解除好友時，後端同時移除正反兩筆紀錄，之後雙方的庫藏查詢都會重新依本人身分和好友關係判定。變更時會在交易內按玩家 ID 順序鎖定兩位玩家，避免同時互相邀請時直接形成好友。

此流程沿用 EER 圖的兩個玩家外鍵和既有的好友 migration。實作來源：[FriendController](backend/app/Http/Controllers/Api/FriendController.php)、[FriendsView](frontend/src/views/FriendsView.vue)。

### 5.5 購物車與訂單流程

1. 從遊戲詳情點「加入購物車」。已登入的玩家會直接加入遊戲，其他玩家可在購物車頁登入後確認。交易頁使用既有玩家的電子郵件與密碼，憑證存於該分頁的 `sessionStorage`。Laravel Sanctum 根據憑證辨識玩家，購物車與訂單 API 的玩家 ID 取自登入身分。[Laravel Sanctum](https://laravel.com/docs/13.x/sanctum#api-token-authentication)
2. 結帳時，後端鎖定使用者與購物車，核對各遊戲的現行價格，再使用十進位金額計算合計。購物車品項或單價變更、或包含已擁有的遊戲時回傳 409。餘額不足回傳 422。
3. 交易內建立一筆 `orders` 及至少一筆 `order_items`，扣除 `users.wallet`，寫入 `library_game` 並清除 `cart_game`。整筆交易成功後，前端跳至訂單紀錄。重複送出時，已購買的品項已從購物車移除，原本的結帳清單會被拒絕。
4. 訂單紀錄依圖面的欄位顯示訂單時間、品項序號及遊戲。圖面沒有成交單價、結帳合計或外部付款欄位，因此歷史頁只呈現訂單與遊戲明細。

購物車頁在登入後讀取 `GET /api/cart`。頁面切換、登出或重新載入時，舊請求可以取消，避免先前的結果覆蓋目前的購物車。若收到資料庫更新提示，請依[登入後無法載入購物車](#83-登入後無法載入購物車)的步驟處理。購物車查詢使用 Laravel 已安裝的十進位運算套件計算合計，沒有商品時回傳 `0.00`。

實作來源：[CartController](backend/app/Http/Controllers/Api/CartController.php)、[OrderController](backend/app/Http/Controllers/Api/OrderController.php)、[CartView](frontend/src/views/CartView.vue)、[OrdersView](frontend/src/views/OrdersView.vue)。

### 5.6 客服與管理員登入

首位管理員在後端以 `docker compose exec backend php artisan admin:bootstrap` 互動式建立。建立時需要至少 12 字的密碼，`users.password` 儲存雜湊，`admins.level` 設為 `super_admin`。公開註冊僅建立玩家。

從頁尾開啟「管理後台」，輸入電子郵件及密碼即可登入。登入對同一 IP 每分鐘限制 5 次。成功時簽發有效期 30 分鐘、具 `admin` ability 的 Sanctum 憑證。每次後台 API 請求都檢查憑證、管理員身分及 `is_active`。先前的 MFA 設定專用憑證無法通過後台權限檢查。登出撤銷本次使用的憑證。

`super_admin` 可以在管理後台啟用或停用一般管理員。停用也會撤銷該管理員的後台憑證。

檢舉送出時，後端在同一筆交易建立案件並分派給 `user_id` 最小的啟用管理員。沒有啟用管理員時回傳 `503`，整筆提交不成立。

案件依序從待處理、處理中到已結案。啟用的管理員可以協同處理。受理或結案時，後端在同一筆交易更新案件狀態、把該管理員加入處理關聯，並寫入操作紀錄。玩家和賣家可在客服中心查看自己案件的結果。

玩家與賣家提交檢舉時，後端依登入角色查找或建立 `Reporter`，再在同一筆交易建立 `Report`。同一帳號兼具玩家及商家成員身分時，兩種登入身分各自查詢自己的回報。前端使用的 `reporter_role` 由來源外鍵推得。

實作來源：[ShopSessionController](backend/app/Http/Controllers/Api/ShopSessionController.php)、[EnsureAdminSession](backend/app/Http/Middleware/EnsureAdminSession.php)、[ReportController](backend/app/Http/Controllers/Api/ReportController.php)、[AdminAccountsController](backend/app/Http/Controllers/Api/AdminAccountsController.php)、[AdminSupportView](frontend/src/views/AdminSupportView.vue)。

### 5.7 操作紀錄

成功的玩家、賣家及管理員登入、結帳、商家新增或編輯遊戲、調整上下架，以及啟用或停用管理員，都會在原操作的交易內寫入一般紀錄，`report_id` 為空。客服案件的受理與結案由原本的案件關聯記錄。紀錄訊息只使用操作名稱及必要的資料 ID。

管理員查詢操作紀錄清單、單筆紀錄或案件詳情時，後端只對回應中的操作紀錄更新 `viewed_at`。同一管理員重複查閱同一筆紀錄時，沿用原本的關聯列。案件操作紀錄的 `user_id` 指向執行操作的人。

從管理後台的「操作紀錄」可以查詢全站紀錄。清單顯示操作時間、使用者 ID、一般操作或客服案件與紀錄內容。點「查看」可看到查閱這筆紀錄的管理員及各自最近一次查閱的時間。

實作來源：[OperateRecordController](backend/app/Http/Controllers/Api/OperateRecordController.php)、[OperateRecord](backend/app/Models/OperateRecord.php)。

### 5.8 遊戲媒體管理

賣家從遊戲列表點「管理媒體」即可維護個別圖片和影片。新增會在鎖定遊戲後配發下一個序號，修改或刪除以 `game_id` 和 `url_no` 定位。成功後在同一筆交易更新遊戲的最後更新時間並寫入操作紀錄。

商品頁依媒體序號顯示圖片、YouTube 影片及瀏覽器可直接播放的影片檔。編輯遊戲表單的封面網址沿用序號最小的圖片。移除第一張圖片後，以剩餘圖片中序號最小的一張作為封面。

實作來源：[MerchantLaunchController](backend/app/Http/Controllers/Api/MerchantLaunchController.php)、[MerchantMediaPanel](frontend/src/components/shop/MerchantMediaPanel.vue)、[MediaGallery](frontend/src/components/game/MediaGallery.vue)。

### 5.9 評論列表與遊戲推薦

- 「社群 → 玩家評論」依發佈時間由新到舊顯示評論。「瀏覽 → 我的評論」以登入的玩家身分查詢，編輯與刪除沿用既有評論 API 的作者權限。列表可點遊戲名稱回到遊戲詳情。
- 「為您推薦」以庫藏遊戲的分類出現次數，加上各共同標籤的出現次數排序。候選遊戲必須已發行且上架、至少符合一個分類或標籤，並且尚未在本人的庫藏中。
- 「我的遊戲偏好」沿用推薦的分類與標籤計數，依目前庫藏即時計算。
- 「好友間熱門」以好友庫藏中的出現人數排序，只採計雙方都接受的好友關係及已發行且上架的遊戲。回應回傳遊戲及 `friend_count`。兩種推薦同分時都以遊戲 ID 升冪排序。

實作來源：[ReviewController](backend/app/Http/Controllers/Api/ReviewController.php)、[RecommendationController](backend/app/Http/Controllers/Api/RecommendationController.php)。

## 六、種子資料

`database/seed-data/` 的 PHP 陣列由 Laravel Seeder 載入。`DatabaseSeeder` 的執行順序如下。

1. `CategorySeeder` → `TagSeeder` → `UserSeeder` → `MerchantSeeder`（同一筆交易建立商家與其 `MerchantMemberSeeder` 成員）
2. `GameSeeder` → `RequirementSeeder` → `MediaSeeder`
3. `PlayerSeeder` → `FriendSeeder` → `AdminSeeder`
4. `LibrarySeeder` → 帳號操作紀錄 → `OrderSeeder` → `CartSeeder` → 評論與客服案件

`Merchants.php` 的 `manager_email` 指定各範例商家的首位主管，對應的帳號和成員分別由 `Users.php` 和 `MerchantMembers.php` 提供。商家播種只在建立商家時指定首位主管。已建立的商家以目前資料庫中的主管為準。

Team Cherry 的範例成員 `merchant9@example.com` 可用來展示主管交接。新資料庫的初始主管是 `merchant1@example.com`。

`GameSeeder` 依遊戲名稱新增或更新資料，並用 `Games.php` 的 `merchant` 名稱查找發行商。已有唯一且缺少發行商的範例遊戲會沿用原 ID 補上關聯。遇到同名多筆，或既有遊戲隸屬不同商家時，這次播種會回復整筆交易。標籤、語言與平台仍由範例資料同步。規格與媒體 Seeder 會在交易中刪除受影響遊戲的既有資料，再寫入範例資料。

`PlayerSeeder` 新增玩家時，PostgreSQL 會自動建立空購物車與空庫藏。`CartSeeder` 和 `LibrarySeeder` 仍可依範例名單執行。交易示範可使用 [Users.php](database/seed-data/Users.php) 與 [Players.php](database/seed-data/Players.php) 中對應的範例帳號。重跑 `UserSeeder` 會將範例帳號的錢包重設為種子值。

### 6.1 期末展示資料

一般播種會一起載入期末展示資料。`DatabaseSeeder` 補上範例帳號的操作紀錄、3 則評論，以及玩家待處理和賣家已結案的客服案件。`OrderSeeder` 從 [Orders.php](database/seed-data/Orders.php) 讀取 4 筆訂單與 8 筆明細，並把遊戲加入對應玩家的庫藏。`CartSeeder` 從 [Carts.php](database/seed-data/Carts.php) 讀取購物車品項，略過玩家已擁有的遊戲。展示訂單的日期依第一次播種的時間回推，讓週榜、月榜和年榜都有資料可展示。

全新展示資料庫已核對 EER 的最低筆數，包括每個分類與標籤都有遊戲、每款遊戲都有標籤與配備、每家商家都有成員、每位玩家都有庫藏與購物車、每個帳號都有操作紀錄、每件檢舉都有管理員，以及每筆訂單都有明細。播種遵循既有的外鍵和約束。

從本目錄開啟 Windows CMD，使用獨立的 Compose 專案和資料庫匯入。若本機平常的 `dbsystem` 還在執行，可同時保留兩個環境。

```cmd
set "DB_DATABASE=forge_final_demo"
set "DB_PORT=15446"
set "BACKEND_PORT=18093"
set "FRONTEND_PORT=15185"
docker compose -p forge-final-demo up -d --build --wait
docker compose -p forge-final-demo exec backend php artisan migrate --seed --no-interaction
```

| 展示頁面 | 操作 |
| --- | --- |
| [銷售榜單](http://localhost:15185/rankings) | 切換週榜、月榜、年榜，觀察 Hollow Knight、Project Zomboid 等遊戲銷量。 |
| [購物車](http://localhost:15185/cart) | 用 `t113820033@ntut.org.tw` 登入，結帳 Bitburner 和 TIS-100 共 NT$98，再查訂單與庫藏。 |
| [我的評論](http://localhost:15185/reviews/mine)、[為您推薦](http://localhost:15185/recommendations)、[好友間熱門](http://localhost:15185/recommendations/friends) | 用 `t113820016@ntut.org.tw` 登入，查看 Bitburner 評論、庫藏與好友的遊戲統計。 |
| [客服中心](http://localhost:15185/support)、[管理後台](http://localhost:15185/admin/support)、[操作紀錄](http://localhost:15185/admin/operate-records) | 用 `t113820016@ntut.org.tw` 查看待處理案件，用 `merchant1@example.com` 查看已結案案件，再用 `admin1@example.com` 受理案件或查閱操作紀錄。 |
| [賣家管理](http://localhost:15185/merchant/manage) | 用 `merchant1@example.com` 查看 Team Cherry 的遊戲和媒體，也可交接給 `merchant9@example.com`。 |

登入使用 [Users.php](database/seed-data/Users.php) 的各角色展示密碼。重跑一般播種會以該檔設定重設範例帳號的錢包餘額。既有的展示訂單會沿用，已買進庫藏的遊戲也會從購物車候選品項略過。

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
│   │   ├── Http/Resources/    # 遊戲、商家、玩家、庫藏的 JSON 資料格式
│   │   └── Models/            # 17 個 Eloquent 模型
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   └── routes/api.php
└── frontend/
    ├── Dockerfile
    ├── nginx.conf
    └── src/
        ├── api/               # ApiClient.js、GameRepository.js、LibraryRepository.js
        ├── models/            # Game、Media、Requirement
        ├── stores/            # Pinia 遊戲狀態
        ├── router/            # 首頁、列表、詳情、遊戲庫路由
        ├── views/
        └── components/
```

## 八、啟動與檢查

### 8.1 選擇啟動方式

- 全新環境依 [首次啟動並匯入展示資料](README.md#首次啟動並匯入展示資料) 建表與匯入資料。
- 既有環境依 [保留既有資料升級](README.md#保留既有資料升級) 先備份，再套用待執行的 migration，最後依本節核對舊結構。

驗證後端時可使用 `/api/games` 確認能讀取資料庫。Laravel 自帶的根頁面會使用 `.env` 的 Session 設定，範本採資料庫 Session，現有 migrations 未建立 `sessions` 表。

### 8.2 預設連線與日常指令

| 用途 | 網址或指令 |
| --- | --- |
| 前端商城 | [http://localhost:5173](http://localhost:5173) |
| 遊戲庫 | [http://localhost:5173/library](http://localhost:5173/library) |
| 我的好友 | [http://localhost:5173/friends](http://localhost:5173/friends) |
| 購物車 | [http://localhost:5173/cart](http://localhost:5173/cart) |
| 訂單紀錄 | [http://localhost:5173/orders](http://localhost:5173/orders) |
| 客服中心 | [http://localhost:5173/support](http://localhost:5173/support) |
| 管理後台 | [http://localhost:5173/admin/support](http://localhost:5173/admin/support) |
| 後端健康檢查 | [http://localhost:8000/api/health](http://localhost:8000/api/health) |
| 查詢遊戲型錄 | [http://localhost:8000/api/games](http://localhost:8000/api/games) |
| PostgreSQL 工具 | 主機 `localhost`、埠 `5432`、資料庫 `workspace`、使用者 `postgres`，密碼用 `.env` 的 `DB_PASSWORD`。 |
| 只啟動 PostgreSQL | `docker compose up -d db`。建表仍須執行 Laravel migration。 |
| 進入 PostgreSQL | `docker compose exec db psql -U postgres -d workspace`（使用範本的帳號與資料庫名稱）。 |
| 重新啟動服務 | `docker compose up -d`。修改前後端檔案或 `BACKEND_PORT` 後，以 `docker compose up -d --build` 重新建置。 |
| 查看服務與日誌 | `docker compose ps`、`docker compose logs -f backend`。 |
| 停止容器並保留資料 | `docker compose down`。附加 `-v` 會刪除資料庫資料卷。 |

### 既有資料庫的結構核對與補齊

若 `migrate:status` 顯示 `Ran`，Laravel 會略過該檔案。曾經修改過的建表 migration 仍要核對實際結構。以下依現象列出檢查位置，先完成 [README 的備份步驟](README.md#1-用目前版本備份資料庫)。

| 現象或缺少的結構 | 檢查位置 |
| --- | --- |
| 登入成功，購物車無法載入，或 `cart_game` 仍使用 `cart_id` | [購物車與訂單 migration](#83-登入後無法載入購物車) |
| `admins.is_active` 不存在 | [補回管理員啟用欄位](#84-補回管理員啟用欄位) |
| `merchants.manager_id` 不存在，或主管的複合外鍵缺失 | [同步既有商家的主管關聯](#85-同步既有商家的主管關聯) |
| `reporters` 資料表或 `reports.reporter_id` 不存在 | [同步既有檢舉來源](#86-同步既有檢舉來源) |
| 檢舉沒有處理人，或 `reports_require_handler` 約束觸發器缺失 | [同步既有案件的處理關聯](#87-同步既有案件的處理關聯) |
| `admin_operate_record.viewed_at` 不存在 | [同步管理員查閱時間](#88-同步管理員查閱時間) |
| `games.merchant_id` 仍允許空值，或商品缺少發行商 | [同步既有遊戲的發行商](#89-同步既有遊戲的發行商) |

若要確認欄位和約束，在 Windows CMD 進入原本的資料庫容器。自訂 Compose 專案時，沿用原本的 `-p`。

```cmd
docker compose exec db sh -c "PGUSER=$POSTGRES_USER PGDATABASE=$POSTGRES_DB psql -X"
```

進入 `psql` 後可用 `\conninfo` 確認資料庫，再用 `\d public.merchants` 等指令查看表結構，完成後以 `\q` 離開。手動補齊只處理實際缺少的結構。涉及主管、案件或發行商等關聯時，先依舊資料核對來源，再在同一筆交易內回填和新增約束。

### 8.3 登入後無法載入購物車

購物車需要 `cart_game.player_id`，訂單明細需要 `order_items.id` 作為訂單內的序號。若 `2026_11_14_034848_align_cart_and_order_with_schema` 仍為 `Pending`，沿用 [README 的升級指令](README.md#2-更新專案版本並套用待執行的-migration) 套用。這支 migration 會保留既有購物車品項和訂單，並為缺少購物車的玩家補建一筆。

若已顯示 `Ran`，先確認連到原本的資料庫，再用 `\d public.cart_game` 和 `\d public.order_items` 核對欄位。若還看到舊欄位，請依實際結構核對 [購物車與訂單 migration](backend/database/migrations/2026_11_14_034848_align_cart_and_order_with_schema.php) 中的欄位改名、購物車補建和約束。若欄位已齊全，查閱 `docker compose logs --tail=80 backend` 確認實際錯誤。

### 8.4 補回管理員啟用欄位

新資料庫會由既有的 [admins migration](backend/database/migrations/2026_10_10_024914_create_admins_table.php) 建立 `is_active`。已執行過該 migration 且缺少 `is_active` 的開發資料庫，可在 PostgreSQL 執行下列 SQL。舊環境若已有 MFA 欄位，可原樣保留。

```sql
ALTER TABLE public.admins
    ADD COLUMN IF NOT EXISTS is_active boolean NOT NULL DEFAULT true;
```

### 8.5 同步既有商家的主管關聯

用 `\d public.merchants` 和 `\d public.merchant_members` 核對結構。若缺 `manager_id`，先新增可空欄位，按 `merchant_members.merchant_id` 為每家商家確認一位現有成員。遇到尚無成員的商家，先補上有依據的成員資料。同一家有多位成員時，由組內確認現任主管。全部回填後，再設定 `manager_id` 必填且唯一，並補上 `merchants_manager_member_foreign`。此複合外鍵要求 `(manager_id, id)` 參照 `merchant_members(user_id, merchant_id)`，在交易提交時檢查主管的商家歸屬。完整定義見 [商家 migration](backend/database/migrations/2026_10_10_024909_create_merchants_table.php) 與 [商家成員 migration](backend/database/migrations/2026_10_10_024910_create_merchant_members_table.php)。

### 8.6 同步既有檢舉來源

先用 `\d public.reports` 確認欄位。舊版把 `player_id`、`merchant_member_id` 和 `reporter_role` 放在 `reports`。依實際身分建立 `reporters`，同一位玩家或商家成員只建立一筆，再回填各案件的 `reporter_id`。確認每筆案件都有來源後，加上必填、外鍵及索引，最後移除舊的來源欄位與相關約束。保留原案件 ID，讓處理關聯與操作紀錄繼續對到同一案件。完整定義見 [檢舉 migration](backend/database/migrations/2026_10_11_115014_create_reports_table.php)。

### 8.7 同步既有案件的處理關聯

用 `\d public.reports` 和 `\d public.admin_report` 核對約束與索引。同步時在同一筆交易內為未分派案件指定已確認的管理員，再補上 `reports_require_handler`、`admin_report_preserve_handler` 及 `report_id` 索引。沿用既有案件的狀態與處理紀錄。完整定義見 [管理員與檢舉 migration](backend/database/migrations/2026_10_11_121456_create_admin_report_table.php)。

### 8.8 同步管理員查閱時間

既有 PostgreSQL 資料庫可執行下列 SQL。原有關聯的 `viewed_at` 為空，實際透過查閱 API 取得紀錄後才會填入時間。

```sql
ALTER TABLE public.admin_operate_record
    ADD COLUMN IF NOT EXISTS viewed_at timestamp(0) without time zone;
```

### 8.9 同步既有遊戲的發行商

已執行過遊戲 migration 的資料庫，先找出 `merchant_id` 為空的遊戲，再依實際發行商補上關聯。範例遊戲可參照 [Games.php](database/seed-data/Games.php) 的 `merchant` 欄位確認對應。確認查無缺少發行商的遊戲後，再套用必填限制。

```sql
SELECT id, name FROM public.games WHERE merchant_id IS NULL;
```

```sql
ALTER TABLE public.games ALTER COLUMN merchant_id SET NOT NULL;
```

環境變數與基本操作另見 [WorkSpace README](README.md)。
