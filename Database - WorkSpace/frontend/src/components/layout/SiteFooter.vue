<script setup>
import { ref } from 'vue'
import logo from '../../assets/forge-logo.png'
import { isDemoDbMode } from '../../api/ApiClient'
import { DEMO_ACCOUNTS_SUMMARY } from '../../demo/seedData'

const resetting = ref(false)
const resetError = ref('')

async function resetDb() {
  if (resetting.value) return
  if (!window.confirm('確定要將瀏覽器內的 PostgreSQL 資料庫重置為初始期末展示資料嗎？')) return

  resetting.value = true
  resetError.value = ''
  try {
    const { resetDemoDatabase } = await import('../../demo/pgliteDb')
    await resetDemoDatabase()
    window.location.reload()
  } catch (err) {
    resetError.value = `重置失敗：${err.message}`
    resetting.value = false
  }
}
</script>

<template>
  <footer class="site-footer">
    <div class="inner">
      <img :src="logo" alt="FORGE" class="logo" />
      <p class="legal">Forge · Database System 課程專案</p>
      <nav class="links" aria-label="站務導覽">
        <RouterLink :to="{ name: 'about' }">關於</RouterLink>
        <RouterLink :to="{ name: 'merchant-manage' }">賣家管理</RouterLink>
        <RouterLink :to="{ name: 'support' }">客服中心</RouterLink>
        <RouterLink :to="{ name: 'admin-support' }">管理後台</RouterLink>
      </nav>

      <section v-if="isDemoDbMode" class="demo-db-bar" aria-label="展示資料庫控制">
        <div class="demo-db-header">
          <span class="demo-db-badge">PostgreSQL (PGlite WASM · IndexedDB)</span>
          <span class="demo-db-note">資料儲存於目前瀏覽器，操作與交易皆由真實 PostgreSQL 執行。</span>
          <button class="demo-reset-btn" type="button" :disabled="resetting" @click="resetDb">
            {{ resetting ? '重置中…' : '重置展示資料庫' }}
          </button>
        </div>
        <p v-if="resetError" class="demo-error" role="alert">{{ resetError }}</p>
        <details class="demo-accounts">
          <summary>查看期末展示測試帳號</summary>
          <ul>
            <li v-for="acc in DEMO_ACCOUNTS_SUMMARY" :key="acc.email">
              <strong>{{ acc.role }}</strong>：<code>{{ acc.email }}</code> / <code>{{ acc.password }}</code>
            </li>
          </ul>
        </details>
      </section>
    </div>
  </footer>
</template>

<style scoped>
.site-footer {
  margin-top: 40px;
  background: #171a21;
  color: var(--text-dim);
  font-size: 12px;
}

.inner {
  width: min(var(--content-width), 100% - 32px);
  margin: 0 auto;
  padding: 28px 0 36px;
}

.logo {
  width: 44px;
  height: 44px;
  filter: invert(1);
  mix-blend-mode: screen;
}

.legal {
  margin: 8px 0 0;
}

.links {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 8px;
}

.demo-db-bar {
  margin-top: 18px;
  padding-top: 14px;
  border-top: 1px solid rgba(255, 255, 255, 0.08);
}

.demo-db-header {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 10px;
}

.demo-db-badge {
  padding: 2px 8px;
  border-radius: 2px;
  background: rgba(102, 192, 244, 0.14);
  color: #66c0f4;
  font-weight: 600;
}

.demo-db-note {
  color: var(--text-dim);
}

.demo-reset-btn {
  margin-left: auto;
  padding: 4px 10px;
  border: 1px solid rgba(102, 192, 244, 0.4);
  border-radius: 2px;
  background: transparent;
  color: #c6d4df;
  font: inherit;
  cursor: pointer;
}

.demo-reset-btn:hover:not(:disabled) {
  background: rgba(102, 192, 244, 0.16);
  color: #fff;
}

.demo-reset-btn:disabled {
  opacity: 0.6;
  cursor: wait;
}

.demo-error {
  margin-top: 6px;
  color: #f38ba8;
}

.demo-accounts {
  margin-top: 10px;
}

.demo-accounts summary {
  cursor: pointer;
  color: #c6d4df;
}

.demo-accounts ul {
  margin: 8px 0 0;
  padding-left: 18px;
  display: grid;
  gap: 4px;
}

.demo-accounts code {
  padding: 1px 4px;
  border-radius: 2px;
  background: rgba(255, 255, 255, 0.06);
  color: #e5eef5;
}
</style>
