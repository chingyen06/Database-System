<script setup>
import { Game } from '../../models/Game'
import GameCover from './GameCover.vue'
import GamePrice from './GamePrice.vue'
import PlatformIcons from './PlatformIcons.vue'

defineProps({
  game: { type: Game, required: true },
})
</script>

<template>
  <RouterLink :to="{ name: 'game-detail', params: { id: game.id } }" class="row">
    <div class="cover"><GameCover :name="game.name" :src="game.headerImage" /></div>
    <div class="info">
      <h3>{{ game.name }}</h3>
      <div class="sub">
        <PlatformIcons :platforms="game.platforms" />
      </div>
    </div>
    <div class="date">{{ game.publishDateText }}</div>
    <div class="price"><GamePrice :game="game" plain /></div>
  </RouterLink>
</template>

<style scoped>
.row {
  display: flex;
  align-items: center;
  height: 72px;
  margin-bottom: 2px;
  background: rgba(0, 0, 0, 0.2);
  color: var(--text);
  transition: background 0.15s ease;
}

.row:hover {
  background: #2a475e;
}

.cover {
  flex: 0 0 186px;
  width: 186px;
  height: 70px;
  margin-left: 1px;
  overflow: hidden;
}

.info {
  flex: 1;
  min-width: 0;
  padding: 0 14px;
}

h3 {
  font-size: 16px;
  font-weight: 300;
  color: #c6d4df;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.sub {
  height: 20px;
  margin-top: 4px;
  display: flex;
  align-items: center;
  gap: 8px;
  overflow: hidden;
  white-space: nowrap;
  color: var(--text-dim);
  font-size: 12px;
}

.date {
  flex: 0 0 110px;
  text-align: right;
  color: #6580a5;
  font-size: 12px;
}

.price {
  flex: 0 0 120px;
  text-align: right;
  padding-right: 12px;
}

@media (max-width: 700px) {
  .cover {
    flex-basis: 110px;
    width: 110px;
  }

  .date {
    display: none;
  }

  .price {
    flex-basis: auto;
  }
}
</style>
