# 國立臺北科技大學資料庫系統專案

本專案包含資料庫系統課程的團隊開發環境，以及學校提供的茶葉線上商城範例。兩者是獨立的應用程式，使用不同的前後端技術與資料庫。

## 團隊成員

- 113820016 林稚蓁
- 113820019 張宏愷
- 113820024 蘇珊
- 113820032 曾靖諺
- 113820033 謝奕宏

## 專案內容

| 目錄 | 說明 | 技術概要 |
| :--- | :--- | :--- |
| [`Database - WorkSpace`](Database%20-%20WorkSpace/) | 團隊專案開發環境；目前建立玩家、商家、遊戲、分類與標籤等資料庫結構 | Vue 3、Laravel 13、PostgreSQL 18、Docker Compose |
| [`Database - example`](Database%20-%20example/) | 學校提供的茶葉線上商城（BSS）範例，包含買家與賣家流程 | Vue 2、原生 PHP、MySQL / MariaDB、XAMPP |

## WorkSpace 開發環境

WorkSpace 以 Docker Compose 啟動前端、後端與資料庫，不需要在本機另外安裝 Node.js、PHP 或 PostgreSQL。主要服務如下：

| 服務 | 技術 | 預設網址 |
| :--- | :--- | :--- |
| 前端 | Vue 3、Vue Router、Pinia、Vite | <http://localhost:5173> |
| 後端 API | PHP 8.3+、Laravel 13 | <http://localhost:8000> |
| 資料庫 | PostgreSQL 18 | `localhost:5432` |

目前可用的健康檢查端點為 `GET /api/health`，回傳後端服務狀態。資料庫 migration 已涵蓋使用者角色、玩家個人資料、商家及其成員、遊戲、分類關聯與標籤等資料結構；前端目前仍以 Vue 起始範本為主。

### 快速啟動

需求：Windows 10 / 11、Docker Desktop（Docker 28+ 與 Docker Compose v2）。

```bash
cd "Database - WorkSpace"
cp .env.example .env
```

在 `.env` 設定 `DB_PASSWORD`，接著產生 Laravel 金鑰、建置服務並建立資料表：

```bash
docker compose run --rm --no-deps backend php artisan key:generate --show
```

將指令輸出的 `base64:...` 值填入 `.env` 的 `APP_KEY`，再執行：

```bash
docker compose up -d --build
docker compose exec backend php artisan migrate
```

完整環境變數、資料庫連線與常用維護指令請參閱 [WorkSpace 安裝手冊](Database%20-%20WorkSpace/README.md)。

## 茶葉線上商城範例（BSS）

範例提供買家商品瀏覽、購物車、優惠券與訂單功能，以及賣家商品管理、庫存與訂單處理功能。由於它使用較舊的 Vue 2 與 `node-sass` 相依套件，安裝時需依照範例文件使用 Node.js 14.21.3，並以 XAMPP 提供 PHP、Apache 與 MySQL / MariaDB。

請依照 [BSS 安裝與使用手冊](Database%20-%20example/README.md) 設定資料庫、部署後端並啟動前端。範例測試帳號與操作方式也列於該文件。
