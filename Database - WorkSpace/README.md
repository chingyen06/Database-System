# 資料庫系統專案 - WorkSpace

這裡教大家如何使用 Docker Compose，不需要先在本地裝 Node.js、PHP、Composer 或 PostgreSQL

---

## 系統架構

| 層級 | 技術棧 | 說明 |
| :--- | :--- | :--- |
| **前端 (Frontend)** | Vue 3, Vue Router 5, Pinia, Vite | 容器 `dbsystem-frontend-1`，對外 port `5173`（nginx） |
| **後端 (Backend)** | PHP 8.4, Laravel 13 | 容器 `dbsystem-backend-1`，對外 port `8000` |
| **資料庫 (Database)** | PostgreSQL 18 | 容器 `dbsystem-db-1`，對外 port `5432` |
| **容器 (Container)** | Docker, Docker Compose | 名稱 `dbsystem` |

## 目錄結構

```
Database - WorkSpace/
├── docker-compose.yml   # 管理所有服務
├── architecture.md      # 系統架構、ER 實體關係與設計手冊
├── .env.example         # 環境變數範本（複製成 .env 使用）
├── backend/             # Laravel 後端
│   ├── Dockerfile
│   └── .dockerignore
└── frontend/            # Vue 前端
    ├── Dockerfile
    ├── nginx.conf       # 提供 build 後的靜態檔
    └── .dockerignore
```

---

## 環境需求

1. **作業系統**：Windows 10 / 11
2. **Docker Desktop**：需包含 Docker `28` 以上與 Docker Compose `v2`

---

## 選擇啟動方式

先開啟 Docker Desktop，再從 Git 專案根目錄開啟 Windows 命令提示字元（CMD），執行 `cd "Database - WorkSpace"`。以下指令都在這個工作目錄執行。請使用組內確認的同一個版本。

