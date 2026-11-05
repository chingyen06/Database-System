<script setup>
defineProps({
  item: { type: Object, required: true },
})
</script>

<template>
  <RouterLink v-if="item.to && item.backend !== false" :to="item.to" class="nav-item">
    {{ item.label }}
    <small v-if="item.desc" class="desc">{{ item.desc }}</small>
  </RouterLink>
  <span v-else class="nav-item disabled">
    {{ item.label }}<span v-if="item.backend === false" class="nb"> (need backend)</span>
    <small v-if="item.desc" class="desc">{{ item.desc }}</small>
  </span>
</template>

<style scoped>
.nav-item {
  display: block;
}

.desc {
  display: block;
  margin-top: 2px;
  color: #8f98a0;
  font-size: 11px;
}

.disabled {
  cursor: default;
}

.nb {
  color: #8f98a0;
  font-size: 11px;
}
</style>
