<script setup>
defineProps({
  loading: Boolean,
  error: { type: String, default: '' },
  empty: Boolean,
  emptyText: { type: String, default: '目前沒有資料' },
})
</script>

<template>
  <p v-if="loading" class="status">正在載入資料...</p>
  <p v-else-if="error" class="status error">{{ error }}</p>
  <p v-else-if="empty" class="status">{{ emptyText }}</p>
</template>

<style scoped>
.status {
  padding: 32px 16px;
  text-align: center;
  background: var(--bg-panel);
  color: var(--text-dim);
}

.error {
  color: #e57373;
}
</style>
