<script setup>
import { Game } from '../../models/Game'
import GameCover from './GameCover.vue'
import GamePrice from './GamePrice.vue'

defineProps({
  game: { type: Game, required: true },
})
</script>

<template>
  <RouterLink :to="{ name: 'game-detail', params: { id: game.id } }" class="card">
    <GameCover :name="game.name" :src="game.headerImage" />
    <span v-if="game.categoryName" class="label">{{ game.categoryName }}</span>
    <GamePrice :game="game" class="price" />
  </RouterLink>
</template>

<style scoped>
.card {
  position: relative;
  display: block;
  aspect-ratio: 616 / 353;
  background: rgba(0, 0, 0, 0.2);
  overflow: hidden;
}

.label {
  position: absolute;
  top: 12px;
  left: 12px;
  max-width: calc(100% - 24px);
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  padding: 0 8px;
  line-height: 22px;
  background: rgba(14, 25, 36, 0.8);
  color: var(--text-bright);
  font-size: 12px;
}

.price {
  position: absolute;
  right: 12px;
  bottom: 12px;
}
</style>
