<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { ClipboardCheck, Eye, Play, RefreshCcw, Send, Wand2 } from 'lucide-vue-next'
import AppLayout from '../components/AppLayout.vue'
import api, { getErrorMessage } from '../services/api'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const assessments = ref([])
const classrooms = ref([])
const files = ref([])
const activeAssessment = ref(null)
const submissionResult = ref(null)
const loading = ref(false)
const generating = ref(false)
const submitting = ref(false)
const error = ref('')
const success = ref('')

const generateForm = reactive({
  classroom_id: '',
  source_file_id: '',
  title: '',
  description: '',
  question_mode: 'mixed',
  questions_count: 6,
  duration_minutes: 30,
  publish: true,
})

const answers = reactive({})

const availableFiles = computed(() => {
  if (!generateForm.classroom_id) {
    return files.value
  }

  return files.value.filter((file) => {
    return !file.classroom_id || String(file.classroom_id) === String(generateForm.classroom_id)
  })
})

async function loadData() {
  loading.value = true
  error.value = ''

  try {
    const requests = [api.get('/assessments')]

    if (auth.isTeacher) {
      requests.push(api.get('/classrooms'))
      requests.push(api.get('/files'))
    }

    const responses = await Promise.all(requests)
    assessments.value = responses[0].data.data

    if (auth.isTeacher) {
      classrooms.value = responses[1].data.data
      files.value = responses[2].data.data
    }
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    loading.value = false
  }
}

async function generateAssessment() {
  generating.value = true
  error.value = ''
  success.value = ''

  try {
    const response = await api.post('/assessments', {
      ...generateForm,
      classroom_id: Number(generateForm.classroom_id),
      source_file_id: Number(generateForm.source_file_id),
    })
    activeAssessment.value = response.data.data
    success.value = 'Evaluation generee avec succes.'
    resetGenerateForm()
    await loadData()
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    generating.value = false
  }
}

async function openAssessment(assessment) {
  error.value = ''
  submissionResult.value = null

  try {
    const response = await api.get(`/assessments/${assessment.id}`)
    activeAssessment.value = response.data.data
    resetAnswers(response.data.data.questions || [])
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  }
}

async function publishAssessment(assessment) {
  error.value = ''
  success.value = ''

  try {
    const response = await api.post(`/assessments/${assessment.id}/publish`)
    replaceAssessment(response.data.data)
    success.value = 'Evaluation publiee.'
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  }
}

async function submitAssessment() {
  if (!activeAssessment.value) return

  submitting.value = true
  error.value = ''
  success.value = ''

  try {
    const payload = {
      answers: activeAssessment.value.questions.map((question) => {
        const value = answers[question.id] || ''

        return question.type === 'multiple_choice'
          ? { question_id: question.id, selected_option: value }
          : { question_id: question.id, answer_text: value }
      }),
    }

    const response = await api.post(`/assessments/${activeAssessment.value.id}/submit`, payload)
    submissionResult.value = response.data.data
    success.value = 'Evaluation soumise et corrigee.'
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    submitting.value = false
  }
}

function resetGenerateForm() {
  generateForm.source_file_id = ''
  generateForm.title = ''
  generateForm.description = ''
  generateForm.question_mode = 'mixed'
  generateForm.questions_count = 6
  generateForm.duration_minutes = 30
  generateForm.publish = true
}

function resetAnswers(questions) {
  Object.keys(answers).forEach((key) => delete answers[key])
  questions.forEach((question) => {
    answers[question.id] = ''
  })
}

function replaceAssessment(updatedAssessment) {
  const index = assessments.value.findIndex((assessment) => assessment.id === updatedAssessment.id)

  if (index !== -1) {
    assessments.value[index] = updatedAssessment
  }
}

function statusLabel(status) {
  return status === 'published' ? 'Publiee' : 'Brouillon'
}

function scoreLabel(submission) {
  if (!submission) return ''
  return `${submission.total_score} / ${submission.max_score}`
}

onMounted(loadData)
</script>

