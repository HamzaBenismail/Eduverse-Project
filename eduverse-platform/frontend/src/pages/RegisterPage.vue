<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { UserPlus } from 'lucide-vue-next'
import { useAuthStore } from '../stores/auth'
import { getErrorMessage } from '../services/api'

const router = useRouter()
const auth = useAuthStore()
const loading = ref(false)
const error = ref('')

const form = reactive({
  name: '',
  email: '',
  password: '',
  role: 'student',
})

async function submit() {
  loading.value = true
  error.value = ''

  try {
    await auth.register(form)
    router.push({ name: 'dashboard' })
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="auth-page">
    <section class="auth-panel">
      <div class="auth-copy">
        <p class="eyebrow">Eduverse</p>
        <h1>Créer un compte</h1>
        <p>Choisissez votre rôle pédagogique et démarrez votre espace de travail.</p>
      </div>

      <form class="form-card" @submit.prevent="submit">
        <label>
          Nom complet
          <input v-model="form.name" type="text" autocomplete="name" required />
        </label>

        <label>
          Email
          <input v-model="form.email" type="email" autocomplete="email" required />
        </label>

        <label>
          Mot de passe
          <input v-model="form.password" type="password" autocomplete="new-password" minlength="8" required />
        </label>

        <label>
          Rôle
          <select v-model="form.role">
            <option value="student">Étudiant</option>
            <option value="teacher">Enseignant</option>
          </select>
        </label>

        <p v-if="error" class="error-message">{{ error }}</p>

        <button class="primary-button" type="submit" :disabled="loading">
          <UserPlus :size="18" />
          <span>{{ loading ? 'Création...' : 'Créer le compte' }}</span>
        </button>

        <p class="muted-link">
          Déjà inscrit ?
          <RouterLink to="/login">Se connecter</RouterLink>
        </p>
      </form>
    </section>
  </main>
</template>
