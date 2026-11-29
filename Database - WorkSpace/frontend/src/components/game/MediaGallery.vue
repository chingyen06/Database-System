<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  media: { type: Array, default: () => [] },
  name: { type: String, default: '' },
})

const index = ref(0)
const playing = ref(false)

const current = computed(() => props.media[index.value] ?? null)

watch(
  () => props.media,
  () => select(0),
)

function select(i) {
  index.value = i
  playing.value = false
}
</script>

<template>
  <div class="gallery">
    <div class="stage">
      <iframe
        v-if="current?.isVideo && current.youtubeId && playing"
        :src="current.embedUrl"
        title="遊戲影片"
        allow="autoplay; encrypted-media; fullscreen"
        allowfullscreen
      />
      <video
        v-else-if="current?.isVideo && playing"
        :src="current.url"
        aria-label="遊戲影片"
        controls
        autoplay
        playsinline
      />
      <template v-else-if="current">
        <img v-if="current.thumbnail" :src="current.thumbnail" :alt="`${name} 媒體`" />
        <button v-if="current.isVideo" class="play" aria-label="播放影片" @click="playing = true">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5l12 7-12 7z" /></svg>
        </button>
      </template>
    </div>

    <div v-if="media.length > 1" class="strip">
      <button
        v-for="(item, i) in media"
        :key="item.order"
        class="thumb"
        :class="{ active: i === index }"
        @click="select(i)"
      >
        <img v-if="item.thumbnail" :src="item.thumbnail" alt="" @error="$event.target.style.visibility = 'hidden'" />
        <span v-if="item.isVideo" class="badge">▶</span>
      </button>
    </div>
  </div>
</template>

<style scoped>
.gallery {
  min-width: 0;
}

.stage {
  position: relative;
  aspect-ratio: 16 / 9;
  background: #000;
}

.stage img,
.stage video,
.stage iframe {
  display: block;
  width: 100%;
  height: 100%;
  border: 0;
  object-fit: contain;
}

.play {
  position: absolute;
  inset: 0;
  margin: auto;
  width: 72px;
  height: 72px;
  padding: 0;
  border: 2px solid rgba(255, 255, 255, 0.8);
  border-radius: 50%;
  background: rgba(0, 0, 0, 0.5);
  cursor: pointer;
}

.play svg {
  width: 32px;
  height: 32px;
  fill: #fff;
}

.strip {
  display: flex;
  gap: 4px;
  margin-top: 4px;
  padding: 4px;
  background: rgba(0, 0, 0, 0.3);
  overflow-x: auto;
}

.thumb {
  position: relative;
  flex: 0 0 120px;
  aspect-ratio: 16 / 9;
  padding: 0;
  border: 2px solid transparent;
  background: #000;
  cursor: pointer;
}

.thumb.active {
  border-color: #fff;
}

.thumb img {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}

.badge {
  position: absolute;
  right: 4px;
  bottom: 4px;
  color: #fff;
  font-size: 10px;
}
</style>
