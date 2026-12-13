# Forge API

本文件記錄 Forge 前端與 Laravel 後端之間的 HTTP API。安裝與啟動見 [README](README.md)，資料表、關聯與整體架構見 [architecture.md](architecture.md)。

- [連線與權限](#連線與權限)
- [公開商城](#公開商城)
- [玩家功能](#玩家功能)
- [賣家管理](#賣家管理)
- [客服與管理後台](#客服與管理後台)
- [從登入到結帳入庫](#從登入到結帳入庫)

## 連線與權限

預設 API 位址為 `http://localhost:8000`。若修改 `.env` 的 `BACKEND_PORT`，請使用相應連接埠。本文的路徑已包含 `/api`。

| 使用情境 | 請求標頭 |
| --- | --- |
| 接收 JSON | `Accept: application/json` |
| 傳送 JSON 請求本文 | `Content-Type: application/json` |
| 呼叫需登入的端點 | `Authorization: Bearer <token>`，使用對應登入端點回傳的 `data.token` |

| 權限 | 驗證條件 |
| --- | --- |
| 公開 | 可以直接呼叫 |
| 玩家 | 玩家登入後取得具 `shop` 權限的 Token，有效期 8 小時 |
| 賣家 | 商家成員登入後取得具 `merchant` 權限的 Token，有效期 8 小時 |
| 管理員 | 管理員登入後取得具 `admin` 權限的 Token，有效期 30 分鐘。每次請求都會檢查帳號是否啟用 |
| 最高管理員 | 符合管理員條件，且帳號等級為 `super_admin` |

### 註冊、登入與登出

三種登入的 JSON 本文均須提供 `email` 和 `password`。`email` 為電子郵件，最長 255 字元，`password` 為最長 255 字元的字串。成功登入會寫入操作紀錄。管理員重新登入時會撤銷該帳號先前的管理後台 Token。

| 方法與路徑 | 權限 | 參數 | 成功回傳 |
| --- | --- | --- | --- |
| `POST /api/register` | 公開 | JSON 必填 `name`、`email`、`password`、`password_confirmation`。驗證規則見下方 | `201`，`message` 和 `data`，其中包含 `user_id`、`email`、`player`（`user_id`、`name`）、`register_date` |
| `POST /api/shop/session` | 公開 | 登入欄位 | `200`，`data.player_id`、`data.token` |
| `DELETE /api/shop/session` | 玩家 | — | `200`，`data` 為 `null`，撤銷目前的 Token |
| `POST /api/merchant/session` | 公開 | 登入欄位 | `200`，`data` 含 `user_id`、`merchant_id`、`name`、`level`、`token` |
| `DELETE /api/merchant/session` | 賣家 | — | `200`，`data` 為 `null`，撤銷目前的 Token |
| `POST /api/admin/session` | 公開 | 登入欄位 | `200`，`data.token`，回應標頭包含 `Cache-Control: no-store` |
| `DELETE /api/admin/session` | 管理員 | — | `200`，`data` 為 `null`，撤銷目前的 Token |

- 註冊的 `name` 與 `email` 會去除首尾空白，最長 255 字元。電子郵件須符合格式且未被使用。密碼為 8 至 72 字元、最多 72 bytes，兩次輸入須相同。新帳號會取得玩家身分、空購物車和空庫藏，錢包餘額為 `"0.00"`。註冊成功後可再呼叫玩家登入取得 Token。
- 路由宣告的速率限制為註冊與管理員登入每分鐘 5 次，玩家與賣家登入每分鐘 10 次。管理員登入使用獨立的 `admin-login` 前綴。

來源見 [API 路由](backend/routes/api.php)、[註冊控制器](backend/app/Http/Controllers/Api/RegisterController.php)、[登入控制器](backend/app/Http/Controllers/Api/ShopSessionController.php)與[管理員驗證](backend/app/Http/Middleware/EnsureAdminSession.php)。

### 回傳格式與錯誤

- 下列表格中的成功欄如未特別標示，HTTP 狀態為 `200`。「`data` 為陣列」與「`data` 為物件」指 JSON 最外層的 `data` 欄位。
- 標示「分頁」的回應有 `data`、`links` 和 `meta`。例如可用 `meta.current_page`、`meta.last_page` 和 `meta.total` 顯示分頁資訊。多數端點的 `page` 從 1 開始，`per_page` 可設 1 至 100。預設值和固定頁長依各端點說明。
- 表格內「—」表示該端點無須提供額外的路徑參數、查詢參數或 JSON 本文。需登入的端點仍須帶 Token。

| 狀態 | 意義 |
| --- | --- |
| `200`、`201` | 操作成功、建立資料成功 |
| `204` | 操作成功，回應沒有本文 |
| `401` | 憑證錯誤、缺少有效 Token 或登入失敗 |
| `403` | 角色、Token 權限或資源存取條件不符 |
| `404` | 資源查無，部分端點也以此表示資源不屬於目前帳號 |
| `409` | 資料或狀態衝突，例如購物車價格變動、重複評論或案件狀態已更新 |
| `422` | 欄位驗證或業務條件不符。欄位驗證通常包含 `message`、`errors`，業務錯誤可能只有 `message` |
| `429` | 超過路由的請求頻率限制 |
| `503` | 服務暫時無法處理，例如購物車結構待同步或無啟用管理員可供派案 |

## 公開商城

下表端點均為公開。

| 方法與路徑 | 參數 | 成功回傳 |
| --- | --- | --- |
| `GET /api/health` | — | 最外層 `status`（`ok`）與 `message`。僅檢查後端程序 |
| `GET /api/about` | — | `data` 含 `title`、`course`、`presentation_url`、`description`、`features`（`role`、`description`）、`technologies`、`members`（`student_id`、`name`） |
| `GET /api/games` | 查詢參數見[遊戲列表條件](#遊戲列表條件) | 分頁的遊戲，含 `category`、`tags`、`media`、`merchant` |
| `GET /api/games/featured` | — | `data` 為最多 5 款已發行且上架的遊戲，含與列表相同的關聯欄位，依 `sell_num` 由大到小排列，同值按 ID 遞增 |
| `GET /api/games/rankings` | 查詢 `days`（`7`、`30` 或 `365`，省略時取全期間）、`page`、`per_page`（預設 20） | 分頁列出 `id`、`name`、`sales_count`。只列已發行且上架，且期間內至少有一筆取得紀錄的遊戲。同次數按 ID 遞增 |
| `GET /api/games/{id}` | 路徑 `id` 為遊戲 ID | `data` 為單筆遊戲，另含 `requirements`、`languages`、`platforms`。依 ID 查詢，可能回傳尚未發行或下架的遊戲，購買資格由 `store_status` 與交易端點判定 |
| `GET /api/categories` | — | `data` 為分類陣列，各含 `id`、`name`，按 ID 遞增 |
| `GET /api/tags` | — | `data` 為標籤陣列，各含 `id`、`name`，按名稱排序 |
| `GET /api/merchants` | 查詢 `search`（名稱部分符合，最長 255 字元）、`page`、`per_page`（預設 10） | 分頁的商家，按 ID 遞增 |
| `GET /api/merchants/{id}` | 路徑 `id` 為商家 ID | `data` 為單筆商家 |
| `GET /api/players` | 查詢 `search`（玩家名稱部分符合，不分大小寫，最長 255 字元）、`page`、`per_page`（預設 10） | 分頁的玩家摘要，各含 `user_id`、`name`，按 `user_id` 遞增 |
| `GET /api/players/{id}` | 路徑 `id` 為玩家的 `user_id` | `data` 為玩家摘要，含 `user_id`、`name` |
| `GET /api/reviews` | 查詢 `page`、`per_page`（預設 10） | 全站評論分頁，附 `game` 和 `player` 摘要，最新評論在前 |
| `GET /api/games/{game}/reviews` | 路徑 `game` 為遊戲 ID。查詢 `page`、`per_page`（預設 10） | 單款遊戲的評論分頁，附 `player` 摘要，最新評論在前 |

商家欄位為 `id`、`name`、`description`、`region`、`found_date`、`games_count`。`found_date` 為 `YYYY-MM-DD` 或 `null`。`games_count` 只計算目前已發行且上架的遊戲。

### 遊戲列表條件

下列均為可選的查詢參數。

| 參數 | 規則 |
| --- | --- |
| `search` | 遊戲名稱部分符合，不分大小寫，最多 255 字元 |
| `category_id`、`tag_id` | 正整數，分別依分類或標籤篩選 |
| `merchant_id` | 已存在商家的正整數 ID |
| `language`、`platform` | 與資料庫中的語言或平台字串相符，各最多 100 字元 |
| `min_price`、`max_price` | 大於或等於零，包含邊界。使用 `max_price` 時也帶上 `min_price`，例如 `0`。上限須大於或等於下限 |
| `exclude_free` | 設為 `true` 時只回傳價格大於零的遊戲。要只看免費遊戲，可使用 `min_price=0&max_price=0` |
| `release` | `upcoming` 為已上架但尚未發行的遊戲。省略時回傳已發行且上架的遊戲 |
| `sort` | `latest`、`oldest`、`price_asc`、`price_desc`、`popular`。依發行日、價格或 `sell_num` 排序。預設 `latest`，查詢即將發行時預設 `oldest` |
| `page`、`per_page` | 頁碼與每頁筆數。`per_page` 預設 10 |

### 遊戲資料欄位

| 欄位 | 意義 |
| --- | --- |
| `id`、`name`、`description`、`version`、`age_rate` | 遊戲識別與基本商品資料 |
| `publish_at`、`last_update` | 發行時間與最後更新時間 |
| `is_listed`、`store_status` | 上架開關及目前狀態。`store_status` 為 `listed`、`upcoming` 或 `unlisted` |
| `price`、`sell_num` | 價格為兩位小數的字串。`sell_num` 是遊戲關聯的訂單明細筆數 |
| `category`、`merchant`、`tags` | 回傳時包含 `id`、`name`。分類與商家為物件，標籤為陣列 |
| `media` | 各含 `game_id`、`url_no`、`type`、`url`、`created_at`、`updated_at` |
| `requirements` | 各含 `game_id`、`requirement_id`、`type`、`os`、`cpu`、`ram`、`gpu`、`storage`、`others`、`created_at`、`updated_at` |
| `languages`、`platforms` | 公開遊戲詳情額外回傳的字串陣列 |
| `friend_count` | 好友推薦回傳此欄，表示已互加好友的人之中，有幾位擁有該遊戲 |

`category`、`merchant`、`tags`、`media` 與 `requirements` 隨各端點實際載入的關聯出現，請以端點表為準。榜單的 `sales_count` 只計算選定期間的訂單明細，截至目前時間，免費遊戲的取得紀錄也會計入。

來源見 [商城控制器](backend/app/Http/Controllers/Api/GameController.php)與[遊戲回傳欄位](backend/app/Http/Resources/GameResource.php)。

## 玩家功能

下表端點均需玩家 Token。

### 好友、庫藏與推薦

| 方法與路徑 | 參數 | 成功回傳與規則 |
| --- | --- | --- |
| `GET /api/friends` | — | `data` 含 `friends`、`incoming`、`outgoing` 三個陣列，每項含 `user_id`、`name` |
| `POST /api/friends/{id}` | 路徑 `id` 為受邀玩家 ID | `data: null`。送出好友邀請，已送過的邀請可重送。對方已先邀請時回傳 `409` |
| `PATCH /api/friends/{id}` | 路徑 `id` 為送出邀請的玩家 ID | `data: null`。接受收到的邀請，建立雙向好友。沒有可接受邀請時回傳 `409` |
| `DELETE /api/friends/{id}` | 路徑 `id` 為對方玩家 ID | `data: null`。取消送出的邀請、拒絕收到的邀請，或解除雙向好友 |
| `GET /api/players/{id}/library` | 路徑 `id` 為庫藏擁有者的玩家 ID | `data` 含 `player_id`、`player_name`、`games_count`。僅本人與已互加好友的玩家可查詢，否則為 `403` |
| `GET /api/players/{id}/library/games` | 路徑同上。查詢 `search`（遊戲名稱，最長 255 字元）、`page`、`per_page`（預設 10） | 分頁的庫藏遊戲，含 `category`、`tags`、`media`、`merchant`，按遊戲 ID 遞增。權限同庫藏概要 |
| `GET /api/recommendations` | — | `data` 為最多 12 款遊戲，依本人庫藏的分類和標籤推薦尚未擁有且已發行上架的遊戲，關聯欄位同公開遊戲列表 |
| `GET /api/recommendations/friends` | — | `data` 為最多 12 款已發行上架的遊戲，依互加好友的擁有人數排序，額外含 `friend_count` |
| `GET /api/preferences` | — | `data.categories` 與 `data.tags` 各最多 5 筆。每筆含 `id`、`name`、`game_count`，依本人庫藏遊戲數遞減 |

好友操作傳入自己的 ID 時回傳 `422`，找不到對方時回傳 `404`。庫藏列表保留玩家已經擁有的遊戲，包含後來下架的品項。

### 購物車與訂單

| 方法與路徑 | 參數 | 成功回傳與規則 |
| --- | --- | --- |
| `GET /api/cart` | — | `data` 為本人購物車。若缺購物車資料或資料庫仍使用舊版購物車欄位，回傳 `503`，`code` 為 `cart_schema_update_required` |
| `PUT /api/cart/games/{gameId}` | 路徑 `gameId` 為遊戲 ID | `data` 為更新後的購物車。重複加入會保留單一品項。遊戲已擁有、尚未發行或已下架時回傳 `409` |
| `DELETE /api/cart/games/{gameId}` | 路徑 `gameId` 為遊戲 ID | `data` 為移除品項後的購物車 |
| `POST /api/cart/checkout` | JSON 必填 `games` 陣列，至少一筆。每筆只包含 `id`（不重複的正整數）與 `price`（兩位小數的字串） | `201`，`data` 為新訂單與明細。價格、品項或可購買狀態變動，以及遊戲已擁有時回傳 `409`。錢包餘額不足時回傳 `422` |
| `GET /api/orders` | 查詢 `page`、`per_page`（預設 10） | 目前玩家的訂單分頁，依訂單時間及 ID 由新到舊 |
| `GET /api/orders/{id}` | 路徑 `id` 為訂單 ID | `data` 為單筆訂單。訂單不存在或屬於其他玩家時回傳 `404` |

- 購物車回傳 `player_id`、`wallet`、`total` 和 `games`。`wallet` 與 `total` 為兩位小數的字串，每個品項包含 `id`、`name`、`price`、`store_status`、`media`。
- 訂單回傳 `id`、`player_id`、`datetime`、`items`。每筆明細含訂單內的序號 `id`、`game_id` 與遊戲名稱 `name`。
- 結帳會以資料庫中購物車的全部品項與現價比對請求內容。`price` 的整數部分最多 10 位，必須保留恰好兩位小數，例如 `"98.00"`。

來源見 [購物車與結帳](backend/app/Http/Controllers/Api/CartController.php)與[訂單回傳欄位](backend/app/Http/Resources/OrderResource.php)。

### 玩家評論

| 方法與路徑 | 參數 | 成功回傳與規則 |
| --- | --- | --- |
| `GET /api/reviews/mine` | 查詢 `page`、`per_page`（預設 10） | 本人評論分頁，附 `game` 與 `player` 摘要，最新在前 |
| `POST /api/games/{game}/reviews` | 路徑 `game` 為遊戲 ID。JSON 必填 `content` | `201`，`data` 為新評論。須擁有該遊戲，否則 `403`。同一位玩家已評論該遊戲時為 `409` |
| `PATCH /api/reviews/{review}` | 路徑 `review` 為評論 ID。JSON 必填 `content` | `data` 為更新後的評論。僅評論作者可修改，否則 `403` |
| `DELETE /api/reviews/{review}` | 路徑 `review` 為評論 ID | `204`。僅評論作者可刪除，否則 `403` |

`content` 為必填字串，去除首尾空白後最多 2,000 字元。評論含 `id`、`game_id`、`content`、`datetime`、`updated_at`，另附 `player` 摘要（`user_id`、`name`）。全站和本人評論列表額外附 `game` 摘要（`id`、`name`）。

來源見 [評論控制器](backend/app/Http/Controllers/Api/ReviewController.php)與[評論回傳欄位](backend/app/Http/Resources/ReviewResource.php)。

## 賣家管理

需賣家 Token。遊戲的商家歸屬由登入帳號的商家成員身分決定。查詢、編輯或管理其他商家的遊戲時，會回傳 `404`。

| 方法與路徑 | 權限 | 參數 | 成功回傳與規則 |
| --- | --- | --- | --- |
| `GET /api/merchant/manager` | 所屬商家的成員 | — | `data` 含 `merchant_id`、`manager`、`can_transfer`、`members`。主管與成員摘要各含 `user_id`、`name`、`level` |
| `PATCH /api/merchant/manager` | 現任商家主管 | JSON 必填 `manager_id`，為同商家成員的 `user_id` | `data` 含 `merchant_id` 與更新後的 `manager`。非現任主管為 `403`，目標不在該商家為 `404` |
| `GET /api/merchant/games` | 所屬商家的成員 | 查詢 `page`，每頁固定 10 筆 | 該商家的遊戲分頁，按 ID 由大到小，包含不同上架與發行狀態。遊戲物件提供基本資料、`price`、`sell_num`、`store_status` 等欄位 |
| `POST /api/merchant/games` | 所屬商家的成員 | JSON 欄位見[遊戲寫入參數](#遊戲寫入參數) | `201`，`data` 為新遊戲，附 `category`、`tags`、`merchant`、`media`、`requirements` |
| `PATCH /api/merchant/games/{id}` | 所屬商家的成員 | 路徑 `id` 為遊戲 ID。JSON 須符合下方欄位規則，可只傳要修改的欄位 | `data` 為更新後的遊戲，關聯欄位同新增。上下架可由 `is_listed` 修改 |
| `GET /api/merchant/games/{id}/media` | 所屬商家的成員 | 路徑 `id` 為遊戲 ID | `data` 為媒體陣列，按 `url_no` 遞增 |
| `POST /api/merchant/games/{id}/media` | 所屬商家的成員 | 路徑 `id` 為遊戲 ID。JSON 必填 `type` 與 `url` | `201`，`data` 為新增的媒體，`url_no` 由後端配置 |
| `PATCH /api/merchant/games/{id}/media/{urlNo}` | 所屬商家的成員 | 路徑 `id` 為遊戲 ID，`urlNo` 為該遊戲的媒體序號。JSON 至少提供 `type` 或 `url` 其中一個 | `data` 為更新後的媒體，查無指定媒體時回傳 `404` |
| `DELETE /api/merchant/games/{id}/media/{urlNo}` | 所屬商家的成員 | 路徑參數同上 | `204`，查無指定媒體時回傳 `404` |

媒體的 `type` 可用 `image` 或 `video`，`url` 須是 HTTP 或 HTTPS 網址，最長 2,048 字元。媒體物件的回傳欄位與[遊戲資料欄位](#遊戲資料欄位)中的 `media` 項目相同。

### 遊戲寫入參數

| JSON 欄位 | 新增時 | 規則 |
| --- | --- | --- |
| `category_id` | 必填 | 已存在的分類 ID |
| `name`、`version`、`age_rate` | 必填 | 各為非空白字串，最多 255、50、20 字元 |
| `publish_at` | 必填 | 可解析的日期或日期時間，儲存時轉為 UTC。需要指定當地時間時可帶時區，例如 `2026-12-13T15:00:00+08:00` |
| `price` | 必填 | 數值為 0 至 9,999,999,999.99，最多兩位小數 |
| `description` | 選填 | 最多 20,000 字元的字串，或 `null` |
| `is_listed` | 選填 | 布林值，新增時預設為 `true` |
| `tag_ids` | 選填 | 最多 50 個不重複且存在的標籤 ID |
| `cover_url` | 選填 | 最長 2,048 字元的 HTTP 或 HTTPS 網址，或 `null` |
| `languages`、`platforms` | 選填 | 字串陣列，各最多 50、30 筆。每個字串最多 50 字元且不可重複 |
| `requirements` | 選填 | 最多 20 筆的配備陣列，欄位規則見下方 |

- `requirements` 內每筆必填 `type`、`os`、`cpu`、`ram`、`gpu`、`storage`。`type` 可用 `minimum` 或 `recommended`，其餘為最長 255 字元的字串。`others` 可省略、設為 `null` 或提供最多 20 項的陣列。
- 編輯時可只送要變更的商品欄位，伺服器會刷新 `last_update`。傳入 `tag_ids`、`languages`、`platforms` 或 `requirements` 時，會用新清單取代原有內容，空陣列則會清空該組關聯。
- `cover_url` 有值會新增或更新序號最小的圖片。明確傳 `null` 會刪除目前序號最小的圖片。遊戲寫入時請省略 `merchant_id`、`seller_id` 和 `last_update`，由伺服器決定歸屬及更新時間。

來源見 [賣家遊戲與媒體管理](backend/app/Http/Controllers/Api/MerchantLaunchController.php)與[商家主管交接](backend/app/Http/Controllers/Api/MerchantManagerController.php)。

## 客服與管理後台

### 送出案件與後台處理

| 方法與路徑 | 權限 | 參數 | 成功回傳與規則 |
| --- | --- | --- | --- |
| `GET /api/support/reports` | 玩家或賣家 | 查詢 `page`，每頁固定 10 筆 | 分頁的本人案件，依登入身分分別查玩家或商家成員提出的案件，最新在前 |
| `POST /api/support/reports` | 玩家或賣家 | JSON 必填 `content`，為最長 4,000 字元的字串 | `201`，`data` 為 `pending` 的新案件。系統分派給 `user_id` 最小的啟用管理員，若無啟用管理員則為 `503` |
| `GET /api/admin/reports` | 管理員 | 查詢 `page`、`status`（`pending`、`in_progress`、`resolved`），每頁固定 10 筆 | 案件分頁，附 `handlers` 與 `meta.can_manage_admins`。後者表示目前帳號是否為最高管理員 |
| `GET /api/admin/reports/{id}` | 管理員 | 路徑 `id` 為案件 ID | `data` 為單筆案件，附 `handlers`、`activity`。同時更新目前管理員對案件操作紀錄的查閱時間 |
| `PATCH /api/admin/reports/{id}` | 管理員 | 路徑 `id` 為案件 ID。JSON 必填 `status`（`in_progress` 或 `resolved`）。結案時須填 `result`，最長 4,000 字元 | `data` 為更新後的案件，附 `handlers` 與 `activity`。流程為 `pending` → `in_progress` → `resolved`，跳過步驟或狀態已變動時回傳 `409` |

- 案件基本欄位為 `id`、`datetime`、`updated_at`、`status`、`reporter_role`、`content`、`result`。`reporter_role` 為 `player` 或 `merchant_member`，由 Token 與帳號身分決定。
- `handlers` 每筆含 `user_id`、`name`。`activity` 每筆含 `id`、`datetime`、`admin_id`、`log`。管理員受理或結案時會加入該案件的處理關聯，並寫入一筆操作紀錄。

### 操作紀錄與管理員帳號

| 方法與路徑 | 權限 | 參數 | 成功回傳與規則 |
| --- | --- | --- | --- |
| `GET /api/admin/operate-records` | 管理員 | 查詢 `page`、`per_page`（預設 10）、`user_id`（正整數）、`scope`（`general` 或 `report`） | 操作紀錄分頁，最新在前。`general` 為一般操作，`report` 為案件相關紀錄。查詢會寫入所回傳紀錄的查閱時間 |
| `GET /api/admin/operate-records/{id}` | 管理員 | 路徑 `id` 為操作紀錄 ID | `data` 為單筆操作紀錄，更新目前管理員的查閱時間後回傳 `viewers` |
| `GET /api/admin/accounts` | 最高管理員 | — | `data` 為一般管理員陣列，每項含 `user_id`、`name`、`level`、`is_active` |
| `PATCH /api/admin/accounts/{id}` | 最高管理員 | 路徑 `id` 為要變更的一般管理員 `user_id`。JSON 必填布林值 `is_active` | `data` 含 `user_id`、`is_active`。停用時會撤銷該帳號的後台 Token。指定最高管理員帳號時為 `404` |

操作紀錄含 `id`、`user_id`、`datetime`、`log`、`report_id`。一般操作的 `report_id` 為 `null`。單筆操作紀錄額外提供 `viewers`，每項含 `admin_id`、`name`、`viewed_at`。

來源見 [客服控制器](backend/app/Http/Controllers/Api/ReportController.php)、[操作紀錄控制器](backend/app/Http/Controllers/Api/OperateRecordController.php)與[管理員帳號控制器](backend/app/Http/Controllers/Api/AdminAccountsController.php)。

## 從登入到結帳入庫

可在已匯入展示資料的環境使用 `t113820033@ntut.org.tw`，登入密碼見 [展示帳號資料](database/seed-data/Users.php)。初次匯入後，該玩家的購物車已有 Bitburner 與 TIS-100，也可以用其他玩家帳號照下列流程加入遊戲。

| 步驟 | 呼叫 | 要做什麼 |
| --- | --- | --- |
| 1. 玩家登入 | `POST /api/shop/session` | 送出電子郵件與密碼，保存 `data.player_id` 和 `data.token`。從下一步的玩家端點起帶上 Bearer Token |
| 2. 選擇遊戲 | `GET /api/games` 或 `GET /api/games/{id}` | 從回應確認遊戲 ID 與 `store_status`。目前可購買的遊戲為 `listed` |
| 3. 加入購物車 | `PUT /api/cart/games/{gameId}` | 將遊戲 ID 放進路徑。若使用已填入購物車的展示帳號，可直接進行下一步 |
| 4. 確認品項 | `GET /api/cart` | 確認 `wallet`、`total`，以及每筆 `games` 的 `id` 和 `price` |
| 5. 送出結帳 | `POST /api/cart/checkout` | 用步驟 4 取得的全部遊戲 ID 和價格建立請求。收到 `201` 後保存 `data.id` 作為訂單 ID |
| 6. 確認完成 | `GET /api/orders/{id}`、`GET /api/players/{id}/library/games` | 前者使用訂單 ID，後者使用步驟 1 的玩家 ID。確認兩邊出現同一批遊戲，再查 `GET /api/cart` 確認品項已移除與餘額已更新 |

以下為結帳 JSON 範例，實際 ID 和價格以購物車回應為準。

```json
{
  "games": [
    { "id": 6, "price": "0.00" },
    { "id": 8, "price": "98.00" }
  ]
}
```

成功時以 `201` 回傳訂單，下列為回應範例。

```json
{
  "data": {
    "id": 5,
    "player_id": 11,
    "datetime": "2026-12-13T07:00:00.000000Z",
    "items": [
      { "id": 1, "game_id": 6, "name": "Bitburner" },
      { "id": 2, "game_id": 8, "name": "TIS-100" }
    ]
  }
}
```

後端在同一筆資料庫交易中核對購物車清單與現價，再依序建立 `orders` 和 `order_items`、扣除 `users.wallet`、寫入 `library_game`、從 `cart_game` 移除已購買品項，並新增 `operate_records`。這些寫入一起提交。收到 `409` 時先重新讀取購物車，確認新價格或品項後再送出。收到 `422` 時則依回應檢查欄位或錢包餘額。

來源見 [前端結帳請求](frontend/src/api/ShopRepository.js)、[結帳交易](backend/app/Http/Controllers/Api/CartController.php)與[庫藏查詢](backend/app/Http/Controllers/Api/LibraryController.php)。
