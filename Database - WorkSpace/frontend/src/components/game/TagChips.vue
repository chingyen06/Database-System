<script setup>
defineProps({
  tags: { type: Array, default: () => [] },
})
</script>

<template>
  <span v-if="tags.length" class="chips">
    <span v-for="tag in tags" :key="tag" class="chip">{{ tag }}</span>
  </span>
</template>

<style scoped>
.chips {
  display: inline-flex;
  flex-wrap: wrap;
  gap: 4px;
}

.chip {
  padding: 0 7px;
  line-height: 19px;
  background: rgba(103, 193, 245, 0.2);
  color: #67c1f5;
  font-size: 11px;
  border-radius: 2px;
}
</style>
