<script setup>
import { reactive, ref } from 'vue'
import { RouterLink, useRouter } from 'vue-router'
import { LogIn } from 'lucide-vue-next'
import { useAuthStore } from '../stores/auth'
import { getErrorMessage } from '../services/api'

const router = useRouter()
const auth = useAuthStore()
const loading = ref(false)
const error = ref('')

const form = reactive({
  email: '',
  password: '',
})

async function submit() {
  loading.value = true
  error.value = ''

  try {
    await auth.login(form)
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
        <h1>Connexion</h1>
        <p>Accédez à vos classes, supports, évaluations et outils IA contrôlés.</p>
      </div>

      <form class="form-card" @submit.prevent="submit">
        <label>
          Email
          <input v-model="form.email" type="email" autocomplete="email" required />
        </label>

        <label>
          Mot de passe
          <input v-model="form.password" type="password" autocomplete="current-password" required />
        </label>

        <p v-if="error" class="error-message">{{ error }}</p>

        <button class="primary-button" type="submit" :disabled="loading">
          <LogIn :size="18" />
          <span>{{ loading ? 'Connexion...' : 'Se connecter' }}</span>
        </button>

        <p class="muted-link">
          Pas encore de compte ?
          <RouterLink to="/register">Créer un compte</RouterLink>
        </p>
      </form>
    </section>
  </main>
</template>
