<script setup>
import { computed, onMounted, ref } from 'vue'
import { SupportRepository } from '../api/SupportRepository'
import { REPORT_STATUS, reportDate } from '../models/Report'
import { shopErrorMessage, useShopStore } from '../stores/shopStore'
import '../assets/shop.css'

const repository = new SupportRepository()
const shop = useShopStore()
const merchantToken = ref(sessionStorage.getItem('forge.merchant.token') ?? '')
const role = ref(shop.token ? 'player' : 'merchant')
const token = computed(() => role.value === 'player' ? shop.token : merchantToken.value)
const content = ref('')
const reports = ref([])
const meta = ref(null)
const busy = ref(false)
const error = ref('')
const notice = ref('')

async function load(page = 1) {
  const response = await repository.getMine(token.value, page)
  reports.value = response.data
  meta.value = response.meta
}

async function perform(action, fallback) {
  if (busy.value) return
  busy.value = true
  error.value = ''
  notice.value = ''
  try {
    await action()
  } catch (failure) {
    if (failure.status === 401 || failure.status === 403) {
      if (role.value === 'player') shop.clearSession()
      else {
        merchantToken.value = ''
        sessionStorage.removeItem('forge.merchant.token')
      }
      role.value = shop.token ? 'player' : 'merchant'
      reports.value = []
      meta.value = null
      error.value = '登入已失效，請重新登入。'
    } else {
      error.value = shopErrorMessage(failure, fallback)
    }
  } finally {
    busy.value = false
  }
}

function refresh(page = 1) {
  return perform(() => load(page), '無法載入回報紀錄，請稍後再試。')
}

function changeRole(value) {
  role.value = value
  reports.value = []
  meta.value = null
  content.value = ''
  refresh()
}

function submit() {
  return perform(async () => {
    await repository.submitReport(token.value, content.value)
    content.value = ''
    notice.value = '已提交回報。'
    await load()
  }, '無法完成回報操作，請稍後再試。')
}

onMounted(() => {
  if (token.value) refresh()
})
</script>

<template>
  <div class="page support-page">
    <header class="shop-heading"><h1>客服中心</h1></header>
    <p v-if="error" class="shop-error" role="alert">{{ error }}</p>
    <p v-if="notice" role="status">{{ notice }}</p>

    <div v-if="!token" class="shop-panel">
      <p>請登入後提出回報或查看案件進度。</p>
      <nav class="shop-heading" aria-label="登入身分">
        <RouterLink :to="{ name: 'cart' }">玩家登入</RouterLink>
        <RouterLink :to="{ name: 'merchant-manage' }">賣家登入</RouterLink>
      </nav>
    </div>

    <template v-else>
      <label v-if="shop.token && merchantToken">
        回報身分
        <select :value="role" :disabled="busy" @change="changeRole($event.target.value)">
          <option value="player">玩家</option>
          <option value="merchant">賣家</option>
        </select>
      </label>
      <form class="shop-sign-in" @submit.prevent="submit">
        <h2>提出回報</h2>
        <label>回報內容
          <textarea v-model.trim="content" required rows="4" maxlength="4000" />
        </label>
        <button class="shop-button" type="submit" :disabled="busy || !content">送出回報</button>
      </form>

      <section class="shop-panel records" :aria-busy="busy">
        <h2>我的回報紀錄</h2>
        <button v-if="error" class="shop-button" type="button" :disabled="busy" @click="refresh()">重新載入</button>
        <p v-if="meta && !reports.length">目前沒有回報紀錄。</p>
        <article v-for="report in reports" :key="report.id">
          <h3>案件 #{{ report.id }} · {{ REPORT_STATUS[report.status] ?? report.status }}</h3>
          <time :datetime="report.datetime">{{ reportDate(report.datetime) }}</time>
          <p class="report-text">{{ report.content }}</p>
          <template v-if="report.result">
            <h4>處理結果</h4>
            <p class="report-text">{{ report.result }}</p>
          </template>
        </article>
        <div v-if="meta?.last_page > 1" class="shop-pagination">
          <button class="shop-button" :disabled="busy || meta.current_page <= 1" @click="refresh(meta.current_page - 1)">上一頁</button>
          <span>{{ meta.current_page }} / {{ meta.last_page }}</span>
          <button class="shop-button" :disabled="busy || meta.current_page >= meta.last_page" @click="refresh(meta.current_page + 1)">下一頁</button>
        </div>
      </section>
    </template>
  </div>
</template>

<style scoped>
.support-page .shop-sign-in { margin-top: 12px; max-width: 620px; }
.records, .shop-error { margin-top: 16px; }
h2 { margin-bottom: 12px; }
textarea, select { padding: 8px; border: 1px solid var(--border); background: var(--bg); color: var(--text-bright); font: inherit; }
article { border-top: 1px solid var(--border); padding: 12px 0; }
.report-text { overflow-wrap: anywhere; white-space: pre-wrap; }
</style>
