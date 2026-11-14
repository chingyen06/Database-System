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

## 第一次啟動

以下指令都在 `Database - WorkSpace` 資料夾中執行，需要先安裝 Docker Desktop，並確認 Docker Desktop 已經開啟

### 1. 建立 `.env`

```bash
cp .env.example .env
```

打開 `.env`，在 `DB_PASSWORD=` 後面填入資料庫密碼（自行設定）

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

```bash
docker compose run --rm --no-deps backend php artisan key:generate --show
```

把印出來的 `base64:...` 整串貼到 `.env` 的 `APP_KEY=` 後面

### 3. 建置並啟動

```bash
docker compose up -d --build
```

### 4. 建立資料表

```bash
docker compose exec backend php artisan migrate
```

完成後可以開啟：

| 服務 | 網址 |
| :--- | :--- |
| 前端 | <http://localhost:5173> |
| 後端 | <http://localhost:8000> |
| 後端健康檢查 API | <http://localhost:8000/api/health> |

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
| 執行 migration | `docker compose exec backend php artisan migrate` |
| 執行任意 artisan 指令 | `docker compose exec backend php artisan <指令>` |
| 進入 PostgreSQL 命令列 | `docker compose exec db psql -U postgres -d workspace` |
| 停止並**刪除資料庫所有資料** | `docker compose down -v` |

> [!NOTE]
> 前後端程式碼都是在建置時複製進 image，修改 `backend/` 或 `frontend/` 的程式後要執行 `docker compose up -d --build` 才會生效

如果更新版本後能登入但無法載入購物車，請確認既有資料庫已套用購物車 migration。操作步驟見 [登入後無法載入購物車](architecture.md#83-登入後無法載入購物車)。

> [!IMPORTANT]
> 前端呼叫後端 API 一律使用 `frontend/src/api/client.js` 的 `api`（例如 `api.get('/api/health')`），不要寫死後端網址。後端網址在 build 時依 `.env` 的 `BACKEND_PORT` 自動帶入；本機直接執行 `npm run dev` 時預設為 `http://localhost:8000`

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
