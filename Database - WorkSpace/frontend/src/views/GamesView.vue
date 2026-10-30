<script setup>
import { onMounted } from 'vue'
import { useGameStore } from '../stores/gameStore'
import GameRow from '../components/game/GameRow.vue'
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
      <div class="count">共 {{ store.games.length }} 項遊戲</div>
      <GameRow v-for="game in store.games" :key="game.id" :game="game" />
    </template>
  </div>
</template>

<style scoped>
.count {
  margin-bottom: 4px;
  padding: 0 12px;
  line-height: 32px;
  background: rgba(0, 0, 0, 0.2);
  color: var(--text);
  font-size: 12px;
}
</style>
