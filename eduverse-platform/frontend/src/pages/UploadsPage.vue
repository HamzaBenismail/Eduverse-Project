<script setup>
import { onMounted, ref } from 'vue'
import { RefreshCcw, Upload } from 'lucide-vue-next'
import AppLayout from '../components/AppLayout.vue'
import api, { getErrorMessage } from '../services/api'

const files = ref([])
const classrooms = ref([])
const selectedFile = ref(null)
const classroomId = ref('')
const loading = ref(false)
const uploading = ref(false)
const error = ref('')
const success = ref('')

function onFileChange(event) {
  selectedFile.value = event.target.files[0] || null
}

async function loadData() {
  loading.value = true
  error.value = ''

  try {
    const [filesResponse, classroomsResponse] = await Promise.all([
      api.get('/files'),
      api.get('/classrooms'),
    ])
    files.value = filesResponse.data.data
    classrooms.value = classroomsResponse.data.data
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    loading.value = false
  }
}

async function uploadFile() {
  if (!selectedFile.value) {
    error.value = 'Veuillez choisir un fichier.'
    return
  }

  const formData = new FormData()
  formData.append('file', selectedFile.value)

  if (classroomId.value) {
    formData.append('classroom_id', classroomId.value)
  }

  uploading.value = true
  error.value = ''
  success.value = ''

  try {
    await api.post('/files', formData, {
      headers: { 'Content-Type': 'multipart/form-data' },
    })
    selectedFile.value = null
    classroomId.value = ''
    success.value = 'Fichier téléversé avec succès.'
    await loadData()
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    uploading.value = false
  }
}

function formatSize(bytes) {
  if (!bytes) return '0 KB'
  return `${Math.round(bytes / 1024)} KB`
}

onMounted(loadData)
</script>

<template>
  <AppLayout>
    <template #title>Uploads</template>

    <div class="split-layout">
      <section class="tool-panel">
        <h2>Déposer un support</h2>
        <form class="stacked-form" @submit.prevent="uploadFile">
          <label>
            Fichier
            <input type="file" @change="onFileChange" />
          </label>

          <label>
            Classe associée
            <select v-model="classroomId">
              <option value="">Aucune classe</option>
              <option v-for="classroom in classrooms" :key="classroom.id" :value="classroom.id">
                {{ classroom.name }}
              </option>
            </select>
          </label>

          <button class="primary-button" type="submit" :disabled="uploading">
            <Upload :size="18" />
            <span>{{ uploading ? 'Upload...' : 'Téléverser' }}</span>
          </button>
        </form>

        <p v-if="error" class="error-message">{{ error }}</p>
        <p v-if="success" class="success-message">{{ success }}</p>
      </section>

      <section class="list-panel">
        <div class="section-heading">
          <h2>Fichiers récents</h2>
          <button class="icon-button" type="button" title="Rafraîchir" @click="loadData">
            <RefreshCcw :size="18" />
          </button>
        </div>

        <p v-if="loading" class="muted-text">Chargement...</p>
        <div v-else class="item-list">
          <article v-for="file in files" :key="file.id" class="list-item">
            <div>
              <h3>{{ file.original_name }}</h3>
              <p>{{ file.mime_type || 'Type inconnu' }} - {{ formatSize(file.size_bytes) }}</p>
            </div>
            <span class="tag">{{ file.status }}</span>
          </article>
          <p v-if="!files.length" class="muted-text">Aucun fichier téléversé.</p>
        </div>
      </section>
    </div>
  </AppLayout>
</template>
