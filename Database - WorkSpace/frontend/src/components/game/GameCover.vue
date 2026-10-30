<script setup>
import placeholder from '../../assets/cover-placeholder.svg'

defineProps({
  name: { type: String, default: '' },
})
</script>

<template>
  <img class="cover" :src="placeholder" :alt="`${name} 遊戲圖片`" />
</template>

<style scoped>
.cover {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
</style>
