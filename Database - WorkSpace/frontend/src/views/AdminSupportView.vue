<script setup>
import { reactive, ref, watch } from 'vue'
import { SupportRepository } from '../api/SupportRepository'
import AdminOperateRecordsPanel from '../components/shop/AdminOperateRecordsPanel.vue'
import { REPORT_STATUS, reportDate } from '../models/Report'
import '../assets/shop.css'

const props = defineProps({ showOperateRecords: Boolean })
const repository = new SupportRepository()
const storageKey = 'forge.admin.support.token'
const token = ref(sessionStorage.getItem(storageKey) ?? '')
const credentials = reactive({ email: '', password: '' })
const reports = ref([])
const meta = ref(null)
const accounts = ref(null)
const filter = ref('')
const selected = ref(null)
const result = ref('')
const busy = ref(false)
const error = ref('')
const notice = ref('')

function setToken(value) {
  token.value = value
  if (value) sessionStorage.setItem(storageKey, value)
  else {
    sessionStorage.removeItem(storageKey)
    reports.value = []
    selected.value = null
    meta.value = null
    accounts.value = null
  }
}

async function perform(action, fallback) {
  if (busy.value) return
  busy.value = true
  error.value = ''
  notice.value = ''
  try {
    await action()
  } catch (failure) {
    if ((failure.status === 401 || failure.status === 403) && token.value) {
      expireSession()
    } else {
      error.value = failure.status < 500 && failure.apiMessage ? failure.apiMessage : fallback
    }
  } finally {
    busy.value = false
  }
}

function expireSession() {
  setToken('')
  error.value = '登入已失效，請重新登入。'
}

async function loadReports(page = 1) {
  const response = await repository.getReports(token.value, page, filter.value)
  reports.value = response.data
  meta.value = response.meta
}

function refresh(page = 1) {
  selected.value = null
  return perform(() => loadReports(page), '無法載入案件清單。')
}

function signIn() {
  return perform(async () => {
    const { data } = await repository.signInAdmin(credentials)
    credentials.password = ''
    setToken(data.token)
    if (!props.showOperateRecords) await loadReports()
  }, '無法完成管理員登入。')
}

function signOut() {
  return perform(async () => {
    try {
      await repository.signOutAdmin(token.value)
    } finally {
      setToken('')
    }
  }, '無法連線到登出服務。')
}

function openReport(id) {
  return perform(async () => {
    selected.value = (await repository.getReport(token.value, id)).data
    result.value = ''
  }, '無法載入案件。')
}

function updateReport(status) {
  return perform(async () => {
    const payload = status === 'resolved' ? { status, result: result.value } : { status }
    selected.value = (await repository.updateReport(token.value, selected.value.id, payload)).data
    notice.value = status === 'resolved' ? '案件已結案。' : '案件已受理。'
    await loadReports(1)
  }, '無法更新案件。')
}

function loadAccounts() {
  return perform(async () => {
    accounts.value = (await repository.getAdminAccounts(token.value)).data
  }, '無法載入管理員帳號。')
}

function toggleAdminStatus(account) {
  return perform(async () => {
    const { data } = await repository.updateAdminStatus(token.value, account.user_id, !account.is_active)
    account.is_active = data.is_active
    notice.value = account.is_active ? '管理員帳號已啟用。' : '管理員帳號已停用。'
  }, '無法更新管理員帳號。')
}

watch(() => props.showOperateRecords, (showOperateRecords) => {
  if (token.value && !showOperateRecords && !meta.value) refresh()
}, { immediate: true })
</script>

