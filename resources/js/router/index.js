import { createRouter, createWebHistory } from 'vue-router';
import HomeView from '../views/HomeView.vue';
import SupportView from '../views/SupportView.vue';

const routes = [
  {
    path: '/',
    name: 'home',
    component: HomeView,
    meta: { title: 'HK.AI — Daily AI news, without the buzzwords.' },
  },
  {
    path: '/support',
    name: 'support',
    component: SupportView,
    meta: { title: 'Support HK.AI — Crafted by Heddy Kurniawan' },
  },
  {
    path: '/:pathMatch(.*)*',
    redirect: '/',
  },
];

const router = createRouter({
  history: createWebHistory(),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition;
    if (to.path !== from.path) return { top: 0 };
    return undefined;
  },
});

router.afterEach((to) => {
  if (typeof document !== 'undefined' && to.meta?.title) {
    document.title = to.meta.title;
  }
});

export default router;
