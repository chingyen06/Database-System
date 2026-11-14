<script setup>
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useGameStore } from '../../stores/gameStore'
import NavItem from '../common/NavItem.vue'
import {
  BROWSE_MENU,
  RECOMMEND_MENU,
  HARDWARE_MENU,
  SPECIAL_MENU,
} from '../../config/storeNav'

const TABS = ['瀏覽', '推薦', '類別', '硬體', '特殊欄位']

const store = useGameStore()
const route = useRoute()
const router = useRouter()

const open = ref('')
const keyword = ref(route.name === 'games' ? (route.query.search ?? '') : '')

function close() {
  open.value = ''
}

function submit() {
  close()
  router.push({ name: 'games', query: { search: keyword.value.trim() || undefined } })
}
</script>

<template>
  <div class="store-nav" @mouseleave="close">
    <div class="bar">
      <nav class="tabs">
        <button
          v-for="tab in TABS"
          :key="tab"
          type="button"
          class="tab"
          :class="{ active: open === tab }"
          @mouseenter="open = tab"
          @click="open = open === tab ? '' : tab"
        >
          {{ tab }} <span class="caret">▾</span>
        </button>
      </nav>

      <form class="search" role="search" @submit.prevent="submit">
        <input v-model="keyword" type="search" placeholder="搜尋商店" aria-label="搜尋商店" />
        <button type="submit" aria-label="搜尋">
          <svg viewBox="0 0 24 24" aria-hidden="true">
            <circle cx="10" cy="10" r="6" />
            <path d="M15 15l6 6" />
          </svg>
        </button>
      </form>
    </div>

    <div v-if="open" class="mega" @click="close">
      <div class="mega-inner">
        <template v-if="open === '瀏覽'">
          <ul class="col list">
            <li v-for="item in BROWSE_MENU.list" :key="item.label"><NavItem :item="item" /></li>
          </ul>
          <div class="tiles two">
            <template v-for="tile in BROWSE_MENU.tiles" :key="tile.label">
              <RouterLink v-if="tile.backend" :to="tile.to" class="tile">
                <span class="tile-label">{{ tile.label }}</span>
              </RouterLink>
              <span v-else class="tile disabled">
                <span class="tile-label">{{ tile.label }}<small> (need backend)</small></span>
              </span>
            </template>
          </div>
          <div class="col side">
            <div class="head">熱門目標位置</div>
            <NavItem v-for="item in BROWSE_MENU.destinations" :key="item.label" :item="item" />
          </div>
          <div class="col side">
            <div class="head">我的帳戶</div>
            <NavItem v-for="item in BROWSE_MENU.account" :key="item.label" :item="item" />
          </div>
        </template>

        <template v-else-if="open === '推薦'">
          <div class="col rank">
            <div class="head">暢銷排行</div>
            <RouterLink
              v-for="game in store.featured.slice(0, 3)"
              :key="game.id"
              :to="{ name: 'game-detail', params: { id: game.id } }"
              class="rank-item"
            >
              <img :src="game.headerImage" alt="" />
              <span>
                <strong>{{ game.name }}</strong>
                <small>{{ game.priceText }}</small>
              </span>
            </RouterLink>
          </div>
          <div class="col side">
            <NavItem v-for="item in RECOMMEND_MENU" :key="item.label" :item="item" />
          </div>
        </template>

        <template v-else-if="open === '類別'">
          <div class="col wide">
            <div class="head">所有類型與主題</div>
            <div class="grid">
              <RouterLink
                v-for="category in store.categories"
                :key="`c${category.id}`"
                :to="{ name: 'games', query: { category_id: category.id } }"
              >
                {{ category.name }}
              </RouterLink>
              <RouterLink
                v-for="tag in store.tags"
                :key="`t${tag.id}`"
                :to="{ name: 'games', query: { tag_id: tag.id } }"
              >
                {{ tag.name }}
              </RouterLink>
            </div>
          </div>
        </template>

        <template v-else-if="open === '硬體'">
          <div class="col wide">
            <div class="head">硬體</div>
            <div class="grid">
              <NavItem v-for="item in HARDWARE_MENU" :key="item.label" :item="item" />
            </div>
          </div>
        </template>

        <template v-else-if="open === '特殊欄位'">
          <div class="col wide">
            <div class="head">特殊欄位</div>
            <div class="grid">
              <NavItem v-for="item in SPECIAL_MENU" :key="item.label" :item="item" />
            </div>
          </div>
        </template>
      </div>
    </div>
  </div>
