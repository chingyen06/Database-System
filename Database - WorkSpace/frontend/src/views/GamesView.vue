<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useGameStore } from '../stores/gameStore'
import GameRow from '../components/game/GameRow.vue'
import StatusMessage from '../components/common/StatusMessage.vue'

const SORT_OPTIONS = [
  ['latest', '發行日期（新到舊）'],
  ['oldest', '發行日期（舊到新）'],
  ['popular', '銷售量'],
  ['price_asc', '最低價格'],
  ['price_desc', '最高價格'],
]

const UNSUPPORTED_SORTS = ['名稱']

const UNSUPPORTED_FILTERS = []

const store = useGameStore()
const route = useRoute()
const router = useRouter()

const keyword = ref('')

const filters = computed(() => ({
  search: route.query.search ?? '',
  categoryId: route.query.category_id ?? '',
  tagId: route.query.tag_id ?? '',
  sort: route.query.sort ?? 'latest',
}))

const activeChips = computed(() => {
  const chips = []
  if (filters.value.search) chips.push({ key: 'search', label: `"${filters.value.search}"` })
  const category = store.categories.find((c) => String(c.id) === String(filters.value.categoryId))
  if (category) chips.push({ key: 'category_id', label: category.name })
  const tag = store.tags.find((t) => String(t.id) === String(filters.value.tagId))
  if (tag) chips.push({ key: 'tag_id', label: tag.name })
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
  router.push({ name: 'games', query: { ...route.query, ...changes } })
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
              <option v-for="label in UNSUPPORTED_SORTS" :key="label" disabled>
                {{ label }} (need backend)
              </option>
            </select>
          </label>
        </div>

        <div class="count">
          <template v-if="!store.loading && !store.error">
            {{ store.games.length }} 項相符的搜尋結果。目前顯示第 {{ store.games.length ? 1 : 0 }} -
            {{ store.games.length }} 筆結果，共 {{ store.games.length }} 筆
          </template>
        </div>

        <StatusMessage
          :loading="store.loading"
          :error="store.error"
          :empty="!store.loading && !store.error && store.games.length === 0"
          empty-text="找不到符合條件的遊戲"
        />

        <template v-if="!store.loading && !store.error">
          <GameRow v-for="game in store.games" :key="game.id" :game="game" />
        </template>
      </section>

      <aside class="filters">
        <div class="filter">
          <div class="filter-title">依價格縮小範圍 (need backend)</div>
          <div class="slider"><input type="range" disabled aria-label="價格範圍" /><span>任何價格</span></div>
          <label class="check off"><input type="checkbox" disabled /><span class="box" />隱藏免費遊玩項目 (need backend)</label>
        </div>

        <div class="filter">
          <div class="filter-title off">依語言縮小範圍 (need backend)</div>
        </div>

        <div class="filter">
          <div class="filter-title off">依作業系統縮小範圍 (need backend)</div>
        </div>

        <div class="filter">
          <div class="filter-title off">依商家縮小範圍 (need backend)</div>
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

        <div v-for="title in UNSUPPORTED_FILTERS" :key="title" class="filter">
          <div class="filter-title off">{{ title }} (need backend)</div>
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

@media (max-width: 900px) {
  .layout {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
