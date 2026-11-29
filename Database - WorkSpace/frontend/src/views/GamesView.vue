<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useGameStore } from '../stores/gameStore'
import GameRow from '../components/game/GameRow.vue'
import StatusMessage from '../components/common/StatusMessage.vue'
import { MerchantRepository } from '../api/MerchantRepository'
import { LANGUAGE_LABELS, PLATFORM_LABELS } from '../models/Game'

const SORT_OPTIONS = [
  ['latest', '發行日期（新到舊）'],
  ['oldest', '發行日期（舊到新）'],
  ['popular', '銷售量'],
  ['price_asc', '最低價格'],
  ['price_desc', '最高價格'],
]

const PRICE_STEPS = [0, 100, 150, 300, 500, 1000, 2000]
const PLATFORMS = ['windows', 'macOS', 'linux']
const merchants = ref([])

const store = useGameStore()
const route = useRoute()
const router = useRouter()

const keyword = ref('')
const upcomingOnly = computed(() => route.query.release === 'upcoming')

const filters = computed(() => ({
  search: route.query.search ?? '',
  categoryId: route.query.category_id ?? '',
  tagId: route.query.tag_id ?? '',
  release: route.query.release ?? '',
  sort: route.query.sort ?? (upcomingOnly.value ? 'oldest' : 'latest'),
  maxPrice: route.query.max_price ?? '',
  excludeFree: route.query.exclude_free === 'true',
  language: route.query.language ?? '',
  platform: route.query.platform ?? '',
  merchantId: route.query.merchant_id ?? '',
  page: Number(route.query.page) > 0 ? Number(route.query.page) : 1,
}))

const priceStep = computed(() => {
  const index = PRICE_STEPS.indexOf(Number(filters.value.maxPrice))
  return filters.value.maxPrice === '' || index < 0 ? PRICE_STEPS.length : index
})
const freeOnly = computed(() => filters.value.maxPrice !== '' && Number(filters.value.maxPrice) === 0)
const priceText = computed(() => {
  if (freeOnly.value) return '免費遊玩'
  return filters.value.maxPrice === '' ? '任何價格' : `NT$ ${filters.value.maxPrice} 以下`
})

function setPrice(step) {
  update({ max_price: step >= PRICE_STEPS.length ? undefined : String(PRICE_STEPS[step]) })
}

onMounted(async () => {
  try {
    merchants.value = await new MerchantRepository().getAll()
  } catch {
    merchants.value = []
  }
})

const activeChips = computed(() => {
  const chips = []
  if (filters.value.search) chips.push({ key: 'search', label: `"${filters.value.search}"` })
  const category = store.categories.find((c) => String(c.id) === String(filters.value.categoryId))
  if (category) chips.push({ key: 'category_id', label: category.name })
  const tag = store.tags.find((t) => String(t.id) === String(filters.value.tagId))
  if (tag) chips.push({ key: 'tag_id', label: tag.name })
  if (upcomingOnly.value) chips.push({ key: 'release', label: '即將發行' })
  if (filters.value.maxPrice !== '') chips.push({ key: 'max_price', label: priceText.value })
  if (filters.value.language)
    chips.push({
      key: 'language',
      label: LANGUAGE_LABELS[filters.value.language] ?? filters.value.language,
    })
  if (filters.value.platform)
    chips.push({
      key: 'platform',
      label: PLATFORM_LABELS[filters.value.platform] ?? filters.value.platform,
    })
  const merchant = merchants.value.find((m) => String(m.id) === String(filters.value.merchantId))
  if (merchant) chips.push({ key: 'merchant_id', label: merchant.name })
  return chips
})

watch(
  filters,
  (value) => {
    keyword.value = value.search
    store.fetchGames(value)
  },
  { immediate: true },
)

if (!store.catalog.length) store.fetchCatalog()

function update(changes) {
  const query = { ...route.query, ...changes }
  if (!('page' in changes)) delete query.page
  router.push({ name: 'games', query })
}

function goToPage(page) {
  update({ page: page > 1 ? String(page) : undefined })
}

function toggle(key, id) {
  update({ [key]: String(route.query[key]) === String(id) ? undefined : String(id) })
}
</script>

