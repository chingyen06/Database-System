<script setup>
import { onMounted } from 'vue'
import logo from '../../assets/forge-logo.png'
import { useGameStore } from '../../stores/gameStore'
import { useShopStore } from '../../stores/shopStore'
import { GLOBAL_MENU } from '../../config/storeNav'
import NavItem from '../common/NavItem.vue'
import StoreNav from './StoreNav.vue'

const store = useGameStore()
const shop = useShopStore()

async function signOut() {
  try {
    await shop.signOut()
  } catch {
    shop.clearSession()
  }
}

onMounted(() => store.fetchCatalog())
</script>

<template>
  <header class="site-header">
    <div class="global"><div class="topbar">
      <RouterLink to="/" class="brand">
        <img :src="logo" alt="FORGE" class="logo" />
        <span>FORGE</span>
      </RouterLink>

      <nav class="menu">
        <div
          v-for="entry in GLOBAL_MENU"
          :key="entry.label"
          class="menu-entry"
          :class="{ 'mobile-entry': entry.mobile }"
        >
          <RouterLink v-if="entry.to" :to="entry.to" class="menu-link" exact-active-class="active">
            {{ entry.label }}
          </RouterLink>
          <span v-else class="menu-link disabled">{{ entry.label }}<small> (need backend)</small></span>

          <div v-if="entry.children" class="submenu">
            <NavItem v-for="child in entry.children" :key="child.label" :item="child" />
          </div>
        </div>
      </nav>

      <div class="account">
        <RouterLink :to="{ name: 'merchant-manage' }">賣家管理</RouterLink>
        <RouterLink :to="{ name: 'orders' }">訂單紀錄</RouterLink>
        <RouterLink v-if="!shop.token" :to="{ name: 'register' }">註冊</RouterLink>
        <button v-if="shop.token" class="plain" type="button" @click="signOut">登出</button>
        <RouterLink v-else :to="{ name: 'cart' }">玩家登入</RouterLink>
      </div>
    </div></div>

    <StoreNav />
  </header>
</template>

<style scoped>
.global {
  background: #171d25;
}

.topbar {
  position: relative;
  width: min(var(--content-width), 100% - 32px);
  margin: 0 auto;
  height: 104px;
  display: flex;
  align-items: flex-start;
  gap: 24px;
}

.brand {
  display: flex;
  align-items: center;
  gap: 10px;
  width: 176px;
  height: 104px;
  margin-top: 0;
  color: #c6d4df;
  font-size: 26px;
  font-weight: bold;
  letter-spacing: 5px;
}

.logo {
  width: 52px;
  height: 52px;
  object-fit: contain;
  filter: invert(1);
  mix-blend-mode: screen;
}

.menu {
  display: flex;
  gap: 0;
  height: 104px;
  align-items: center;
}

.menu-entry {
  position: relative;
  display: flex;
  align-items: center;
  height: 104px;
}

.menu-link {
  display: block;
  padding: 0 7px;
  line-height: 24px;
  color: #dcdedf;
  font-size: 16px;
  font-weight: 500;
}

.menu-link .nb,
.menu-link small {
  font-size: 11px;
  color: #8f98a0;
}

.menu-link.active {
  color: #1a9fff;
}

.menu-link.disabled {
  cursor: default;
}

.submenu {
  position: absolute;
  top: 70px;
  left: -8px;
  z-index: 40;
  display: none;
  min-width: 170px;
  padding: 6px 0;
  background: #3d4450;
  box-shadow: 0 6px 16px rgba(0, 0, 0, 0.5);
}

.menu-entry:hover .submenu {
  display: block;
}

.submenu :deep(.nav-item) {
  padding: 6px 14px;
  color: #dcdedf;
  font-size: 12px;
  white-space: nowrap;
}

.submenu :deep(a.nav-item):hover {
  background: #dcdedf;
  color: #171d25;
}

.account {
  position: absolute;
  top: 6px;
  right: 0;
  display: flex;
  gap: 12px;
  align-items: center;
  color: #b8b6b4;
  font-size: 11px;
}

.account a:hover,
.plain:hover {
  color: #fff;
}

.plain {
  padding: 0;
  border: 0;
  background: none;
  color: inherit;
  font: inherit;
  cursor: pointer;
}

.install {
  padding: 0 10px;
  line-height: 19px;
  background: linear-gradient(to right, #5c7e10, #4d6d0e);
  color: #d2efa9;
  border-radius: 2px;
}

@media (max-width: 900px) {
  .menu {
    margin-left: auto;
  }

  .menu-entry:not(.mobile-entry) {
    display: none;
  }

  .account {
    display: none;
  }
}
</style>
