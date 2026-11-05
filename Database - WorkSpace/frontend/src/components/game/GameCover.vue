<script setup>
import { computed, ref, watch } from 'vue'
import placeholder from '../../assets/cover-placeholder.svg'

const props = defineProps({
  name: { type: String, default: '' },
  src: { type: String, default: '' },
})

const failed = ref(false)
watch(() => props.src, () => (failed.value = false))

const url = computed(() => (props.src && !failed.value ? props.src : placeholder))
</script>

<template>
  <img class="cover" :src="url" :alt="`${name} 遊戲圖片`" loading="lazy" @error="failed = true" />
</template>

<style scoped>
.cover {
  display: block;
  width: 100%;
  height: 100%;
  object-fit: cover;
}
</style>
