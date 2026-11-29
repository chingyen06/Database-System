<script setup>
import logo from '../../assets/forge-logo.png'
</script>

<template>
  <footer class="site-footer">
    <div class="inner">
      <img :src="logo" alt="FORGE" class="logo" />
      <p class="legal">Forge · Database System 課程專案</p>
      <nav class="links" aria-label="站務導覽">
        <RouterLink :to="{ name: 'about' }">關於</RouterLink>
        <RouterLink :to="{ name: 'merchant-manage' }">賣家管理</RouterLink>
        <RouterLink :to="{ name: 'support' }">客服中心</RouterLink>
        <RouterLink :to="{ name: 'admin-support' }">管理後台</RouterLink>
      </nav>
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

.links {
  display: flex;
  flex-wrap: wrap;
  gap: 12px;
  margin-top: 8px;
}
</style>