| 你的狀況 | 接下來做什麼 |
| --- | --- |
| 第一次建立資料庫，需要展示用的遊戲與帳號 | [首次啟動並匯入展示資料](#首次啟動並匯入展示資料) |
| 已有帳號、餘額、訂單或其他要保留的資料 | [保留既有資料升級](#保留既有資料升級) |

## 首次啟動並匯入展示資料

### 1. 建立 `.env`

```cmd
if not exist .env copy .env.example .env
```

打開 `.env`，在 `DB_PASSWORD=` 後面設定 PostgreSQL 密碼。它是資料庫連線密碼，展示帳號的登入方式見第 4 步。

| 變數 | 預設值 | 說明 |
| :--- | :--- | :--- |
| `APP_KEY` | （空） | Laravel 加密金鑰，步驟 2 產生 |
| `BACKEND_PORT` | `8000` | 後端對外 port |
| `FRONTEND_PORT` | `5173` | 前端對外 port |
| `DB_DATABASE` | `workspace` | 資料庫名稱 |
| `DB_USERNAME` | `postgres` | 資料庫使用者 |
| `DB_PASSWORD` | （空） | 資料庫密碼，**必填** |
| `DB_PORT` | `5432` | 資料庫對外 port |

### 2. 產生 `APP_KEY`

如果 `.env` 的 `APP_KEY` 為空，執行下列指令，將輸出的 `base64:...` 整串貼到 `APP_KEY=` 後面。

```cmd
docker compose run --rm --no-deps --build backend php artisan key:generate --show
```

### 3. 啟動、建表與匯入

上一步的 `.env` 存檔後，再逐行執行，成功才繼續。第二行會建立資料表，並匯入遊戲、帳號、購物車、訂單、評論和客服等展示資料。

```cmd
docker compose up -d --build --wait
docker compose exec -T backend php artisan migrate --seed --no-interaction
docker compose exec -T backend php artisan migrate:status
```

### 4. 確認網站能使用

Migration 顯示 `Ran` 後，開啟下列網址。遊戲型錄應回傳遊戲資料。要試結帳，可在購物車用 `t113820033@ntut.org.tw` 和 [Users.php](database/seed-data/Users.php) 裡的玩家展示密碼登入，查看 Bitburner 和 TIS-100。其他角色及展示順序見 [期末展示資料](architecture.md#61-期末展示資料)。

| 服務 | 預設網址 |
| --- | --- |
| 前端商城 | <http://localhost:5173> |
| 購物車 | <http://localhost:5173/cart> |
| 遊戲型錄 API | <http://localhost:8000/api/games> |
| 後端健康檢查 | <http://localhost:8000/api/health> |

## 保留既有資料升級

沿用原本的 `.env`、`APP_KEY`、資料庫名稱和 Compose 專案。若以前用 `docker compose -p ...` 啟動，下面每條 Compose 指令都要加上相同的 `-p`。可用 `docker compose ls --all`、`docker compose ps -a` 和 `docker volume ls` 確認原本的容器與資料卷。找不到舊環境時，先查原本的專案名稱和目錄再繼續。

### 1. 用目前版本備份資料庫

先讓同學暫停操作，再逐行執行以下指令，成功才繼續。備份會放到 Windows 使用者目錄下的 `forge-backups`。每次升級請變更 Windows 端的備份檔名，保留原有備份。

```cmd
docker compose stop frontend backend
docker compose up -d --wait db
if not exist "%USERPROFILE%\forge-backups" mkdir "%USERPROFILE%\forge-backups"
docker compose exec -T db sh -c "PGUSER=$POSTGRES_USER PGDATABASE=$POSTGRES_DB pg_dump -Fc -f /tmp/forge-before-upgrade.dump && pg_restore --list /tmp/forge-before-upgrade.dump > /dev/null"
docker compose cp db:/tmp/forge-before-upgrade.dump "%USERPROFILE%\forge-backups\forge-before-upgrade.dump"
dir "%USERPROFILE%\forge-backups\forge-before-upgrade.dump"
```

備份檔包含資料庫內容，留在本機。原本若使用其他 PostgreSQL 主版本，先用原環境備份，再另行安排 PostgreSQL 版本升級。

### 2. 更新專案版本並套用待執行的 migration

拿到組內確認的新版程式後，回到 `Database - WorkSpace` 逐行執行，成功才繼續。`run --no-deps` 會用新版後端執行指令，並連到原本已啟動的資料庫。

```cmd
docker compose build backend frontend
docker compose run --rm --no-deps -T backend php artisan migrate:status
docker compose run --rm --no-deps -T backend php artisan migrate --no-interaction
docker compose run --rm --no-deps -T backend php artisan migrate:status
```

`Pending` 表示尚未執行，`Ran` 表示這個檔名已跑過。若 `migrate` 報錯，先停止在這一步並保留錯誤訊息。部分欄位是改在原有 migration 裡，舊資料庫即使顯示 `Ran` 也可能還缺欄位，請依 [既有資料庫的結構核對與補齊](architecture.md#既有資料庫的結構核對與補齊) 找到對應項目。

> [!IMPORTANT]
> 這條升級路徑只執行 `migrate`。`--seed` 和 `db:seed` 可能重設範例帳號的錢包或更新遊戲資料。`migrate:fresh` 與 `docker compose down -v` 會移除現有資料表或資料卷。

### 3. 啟動前後端並抽查原有資料

確認 migration 完成、需手動補齊的欄位也已對齊後，再啟動前後端。

```cmd
docker compose up -d --wait backend frontend
docker compose ps
```

先確認遊戲型錄 API 有回應，再用原帳號登入，抽查錢包餘額、購物車及訂單。若遊戲型錄或購物車仍報錯，可保存 `docker compose logs --tail=80 backend` 的相關錯誤，連同 migration 狀態一起檢查。備份請留到驗證完畢。

---

## 常用指令

| 用途 | 指令 |
| :--- | :--- |
| 啟動 | `docker compose up -d` |
| 修改程式後重新建置並啟動 | `docker compose up -d --build` |
| 停止（保留資料） | `docker compose down` |
| 查看狀態 | `docker compose ps` |
| 查看後端 log | `docker compose logs -f backend` |
| 查看前端 log | `docker compose logs -f frontend` |
| 套用待執行的 migration | `docker compose exec backend php artisan migrate` |
| 執行任意 artisan 指令 | `docker compose exec backend php artisan <指令>` |
| 進入 PostgreSQL 命令列 | `docker compose exec db psql -U postgres -d workspace` |

> [!NOTE]
> 前後端程式碼都是在建置時複製進 image，修改 `backend/` 或 `frontend/` 的程式後要執行 `docker compose up -d --build` 才會生效

> [!IMPORTANT]
> 前端呼叫後端 API 一律使用 `frontend/src/api/ApiClient.js` 的 `api`。後端網址在 build 時依 `.env` 的 `BACKEND_PORT` 自動帶入，本機直接執行 `npm run dev` 時預設為 `http://localhost:8000`。

---

## 用資料庫工具連線

請自行使用習慣的工具連到 container 內的資料庫：

| 欄位 | 值 |
| :--- | :--- |
| Host | `localhost` |
| Port | `5432`（或 `.env` 的 `DB_PORT`） |
| Database | `workspace` |
| Username | `postgres` |
| Password | `.env` 的 `DB_PASSWORD` |
