<template>
  <header class="site-header">
    <div class="topbar">
      <RouterLink to="/" class="brand">FORGE</RouterLink>
      <nav class="menu">
        <RouterLink to="/" class="menu-link" exact-active-class="active">商店</RouterLink>
        <RouterLink to="/games" class="menu-link" active-class="active">遊戲列表</RouterLink>
      </nav>
    </div>
  </header>
</template>

<style scoped>
.site-header {
  background: #171d25;
}

.topbar {
  max-width: var(--content-width);
  margin: 0 auto;
  height: 104px;
  padding: 0 16px;
  display: flex;
  align-items: center;
  gap: 32px;
}

.brand {
  color: var(--text-bright);
  font-size: 34px;
  font-weight: bold;
  letter-spacing: 8px;
}

.menu {
  display: flex;
  gap: 14px;
  align-self: flex-end;
  padding-bottom: 34px;
}

.menu-link {
  padding: 0 4px 2px;
  color: var(--text-bright);
  font-size: 14px;
  border-bottom: 2px solid transparent;
}

.menu-link:hover {
  color: #1a9fff;
}

.menu-link.active {
  color: #1a9fff;
  border-bottom-color: #1a9fff;
}
</style>
