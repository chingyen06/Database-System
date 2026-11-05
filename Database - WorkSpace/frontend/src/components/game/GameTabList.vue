<script setup>
import { computed, ref } from 'vue'
import GameCover from './GameCover.vue'
import GamePrice from './GamePrice.vue'
import TagChips from './TagChips.vue'

const props = defineProps({
  latest: { type: Array, required: true },
  popular: { type: Array, required: true },
})

const TABS = [
  { key: 'latest', label: '熱門新品', backend: true, sort: 'latest' },
  { key: 'popular', label: '暢銷遊戲', backend: true, sort: 'popular' },
  { key: 'upcoming', label: '熱門即將發行', backend: false },
  { key: 'free', label: '話題免費商品', backend: false },
]

const active = ref('latest')
const hovered = ref(null)

const tab = computed(() => TABS.find((t) => t.key === active.value))
const games = computed(() => (active.value === 'popular' ? props.popular : props.latest))
const preview = computed(() => hovered.value ?? games.value[0] ?? null)
</script>

<template>
  <div class="tab-list">
    <div class="tabs">
      <button
        v-for="t in TABS"
        :key="t.key"
        type="button"
        class="tab"
        :class="{ active: active === t.key, disabled: !t.backend }"
        :disabled="!t.backend"
        @click="active = t.key"
      >
        {{ t.label }}<small v-if="!t.backend"> (need backend)</small>
      </button>
    </div>

    <div class="body">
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

    <div class="more">
      查看更多：
      <RouterLink :to="{ name: 'games', query: { sort: 'latest' } }">熱門新品</RouterLink>
      或
      <RouterLink :to="{ name: 'games', query: { sort: tab.sort ?? 'latest' } }">所有新品</RouterLink>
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

.tab.disabled {
  cursor: default;
  opacity: 0.7;
}

.tab small {
  font-size: 10px;
}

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
