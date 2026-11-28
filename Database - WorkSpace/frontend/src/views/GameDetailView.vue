<script setup>
import { computed, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { LibraryRepository } from '../api/LibraryRepository'
import { STORE_STATUS_LABELS } from '../models/Game'
import { ShopRepository } from '../api/ShopRepository'
import { useGameStore } from '../stores/gameStore'
import { shopErrorMessage, useShopStore } from '../stores/shopStore'
import MediaGallery from '../components/game/MediaGallery.vue'
import GameCover from '../components/game/GameCover.vue'
import PlatformIcons from '../components/game/PlatformIcons.vue'
import TagChips from '../components/game/TagChips.vue'
import ReviewSection from '../components/game/ReviewSection.vue'
import StatusMessage from '../components/common/StatusMessage.vue'

const props = defineProps({
  id: { type: String, required: true },
})

const store = useGameStore()
const shop = useShopStore()
const router = useRouter()
const shopRepository = new ShopRepository()
const libraryRepository = new LibraryRepository()
const owned = ref(false)
const addingToCart = ref(false)
const cartError = ref('')

const selectedPlatform = ref('')

const groups = computed(() => store.current?.requirementGroups ?? [])
const activeGroup = computed(
  () => groups.value.find((group) => group.platform === selectedPlatform.value) ?? groups.value[0],
)

watch(
  () => props.id,
  (id) => {
    cartError.value = ''
    store.fetchGame(id)
  },
  { immediate: true },
)
watch(
  [() => props.id, () => shop.playerId, () => shop.token],
  async ([id, playerId, token], _, onCleanup) => {
    owned.value = false
    if (!playerId || !token) return
    const request = new AbortController()
    onCleanup(() => request.abort())
    try {
      const ids = await shop.run((session) =>
        libraryRepository.getOwnedIds(session, playerId, request.signal),
      )
      if (!request.signal.aborted) owned.value = ids.has(Number(id))
    } catch {
      if (!request.signal.aborted) owned.value = false
    }
  },
  { immediate: true },
)
watch(
  () => store.current,
  () => {
    selectedPlatform.value = groups.value[0]?.platform ?? ''
  },
)

async function addToCart() {
  const gameId = props.id
  if (!shop.token) {
    await router.push({ name: 'cart', query: { game: gameId } })
    return
  }

  addingToCart.value = true
  cartError.value = ''
  try {
    await shop.run((token) => shopRepository.updateCart(token, gameId, 'PUT'))
    await router.push({ name: 'cart' })
  } catch (failure) {
    if (failure.status === 401) {
      await router.push({ name: 'cart', query: { game: gameId } })
    } else {
      cartError.value = shopErrorMessage(failure, '無法加入購物車。')
    }
  } finally {
    addingToCart.value = false
  }
}
</script>

<template>
  <div class="page wide">
    <nav class="breadcrumb">
      <RouterLink to="/games">所有遊戲</RouterLink>
      <template v-if="store.current">
        <span>&gt;</span>
        <RouterLink
          v-if="store.current.category"
          :to="{ name: 'games', query: { category_id: store.current.category.id } }"
        >
          {{ store.current.categoryName }} 遊戲
        </RouterLink>
        <span>&gt;</span>
        <span>{{ store.current.name }}</span>
      </template>
    </nav>

    <StatusMessage :loading="store.loading" :error="store.error" />

    <template v-if="!store.loading && !store.error && store.current">
      <div class="title-row">
        <h1>{{ store.current.name }}</h1>
      </div>

      <div class="top">
        <MediaGallery :media="store.current.gallery" :name="store.current.name" />

        <aside class="summary">
          <div class="header-img">
            <GameCover :name="store.current.name" :src="store.current.headerImage" />
          </div>
          <p class="snippet">{{ store.current.shortDescription(150) }}</p>

          <dl class="details">
            <dt>發行日期：</dt><dd>{{ store.current.publishDateText }}</dd>
            <dt>商家：</dt><dd>
              <RouterLink
                v-if="store.current.merchant"
                :to="{ name: 'merchant', params: { id: store.current.merchant.id } }"
                >{{ store.current.merchantName }}</RouterLink
              >
              <template v-else>尚未提供</template>
            </dd>
          </dl>

          <div v-if="store.current.tagNames.length" class="tags">
            <div class="tags-label">使用者為此產品所選用的熱門標籤：</div>
            <TagChips :tags="store.current.tagNames" />
          </div>
        </aside>
      </div>

      <div class="buy">
        <PlatformIcons :platforms="store.current.platforms" class="buy-icons" />
        <h2>購買 {{ store.current.name }}</h2>
        <div class="buy-row">
          <span class="buy-platforms" />
          <span class="buy-price">{{ store.current.priceText }}</span>
          <RouterLink v-if="owned" class="buy-btn owned" :to="{ name: 'library' }">
            已在遊戲庫中
          </RouterLink>
          <span v-else-if="!store.current.isPurchasable">
            {{ STORE_STATUS_LABELS[store.current.storeStatus] }}
          </span>
          <button v-else class="buy-btn" type="button" :disabled="addingToCart" @click="addToCart">
            {{ addingToCart ? '加入中…' : '加入購物車' }}
          </button>
        </div>
        <p v-if="cartError" class="buy-error" role="alert">{{ cartError }}</p>
      </div>

      <section class="strip">
        <h3>評論</h3>
        <a href="#reviews" class="strip-link">查看顧客評論</a>
      </section>

      <div class="body">
        <div class="main">
          <section class="block">
            <h2 class="section-title ruled">關於此遊戲</h2>
            <p class="about">{{ store.current.description || '暫無遊戲介紹' }}</p>
          </section>

          <section class="block">
            <h2 class="section-title ruled">成人內容說明</h2>
            <p class="about">年齡分級：{{ store.current.ageRate || '—' }}</p>
          </section>

          <section v-if="groups.length" class="block">
            <h2 class="section-title ruled">系統需求</h2>
            <div class="tabs">
              <button
                v-for="group in groups"
                :key="group.platform"
                class="tab"
                :class="{ active: group.platform === activeGroup.platform }"
                @click="selectedPlatform = group.platform"
              >
                {{ group.platform }}
              </button>
            </div>
            <div class="req-grid">
              <div
                v-for="[label, req] in [
                  ['最低配備', activeGroup.minimum],
                  ['建議配備', activeGroup.recommended],
                ]"
                :key="label"
                class="req"
              >
                <strong>{{ label }}:</strong>
                <ul v-if="req">
                  <li v-for="[name, value] in req.rows" :key="name">
                    <strong>{{ name }}:</strong> {{ value }}
                  </li>
                </ul>
                <p v-else class="req-empty">未提供</p>
              </div>
            </div>
          </section>

          <div id="reviews" class="block">
            <ReviewSection :game-id="store.current.id" :game-name="store.current.name" />
          </div>
        </div>

        <aside class="side">
          <div v-if="store.current.languages.length" class="panel">
            <div class="panel-title">語言：</div>
            <ul class="lang-list">
              <li v-for="lang in store.current.languageNames" :key="lang">{{ lang }}</li>
            </ul>
          </div>

          <div class="panel">
            <div class="panel-title">版本資訊</div>
            <dl class="details">
              <dt>版本：</dt><dd>{{ store.current.version || '—' }}</dd>
              <dt>最後更新：</dt><dd>{{ store.current.lastUpdateText }}</dd>
              <dt>銷售量：</dt><dd>{{ store.current.sellNum.toLocaleString() }}</dd>
            </dl>
          </div>

        </aside>
      </div>
    </template>
  </div>
