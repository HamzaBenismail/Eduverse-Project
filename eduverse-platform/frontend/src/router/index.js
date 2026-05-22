import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth'
import LoginPage from '../pages/LoginPage.vue'
import RegisterPage from '../pages/RegisterPage.vue'
import DashboardPage from '../pages/DashboardPage.vue'
import ClassroomsPage from '../pages/ClassroomsPage.vue'
import UploadsPage from '../pages/UploadsPage.vue'
import AssessmentsPage from '../pages/AssessmentsPage.vue'

const routes = [
  { path: '/', redirect: '/dashboard' },
  { path: '/login', name: 'login', component: LoginPage, meta: { guest: true } },
  { path: '/register', name: 'register', component: RegisterPage, meta: { guest: true } },
  { path: '/dashboard', name: 'dashboard', component: DashboardPage, meta: { auth: true } },
  { path: '/classes', name: 'classes', component: ClassroomsPage, meta: { auth: true } },
  { path: '/uploads', name: 'uploads', component: UploadsPage, meta: { auth: true } },
  { path: '/assessments', name: 'assessments', component: AssessmentsPage, meta: { auth: true } },
]

const router = createRouter({
  history: createWebHistory(),
  routes,
})

router.beforeEach((to) => {
  const auth = useAuthStore()

  if (to.meta.auth && !auth.isAuthenticated) {
    return { name: 'login' }
  }

  if (to.meta.guest && auth.isAuthenticated) {
    return { name: 'dashboard' }
  }

  return true
})

export default router
