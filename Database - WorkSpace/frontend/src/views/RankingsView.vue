<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { GameRepository } from '../api/GameRepository'
import StatusMessage from '../components/common/StatusMessage.vue'
import '../assets/shop.css'

const periods = [
  { days: '', label: '全期間' },
  { days: '7', label: '最近 7 天' },
  { days: '30', label: '最近 30 天' },
  { days: '365', label: '最近 365 天' },
]
const route = useRoute()
const router = useRouter()
const repository = new GameRepository()
const rankings = ref([])
const pagination = ref(null)
const loading = ref(false)
const error = ref('')
const refresh = ref(0)

const days = computed(() => periods.find((period) => period.days === route.query.days)?.days ?? '')
const page = computed(() => {
  const value = Number(route.query.page)
  return Number.isSafeInteger(value) && value > 0 ? value : 1
})

watch([days, page, refresh], async ([period, pageNumber], _, onCleanup) => {
  const request = new AbortController()
  onCleanup(() => request.abort())
  rankings.value = []
  pagination.value = null
  error.value = ''
  loading.value = true
  try {
    const { data, meta } = await repository.getRankings(period, pageNumber, request.signal)
    if (!request.signal.aborted) {
      rankings.value = data
      pagination.value = meta
    }
  } catch {
    if (!request.signal.aborted) error.value = '無法載入遊戲榜單。'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}, { immediate: true })

function rankingLink(period, pageNumber = 1) {
  const query = {}
  if (period) query.days = period
  if (pageNumber > 1) query.page = pageNumber
  return { name: 'rankings', query }
}
</script>

<template>
  <div class="page">
    <header class="shop-heading">
      <h1>所有榜單和統計資料</h1>
      <nav aria-label="榜單期間">
        <button
          v-for="period in periods"
          :key="period.days"
          class="shop-button"
          type="button"
          :aria-pressed="days === period.days"
          @click="router.push(rankingLink(period.days))"
        >{{ period.label }}</button>
      </nav>
    </header>

    <StatusMessage
      :loading="loading"
      :error="error"
      :empty="!rankings.length"
      empty-text="這一頁沒有遊戲取得紀錄"
    />
    <button v-if="error" class="shop-button" type="button" @click="refresh += 1">重新載入</button>
    <table v-if="rankings.length" class="rankings-table">
      <thead><tr><th scope="col">名次</th><th scope="col">遊戲</th><th scope="col">取得次數</th></tr></thead>
      <tbody>
        <tr v-for="(game, index) in rankings" :key="game.id">
          <td>{{ pagination.from + index }}</td>
          <td><RouterLink :to="{ name: 'game-detail', params: { id: game.id } }">{{ game.name }}</RouterLink></td>
          <td>{{ game.sales_count }}</td>
        </tr>
      </tbody>
    </table>
    <nav v-if="pagination && (pagination.last_page > 1 || page > 1)" class="shop-pagination" aria-label="榜單分頁">
      <RouterLink v-if="page > 1" :to="rankingLink(days, Math.min(page - 1, pagination.last_page))">上一頁</RouterLink>
      <span v-if="page <= pagination.last_page">第 {{ page }} / {{ pagination.last_page }} 頁</span>
      <RouterLink v-if="page < pagination.last_page" :to="rankingLink(days, page + 1)">下一頁</RouterLink>
    </nav>
  </div>
</template>

<style scoped>
.shop-heading [aria-pressed='true'] { background: #316282; font-weight: 600; }
.rankings-table { width: 100%; border-collapse: collapse; background: var(--bg-panel); }
.rankings-table :is(th, td) { padding: 12px 14px; border-bottom: 1px solid var(--border); text-align: left; }
.rankings-table :is(th, td):last-child { text-align: right; }
.rankings-table th { color: var(--text-bright); }
.shop-pagination { margin-top: 12px; }
</style>