</template>

<style scoped>
.buy {
  position: relative;
}

.buy-icons {
  position: absolute;
  top: 14px;
  right: 14px;
}

.breadcrumb {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  font-size: 12px;
  color: #56707f;
}

.breadcrumb a {
  color: #56707f;
}

.breadcrumb a:hover {
  color: var(--text-bright);
}

.title-row {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 14px;
}

h1 {
  font-size: 26px;
  line-height: 32px;
}

.top {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 375px;
  gap: 40px;
  padding-left: 5px;
  margin-bottom: 28px;
  align-items: start;
}

.summary {
  min-width: 0;
}

.header-img {
  aspect-ratio: 460 / 215;
}

.snippet {
  margin: 10px 0 14px;
  font-size: 14px;
  line-height: 1.4;
  overflow-wrap: anywhere;
}

.details {
  margin: 0 0 10px;
  display: grid;
  grid-template-columns: 94px minmax(0, 1fr);
  row-gap: 6px;
  font-size: 12px;
}

.details dt {
  color: #798a95;
  font-size: 11px;
  line-height: 18px;
}

.details dd {
  margin: 0;
  color: var(--text-dim);
  line-height: 18px;
  overflow-wrap: anywhere;
}

.details dd.muted {
  color: #56707f;
}

.tags-label {
  margin-bottom: 6px;
  font-size: 12px;
  color: #556772;
}

