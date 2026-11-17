<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import GameCover from './GameCover.vue'
import GamePrice from './GamePrice.vue'
import TagChips from './TagChips.vue'

const props = defineProps({
  games: { type: Array, required: true },
})

const AUTO_MS = 6000
const index = ref(0)
let timer = null

const current = computed(() => props.games[index.value] ?? props.games[0])

function go(i) {
  const total = props.games.length
  index.value = (i + total) % total
  restart()
}

function restart() {
  clearInterval(timer)
  if (props.games.length > 1) timer = setInterval(() => go(index.value + 1), AUTO_MS)
}

onMounted(restart)
onBeforeUnmount(() => clearInterval(timer))
</script>

<template>
  <div v-if="current" class="carousel">
    <button v-if="games.length > 1" class="arrow left" aria-label="上一個" @click="go(index - 1)">
      <svg viewBox="0 0 24 48" aria-hidden="true"><path d="M20 4 4 24l16 20" /></svg>
    </button>
    <button v-if="games.length > 1" class="arrow right" aria-label="下一個" @click="go(index + 1)">
      <svg viewBox="0 0 24 48" aria-hidden="true"><path d="M4 4l16 20L4 44" /></svg>
    </button>

    <RouterLink :to="{ name: 'game-detail', params: { id: current.id } }" class="capsule">
      <div class="cover"><GameCover :name="current.name" :src="current.headerImage" /></div>
      <div class="info">
        <h2>{{ current.name }}</h2>
        <p class="category">{{ current.categoryName }}</p>
        <div class="shots">
          <img v-for="m in current.gallery.filter((x) => !x.isVideo).slice(0, 4)" :key="m.url" :src="m.thumbnail" alt="" />
        </div>
        <TagChips :tags="current.tagNames" />
        <GamePrice :game="current" class="price" />
      </div>
    </RouterLink>

    <div class="dots">
      <button
        v-for="(game, i) in games"
        :key="game.id"
        class="dot"
        :class="{ active: i === index }"
        :aria-label="game.name"
        @click="go(i)"
      />
    </div>
  </div>
</template>

<style scoped>
.carousel {
  position: relative;
}

.capsule {
  display: flex;
  aspect-ratio: 1168 / 468;
  background: rgba(0, 0, 0, 0.2);
  color: var(--text);
  box-shadow: 0 0 12px rgba(0, 0, 0, 0.5);
}

.cover {
  flex: 0 0 70%;
  min-width: 0;
}

.info {
  flex: 1;
  min-width: 0;
  padding: 16px;
  display: flex;
  flex-direction: column;
  align-items: flex-start;
  gap: 8px;
  overflow: hidden;
}

h2 {
  font-size: 22px;
  display: -webkit-box;
  -webkit-line-clamp: 2;
  line-clamp: 2;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.category {
  margin: 0;
  color: var(--text-dim);
  font-size: 12px;
}

.shots {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 4px;
  width: 100%;
}

.shots img {
  display: block;
  width: 100%;
  aspect-ratio: 16 / 9;
  object-fit: cover;
}

.price {
  margin-top: auto;
  align-self: flex-end;
}

.info {
  background: linear-gradient(to bottom, #213851 0%, #172a3f 100%);
}

.arrow {
  position: absolute;
  top: calc((100% - 24px) / 2 - 40px);
  width: 36px;
  height: 80px;
  padding: 0;
  border: 0;
  background: transparent;
  cursor: pointer;
  opacity: 0.6;
  transition: opacity 0.15s ease;
}

.arrow:hover {
  opacity: 1;
}

.arrow svg {
  width: 100%;
  height: 100%;
  fill: none;
  stroke: var(--text-bright);
  stroke-width: 3;
}

.arrow.left {
  right: 100%;
  margin-right: 4px;
}

.arrow.right {
  left: 100%;
  margin-left: 4px;
}

.dots {
  display: flex;
  justify-content: center;
  gap: 6px;
  height: 24px;
  align-items: center;
}

.dot {
  width: 11px;
  height: 6px;
  padding: 0;
  border: 0;
  border-radius: 2px;
  background: rgba(255, 255, 255, 0.25);
  cursor: pointer;
}

.dot.active {
  background: #fff;
}

/* 視窗較窄時箭頭放在圖片兩側 */
@media (max-width: 1260px) {
  .arrow.left {
    right: auto;
    left: 0;
    margin: 0;
  }

  .arrow.right {
    left: auto;
    right: 0;
    margin: 0;
  }

  .arrow {
    width: 28px;
    background: rgba(0, 0, 0, 0.4);
  }
}

@media (max-width: 960px) {
  .cover {
    flex-basis: 62%;
  }
}

@media (max-width: 700px) {
  .capsule {
    aspect-ratio: auto;
    flex-direction: column;
  }

  .cover {
    flex-basis: auto;
    aspect-ratio: 616 / 353;
  }

  .arrow {
    top: calc((100vw - 32px) * 353 / 616 / 2 - 40px);
  }
}
</style>
