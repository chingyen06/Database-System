import { createRouter, createWebHistory } from 'vue-router'
import HomeView from '../views/HomeView.vue'

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/',
      name: 'home',
      component: HomeView,
    },
    {
      path: '/about',
      name: 'about',
      component: () => import('../views/AboutView.vue'),
    },
    {
      path: '/games',
      name: 'games',
      component: () => import('../views/GamesView.vue'),
    },
    {
      path: '/games/:id',
      name: 'game-detail',
      component: () => import('../views/GameDetailView.vue'),
      props: true,
    },
    {
      path: '/rankings',
      name: 'rankings',
      component: () => import('../views/RankingsView.vue'),
    },
    {
      path: '/merchants/:id',
      name: 'merchant',
      component: () => import('../views/MerchantView.vue'),
      props: true,
    },
    {
      path: '/merchant/manage',
      name: 'merchant-manage',
      component: () => import('../views/MerchantManageView.vue'),
    },
    {
      path: '/library',
      name: 'library',
      component: () => import('../views/LibraryView.vue'),
    },
    {
      path: '/preferences',
      name: 'preferences',
      component: () => import('../views/PreferencesView.vue'),
    },
    {
      path: '/friends',
      name: 'friends',
      component: () => import('../views/FriendsView.vue'),
    },
    {
      path: '/reviews',
      name: 'reviews',
      component: () => import('../views/ReviewsView.vue'),
    },
    {
      path: '/reviews/mine',
      name: 'my-reviews',
      component: () => import('../views/ReviewsView.vue'),
      props: { mine: true },
    },
    {
      path: '/recommendations',
      name: 'recommendations',
      component: () => import('../components/shop/RecommendationPanel.vue'),
      props: { standalone: true },
    },
    {
      path: '/recommendations/friends',
      name: 'friend-recommendations',
      component: () => import('../components/shop/RecommendationPanel.vue'),
      props: { standalone: true, friends: true },
    },
    {
      path: '/register',
      name: 'register',
      component: () => import('../views/RegisterView.vue'),
    },
    {
      path: '/support',
      name: 'support',
      component: () => import('../views/SupportView.vue'),
    },
    {
      path: '/admin/support',
      name: 'admin-support',
      component: () => import('../views/AdminSupportView.vue'),
    },
    {
      path: '/admin/operate-records',
      name: 'admin-operate-records',
      component: () => import('../views/AdminSupportView.vue'),
      props: { showOperateRecords: true },
    },
    {
      path: '/cart',
      name: 'cart',
      component: () => import('../views/CartView.vue'),
    },
    {
      path: '/orders',
      name: 'orders',
      component: () => import('../views/OrdersView.vue'),
    },
  ],
  scrollBehavior: () => ({ top: 0 }),
})

export default router
