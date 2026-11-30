<script setup>
import { computed, ref, watch } from 'vue'
import { GameRepository } from '../../api/GameRepository'
import StatusMessage from '../common/StatusMessage.vue'
import GameCover from './GameCover.vue'
import GamePrice from './GamePrice.vue'
import TagChips from './TagChips.vue'

const props = defineProps({
  latest: { type: Array, required: true },
  popular: { type: Array, required: true },
})

const TABS = [
  { key: 'latest', label: '熱門新品', query: { sort: 'latest' } },
  { key: 'popular', label: '暢銷遊戲', query: { sort: 'popular' } },
  {
    key: 'upcoming',
    label: '即將發行',
    query: { release: 'upcoming' },
    emptyText: '目前沒有即將發行的遊戲',
    moreLabel: '所有即將發行',
  },
  {
    key: 'free',
    label: '話題免費商品',
    query: { max_price: 0, sort: 'popular' },
    emptyText: '目前沒有免費遊戲',
    moreLabel: '所有免費商品',
  },
]

const repository = new GameRepository()
const active = ref('latest')
const hovered = ref(null)
const queriedGames = ref([])
const loading = ref(false)
const error = ref('')
const refresh = ref(0)

const tab = computed(() => TABS.find((t) => t.key === active.value))
const games = computed(() => {
  if (tab.value.emptyText) return queriedGames.value
  return active.value === 'popular' ? props.popular : props.latest
})
const preview = computed(() => hovered.value ?? games.value[0] ?? null)

watch([tab, refresh], async ([selected], _, onCleanup) => {
  hovered.value = null
  queriedGames.value = []
  error.value = ''
  loading.value = Boolean(selected.emptyText)
  if (!selected.emptyText) return

  const request = new AbortController()
  onCleanup(() => request.abort())
  const { max_price: maxPrice, ...filters } = selected.query
  try {
    const result = await repository.getPage({ ...filters, maxPrice, perPage: 8 }, request.signal)
    if (!request.signal.aborted) queriedGames.value = result.games
  } catch {
    if (!request.signal.aborted) error.value = `無法載入「${selected.label}」。`
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
})
</script>

<template>
  <div class="tab-list">
    <div class="tabs">
      <button
        v-for="t in TABS"
        :key="t.key"
        type="button"
        class="tab"
        :class="{ active: active === t.key }"
        :aria-pressed="active === t.key"
        @click="active = t.key"
      >
        {{ t.label }}
      </button>
    </div>

    <StatusMessage
      v-if="tab.emptyText && !games.length"
      :loading="loading"
      :error="error"
      empty
      :empty-text="tab.emptyText"
    />
    <div v-else class="body">
      <ul class="list">
        <li v-for="game in games" :key="game.id" @mouseenter="hovered = game">
          <RouterLink :to="{ name: 'game-detail', params: { id: game.id } }" class="item">
            <div class="thumb"><GameCover :name="game.name" :src="game.headerImage" /></div>
            <div class="meta">
              <div class="title">{{ game.name }}</div>
              <div class="tags">{{ game.tagNames.join(', ') }}</div>
              <div class="date">發行於: {{ game.publishDateText }}</div>
            </div>
            <GamePrice :game="game" class="price" />
          </RouterLink>
        </li>
      </ul>

      <aside v-if="preview" class="preview">
        <h3>{{ preview.name }}</h3>
        
        <TagChips :tags="preview.tagNames" />
        <div class="shot"><GameCover :name="preview.name" :src="preview.headerImage" /></div>
      </aside>
    </div>

    <button v-if="error" class="tab retry" type="button" @click="refresh += 1">重新載入</button>
    <div class="more">
      查看更多：
      <RouterLink :to="{ name: 'games', query: { sort: 'latest' } }">熱門新品</RouterLink>
      或
      <RouterLink :to="{ name: 'games', query: tab.query }">{{ tab.moreLabel ?? '所有新品' }}</RouterLink>
    </div>
  </div>
</template>

<style scoped>
.tabs {
  display: flex;
  gap: 4px;
  margin-bottom: 4px;
}

.tab {
  padding: 0 14px;
  line-height: 28px;
  border: 0;
  background: rgba(255, 255, 255, 0.08);
  color: #8f98a0;
  font: inherit;
  font-size: 13px;
  cursor: pointer;
}

.tab.active {
  background: rgba(103, 193, 245, 0.25);
  color: #fff;
}

.retry { margin-top: 8px; }

.body {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 320px;
  gap: 8px;
  padding: 8px;
  background: rgba(0, 0, 0, 0.2);
}

.list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.item {
  display: flex;
  align-items: center;
  gap: 12px;
  height: 62px;
  margin-bottom: 4px;
  background: rgba(255, 255, 255, 0.05);
  color: var(--text);
}

.item:hover {
  background: #2a475e;
}

.thumb {
  flex: 0 0 120px;
  height: 100%;
}

.meta {
  flex: 1;
  min-width: 0;
  font-size: 12px;
}

.title {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #fff;
  font-size: 14px;
}

.tags,
.date {
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #8f98a0;
}

.price {
  padding-right: 10px;
}

.preview {
  padding: 12px;
  background: rgba(0, 0, 0, 0.25);
}

.preview h3 {
  margin-bottom: 4px;
  font-size: 18px;
}

.review {
  margin: 0 0 8px;
  color: #8f98a0;
  font-size: 12px;
}

.shot {
  margin-top: 10px;
  aspect-ratio: 460 / 215;
}

.more {
  display: flex;
  justify-content: flex-end;
  align-items: center;
  gap: 6px;
  margin-top: 8px;
  color: #8f98a0;
  font-size: 12px;
}

.more a {
  padding: 0 12px;
  line-height: 24px;
  background: #dcdedf;
  color: #000;
  font-size: 13px;
  font-weight: 500;
}

@media (max-width: 900px) {
  .body {
    grid-template-columns: minmax(0, 1fr);
  }

  .preview {
    display: none;
  }
}
</style>
