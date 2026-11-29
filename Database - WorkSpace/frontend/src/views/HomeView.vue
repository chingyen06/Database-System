<script setup>
import { computed, onMounted, ref } from 'vue'
import { useGameStore } from '../stores/gameStore'
import FeaturedCarousel from '../components/game/FeaturedCarousel.vue'
import GameCard from '../components/game/GameCard.vue'
import GameTabList from '../components/game/GameTabList.vue'
import StatusMessage from '../components/common/StatusMessage.vue'

const store = useGameStore()

const priceLimit = ref(300)
const cheapGames = computed(() => store.gamesAtMost(priceLimit.value))
const tagSections = computed(() =>
  store.tags.slice(0, 4).map((tag) => ({
    tag,
    games: store.catalog.filter((g) => g.tags.some((t) => t.id === tag.id)).slice(0, 4),
  })),
)

onMounted(() => store.fetchCatalog())
</script>

<template>
  <div class="page">
    <StatusMessage
      :loading="store.loading"
      :error="store.error"
      :empty="store.catalog.length === 0"
      empty-text="目前沒有已發行的遊戲"
    />

    <template v-if="!store.loading && !store.error && store.catalog.length">
      <div class="section-head">
        <h2 class="section-title">精選與推薦</h2>
      </div>
      <FeaturedCarousel :games="store.featured" />

      <div class="section-head spaced">
        <h2 class="section-title">為您推薦 (need backend)</h2>
      </div>
      <p class="note">依使用者偏好、遊戲分類、價格提供推薦，需登入後由後端產生。</p>

      <div class="tag-grid">
        <section v-for="section in tagSections" :key="section.tag.id" class="tag-section">
          <h2 class="section-title">{{ section.tag.name }} 遊戲</h2>
          <p class="tag-sub">精選標籤</p>
          <div class="tag-games">
            <div class="tag-cards">
              <GameCard v-for="game in section.games" :key="game.id" :game="game" />
            </div>
            <div class="tag-more">
              <RouterLink :to="{ name: 'games', query: { tag_id: section.tag.id } }">查看更多</RouterLink>
            </div>
          </div>
        </section>
      </div>
    </template>

    <GameTabList
      v-if="!store.loading && !store.error"
      :latest="store.latest"
      :popular="store.popular"
      class="tab-section"
    />

    <template v-if="!store.loading && !store.error && store.catalog.length">
      <h2 class="section-title browse">依類別瀏覽</h2>
      <div class="categories">
        <RouterLink
          v-for="category in store.categories"
          :key="category.id"
          :to="{ name: 'games', query: { category_id: category.id } }"
          class="category"
        >
          {{ category.name }}
        </RouterLink>
      </div>

      <div class="price-tabs">
        <button
          v-for="limit in [300, 150]"
          :key="limit"
          type="button"
          :class="{ active: priceLimit === limit }"
          @click="priceLimit = limit"
        >
          NT$ {{ limit }} 以下
        </button>
        <RouterLink class="price-more" :to="{ name: 'games', query: { max_price: priceLimit } }">
          查看更多
        </RouterLink>
      </div>
      <div v-if="cheapGames.length" class="grid">
        <GameCard v-for="game in cheapGames" :key="game.id" :game="game" />
      </div>
      <p v-else class="note">目前沒有 NT$ {{ priceLimit }} 以下的遊戲。</p>
    </template>
  </div>
</template>

<style scoped>
.section-head {
  display: flex;
  align-items: flex-start;
}

.section-head.spaced {
  margin-top: 32px;
}

.section-head .section-title {
  flex: 1;
  margin-right: 12px;
}

.pill {
  padding: 0 12px;
  line-height: 24px;
  background: #dcdedf;
  color: #000;
  font-size: 13px;
  font-weight: 500;
}

.pill.gift {
  width: 156px;
  padding: 0;
  line-height: 30px;
  text-align: center;
  background: linear-gradient(to right, #09141b, #319ddd);
  color: #fff;
  font-size: 12px;
  font-weight: 400;
}

.note {
  margin: 4px 0 0;
  padding: 18px 16px;
  background: linear-gradient(0deg, rgba(31, 49, 74, 0.45) 5%, rgba(33, 54, 77, 0.65) 20%);
  color: #8f98a0;
  font-size: 12px;
}

.discover {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-top: 32px;
  padding: 28px 36px;
  background: linear-gradient(to right, rgba(110, 90, 160, 0.5), rgba(30, 50, 80, 0.4));
}

.discover h3 {
  font-size: 22px;
}

.discover p {
  margin: 6px 0 0;
  color: #b8c0c8;
}

.login {
  padding: 0 20px;
  line-height: 30px;
  background: #1a9fff;
  color: #fff;
}

.tag-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 28px 24px;
  margin-top: 32px;
}

.tag-section .section-title {
  margin: 0;
  font-size: 16px;
}

.tag-sub {
  margin: 0 0 8px;
  color: #8f98a0;
  font-size: 13px;
}

.tag-games {
  padding: 12px;
  background: rgba(0, 0, 0, 0.2);
}

.tag-cards {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 8px;
}

.tag-more {
  margin-top: 10px;
  text-align: right;
}

.tag-more a {
  padding: 0 12px;
  line-height: 24px;
  background: #dcdedf;
  color: #000;
  font-size: 13px;
  font-weight: 500;
}

.tab-section {
  margin-top: 32px;
}

.browse {
  margin-top: 32px;
}

.categories {
  display: grid;
  grid-template-columns: repeat(4, minmax(0, 1fr));
  gap: 8px;
}

.category {
  padding: 18px 12px;
  background: linear-gradient(135deg, #3b6e8c, #1b3b52);
  color: var(--text-bright);
  text-align: center;
  font-size: 15px;
}

.category:hover {
  background: linear-gradient(135deg, #4d8db3, #2a5876);
}

.price-tabs {
  display: flex;
  gap: 4px;
  margin: 32px 0 8px;
}

.price-tabs button {
  padding: 0 14px;
  line-height: 28px;
  border: 0;
  background: rgba(255, 255, 255, 0.08);
  color: #8f98a0;
  font: inherit;
  font-size: 13px;
  cursor: pointer;
}

.price-tabs button.active {
  background: rgba(103, 193, 245, 0.25);
  color: #fff;
}

.price-more {
  margin-left: auto;
  color: var(--accent);
  font-size: 12px;
  line-height: 28px;
}

.grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

@media (max-width: 900px) {
  .tag-grid {
    grid-template-columns: minmax(0, 1fr);
  }

  .categories {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }

  .grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}
</style>
