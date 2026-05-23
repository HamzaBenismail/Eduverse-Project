<script setup>
import { computed, onMounted, ref } from 'vue'
import { ClipboardCheck, FileText, GraduationCap, Layers, UploadCloud, Users } from 'lucide-vue-next'
import AppLayout from '../components/AppLayout.vue'
import api, { getErrorMessage } from '../services/api'
import { useAuthStore } from '../stores/auth'

const auth = useAuthStore()
const classrooms = ref([])
const files = ref([])
const assessments = ref([])
const loading = ref(false)
const error = ref('')

const publishedAssessments = computed(() => assessments.value.filter((assessment) => assessment.status === 'published'))
const draftAssessments = computed(() => assessments.value.filter((assessment) => assessment.status !== 'published'))
const partialAssessments = computed(() => assessments.value.filter((assessment) => assessment.ai_metadata?.is_partial))
const notesReadyFiles = computed(() => files.value.filter((file) => file.status === 'notes_ready'))
const extractedFiles = computed(() => files.value.filter((file) => file.extracted_text))
const studentsCount = computed(() => classrooms.value.reduce((total, classroom) => total + Number(classroom.students_count || 0), 0))
const recentAssessments = computed(() => assessments.value.slice(0, 3))
const recentFiles = computed(() => files.value.slice(0, 3))

const statCards = computed(() => {
  if (auth.isTeacher) {
    return [
      {
        title: 'Classes gerees',
        value: classrooms.value.length,
        detail: `${studentsCount.value} etudiant(s) inscrit(s)`,
        icon: Users,
      },
      {
        title: 'Supports',
        value: files.value.length,
        detail: `${notesReadyFiles.value.length} note(s) IA prete(s)`,
        icon: FileText,
      },
      {
        title: 'Evaluations',
        value: assessments.value.length,
        detail: `${draftAssessments.value.length} brouillon(s), ${publishedAssessments.value.length} publiee(s)`,
        icon: ClipboardCheck,
      },
      {
        title: 'Brouillons partiels',
        value: partialAssessments.value.length,
        detail: 'A completer ou valider avant publication',
        icon: Layers,
      },
    ]
  }

  if (auth.isAdmin) {
    return [
      {
        title: 'Classes',
        value: classrooms.value.length,
        detail: `${studentsCount.value} inscription(s) etudiantes`,
        icon: Users,
      },
      {
        title: 'Supports stockes',
        value: files.value.length,
        detail: `${extractedFiles.value.length} fichier(s) avec texte extrait`,
        icon: UploadCloud,
      },
      {
        title: 'Evaluations',
        value: assessments.value.length,
        detail: `${publishedAssessments.value.length} publiee(s)`,
        icon: ClipboardCheck,
      },
    ]
  }

  return [
    {
      title: 'Mes classes',
      value: classrooms.value.length,
      detail: 'Classes rejointes avec code invitation',
      icon: GraduationCap,
    },
    {
      title: 'Mes supports',
      value: files.value.length,
      detail: `${notesReadyFiles.value.length} note(s) IA disponible(s)`,
      icon: FileText,
    },
    {
      title: 'Evaluations disponibles',
      value: assessments.value.length,
      detail: `${publishedAssessments.value.length} evaluation(s) publiee(s)`,
      icon: ClipboardCheck,
    },
  ]
})

const quickActions = computed(() => {
  if (auth.isTeacher) {
    return [
      ['Creer ou gerer une classe', '/classes'],
      ['Ajouter un support de cours', '/uploads'],
      ['Generer une evaluation', '/assessments'],
    ]
  }

  if (auth.isAdmin) {
    return [
      ['Consulter les classes', '/classes'],
      ['Verifier les supports', '/uploads'],
      ['Suivre les evaluations', '/assessments'],
    ]
  }

  return [
    ['Rejoindre une classe', '/classes'],
    ['Uploader un support', '/uploads'],
    ['Passer une evaluation', '/assessments'],
  ]
})

async function loadDashboard() {
  loading.value = true
  error.value = ''

  try {
    await auth.fetchMe()
    const [classroomsResponse, filesResponse, assessmentsResponse] = await Promise.all([
      api.get('/classrooms'),
      api.get('/files'),
      api.get('/assessments'),
    ])

    classrooms.value = classroomsResponse.data.data
    files.value = filesResponse.data.data
    assessments.value = assessmentsResponse.data.data
  } catch (caughtError) {
    error.value = getErrorMessage(caughtError)
  } finally {
    loading.value = false
  }
}

function statusLabel(status) {
  if (status === 'published') return 'Publiee'
  if (status === 'notes_ready') return 'Notes pretes'
  if (status === 'text_extracted') return 'Texte extrait'
  if (status === 'failed') return 'Erreur'

  return status || 'Brouillon'
}

onMounted(loadDashboard)
</script>

<template>
  <AppLayout>
    <template #title>Dashboard</template>

    <p v-if="error" class="error-message">{{ error }}</p>
    <p v-if="loading" class="muted-text">Chargement du tableau de bord...</p>

    <template v-else>
      <section class="dashboard-grid metric-grid">
        <article v-for="card in statCards" :key="card.title" class="info-card metric-card">
          <component :is="card.icon" :size="24" />
          <div>
            <span>{{ card.title }}</span>
            <strong>{{ card.value }}</strong>
            <p>{{ card.detail }}</p>
          </div>
        </article>
      </section>

      <section class="dashboard-overview">
        <article class="info-card dashboard-section">
          <div class="section-heading">
            <h2>Actions rapides</h2>
          </div>
          <div class="dashboard-actions">
            <router-link v-for="action in quickActions" :key="action[0]" class="secondary-button" :to="action[1]">
              {{ action[0] }}
            </router-link>
          </div>
        </article>

        <article class="info-card dashboard-section">
          <div class="section-heading">
            <h2>Evaluations recentes</h2>
          </div>
          <div class="item-list">
            <div v-for="assessment in recentAssessments" :key="assessment.id" class="mini-row">
              <div>
                <strong>{{ assessment.title }}</strong>
                <p>{{ assessment.classroom?.name || 'Classe non definie' }}</p>
              </div>
              <span class="tag" :class="{ 'warning-tag': assessment.ai_metadata?.is_partial }">
                {{ assessment.ai_metadata?.is_partial ? 'Partielle' : statusLabel(assessment.status) }}
              </span>
            </div>
            <p v-if="!recentAssessments.length" class="muted-text">Aucune evaluation pour le moment.</p>
          </div>
        </article>

        <article class="info-card dashboard-section">
          <div class="section-heading">
            <h2>Supports recents</h2>
          </div>
          <div class="item-list">
            <div v-for="file in recentFiles" :key="file.id" class="mini-row">
              <div>
                <strong>{{ file.original_name }}</strong>
                <p>{{ file.classroom?.name || 'Support personnel' }}</p>
              </div>
              <span class="tag">{{ statusLabel(file.status) }}</span>
            </div>
            <p v-if="!recentFiles.length" class="muted-text">Aucun support televerse.</p>
          </div>
        </article>
      </section>
    </template>
  </AppLayout>
</template>
