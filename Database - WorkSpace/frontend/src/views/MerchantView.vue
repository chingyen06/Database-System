<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { MerchantRepository } from '../api/MerchantRepository'
import { GameRepository } from '../api/GameRepository'
import GameRow from '../components/game/GameRow.vue'
import StatusMessage from '../components/common/StatusMessage.vue'

const props = defineProps({ id: { type: String, required: true } })

const merchantRepository = new MerchantRepository()
const gameRepository = new GameRepository()
const route = useRoute()
const router = useRouter()

const merchant = ref(null)
const games = ref([])
const meta = ref(null)
const loading = ref(true)
const error = ref('')
const tab = ref('games')

const page = computed(() => (Number(route.query.page) > 0 ? Number(route.query.page) : 1))
const foundDate = computed(() => {
  const date = merchant.value?.found_date
  return date ? new Date(date).toLocaleDateString('zh-TW') : '—'
})

watch(
  [() => props.id, page],
  async ([id, pageNumber], _, onCleanup) => {
    const request = new AbortController()
    onCleanup(() => request.abort())

    loading.value = true
    error.value = ''

    try {
      const [info, result] = await Promise.all([
        merchantRepository.getById(id, request.signal),
        gameRepository.getPage({ merchantId: id, page: pageNumber, sort: 'latest' }),
      ])
      if (request.signal.aborted) return
      merchant.value = info
      games.value = result.games
      meta.value = result.meta
    } catch (err) {
      if (request.signal.aborted) return
      merchant.value = null
      error.value = err.status === 404 ? '找不到這個商家' : '無法載入商家資料，請再試一次。'
    } finally {
      if (!request.signal.aborted) loading.value = false
    }
  },
  { immediate: true },
)

function goToPage(target) {
  router.push({ query: { page: target > 1 ? String(target) : undefined } })
}
</script>

<template>
  <div class="page wide">
    <StatusMessage :loading="loading" :error="error" />

    <template v-if="!loading && merchant">
      <header class="banner">
        <div class="logo" aria-hidden="true">{{ merchant.name.slice(0, 1).toUpperCase() }}</div>
        <div class="identity">
          <h1>{{ merchant.name }}</h1>
          <dl class="facts">
            <div v-if="merchant.region">
              <dt>地區</dt>
              <dd>{{ merchant.region }}</dd>
            </div>
            <div>
              <dt>成立日期</dt>
              <dd>{{ foundDate }}</dd>
            </div>
            <div>
              <dt>遊戲數量</dt>
              <dd>{{ merchant.games_count ?? 0 }}</dd>
            </div>
          </dl>
        </div>
      </header>

      <div class="tabs" role="tablist">
        <button role="tab" :aria-selected="tab === 'games'" @click="tab = 'games'">遊戲</button>
        <button role="tab" :aria-selected="tab === 'about'" @click="tab = 'about'">關於</button>
      </div>

      <section v-if="tab === 'games'" class="panel">
        <p v-if="!games.length" class="empty">這個商家目前沒有上架的遊戲</p>
        <GameRow v-for="game in games" :key="game.id" :game="game" />
        <nav v-if="meta && meta.last_page > 1" class="pager" aria-label="分頁">
          <button :disabled="page <= 1" @click="goToPage(page - 1)">上一頁</button>
          <span>第 {{ page }} / {{ meta.last_page }} 頁</span>
          <button :disabled="page >= meta.last_page" @click="goToPage(page + 1)">下一頁</button>
        </nav>
      </section>

      <section v-else class="panel about">
        <h2>關於 {{ merchant.name }}</h2>
        <p>{{ merchant.description || '商家尚未提供介紹' }}</p>
      </section>
    </template>
  </div>
</template>

<style scoped>
.banner {
  display: flex;
  align-items: center;
  gap: 20px;
  min-height: 160px;
  padding: 16px;
  background: linear-gradient(to right, #0b0f15 0%, #1b2838 60%, #2a475e 100%);
}

.logo {
  flex: 0 0 128px;
  display: grid;
  place-items: center;
  width: 128px;
  height: 128px;
  background: #f14b4b;
  color: #fff;
  font-size: 64px;
  font-weight: 700;
}

h1 {
  font-size: 36px;
  font-weight: 600;
}

.facts {
  display: flex;
  flex-wrap: wrap;
  gap: 24px;
  margin: 12px 0 0;
}

.facts dt {
  color: var(--text-dim);
}

.facts dd {
  margin: 0;
  color: var(--text-bright);
  font-size: 14px;
}

.tabs {
  display: flex;
  gap: 4px;
  padding: 8px 16px 0;
  background: rgba(0, 0, 0, 0.3);
}

.tabs button {
  padding: 0 24px;
  line-height: 32px;
  border: 0;
  background: transparent;
  color: var(--text);
  font: inherit;
  font-size: 13px;
  cursor: pointer;
}

.tabs button[aria-selected='true'] {
  background: #fff;
  color: #000;
}

.panel {
  margin-top: 12px;
}

.about {
  padding: 16px;
  background: rgba(0, 0, 0, 0.2);
}

.about h2 {
  margin-bottom: 8px;
  font-size: 18px;
}

.about p {
  margin: 0;
  font-size: 14px;
  line-height: 1.7;
  white-space: pre-line;
}

.empty {
  padding: 24px;
  background: rgba(0, 0, 0, 0.2);
  color: var(--text-dim);
  text-align: center;
}

.pager {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 16px;
  margin-top: 16px;
}

.pager button {
  padding: 6px 14px;
  border: 0;
  border-radius: 2px;
  background: #2a475e;
  color: #fff;
  cursor: pointer;
}

.pager button:disabled {
  opacity: 0.4;
  cursor: default;
}

@media (max-width: 600px) {
  .banner {
    flex-direction: column;
    align-items: flex-start;
  }
}
</style>
