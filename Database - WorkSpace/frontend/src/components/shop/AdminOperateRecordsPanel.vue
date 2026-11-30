<script setup>
import { onBeforeUnmount, onMounted, reactive, ref } from 'vue'
import { SupportRepository } from '../../api/SupportRepository'
import { reportDate } from '../../models/Report'

const props = defineProps({ token: { type: String, required: true } })
const emit = defineEmits(['session-expired'])
const repository = new SupportRepository()
const filter = reactive({ scope: '', userId: '' })
let appliedFilter = { ...filter }
let request

const records = ref([])
const meta = ref(null)
const selected = ref(null)
const busy = ref(false)
const error = ref('')

async function perform(action, fallback) {
  if (busy.value) return
  request = new AbortController()
  const { signal } = request
  error.value = ''
  busy.value = true
  try {
    await action(signal)
  } catch (failure) {
    if (signal.aborted) return
    if (failure.status === 401 || failure.status === 403) emit('session-expired')
    else error.value = failure.status < 500 && failure.apiMessage ? failure.apiMessage : fallback
  } finally {
    if (!signal.aborted) busy.value = false
  }
}

function loadRecords(page = 1) {
  return perform(async (signal) => {
    selected.value = null
    records.value = []
    meta.value = null
    const response = await repository.getOperateRecords(props.token, page, appliedFilter, signal)
    if (signal.aborted) return
    records.value = response.data
    meta.value = response.meta
  }, '無法載入操作紀錄。')
}

function applyFilter() {
  appliedFilter = { ...filter }
  return loadRecords()
}

function openRecord(id) {
  return perform(async (signal) => {
    selected.value = null
    const { data } = await repository.getOperateRecord(props.token, id, signal)
    if (!signal.aborted) selected.value = data
  }, '無法載入單筆操作紀錄。')
}

function recordType(record) {
  return record.report_id == null ? '一般操作' : `客服案件 #${record.report_id}`
}

function viewerTime(value) {
  // The API returns raw database timestamps for recent views in UTC.
  return value.includes(' ') ? `${value.replace(' ', 'T')}Z` : value
}

onMounted(() => loadRecords())
onBeforeUnmount(() => request?.abort())
</script>

<template>
  <section class="shop-panel" :aria-busy="busy">
    <h2>操作紀錄</h2>
    <form class="record-filters" @submit.prevent="applyFilter">
      <label>紀錄類型
        <select v-model="filter.scope" :disabled="busy">
          <option value="">全部</option>
          <option value="general">一般操作</option>
          <option value="report">客服案件</option>
        </select>
      </label>
      <label>使用者 ID
        <input v-model.trim="filter.userId" type="text" inputmode="numeric" pattern="[1-9][0-9]*" maxlength="19" :disabled="busy" />
      </label>
      <button class="shop-button" type="submit" :disabled="busy">套用篩選</button>
    </form>
    <p v-if="error" class="shop-error" role="alert">{{ error }}</p>
    <p v-else-if="busy && !meta" role="status">正在載入操作紀錄。</p>
    <p v-else-if="meta && !records.length">沒有符合條件的操作紀錄。</p>

    <ul v-if="records.length" class="records">
      <li v-for="record in records" :key="record.id">
        <div>
          <strong>紀錄 #{{ record.id }}</strong>
          · {{ recordType(record) }} · 使用者 #{{ record.user_id }}
          <p class="record-log">{{ record.log }}</p>
          <time :datetime="record.datetime">{{ reportDate(record.datetime) }}</time>
        </div>
        <button class="shop-button" type="button" :aria-label="`查看紀錄 #${record.id}`" :disabled="busy" @click="openRecord(record.id)">查看</button>
      </li>
    </ul>
    <div v-if="meta?.last_page > 1" class="shop-pagination">
      <button class="shop-button" type="button" :disabled="busy || meta.current_page <= 1" @click="loadRecords(meta.current_page - 1)">上一頁</button>
      <span>{{ meta.current_page }} / {{ meta.last_page }}</span>
      <button class="shop-button" type="button" :disabled="busy || meta.current_page >= meta.last_page" @click="loadRecords(meta.current_page + 1)">下一頁</button>
    </div>

    <section v-if="selected" class="record-detail">
      <h3>紀錄 #{{ selected.id }}</h3>
      <p>{{ recordType(selected) }} · 使用者 #{{ selected.user_id }} · {{ reportDate(selected.datetime) }}</p>
      <p class="record-log">{{ selected.log }}</p>
      <h4>查閱者與最近查閱時間</h4>
      <p v-if="!selected.viewers.length">目前沒有查閱紀錄。</p>
      <ul v-else class="record-viewers">
        <li v-for="viewer in selected.viewers" :key="viewer.admin_id">
          {{ viewer.name }} #{{ viewer.admin_id }} ·
          <time :datetime="viewerTime(viewer.viewed_at)">{{ reportDate(viewerTime(viewer.viewed_at)) }}</time>
        </li>
      </ul>
    </section>
  </section>
</template>

<style scoped>
.record-filters { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; margin: 12px 0; }
.record-filters label { display: grid; gap: 4px; }
.record-filters :is(input, select) { padding: 7px; border: 1px solid var(--border); background: var(--bg); color: var(--text-bright); font: inherit; }
.record-filters input { width: 12ch; }
.records { list-style: none; padding: 0; margin: 0 0 12px; }
.records li { display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border); }
.records time { color: var(--text-dim); }
.record-log { overflow-wrap: anywhere; white-space: pre-wrap; }
.record-detail { margin-top: 16px; padding: 14px; background: var(--bg-panel-alt); }
.record-detail h4 { margin: 12px 0 6px; }
</style>
