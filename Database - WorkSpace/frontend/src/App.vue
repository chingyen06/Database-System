<template>
  <div id="app">
    <header class="site-header">
      <nav class="navbar">
        <RouterLink to="/" class="brand">Forge</RouterLink>

        <div class="nav-links">
          <RouterLink to="/">首頁</RouterLink>
          <RouterLink to="/games">遊戲列表</RouterLink>
          <RouterLink to="/about">關於</RouterLink>
        </div>
      </nav>
    </header>

    <RouterView />
  </div>
</template>

<style>
*{
  box-sizing: border-box;
}

body{
  margin: 0;
  font-family: Arial, sans-serif;
  color: #3A3A3A;
  background: #F5DEB3;
}

.site-header{
  background: #3a3a3a;
  width: 100%;
}

.navbar {
  max-width: 1100px;
  margin: 0 auto;
  padding: 16px 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 32px;
}

.brand{
  color: #D3D3D3;
  font-size: 28px;
  font-weight: 800;
  text-decoration: none;
  letter-spacing: 0.5px;
}

.nav-links{
  display: flex;
  align-items: center;
  gap: 32px;
}

.nav-links a {
  color: #d3d3d3;
  font-size: 16px;
  text-decoration: none;
  transition: color 0.2s ease;
}

.nav-links a:hover{
  color: #ffffff;
}

.nav-links a.router-link-active{
  color: #ffffff;
}

main{
  max-width: 1100px;
  min-height: calc(100vh - 65px);
  margin: 0 auto;
  padding: 24px;
}

@media (max-width: 600px){
  .navbar{
    padding: 16px;
    flex-wrap: wrap;
    gap: 16px;
  }

  .nav-links{
    gap: 16px;
  }

  .nav-links a{
    font-size: 14px;
  }

  main{
    padding: 16px;
  }
}

</style>