<template>
  <div class="page admin-support">
    <header class="shop-heading">
      <h1>客服管理後台</h1>
      <nav aria-label="管理後台導覽">
        <RouterLink :to="{ name: 'admin-support' }">客服案件</RouterLink>
        <RouterLink :to="{ name: 'admin-operate-records' }">操作紀錄</RouterLink>
        <button v-if="token" class="shop-button" type="button" :disabled="busy" @click="signOut">管理員登出</button>
      </nav>
    </header>
    <p v-if="error" class="shop-error" role="alert">{{ error }}</p>
    <p v-if="notice" role="status">{{ notice }}</p>

    <form v-if="!token" class="shop-sign-in" @submit.prevent="signIn">
      <h2>管理員登入</h2>
      <label>電子郵件
        <input v-model.trim="credentials.email" type="email" autocomplete="username" required />
      </label>
      <label>密碼
        <input v-model="credentials.password" type="password" autocomplete="current-password" required />
      </label>
      <div class="shop-actions">
        <button class="shop-button" type="submit" :disabled="busy">登入</button>
      </div>
    </form>

    <AdminOperateRecordsPanel v-else-if="showOperateRecords" :token="token" @session-expired="expireSession" />
    <template v-else>
      <section class="shop-panel" :aria-busy="busy">
        <div class="shop-heading">
          <h2>客服案件</h2>
          <label>篩選狀態
            <select v-model="filter" :disabled="busy" @change="refresh()">
              <option value="">全部</option>
              <option v-for="(label, value) in REPORT_STATUS" :key="value" :value="value">{{ label }}</option>
            </select>
          </label>
        </div>
        <button v-if="error" class="shop-button" :disabled="busy" @click="refresh(meta?.current_page)">重新載入</button>
        <p v-if="meta && !reports.length">目前沒有符合條件的案件。</p>
        <ul class="cases">
          <li v-for="report in reports" :key="report.id">
            <div>
              <strong>案件 #{{ report.id }}</strong>
              <span> · {{ report.reporter_role === 'player' ? '玩家' : '賣家' }} · {{ REPORT_STATUS[report.status] ?? report.status }}</span>
              <p class="excerpt">{{ report.content }}</p>
            </div>
            <button class="shop-button" :aria-label="`查看案件 #${report.id}`" :disabled="busy" @click="openReport(report.id)">查看</button>
          </li>
        </ul>
        <div v-if="meta?.last_page > 1" class="shop-pagination">
          <button class="shop-button" :disabled="busy || meta.current_page <= 1" @click="refresh(meta.current_page - 1)">上一頁</button>
          <span>{{ meta.current_page }} / {{ meta.last_page }}</span>
          <button class="shop-button" :disabled="busy || meta.current_page >= meta.last_page" @click="refresh(meta.current_page + 1)">下一頁</button>
        </div>
      </section>

      <section v-if="selected" class="shop-panel detail">
        <h2>案件 #{{ selected.id }} · {{ REPORT_STATUS[selected.status] ?? selected.status }}</h2>
        <p class="report-text">{{ selected.content }}</p>
        <button v-if="selected.status === 'pending'" class="shop-button" :disabled="busy" @click="updateReport('in_progress')">受理案件</button>
        <form v-if="selected.status === 'in_progress'" @submit.prevent="updateReport('resolved')">
          <label>處理結果<textarea v-model.trim="result" rows="4" maxlength="4000" required /></label>
          <button class="shop-button" :disabled="busy || !result">結案</button>
        </form>
        <template v-if="selected.result">
          <h3>處理結果</h3>
          <p class="report-text">{{ selected.result }}</p>
        </template>
        <h3>處理紀錄</h3>
        <p v-if="!selected.activity?.length">目前沒有處理紀錄。</p>
        <ul v-else>
          <li v-for="event in selected.activity" :key="event.id">
            {{ reportDate(event.datetime) }} · 管理員 #{{ event.admin_id }} · {{ event.log }}
          </li>
        </ul>
      </section>

      <section v-if="meta?.can_manage_admins" class="shop-panel detail" :aria-busy="busy">
        <div class="shop-heading">
          <h2>管理員帳號</h2>
          <button class="shop-button" type="button" :disabled="busy" @click="loadAccounts">載入帳號</button>
        </div>
        <p v-if="accounts && !accounts.length">目前沒有一般管理員帳號。</p>
        <ul v-if="accounts?.length" class="cases">
          <li v-for="account in accounts" :key="account.user_id">
            <span>{{ account.name }} #{{ account.user_id }} · {{ account.is_active ? '已啟用' : '已停用' }}</span>
            <button class="shop-button" type="button" :disabled="busy" @click="toggleAdminStatus(account)">
              {{ account.is_active ? '停用' : '啟用' }}
            </button>
          </li>
        </ul>
      </section>
    </template>
  </div>
</template>

<style scoped>
h2, .shop-error { margin-bottom: 12px; }
textarea, select { padding: 8px; border: 1px solid var(--border); background: var(--bg); color: var(--text-bright); font: inherit; }
textarea { display: block; width: min(100%, 620px); margin: 8px 0; }
.report-text { overflow-wrap: anywhere; white-space: pre-wrap; }
.detail { margin-top: 16px; }
.detail p, .detail h3 { margin: 12px 0; }
.cases { padding: 0; margin: 0; list-style: none; }
.cases li { display: flex; align-items: center; gap: 16px; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid var(--border); }
.cases li > div { min-width: 0; }
.excerpt { overflow: hidden; white-space: nowrap; text-overflow: ellipsis; }
</style>
