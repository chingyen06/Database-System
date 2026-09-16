# 資料庫系統專案 (Database System Project) - 茶葉線上商城 (BSS)

本專案為資料庫系統課程的團隊專案，實作一個具備雙角色（買家／賣家）的茶葉線上電商平台（Buyer & Seller System, BSS）。

系統整合了 **Vue 2 前端單頁應用程式 (SPA)**、**原生 PHP 後端 API** 與 **MySQL / MariaDB 關聯式資料庫**。

![資料庫實際樣子](docs/image.png)
---

## 系統架構與技術棧

| 層級 | 技術棧 | 說明 |
| :--- | :--- | :--- |
| **前端 (Frontend)** | Vue 2.6.11, Vuetify 2.4.4, Vuex 3.4.0, Vue-Router 3.2.0 | 單頁應用 (SPA)，包含狀態管理、角色路由保護與 Material Design UI |
| **後端 (Backend)** | 原生 PHP (無框架) | 各功能 API 接收請求並處理商業邏輯，輸出 JSON 格式 |
| **資料庫 (Database)** | MySQL / MariaDB (XAMPP) | 預設資料庫名稱 `bssdb`，共 7 張關聯表 |
| **Web 伺服器** | Apache 2.4 (XAMPP) | 負責運行 PHP 腳本並提供靜態資源 (商品圖片) 服務 |

---

## 環境需求

在開始建置前，請確認本機已安裝以下環境：

1. **作業系統**：Windows 10 / 11
2. **XAMPP**：8.0 以上版本（預設安裝路徑為 `C:\xampp`，需具備 Apache、PHP 8.x、MySQL/MariaDB）
3. **Node.js**：**`v14.21.3`**
   > [!IMPORTANT]
   > 專案原始依賴採用 `node-sass: ^4.12.0`，強烈建議使用 **Node 14**（可透過 NVM 切換），以確保可以直接下載官方預編譯 Binary，避開在 Node 16+ 下的 C++ 編譯報錯。

---

## 快速安裝與建置步驟

### 第一階段：後端與資料庫建置 (XAMPP)

#### 1. 啟動 XAMPP 服務

開啟 **XAMPP Control Panel**，分別點擊 **Apache** 與 **MySQL** 旁邊的 **「Start」** 按鈕，確保兩者皆顯示為綠色（Running）。

#### 2. 匯入資料庫

有兩種方式可匯入資料庫，任選一種即可：

- **方式 A：命令列快速匯入（推薦）**：
  開啟 PowerShell 或 CMD 執行以下指令：

  ```powershell
  # 切換至專案根目錄後執行
  Get-Content ".\Database - example\Backend\db_sql_script\init_db.sql" -Encoding UTF8 | C:\xampp\mysql\bin\mysql.exe -u root
  ```

- **方式 B：透過 phpMyAdmin 網頁介面匯入**：
  1. 開啟瀏覽器訪問 `http://localhost/phpmyadmin`。
  2. 點擊頂部選單的 **「匯入 (Import)」**。
  3. 選擇檔案：`Database - example\Backend\db_sql_script\init_db.sql`。
  4. 滾動至底部點擊 **「執行 (Go)」**。

> [!NOTE]
> 匯入完成後，資料庫內會自動建立 `bssdb` 資料庫與 7 張資料表（`Users`、`Buyer`、`Seller`、`Products`、`Coupon`、`Orders`、`Order_list`），並預填 24 筆茶葉商品資料。

#### 3. 部署後端檔案至 XAMPP

將專案後端的 `php/` 與 `img/` 複製到 XAMPP 的網站根目錄 `C:\xampp\htdocs\`：

```powershell
# 將 PHP API 目錄複製到 htdocs
Copy-Item -Path ".\Database - example\Backend\php" -Destination "C:\xampp\htdocs\php" -Recurse -Force

# 將商品圖檔合併複製到 htdocs/img
Copy-Item -Path ".\Database - example\Backend\img\*" -Destination "C:\xampp\htdocs\img" -Recurse -Force
```

**驗證後端部署**：

- 在瀏覽器訪問 `http://localhost/img/0ae63934.jpg` 能正常顯示茶葉圖片。
- 在瀏覽器訪問 `http://localhost/php/home.php?request=getproductcategories` 能看到 JSON 回傳：  
  `{"msg":"success","categories":["blacktea","greentea","oolongtea"]}`。

---

### 第二階段：前端環境建置與啟動 (Vue 2)

#### 1. 切換至 Node 14 環境 (使用 NVM)

以系統管理員身分開啟 PowerShell：

```powershell
# 若尚未安裝 Node 14.21.3，可先執行安裝：
nvm install 14.21.3

# 切換版本至 Node 14
nvm use 14.21.3

# 驗證當前版本
node -v   # 應顯示 v14.21.3
npm -v    # 應顯示 6.14.18
```

