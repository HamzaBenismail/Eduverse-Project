<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import {
  ArrowDown,
  ArrowUp,
  ChevronDown,
  ClipboardCheck,
  Eye,
  Plus,
  RefreshCcw,
  Save,
  Search,
  Send,
  Trash2,
  Wand2,
} from 'lucide-vue-next'
import AppLayout from '../components/AppLayout.vue'
import api, { getErrorMessage } from '../services/api'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const assessments = ref([])
const classrooms = ref([])
const files = ref([])
const activeAssessment = ref(null)
const activeSubmission = ref(null)
const submissionResult = ref(null)
const loading = ref(false)
const generating = ref(false)
const saving = ref(false)
const submitting = ref(false)
const reviewSaving = ref(false)
const error = ref('')
const success = ref('')
const sourceDropdownOpen = ref(false)
const sourceSearch = ref('')

const generateForm = reactive({
  classroom_id: '',
  source_file_ids: [],
  title: '',
  description: '',
  question_mode: 'mixed',
  multiple_choice_count: 4,
  open_question_count: 4,
  question_order: 'mixed',
  duration_minutes: 30,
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

const filteredSourceFiles = computed(() => {
  const search = sourceSearch.value.trim().toLowerCase()

  if (!search) {
    return availableFiles.value
  }

  return availableFiles.value.filter((file) => file.original_name.toLowerCase().includes(search))
})

const selectedSourceFiles = computed(() => {
  return files.value.filter((file) => generateForm.source_file_ids.includes(String(file.id)))
})

const sourceDropdownLabel = computed(() => {
  if (!selectedSourceFiles.value.length) {
    return 'Choisir les supports'
  }

  if (selectedSourceFiles.value.length === 1) {
    return selectedSourceFiles.value[0].original_name
  }

  return `${selectedSourceFiles.value.length} supports selectionnes`
})

const totalRequestedQuestions = computed(() => {
  return Number(generateForm.multiple_choice_count || 0) + Number(generateForm.open_question_count || 0)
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
  if (!generateForm.source_file_ids.length) {
    error.value = 'Choisissez au moins un support source.'
    return
  }

  if (totalRequestedQuestions.value < 1) {
    error.value = 'Ajoutez au moins une question.'
    return
  }

  generating.value = true
  error.value = ''
  success.value = ''

  try {
    const response = await api.post('/assessments', {
      ...generateForm,
      classroom_id: Number(generateForm.classroom_id),
      source_file_ids: generateForm.source_file_ids.map(Number),
      questions_count: totalRequestedQuestions.value,
      publish: false,
    })
    activeAssessment.value = response.data.data
    activeSubmission.value = null
    success.value = partialGenerationMessage(activeAssessment.value)
      || 'Evaluation generee. Vous pouvez la modifier avant publication.'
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
  activeSubmission.value = null

  try {
    const response = await api.get(`/assessments/${assessment.id}`)
    activeAssessment.value = response.data.data
    resetAnswers(response.data.data.questions || [])
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  }
}

async function saveAssessment() {
  if (!activeAssessment.value || !auth.isTeacher) return

  saving.value = true
  error.value = ''
  success.value = ''

  try {
    const response = await api.put(`/assessments/${activeAssessment.value.id}`, {
      title: activeAssessment.value.title,
      description: activeAssessment.value.description,
      duration_minutes: activeAssessment.value.duration_minutes,
      questions: activeAssessment.value.questions.map(questionPayload),
    })
    activeAssessment.value = response.data.data
    replaceAssessment(response.data.data)
    success.value = 'Evaluation sauvegardee.'
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    saving.value = false
  }
}

async function saveAndPublish() {
  await saveAssessment()

  if (!error.value && activeAssessment.value) {
    await publishAssessment(activeAssessment.value)
  }
}

async function publishAssessment(assessment) {
  error.value = ''
  success.value = ''

  try {
    const response = await api.post(`/assessments/${assessment.id}/publish`)
    replaceAssessment(response.data.data)
    activeAssessment.value = response.data.data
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
    success.value = 'Evaluation soumise. Une note temporaire est disponible.'
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    submitting.value = false
  }
}

async function finalizeSubmission() {
  if (!activeSubmission.value) return

  reviewSaving.value = true
  error.value = ''
  success.value = ''

  try {
    const response = await api.put(`/assessment-submissions/${activeSubmission.value.id}/review`, {
      answers: activeSubmission.value.answers.map((answer) => ({
        id: answer.id,
        score: Number(answer.score),
        feedback: answer.feedback,
      })),
    })
    activeSubmission.value = response.data.data
    replaceSubmission(response.data.data)
    success.value = 'Note finale validee.'
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    reviewSaving.value = false
  }
}

function toggleFile(fileId) {
  const value = String(fileId)
  const index = generateForm.source_file_ids.indexOf(value)

  if (index === -1) {
    generateForm.source_file_ids.push(value)
  } else {
    generateForm.source_file_ids.splice(index, 1)
  }
}

function handleClassroomChange() {
  generateForm.source_file_ids = []
  sourceSearch.value = ''
  sourceDropdownOpen.value = false
}

function addQuestion(type) {
  if (!activeAssessment.value) return

  activeAssessment.value.questions.push({
    _key: `new-${Date.now()}-${Math.random()}`,
    type,
    prompt: '',
    options: type === 'multiple_choice' ? { A: '', B: '', C: '', D: '' } : null,
    correct_option: type === 'multiple_choice' ? 'A' : null,
    expected_answer: type === 'open' ? '' : null,
    points: type === 'open' ? 2 : 1,
    order_column: activeAssessment.value.questions.length + 1,
  })
}

function removeQuestion(index) {
  activeAssessment.value.questions.splice(index, 1)
  renumberQuestions()
}

function moveQuestion(index, direction) {
  const target = index + direction
  if (target < 0 || target >= activeAssessment.value.questions.length) return

  const [question] = activeAssessment.value.questions.splice(index, 1)
  activeAssessment.value.questions.splice(target, 0, question)
  renumberQuestions()
}

function renumberQuestions() {
  activeAssessment.value.questions.forEach((question, index) => {
    question.order_column = index + 1
  })
}

function questionPayload(question) {
  normalizeQuestionType(question)

  return {
    type: question.type,
    prompt: question.prompt,
    options: question.type === 'multiple_choice' ? question.options : null,
    correct_option: question.type === 'multiple_choice' ? question.correct_option : null,
    expected_answer: question.type === 'open' ? question.expected_answer : null,
    points: Number(question.points || 1),
  }
}

function normalizeQuestionType(question) {
  if (question.type === 'multiple_choice') {
    question.options = question.options || { A: '', B: '', C: '', D: '' }
    question.correct_option = question.correct_option || 'A'
    question.expected_answer = null
  } else {
    question.expected_answer = question.expected_answer || ''
    question.options = null
    question.correct_option = null
  }
}

function openSubmission(submission) {
  activeSubmission.value = JSON.parse(JSON.stringify(submission))
}

function replaceSubmission(updatedSubmission) {
  if (!activeAssessment.value?.submissions) return

  const index = activeAssessment.value.submissions.findIndex((submission) => submission.id === updatedSubmission.id)

  if (index !== -1) {
    activeAssessment.value.submissions[index] = updatedSubmission
  }
}

function resetGenerateForm() {
  generateForm.source_file_ids = []
  sourceSearch.value = ''
  sourceDropdownOpen.value = false
  generateForm.title = ''
  generateForm.description = ''
  generateForm.question_mode = 'mixed'
  generateForm.multiple_choice_count = 4
  generateForm.open_question_count = 4
  generateForm.question_order = 'mixed'
  generateForm.duration_minutes = 30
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

function gradeLabel(submission) {
  if (!submission) return ''
  return submission.grading_status === 'final' ? 'Final Grade' : 'Temp Grade'
}

function scoreLabel(submission) {
  if (!submission) return ''
  return `${submission.total_score} / ${submission.max_score}`
}

function generationMeta(assessment) {
  return assessment?.ai_metadata || {}
}

function generationCountLabel(assessment) {
  const meta = generationMeta(assessment)
  const requested = Number(meta.requested_total_count || 0)
  const generated = Number(meta.accepted_total_count ?? assessment?.questions?.length ?? 0)

  if (!requested) {
    return `${generated} question(s) generee(s)`
  }

  return `${generated} / ${requested} question(s) generee(s)`
}

function generationDetailLabel(assessment) {
  const meta = generationMeta(assessment)
  const requestedMcq = Number(meta.requested_multiple_choice_count || 0)
  const requestedOpen = Number(meta.requested_open_question_count || 0)
  const acceptedMcq = Number(meta.accepted_multiple_choice_count || 0)
  const acceptedOpen = Number(meta.accepted_open_question_count || 0)

  return `${acceptedMcq}/${requestedMcq} QCM - ${acceptedOpen}/${requestedOpen} ouvertes`
}

function partialGenerationMessage(assessment) {
  const meta = generationMeta(assessment)
  if (!meta.is_partial) {
    return ''
  }

  const requested = Number(meta.requested_total_count || 0)
  const generated = Number(meta.accepted_total_count ?? assessment?.questions?.length ?? 0)

  return `L'IA a genere ${generated} questions sur ${requested}. Vous pouvez completer ou publier cette version.`
}

onMounted(loadData)
</script>

<template>
  <AppLayout>
    <template #title>Evaluations</template>

    <div class="assessment-workspace">
      <section class="tool-panel">
        <template v-if="auth.isTeacher">
          <h2>Generer une evaluation</h2>
          <form class="stacked-form" @submit.prevent="generateAssessment">
            <label>
              Classe
              <select v-model="generateForm.classroom_id" required @change="handleClassroomChange">
                <option value="">Choisir une classe</option>
                <option v-for="classroom in classrooms" :key="classroom.id" :value="classroom.id">
                  {{ classroom.name }}
                </option>
              </select>
            </label>

            <div class="field-block source-picker">
              <strong>Supports sources</strong>
              <button
                class="source-trigger"
                :class="{ open: sourceDropdownOpen }"
                type="button"
                @click="sourceDropdownOpen = !sourceDropdownOpen"
              >
                <span>{{ sourceDropdownLabel }}</span>
                <ChevronDown :size="18" />
              </button>

              <div v-if="sourceDropdownOpen" class="source-menu">
                <div class="source-search-field">
                  <Search :size="16" />
                  <input v-model="sourceSearch" type="search" placeholder="Rechercher un support" />
                </div>

                <div class="source-options">
                  <label v-for="file in filteredSourceFiles" :key="file.id" class="option-row source-option">
                    <input
                      type="checkbox"
                      :checked="generateForm.source_file_ids.includes(String(file.id))"
                      @change="toggleFile(file.id)"
                    />
                    <span>{{ file.original_name }}</span>
                  </label>
                </div>

                <p v-if="availableFiles.length && !filteredSourceFiles.length" class="muted-text">
                  Aucun support ne correspond a cette recherche.
                </p>
                <p v-if="!availableFiles.length" class="muted-text">
                  Aucun support disponible pour cette classe.
                </p>
              </div>

              <p v-if="selectedSourceFiles.length" class="source-picked-text">
                {{ selectedSourceFiles.map((file) => file.original_name).join(', ') }}
              </p>
            </div>

            <label>
              Titre
              <input v-model="generateForm.title" type="text" required />
            </label>

            <div class="compact-grid">
              <label>
                QCM
                <input v-model.number="generateForm.multiple_choice_count" type="number" min="0" max="20" />
              </label>
              <label>
                Ouvertes
                <input v-model.number="generateForm.open_question_count" type="number" min="0" max="20" />
              </label>
            </div>

            <label>
              Ordre
              <select v-model="generateForm.question_order">
                <option value="mixed">Alterner</option>
                <option value="mcq_first">QCM puis ouvertes</option>
                <option value="open_first">Ouvertes puis QCM</option>
                <option value="as_generated">Ordre IA</option>
              </select>
            </label>

            <label>
              Duree en minutes
              <input v-model.number="generateForm.duration_minutes" type="number" min="5" max="240" />
            </label>

            <button class="primary-button" type="submit" :disabled="generating">
              <Wand2 :size="18" />
              <span>{{ generating ? 'Generation...' : `Generer ${totalRequestedQuestions} questions` }}</span>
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
          <h2>Evaluations</h2>
          <button class="icon-button" type="button" title="Rafraichir" @click="loadData">
            <RefreshCcw :size="18" />
          </button>
        </div>

        <p v-if="loading" class="muted-text">Chargement...</p>
        <div v-else class="item-list compact-list">
          <article v-for="assessment in assessments" :key="assessment.id" class="list-item file-item">
            <div class="file-summary">
              <h3>{{ assessment.title }}</h3>
              <p>{{ assessment.classroom?.name || 'Classe inconnue' }}</p>
              <p>{{ assessment.questions_count || 0 }} questions - {{ assessment.total_points }} points</p>
            </div>
            <div class="file-actions">
              <span class="tag">{{ statusLabel(assessment.status) }}</span>
              <span v-if="assessment.ai_metadata?.is_partial" class="tag warning-tag">Partielle</span>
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
      </section>

      <section v-if="activeAssessment" class="list-panel assessment-detail">
        <div class="section-heading">
          <div>
            <h2>{{ activeAssessment.title }}</h2>
            <p class="muted-text">{{ activeAssessment.source_files?.length || 0 }} support(s) source</p>
          </div>
          <span class="tag">{{ activeAssessment.total_points }} points</span>
        </div>

        <template v-if="auth.isTeacher">
          <div
            v-if="generationMeta(activeAssessment).requested_total_count"
            class="generation-summary"
            :class="{ 'generation-summary-warning': generationMeta(activeAssessment).is_partial }"
          >
            <div>
              <strong>{{ generationCountLabel(activeAssessment) }}</strong>
              <span>{{ generationDetailLabel(activeAssessment) }}</span>
            </div>
            <p v-if="partialGenerationMessage(activeAssessment)">
              {{ partialGenerationMessage(activeAssessment) }}
            </p>
          </div>

          <div class="editor-toolbar">
            <button class="secondary-button" type="button" @click="addQuestion('multiple_choice')">
              <Plus :size="16" />
              <span>QCM</span>
            </button>
            <button class="secondary-button" type="button" @click="addQuestion('open')">
              <Plus :size="16" />
              <span>Ouverte</span>
            </button>
            <button class="secondary-button" type="button" :disabled="saving" @click="saveAssessment">
              <Save :size="16" />
              <span>Sauvegarder</span>
            </button>
            <button class="primary-button" type="button" :disabled="saving" @click="saveAndPublish">
              <ClipboardCheck :size="18" />
              <span>Save & Publish</span>
            </button>
          </div>

          <div class="stacked-form assessment-meta">
            <label>
              Titre
              <input v-model="activeAssessment.title" type="text" />
            </label>
            <label>
              Duree
              <input v-model.number="activeAssessment.duration_minutes" type="number" min="5" max="240" />
            </label>
          </div>

          <div class="question-list">
            <article
              v-for="(question, index) in activeAssessment.questions"
              :key="question.id || question._key"
              class="question-card editable-question"
            >
              <div class="question-heading">
                <strong>Question {{ index + 1 }}</strong>
                <div class="file-actions">
                  <button class="icon-button" type="button" title="Monter" @click="moveQuestion(index, -1)">
                    <ArrowUp :size="16" />
                  </button>
                  <button class="icon-button" type="button" title="Descendre" @click="moveQuestion(index, 1)">
                    <ArrowDown :size="16" />
                  </button>
                  <button class="icon-button danger-icon" type="button" title="Supprimer" @click="removeQuestion(index)">
                    <Trash2 :size="16" />
                  </button>
                </div>
              </div>

              <div class="compact-grid">
                <label>
                  Type
                  <select v-model="question.type" @change="normalizeQuestionType(question)">
                    <option value="multiple_choice">QCM</option>
                    <option value="open">Ouverte</option>
                  </select>
                </label>
                <label>
                  Points
                  <input v-model.number="question.points" type="number" min="0.5" step="0.5" />
                </label>
              </div>

              <label>
                Enonce
                <textarea v-model="question.prompt" rows="3" />
              </label>

              <div v-if="question.type === 'multiple_choice'" class="option-list">
                <label v-for="key in ['A', 'B', 'C', 'D']" :key="key">
                  Option {{ key }}
                  <input v-model="question.options[key]" type="text" />
                </label>
                <label>
                  Bonne reponse
                  <select v-model="question.correct_option">
                    <option value="A">A</option>
                    <option value="B">B</option>
                    <option value="C">C</option>
                    <option value="D">D</option>
                  </select>
                </label>
              </div>

              <label v-else>
                Reponse attendue
                <textarea v-model="question.expected_answer" rows="4" />
              </label>
            </article>
          </div>

          <section v-if="activeAssessment.submissions?.length" class="result-panel">
            <div class="section-heading">
              <h2>Corrections enseignant</h2>
            </div>
            <div class="item-list">
              <article v-for="submission in activeAssessment.submissions" :key="submission.id" class="list-item">
                <div>
                  <h3>{{ submission.student?.name }}</h3>
                  <p>{{ gradeLabel(submission) }} - {{ scoreLabel(submission) }}</p>
                </div>
                <button class="secondary-button" type="button" @click="openSubmission(submission)">
                  <Eye :size="16" />
                  <span>Corriger</span>
                </button>
              </article>
            </div>
          </section>

          <section v-if="activeSubmission" class="review-panel">
            <div class="section-heading">
              <h2>{{ activeSubmission.student?.name }} - {{ gradeLabel(activeSubmission) }}</h2>
              <span class="tag">{{ scoreLabel(activeSubmission) }}</span>
            </div>
            <div class="question-list">
              <article v-for="answer in activeSubmission.answers" :key="answer.id" class="question-card">
                <p>{{ answer.question.prompt }}</p>
                <p class="muted-text">
                  Reponse: {{ answer.selected_option || answer.answer_text || 'Aucune reponse' }}
                </p>
                <div class="compact-grid">
                  <label>
                    Score
                    <input v-model.number="answer.score" type="number" min="0" :max="answer.max_score" step="0.5" />
                  </label>
                  <label>
                    Max
                    <input :value="answer.max_score" type="number" disabled />
                  </label>
                </div>
                <label>
                  Feedback
                  <textarea v-model="answer.feedback" rows="3" />
                </label>
              </article>
            </div>
            <button class="primary-button" type="button" :disabled="reviewSaving" @click="finalizeSubmission">
              <ClipboardCheck :size="18" />
              <span>Valider la note finale</span>
            </button>
          </section>
        </template>

        <form v-else class="question-list" @submit.prevent="submitAssessment">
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
            <h2>{{ gradeLabel(submissionResult) }}</h2>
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
    </div>
  </AppLayout>
</template>
