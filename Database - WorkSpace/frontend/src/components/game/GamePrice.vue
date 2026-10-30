<script setup>
import { Game } from '../../models/Game'

defineProps({
  game: { type: Game, required: true },
  plain: Boolean,
})
</script>

<template>
  <span class="price" :class="{ plain }">{{ game.priceText }}</span>
</template>

<style scoped>
.price {
  display: inline-block;
  padding: 0 12px;
  line-height: 28px;
  background: rgba(0, 0, 0, 0.4);
  color: var(--text-bright);
  font-size: 13px;
  white-space: nowrap;
}

.price.plain {
  padding: 0;
  line-height: normal;
  background: none;
  color: var(--text);
  font-size: 12px;
}
</style>
