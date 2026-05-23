<script setup>
import { onMounted, ref } from 'vue'
import { Eye, FileText, RefreshCcw, Sparkles, Upload } from 'lucide-vue-next'
import AppLayout from '../components/AppLayout.vue'
import api, { getErrorMessage } from '../services/api'

const files = ref([])
const classrooms = ref([])
const selectedFile = ref(null)
const classroomId = ref('')
const loading = ref(false)
const uploading = ref(false)
const processingId = ref(null)
const notesLoadingId = ref(null)
const activeNotes = ref(null)
const error = ref('')
const success = ref('')
const maxUploadBytes = 20 * 1024 * 1024

function onFileChange(event) {
  const file = event.target.files[0] || null

  if (file && file.size > maxUploadBytes) {
    selectedFile.value = null
    event.target.value = ''
    error.value = 'Le fichier ne doit pas depasser 20 MB.'
    return
  }

  selectedFile.value = file
  error.value = ''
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
    success.value = 'Fichier televerse avec succes.'
    await loadData()
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    uploading.value = false
  }
}

async function extractText(file) {
  await runFileAction(
    file,
    () => api.post(`/files/${file.id}/extract-text`),
    'Texte extrait avec succes.',
  )
}

async function generateNotes(file) {
  await runFileAction(
    file,
    () => api.post(`/files/${file.id}/notes`),
    'Notes techniques generees avec succes.',
  )
}

async function loadNotes(file) {
  notesLoadingId.value = file.id
  error.value = ''

  try {
    const response = await api.get(`/files/${file.id}/notes`)
    activeNotes.value = response.data.data
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    notesLoadingId.value = null
  }
}

async function runFileAction(file, action, message) {
  processingId.value = file.id
  error.value = ''
  success.value = ''

  try {
    const response = await action()
    replaceFile(response.data.data)
    success.value = message
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    processingId.value = null
  }
}

function replaceFile(updatedFile) {
  const index = files.value.findIndex((file) => file.id === updatedFile.id)

  if (index !== -1) {
    files.value[index] = updatedFile
  }
}

function formatSize(bytes) {
  if (!bytes) return '0 KB'
  if (bytes >= 1024 * 1024) return `${(bytes / 1024 / 1024).toFixed(1)} MB`
  return `${Math.round(bytes / 1024)} KB`
}

function statusLabel(status) {
  const labels = {
    uploaded: 'Upload',
    extracting: 'Extraction',
    extracted: 'Texte extrait',
    transforming: 'Transformation',
    notes_ready: 'Notes pretes',
    failed: 'Erreur',
  }

  return labels[status] || status
}

function canViewNotes(file) {
  return Boolean(file.notes_markdown || file.notes_generated_at)
}

onMounted(loadData)
</script>

<template>
  <AppLayout>
    <template #title>Uploads</template>

    <div class="split-layout">
      <section class="tool-panel">
        <h2>Deposer un support</h2>
        <form class="stacked-form" @submit.prevent="uploadFile">
          <label>
            Fichier
            <input
              type="file"
              accept=".pdf,.doc,.docx,.ppt,.pptx,.txt,.py,.java,.js,.c,.cpp,.php,.html,.css,.json,.md"
              @change="onFileChange"
            />
          </label>
          <p v-if="selectedFile" class="muted-text">
            {{ selectedFile.name }} - {{ formatSize(selectedFile.size) }}
          </p>

          <label>
            Classe associee
            <select v-model="classroomId">
              <option value="">Aucune classe</option>
              <option v-for="classroom in classrooms" :key="classroom.id" :value="classroom.id">
                {{ classroom.name }}
              </option>
            </select>
          </label>

          <button class="primary-button" type="submit" :disabled="uploading">
            <Upload :size="18" />
            <span>{{ uploading ? 'Upload...' : 'Televerser' }}</span>
          </button>
        </form>

        <p v-if="error" class="error-message">{{ error }}</p>
        <p v-if="success" class="success-message">{{ success }}</p>
      </section>

      <section class="list-panel">
        <div class="section-heading">
          <h2>Fichiers recents</h2>
          <button class="icon-button" type="button" title="Rafraichir" @click="loadData">
            <RefreshCcw :size="18" />
          </button>
        </div>

        <p v-if="loading" class="muted-text">Chargement...</p>
        <div v-else class="item-list">
          <article v-for="file in files" :key="file.id" class="list-item file-item">
            <div class="file-summary">
              <h3>{{ file.original_name }}</h3>
              <p>{{ file.mime_type || 'Type inconnu' }} - {{ formatSize(file.size_bytes) }}</p>
              <p v-if="file.extracted_at">
                Texte extrait le {{ new Date(file.extracted_at).toLocaleString() }}
              </p>
              <p v-if="file.notes_generated_at">
                Notes generees le {{ new Date(file.notes_generated_at).toLocaleString() }}
              </p>
              <p v-if="file.processing_error" class="inline-error">{{ file.processing_error }}</p>
            </div>

            <div class="file-actions">
              <span class="tag">{{ statusLabel(file.status) }}</span>
              <button
                class="secondary-button"
                type="button"
                :disabled="processingId === file.id"
                @click="extractText(file)"
              >
                <FileText :size="16" />
                <span>Extraire</span>
              </button>
              <button
                class="secondary-button"
                type="button"
                :disabled="processingId === file.id"
                @click="generateNotes(file)"
              >
                <Sparkles :size="16" />
                <span>Notes</span>
              </button>
              <button
                v-if="canViewNotes(file)"
                class="secondary-button"
                type="button"
                :disabled="notesLoadingId === file.id"
                @click="loadNotes(file)"
              >
                <Eye :size="16" />
                <span>Voir</span>
              </button>
            </div>
          </article>
          <p v-if="!files.length" class="muted-text">Aucun fichier televerse.</p>
        </div>

        <section v-if="activeNotes" class="notes-panel">
          <div class="section-heading">
            <h2>{{ activeNotes.title }}</h2>
          </div>
          <pre class="notes-preview">{{ activeNotes.notes_markdown }}</pre>
        </section>
      </section>
    </div>
  </AppLayout>
</template>
