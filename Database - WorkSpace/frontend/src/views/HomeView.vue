<script setup>
import { onMounted } from 'vue'
import { useGameStore } from '../stores/gameStore'
import FeaturedCarousel from '../components/game/FeaturedCarousel.vue'
import GameCard from '../components/game/GameCard.vue'
import StatusMessage from '../components/common/StatusMessage.vue'

const store = useGameStore()

onMounted(() => store.fetchGames())
</script>

<template>
  <div class="page">
    <StatusMessage
      :loading="store.loading"
      :error="store.error"
      :empty="store.games.length === 0"
      empty-text="目前沒有遊戲資料"
    />

    <template v-if="!store.loading && !store.error && store.games.length">
      <h2 class="section-title">精選與推薦</h2>
      <FeaturedCarousel :games="store.featured" />

      <div class="section-head">
        <h2 class="section-title">最新發售</h2>
        <RouterLink to="/games">查看更多</RouterLink>
      </div>
      <div class="grid">
        <GameCard v-for="game in store.latest" :key="game.id" :game="game" />
      </div>
    </template>
  </div>
</template>

<style scoped>
.section-head {
  display: flex;
  align-items: flex-start;
  margin-top: 28px;
}

.section-head .section-title {
  flex: 1;
  margin-right: 12px;
}

.section-head a {
  padding: 0 12px;
  line-height: 24px;
  background: rgba(255, 255, 255, 0.12);
  color: var(--text);
  font-size: 12px;
}

.section-head a:hover {
  background: rgba(255, 255, 255, 0.25);
  color: var(--text-bright);
}

.grid {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 16px;
}

@media (max-width: 800px) {
  .grid {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
}

@media (max-width: 500px) {
  .grid {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
