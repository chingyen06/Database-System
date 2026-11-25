<script setup>
import logo from '../../assets/forge-logo.png'
</script>

<template>
  <footer class="site-footer">
    <div class="inner">
      <img :src="logo" alt="FORGE" class="logo" />
      <p class="legal">Forge · Database System 課程專案</p>
      <RouterLink :to="{ name: 'merchant-manage' }">賣家管理</RouterLink>
    </div>
  </footer>
</template>

<style scoped>
.site-footer {
  margin-top: 40px;
  background: #171a21;
  color: var(--text-dim);
  font-size: 12px;
}

.inner {
  width: min(var(--content-width), 100% - 32px);
  margin: 0 auto;
  padding: 28px 0 36px;
}

.logo {
  width: 44px;
  height: 44px;
  filter: invert(1);
  mix-blend-mode: screen;
}

.legal {
  margin: 8px 0 0;
}
</style>