</template>

<style scoped>
.store-nav {
  position: relative;
  z-index: 30;
  background: transparent;
}

.bar {
  width: min(var(--content-width), 100% - 32px);
  margin: 0 auto;
  height: 46px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}

.tabs {
  display: flex;
  height: 100%;
}

.tab {
  padding: 0 10px;
  border: 0;
  border-bottom: 2px solid transparent;
  background: none;
  color: #fff;
  font: inherit;
  font-size: 13px;
  cursor: pointer;
}

.tab.active {
  color: #67c1f5;
  border-bottom-color: #67c1f5;
}

.caret {
  font-size: 9px;
}

.search {
  display: flex;
  width: 446px;
  height: 34px;
}

.search input {
  flex: 1;
  min-width: 0;
  padding: 0 8px;
  border: 0;
  border-radius: 3px 0 0 3px;
  background: #316282;
  color: #fff;
  font-size: 12px;
  outline: none;
}

.search input::placeholder {
  color: #a9c3d6;
  font-style: italic;
}

.search button {
  width: 32px;
  padding: 0;
  border: 0;
  border-radius: 0 3px 3px 0;
  background: #67c1f5;
  cursor: pointer;
}

.search svg {
  width: 16px;
  height: 16px;
  fill: none;
  stroke: #fff;
  stroke-width: 2.5;
}

.mega {
  position: absolute;
  top: 100%;
  left: 0;
  right: 0;
  background: rgba(23, 32, 45, 0.98);
  border-top: 1px solid rgba(255, 255, 255, 0.06);
  box-shadow: 0 12px 24px rgba(0, 0, 0, 0.6);
}

.mega-inner {
  max-width: var(--content-width);
  margin: 0 auto;
  padding: 18px 16px 22px;
  display: flex;
  gap: 24px;
  color: #dcdedf;
  font-size: 12px;
}

.head {
  margin-bottom: 8px;
  color: #8f98a0;
  font-size: 11px;
}

.head.spaced {
  margin-top: 16px;
}

.list {
  flex: 0 0 190px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.list li {
  padding: 8px 12px;
  border-bottom: 1px solid rgba(255, 255, 255, 0.08);
  font-size: 13px;
}

.col.side {
  display: flex;
  flex-direction: column;
  gap: 10px;
  flex: 0 0 150px;
}

.col.wide {
  flex: 1;
}

.col a,
.col.side :deep(.nav-item),
.list :deep(.nav-item) {
  color: #dcdedf;
}

.col a:hover,
.list :deep(a.nav-item):hover,
.side :deep(a.nav-item):hover {
  color: #fff;
}

.grid {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 10px 20px;
}

.tiles.two {
  flex: 1;
  display: grid;
  grid-template-rows: 1fr 1fr;
  gap: 8px;
}

.tile {
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 3px;
  background: linear-gradient(135deg, #8a3bb5, #3b6edb);
}

.tile.disabled {
  background: linear-gradient(135deg, #2a8f86, #1e6f9e);
}

.tile-label {
  padding: 8px 16px;
  background: #fff;
  color: #171d25;
  font-weight: bold;
  font-size: 13px;
}

.tile-label small {
  color: #6b7580;
  font-weight: normal;
}

.rank {
  flex: 0 0 290px;
}

.rank-item {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 6px;
  background: rgba(255, 255, 255, 0.08);
}

.rank-item img {
  width: 116px;
  height: 44px;
  object-fit: cover;
}

.rank-item strong {
  display: block;
  font-size: 12px;
  color: #fff;
}

.rank-item small {
  color: #8f98a0;
}

@media (max-width: 900px) {
  .search {
    width: 180px;
  }

  .mega-inner {
    flex-wrap: wrap;
  }
}
</style>
