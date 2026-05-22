<script setup>
import { onMounted, reactive, ref } from 'vue'
import { Plus, RefreshCcw, Users } from 'lucide-vue-next'
import AppLayout from '../components/AppLayout.vue'
import api, { getErrorMessage } from '../services/api'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const classrooms = ref([])
const loading = ref(false)
const error = ref('')
const success = ref('')

const createForm = reactive({
  name: '',
  description: '',
  default_ai_level: 0,
})

const joinForm = reactive({
  invite_code: '',
})

async function loadClassrooms() {
  loading.value = true
  error.value = ''

  try {
    const { data } = await api.get('/classrooms')
    classrooms.value = data.data
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    loading.value = false
  }
}

async function createClassroom() {
  error.value = ''
  success.value = ''

  try {
    await api.post('/classrooms', createForm)
    createForm.name = ''
    createForm.description = ''
    createForm.default_ai_level = 0
    success.value = 'Classe créée avec succès.'
    await loadClassrooms()
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  }
}

async function joinClassroom() {
  error.value = ''
  success.value = ''

  try {
    await api.post('/classrooms/join', joinForm)
    joinForm.invite_code = ''
    success.value = 'Classe rejointe avec succès.'
    await loadClassrooms()
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  }
}

onMounted(loadClassrooms)
</script>

<template>
  <AppLayout>
    <template #title>Classes</template>

    <div class="split-layout">
      <section class="tool-panel">
        <h2>{{ auth.isTeacher ? 'Créer une classe' : 'Rejoindre une classe' }}</h2>

        <form v-if="auth.isTeacher" class="stacked-form" @submit.prevent="createClassroom">
          <label>
            Nom de la classe
            <input v-model="createForm.name" type="text" required />
          </label>

          <label>
            Description
            <textarea v-model="createForm.description" rows="4" />
          </label>

          <label>
            Niveau IA par défaut
            <input v-model.number="createForm.default_ai_level" type="number" min="0" max="100" />
          </label>

          <button class="primary-button" type="submit">
            <Plus :size="18" />
            <span>Créer</span>
          </button>
        </form>

        <form v-else class="stacked-form" @submit.prevent="joinClassroom">
          <label>
            Code invitation
            <input v-model="joinForm.invite_code" type="text" required />
          </label>

          <button class="primary-button" type="submit">
            <Users :size="18" />
            <span>Rejoindre</span>
          </button>
        </form>

        <p v-if="error" class="error-message">{{ error }}</p>
        <p v-if="success" class="success-message">{{ success }}</p>
      </section>

      <section class="list-panel">
        <div class="section-heading">
          <h2>Liste des classes</h2>
          <button class="icon-button" type="button" title="Rafraîchir" @click="loadClassrooms">
            <RefreshCcw :size="18" />
          </button>
        </div>

        <p v-if="loading" class="muted-text">Chargement...</p>
        <div v-else class="item-list">
          <article v-for="classroom in classrooms" :key="classroom.id" class="list-item">
            <div>
              <h3>{{ classroom.name }}</h3>
              <p>{{ classroom.description || 'Aucune description.' }}</p>
            </div>
            <span class="tag">{{ classroom.invite_code }}</span>
          </article>
          <p v-if="!classrooms.length" class="muted-text">Aucune classe pour le moment.</p>
        </div>
      </section>
    </div>
  </AppLayout>
</template>
