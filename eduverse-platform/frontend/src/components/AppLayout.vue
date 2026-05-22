<script setup>
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { BookOpen, ClipboardList, DoorOpen, LayoutDashboard, LogOut, Upload, Users } from 'lucide-vue-next'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const router = useRouter()

const roleLabel = computed(() => {
  const labels = {
    admin: 'Administrateur',
    teacher: 'Enseignant',
    student: 'Etudiant',
  }

  return labels[auth.role] || 'Utilisateur'
})

async function logout() {
  await auth.logout()
  router.push({ name: 'login' })
}
</script>

<template>
  <div class="app-shell">
    <aside class="sidebar">
      <router-link class="brand" to="/dashboard">
        <BookOpen :size="26" />
        <span>Eduverse</span>
      </router-link>

      <nav class="nav-links" aria-label="Navigation principale">
        <router-link to="/dashboard">
          <LayoutDashboard :size="18" />
          <span>Dashboard</span>
        </router-link>
        <router-link to="/classes">
          <Users :size="18" />
          <span>Classes</span>
        </router-link>
        <router-link to="/uploads">
          <Upload :size="18" />
          <span>Uploads</span>
        </router-link>
        <router-link to="/assessments">
          <ClipboardList :size="18" />
          <span>Evaluations</span>
        </router-link>
      </nav>

      <button class="logout-button" type="button" @click="logout">
        <LogOut :size="18" />
        <span>Déconnexion</span>
      </button>
    </aside>

    <main class="main-panel">
      <header class="topbar">
        <div>
          <p class="eyebrow">Plateforme d'apprentissage IA</p>
          <h1><slot name="title">Eduverse</slot></h1>
        </div>
        <div class="profile-pill">
          <DoorOpen :size="17" />
          <span>{{ auth.user?.name }}</span>
          <strong>{{ roleLabel }}</strong>
        </div>
      </header>

      <section class="content-panel">
        <slot />
      </section>
    </main>
  </div>
</template>