<template>
  <div class="page wide">
    <div v-if="activeChips.length" class="chips">
      <button
        v-for="chip in activeChips"
        :key="chip.key"
        class="chip"
        @click="update({ [chip.key]: undefined })"
      >
        {{ chip.label }} <span aria-hidden="true">✕</span>
      </button>
    </div>

    <div class="layout">
      <section class="results">
        <div class="toolbar">
          <form class="term" @submit.prevent="update({ search: keyword.trim() || undefined })">
            <input v-model="keyword" type="search" aria-label="搜尋關鍵字" />
            <button type="submit">搜尋</button>
          </form>
          <label class="sort">
            排序依據
            <select :value="filters.sort" @change="update({ sort: $event.target.value })">
              <option v-for="[value, label] in SORT_OPTIONS" :key="value" :value="value">
                {{ label }}
              </option>
            </select>
          </label>
        </div>

        <div class="count">
          <template v-if="!store.loading && !store.error">
            {{ store.meta?.total ?? 0 }} 項相符的搜尋結果。目前顯示第 {{ store.meta?.from ?? 0 }} -
            {{ store.meta?.to ?? 0 }} 筆結果，共 {{ store.meta?.total ?? 0 }} 筆
          </template>
        </div>

        <StatusMessage
          :loading="store.loading"
          :error="store.error"
          :empty="!store.loading && !store.error && store.games.length === 0"
          :empty-text="freeOnly ? '目前沒有符合條件的免費遊戲' : '找不到符合條件的遊戲'"
        />

        <template v-if="!store.loading && !store.error">
          <GameRow v-for="game in store.games" :key="game.id" :game="game" />
          <nav v-if="store.meta && store.meta.last_page > 1" class="pager" aria-label="分頁">
            <button :disabled="filters.page <= 1" @click="goToPage(filters.page - 1)">上一頁</button>
            <span>第 {{ filters.page }} / {{ store.meta.last_page }} 頁</span>
            <button :disabled="filters.page >= store.meta.last_page" @click="goToPage(filters.page + 1)">
              下一頁
            </button>
          </nav>
        </template>
      </section>

      <aside class="filters">
        <div class="filter">
          <div class="filter-title">依價格縮小範圍</div>
          <div class="slider">
            <input
              type="range"
              min="0"
              :max="PRICE_STEPS.length"
              step="1"
              :value="priceStep"
              aria-label="價格範圍"
              @change="setPrice(Number($event.target.value))"
            />
            <span>{{ priceText }}</span>
          </div>
          <label class="check">
            <input
              type="checkbox"
              :checked="filters.excludeFree"
              @change="update({ exclude_free: filters.excludeFree ? undefined : 'true' })"
            />
            <span class="box" />隱藏免費遊玩項目
          </label>
        </div>

        <div class="filter">
          <div class="filter-title">依語言縮小範圍</div>
          <label v-for="(label, value) in LANGUAGE_LABELS" :key="value" class="check">
            <input type="checkbox" :checked="filters.language === value" @change="toggle('language', value)" />
            <span class="box" />{{ label }}
          </label>
        </div>

        <div class="filter">
          <div class="filter-title">依作業系統縮小範圍</div>
          <label v-for="value in PLATFORMS" :key="value" class="check">
            <input type="checkbox" :checked="filters.platform === value" @change="toggle('platform', value)" />
            <span class="box" />{{ PLATFORM_LABELS[value] }}
          </label>
        </div>

        <div v-if="merchants.length" class="filter">
          <div class="filter-title">依商家縮小範圍</div>
          <label v-for="merchant in merchants" :key="merchant.id" class="check">
            <input
              type="checkbox"
              :checked="String(filters.merchantId) === String(merchant.id)"
              @change="toggle('merchant_id', merchant.id)"
            />
            <span class="box" />{{ merchant.name }}
          </label>
        </div>

        <div class="filter">
          <div class="filter-title">依標籤縮小範圍</div>
          <label v-for="tag in store.tags" :key="tag.id" class="check">
            <input
              type="checkbox"
              :checked="String(filters.tagId) === String(tag.id)"
              @change="toggle('tag_id', tag.id)"
            />
            <span class="box" />
            {{ tag.name }}
          </label>
        </div>

        <div class="filter">
          <div class="filter-title">依類別縮小範圍</div>
          <label v-for="category in store.categories" :key="category.id" class="check">
            <input
              type="checkbox"
              :checked="String(filters.categoryId) === String(category.id)"
              @change="toggle('category_id', category.id)"
            />
            <span class="box" />
            {{ category.name }}
          </label>
        </div>

      </aside>
    </div>
  </div>
</template>

<style scoped>
.chips {
  display: flex;
  gap: 8px;
  margin-bottom: 16px;
}

.chip {
  padding: 0 10px;
  line-height: 24px;
  border: 0;
  border-radius: 12px;
  background: rgba(103, 193, 245, 0.2);
  color: #67c1f5;
  font-size: 12px;
  cursor: pointer;
}

.layout {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 310px;
  gap: 14px;
  align-items: start;
}

.toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 8px;
  padding: 8px;
  background: rgba(0, 0, 0, 0.2);
}

.term {
  display: flex;
  gap: 8px;
}

.term input {
  width: 312px;
  height: 27px;
  padding: 0 8px;
  border: 1px solid #000;
  border-radius: 2px;
  background: rgba(103, 193, 245, 0.2);
  color: #fff;
  font-size: 13px;
}

.term button {
  padding: 0 16px;
  border: 0;
  border-radius: 2px;
  background: linear-gradient(to right, #47bfff, #1a44c2);
  color: #fff;
  cursor: pointer;
}

.sort {
  display: flex;
  align-items: center;
  gap: 8px;
  color: var(--text-dim);
  font-size: 12px;
}

.sort select {
  height: 21px;
  border: 0;
  border-radius: 2px;
  background: rgba(103, 193, 245, 0.1);
  color: #67c1f5;
  font-size: 12px;
}

.count {
  min-height: 28px;
  margin-bottom: 4px;
  padding: 4px 12px;
  background: rgba(0, 0, 0, 0.2);
  color: #e5e57d;
  font-size: 12px;
  line-height: 20px;
}

.filter {
  margin-bottom: 16px;
  background: rgba(0, 0, 0, 0.2);
}

.filter-title {
  padding: 0 8px;
  line-height: 26px;
  background: rgba(255, 255, 255, 0.1);
  color: #c7d5e0;
  font-size: 12px;
}

.check {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 0 8px;
  line-height: 30px;
  font-size: 12px;
  cursor: pointer;
}

.check:hover,
.check:has(input:checked) {
  background: #2a475e;
  color: #fff;
}

.slider {
  padding: 8px 12px;
  text-align: center;
  color: #8f98a0;
}

.slider input {
  width: 100%;
}

.off {
  color: #6b7a86;
  cursor: default;
}

.check input {
  position: absolute;
  opacity: 0;
}

.box {
  width: 14px;
  height: 14px;
  border: 1px solid #4582a5;
  background: #0e1923;
}

.check input:checked + .box {
  background: #67c1f5;
  box-shadow: inset 0 0 0 3px #0e1923;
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

@media (max-width: 900px) {
  .layout {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