#### 2. 安裝前端相依套件

進入前端專案目錄並執行 `npm install`：

```powershell
cd "Database - example\Frontend\database-project-frontend-example-master"

npm install
```

#### 3. 啟動前端開發伺服器

```powershell
npm run serve
```

當終端機顯示以下訊息時，即代表前端已成功運行：

```text
App running at:
- Local:   http://localhost:8080/ 
- Network: http://<你的區域IP>:8080/
```

---

## 系統使用與測試帳號

打開瀏覽器，前往前端網址：**`http://localhost:8080`**

系統內建兩組不同角色的預設測試帳號：

### 1. 買家身分 (Buyer)

- **E-mail**：`buyer@example.com`
- **密碼**：`buyer`
- **主要功能**：
  - 首頁瀏覽商品、按茶葉種類（紅茶、綠茶、烏龍茶）篩選分類
  - 將商品加入購物車、調整數量
  - 結帳時選擇折價券抵扣總額
  - 錢包餘額查詢與儲值功能 (`Deposit`)
  - 檢視歷史訂單與購買明細 (`My Order`)

### 2. 賣家身分 (Seller)

- **E-mail**：`seller@example.com`
- **密碼**：`seller`
- **主要功能**：
  - 檢視自己上架的商品列表與即時庫存
  - 商品下架 (`Off Product`) 與重新上架 (`Launch Product`)
  - 庫存補貨 (`Replenishment`)
  - 發布新商品 (`Add New Product`) 並支援商品圖片上傳
  - 處理買家訂單 (`Process Order`)、確認出貨與查看累計獲利

---

## 目錄結構說明

```text
├── Database - example/
│   ├── Backend/
│   │   ├── db_sql_script/
│   │   │   └── init_db.sql       # 資料庫結構與初始資料腳本
│   │   ├── img/                  # 商品圖檔 (茶葉圖片)
│   │   └── php/                  # 後端 PHP API 腳本
│   │       ├── database.php      # 資料庫連線配置 (localhost:3306, bssdb)
│   │       ├── headers.php       # CORS 跨域設定
│   │       ├── login.php         # 登入、登出、錢包餘額、儲值 API
│   │       ├── home.php          # 商品查詢、分類列表 API
│   │       ├── myproduct.php     # 賣家商品管理、上下架、補貨 API
│   │       ├── orderrecord.php   # 買家歷史訂單查詢 API
│   │       ├── processorder.php  # 賣家訂單處理與利潤更新 API
│   │       ├── publish.php       # 賣家發布新商品 API
│   │       ├── shoppingCart.php  # 購物車結帳、優惠券折抵 API
│   │       └── uploadFile.php    # 商品圖檔上傳 API
│   └── Frontend/
│       └── database-project-frontend-example-master/ # Vue 2 前端專案
│           ├── src/
│           │   ├── api/          # Axios API 封裝
│           │   ├── components/   # 通用 UI 元件 (導航列、購物車清單、折價券等)
│           │   ├── store/        # Vuex 狀態管理 (login, products, cart, wallet)
│           │   ├── views/        # 頁面視圖 (Home, Login, Order, Cart 等)
│           │   └── config/       # 前端後端串接位址配置
│           └── package.json      # 前端專案相依性定義
└── README.md                     # 本安裝與使用手冊
```

---

## 常見問題排除 (FAQ)

### Q1: 重新開機後，該如何再次啟動整個系統？

1. 開啟 **XAMPP Control Panel**，按下 **Apache** 與 **MySQL** 的 **Start**。
2. 開啟 PowerShell 或 CMD，執行：

   ```powershell
   cd "\Database - example\Frontend\database-project-frontend-example-master"
   npm run serve
   ```

3. 開啟瀏覽器訪問 `http://localhost:8080` 即可。

### Q2: 執行 `npm install` 出現 `node-sass` 編譯錯誤 (gyp ERR)?

- 這是因為使用了 Node 16 或 Node 18/20 以上版本。請務必使用 NVM 切換至 Node 14：

  ```powershell
  nvm use 14.21.3
  ```

  然後重新執行 `npm install`。

### Q3: 網頁上的商品圖片無法顯示，或是登入時提示連線錯誤？

- 請確認 XAMPP 的 **Apache** 服務是否已啟動（綠燈）。
- 確認 `php/` 與 `img/` 是否正確放在 `C:\xampp\htdocs\` 底下。
- 打開瀏覽器訪問 `http://localhost/img/0ae63934.jpg` 驗證圖片是否能正常讀取。

### Q4: 登入時提示失敗？

- 請確認 XAMPP 的 **MySQL** 服務已啟動。
- 確認是否已匯入 `init_db.sql`，可打開 `http://localhost/phpmyadmin` 查看左側是否有 `bssdb` 資料庫及 `Users` 資料表。