.buy {
  margin-bottom: 20px;
  padding: 16px 16px 20px;
  background: linear-gradient(-60deg, rgba(226, 244, 255, 0.3) 5%, rgba(84, 107, 115, 0.3) 95%);
}

.buy h2 {
  margin-bottom: 14px;
  font-size: 21px;
  font-weight: 400;
}

.buy-row {
  display: flex;
  align-items: center;
  gap: 12px;
}

.buy-platforms {
  flex: 1;
  color: #8f98a0;
  font-size: 12px;
}

.buy-price {
  padding: 0 12px;
  line-height: 32px;
  background: #000;
  color: #fff;
  font-size: 14px;
}

.buy-btn {
  padding: 0 14px;
  line-height: 32px;
  border: 0;
  border-radius: 2px;
  background: linear-gradient(to right, #75b022 5%, #588a1b 95%);
  color: #d2efa9;
  font-size: 12px;
  text-decoration: none;
}

.buy-btn:not(:disabled):hover {
  color: var(--text-bright);
}

.buy-btn:disabled {
  cursor: default;
  opacity: 0.55;
}

.buy-error {
  margin: 8px 0 0;
  text-align: right;
  color: #f3a6a6;
}

.strip {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 8px;
  padding: 10px 16px;
  background: rgba(0, 0, 0, 0.2);
}

.strip h3 {
  color: #8f98a0;
  font-size: 13px;
}

.body {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 375px;
  gap: 40px;
  padding-left: 5px;
  margin-top: 20px;
  align-items: start;
}

.main {
  min-width: 0;
}

.block {
  margin-bottom: 28px;
}

.panel {
  margin-bottom: 8px;
  padding: 10px 12px;
  background: rgba(0, 0, 0, 0.2);
}

.panel-title {
  margin-bottom: 6px;
  font-size: 12px;
  color: #798a95;
}

.lang-list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.lang-list li {
  padding: 3px 0;
  font-size: 12px;
  border-top: 1px solid rgba(255, 255, 255, 0.06);
}

.lang-list li:first-child {
  border-top: 0;
}

.about {
  margin: 0;
  font-size: 14px;
  line-height: 1.5;
  white-space: pre-line;
  overflow-wrap: anywhere;
}

.req-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.tabs {
  display: flex;
  gap: 2px;
  margin-bottom: 12px;
}

.tab {
  padding: 0 14px;
  line-height: 28px;
  border: 0;
  background: rgba(255, 255, 255, 0.08);
  color: var(--text-dim);
  font-size: 12px;
  cursor: pointer;
}

.tab:hover {
  color: var(--text-bright);
}

.tab.active {
  background: rgba(103, 193, 245, 0.25);
  color: var(--text-bright);
}

.req-empty {
  margin: 4px 0 0;
  font-size: 12px;
  color: #acb2b8;
}

.req strong {
  font-weight: normal;
  color: #bcc6cd;
}

.req ul {
  margin: 4px 0 0;
  padding: 0;
  list-style: none;
}

.req li {
  line-height: 18px;
  font-size: 12px;
  color: #acb2b8;
}

@media (max-width: 1000px) {
  .top,
  .body {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