<template>
  <AppLayout>
    <template #title>Evaluations</template>

    <div class="split-layout">
      <section class="tool-panel">
        <template v-if="auth.isTeacher">
          <h2>Generer une evaluation</h2>
          <form class="stacked-form" @submit.prevent="generateAssessment">
            <label>
              Classe
              <select v-model="generateForm.classroom_id" required>
                <option value="">Choisir une classe</option>
                <option v-for="classroom in classrooms" :key="classroom.id" :value="classroom.id">
                  {{ classroom.name }}
                </option>
              </select>
            </label>

            <label>
              Support source
              <select v-model="generateForm.source_file_id" required>
                <option value="">Choisir un fichier</option>
                <option v-for="file in availableFiles" :key="file.id" :value="file.id">
                  {{ file.original_name }}
                </option>
              </select>
            </label>

            <label>
              Titre
              <input v-model="generateForm.title" type="text" required />
            </label>

            <label>
              Type de questions
              <select v-model="generateForm.question_mode">
                <option value="mixed">Mixte</option>
                <option value="multiple_choice">QCM</option>
                <option value="open">Questions ouvertes</option>
              </select>
            </label>

            <label>
              Nombre de questions
              <input v-model.number="generateForm.questions_count" type="number" min="1" max="20" />
            </label>

            <label>
              Duree en minutes
              <input v-model.number="generateForm.duration_minutes" type="number" min="5" max="240" />
            </label>

            <label class="inline-check">
              <input v-model="generateForm.publish" type="checkbox" />
              Publier directement
            </label>

            <button class="primary-button" type="submit" :disabled="generating">
              <Wand2 :size="18" />
              <span>{{ generating ? 'Generation...' : 'Generer' }}</span>
            </button>
          </form>
        </template>

        <template v-else>
          <h2>Passer une evaluation</h2>
          <p class="muted-text">Ouvrez une evaluation publiee, repondez aux questions, puis envoyez vos reponses.</p>
        </template>

        <p v-if="error" class="error-message">{{ error }}</p>
        <p v-if="success" class="success-message">{{ success }}</p>
      </section>

      <section class="list-panel">
        <div class="section-heading">
          <h2>Liste des evaluations</h2>
          <button class="icon-button" type="button" title="Rafraichir" @click="loadData">
            <RefreshCcw :size="18" />
          </button>
        </div>

        <p v-if="loading" class="muted-text">Chargement...</p>
        <div v-else class="item-list">
          <article v-for="assessment in assessments" :key="assessment.id" class="list-item file-item">
            <div class="file-summary">
              <h3>{{ assessment.title }}</h3>
              <p>{{ assessment.classroom?.name || 'Classe inconnue' }}</p>
              <p>{{ assessment.questions_count || 0 }} questions - {{ assessment.total_points }} points</p>
            </div>
            <div class="file-actions">
              <span class="tag">{{ statusLabel(assessment.status) }}</span>
              <button class="secondary-button" type="button" @click="openAssessment(assessment)">
                <Eye :size="16" />
                <span>Ouvrir</span>
              </button>
              <button
                v-if="auth.isTeacher && assessment.status !== 'published'"
                class="secondary-button"
                type="button"
                @click="publishAssessment(assessment)"
              >
                <ClipboardCheck :size="16" />
                <span>Publier</span>
              </button>
            </div>
          </article>
          <p v-if="!assessments.length" class="muted-text">Aucune evaluation pour le moment.</p>
        </div>

        <section v-if="activeAssessment" class="assessment-panel">
          <div class="section-heading">
            <h2>{{ activeAssessment.title }}</h2>
            <span class="tag">{{ activeAssessment.total_points }} points</span>
          </div>

          <form class="question-list" @submit.prevent="submitAssessment">
            <article v-for="question in activeAssessment.questions" :key="question.id" class="question-card">
              <div class="question-heading">
                <strong>Question {{ question.order_column }}</strong>
                <span class="tag">{{ question.type === 'multiple_choice' ? 'QCM' : 'Ouverte' }}</span>
              </div>
              <p>{{ question.prompt }}</p>

              <div v-if="question.type === 'multiple_choice'" class="option-list">
                <label v-for="(label, key) in question.options" :key="key" class="option-row">
                  <input v-model="answers[question.id]" type="radio" :value="key" />
                  <span>{{ key }}. {{ label }}</span>
                </label>
              </div>

              <label v-else>
                Reponse
                <textarea v-model="answers[question.id]" rows="4" />
              </label>
            </article>

            <button v-if="auth.isStudent" class="primary-button" type="submit" :disabled="submitting">
              <Send :size="18" />
              <span>{{ submitting ? 'Correction...' : 'Soumettre' }}</span>
            </button>
          </form>

          <div v-if="submissionResult" class="result-panel">
            <div class="section-heading">
              <h2>Resultat</h2>
              <span class="tag">{{ scoreLabel(submissionResult) }}</span>
            </div>
            <div class="item-list">
              <article v-for="answer in submissionResult.answers" :key="answer.id" class="list-item">
                <div>
                  <h3>{{ answer.question.prompt }}</h3>
                  <p>{{ answer.feedback }}</p>
                </div>
                <span class="tag">{{ answer.score }} / {{ answer.max_score }}</span>
              </article>
            </div>
          </div>
        </section>
      </section>
    </div>
  </AppLayout>
</template>
