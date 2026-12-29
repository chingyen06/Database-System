# 國立臺北科技大學資料庫系統專案

本專案包含資料庫系統課程的團隊開發環境，以及學校提供的茶葉線上商城範例。兩者是獨立的應用程式，使用不同的前後端技術與資料庫。

## 團隊成員

- 113820016 林稚蓁
- 113820019 張宏愷
- 113820024 蘇珊
- 113820032 曾靖諺
- 113820033 謝奕宏

## 專案 Demo 連結
http://www.tseng-school.com/Database-System/

## 專案內容

| 目錄 | 說明 | 技術概要 |
| :--- | :--- | :--- |
| [`Database - WorkSpace`](Database%20-%20WorkSpace/) | Forge 遊戲商城團隊專案，包含玩家、賣家與管理後台 | Vue 3、Laravel 13、PostgreSQL 18、Docker Compose |
| [`Database - example`](Database%20-%20example/) | 學校提供的茶葉線上商城（BSS）範例，包含買家與賣家流程 | Vue 2、原生 PHP、MySQL / MariaDB、XAMPP |

## WorkSpace 開發環境

WorkSpace 以 Docker Compose 啟動前端、後端與資料庫，不需要在本機另外安裝 Node.js、PHP 或 PostgreSQL。主要服務如下：

| 服務 | 技術 | 預設網址 |
| :--- | :--- | :--- |
| 前端 | Vue 3、Vue Router、Pinia、Vite | <http://localhost:5173> |
| 後端 API | PHP 8.4、Laravel 13 | <http://localhost:8000> |
| 資料庫 | PostgreSQL 18 | `localhost:5432` |

啟動後可開啟前端商城，並用 [遊戲型錄 API](http://localhost:8000/api/games) 確認後端能查詢資料庫。

### 快速啟動

- [首次啟動並匯入展示資料](Database%20-%20WorkSpace/README.md#首次啟動並匯入展示資料)，適合第一次建立資料庫的組員。
- [保留既有資料升級](Database%20-%20WorkSpace/README.md#保留既有資料升級)，適合已有帳號、餘額或訂單的組員。

## 茶葉線上商城範例（BSS）

範例提供買家商品瀏覽、購物車、優惠券與訂單功能，以及賣家商品管理、庫存與訂單處理功能。由於它使用較舊的 Vue 2 與 `node-sass` 相依套件，安裝時需依照範例文件使用 Node.js 14.21.3，並以 XAMPP 提供 PHP、Apache 與 MySQL / MariaDB。

請依照 [BSS 安裝與使用手冊](Database%20-%20example/README.md) 設定資料庫、部署後端並啟動前端。範例測試帳號與操作方式也列於該文件。
