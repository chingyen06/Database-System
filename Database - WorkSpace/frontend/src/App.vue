<script setup>
import { watch } from 'vue'
import { useRoute } from 'vue-router'
import SiteHeader from './components/layout/SiteHeader.vue'
import SiteFooter from './components/layout/SiteFooter.vue'

const route = useRoute()

watch(
  () => route.name,
  (name) => document.body.classList.toggle('plain-bg', name !== 'home'),
  { immediate: true },
)
</script>

<template>
  <div class="layout">
    <SiteHeader />
    <main class="layout-main">
      <RouterView />
    </main>
    <SiteFooter />
  </div>
</template>

<style scoped>
.layout {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
}

.layout-main {
  flex: 1;
}
</style>
